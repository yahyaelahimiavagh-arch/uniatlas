#!/usr/bin/env python3
"""Prepare a reviewable, offline-serving university logo archive. No production downloads.
Only existing Commons records with matching live license metadata are eligible.
Never overwrite a stored image or automatically approve a held/unknown mark.
"""
import argparse, hashlib, io, json, re, sys, time
from pathlib import Path
from urllib.parse import urlencode, urlparse
from urllib.request import Request, build_opener, HTTPRedirectHandler

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "public/assets/app.js"
INDEX = ROOT / "public/index.html"
MANIFEST = ROOT / "deploy/manifest.json"
REPORT = ROOT / "docs/university-logo-archive-report.json"
LOGOS = ROOT / "public/assets/university-logos"
HOSTS = {"commons.wikimedia.org", "upload.wikimedia.org", "thumb.wikimedia.org"}
MAX = 2 * 1024 * 1024
BUDGET = 20 * 1024 * 1024
UA = "UniAtlasLogoArchive/1.0 (https://uniatlas.elahimiavagh.com/; source preservation)"
LINE = re.compile(r"^const UA_UNIVERSITIES=(.+);$", re.M)
LOCAL = re.compile(r"assets/university-logos/([a-z0-9-]+)-([a-f0-9]{12})\.png")
def digest(data):
    return hashlib.sha256(data).hexdigest()
def require(condition, message):
    if not condition:
        raise ValueError(message)
def allowed(url):
    p = urlparse(url)
    return p.scheme == "https" and p.hostname in HOSTS and not p.username and not p.password and p.port in (None,443)
class RestrictedRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        require(allowed(newurl), "unapproved redirect")
        return super().redirect_request(req, fp, code, msg, headers, newurl)
def fetch(url):
    require(allowed(url), "unapproved source")
    with build_opener(RestrictedRedirect()).open(Request(url, headers={"User-Agent":UA}), timeout=20) as r:
        require(allowed(r.geturl()), "unapproved final URL")
        data = r.read(MAX + 1)
        require(0 < len(data) <= MAX, "source exceeds size limit or empty")
        return data
def metadata(mark):
    q = urlencode({"action":"query","format":"json","formatversion":"2","prop":"imageinfo","iiprop":"url|mime|sha1|extmetadata","iiurlwidth":960,"titles":"File:"+mark["file"]})
    pages = json.loads(fetch("https://commons.wikimedia.org/w/api.php?"+q))["query"]["pages"]
    require(len(pages)==1 and not pages[0].get("missing"),"Commons file missing")
    page=pages[0]
    require(page.get("ns")==6 and page.get("imageinfo"),"not a Commons image")
    info=page["imageinfo"][0]
    ext=info.get("extmetadata",{})
    actual=ext.get("LicenseShortName",{}).get("value","").strip()
    expected=mark["license"]
    if expected.startswith("Public domain"):
        require(actual.lower() in {"public domain","pd"},"public-domain label does not match: "+actual)
    elif expected=="CC BY-SA 4.0":
        require(actual.upper()=="CC BY-SA 4.0","CC BY-SA label does not match: "+actual)
    elif expected=="CC0":
        require(actual.upper() in {"CC0","CC0 1.0"},"CC0 label does not match: "+actual)
    else:
        raise ValueError("license requires individual review")
    require(info.get("sha1"),"no source file revision hash")
    return info,actual
def raster(info):
    from PIL import Image
    Image.MAX_IMAGE_PIXELS=16_000_000
    url=info.get("thumburl") or (info.get("url") if info.get("mime") in {"image/png","image/jpeg","image/webp"} else None)
    require(url,"no raster preview available")
    raw=fetch(url)
    with Image.open(io.BytesIO(raw)) as img:
        require(img.format in {"PNG","JPEG","WEBP"},"unexpected image format")
        require(0<img.width<=4096 and 0<img.height<=4096,"unacceptable image dimensions")
        require(getattr(img,"n_frames",1)==1,"animated image not accepted")
        img.load()
        img=img.convert("RGBA")
        img.thumbnail((960,960),Image.Resampling.LANCZOS)
        buf=io.BytesIO()
        img.save(buf,format="PNG",optimize=True)
        png=buf.getvalue()
        require(len(png)<=MAX,"PNG too large")
        return png,img.size
def load():
    js=APP.read_text(encoding="utf-8")
    return js,json.loads(LINE.search(js)[1]),json.loads(MANIFEST.read_text(encoding="utf-8"))
def check(data,manifest):
    seen=set()
    for r in data["records"]:
        m=r.get("logo") or {}
        a=m.get("local")
        if not a: continue
        path=a["path"]
        match=LOCAL.fullmatch(path)
        require(match and match[1]==r["id"],"invalid local path: "+r["id"])
        require(m.get("display_review")!="hold","held logo has local display asset")
        require(path not in seen,"duplicate local path")
        seen.add(path)
        key="public/"+path
        content=(ROOT/key).read_bytes()
        h=digest(content)
        require(content.startswith(b"\x89PNG\r\n\x1a\n") and len(content)<=MAX,"invalid PNG")
        require(h==a["sha256"]==manifest["files"].get(key) and h.startswith(match[2]),"local asset hash mismatch")
        require(a.get("source_sha1") and a.get("license") and a.get("retrieved"),"missing provenance")
    require(len(manifest["files"])<=150,"deployment file-count budget exceeded")
    total=0
    for key,h in manifest["files"].items():
        p=ROOT/key
        content=p.read_bytes()
        require(len(content)<=MAX and digest(content)==h,"manifest mismatch: "+key)
        total+=len(content)
    require(total<=BUDGET,"deployment byte budget exceeded")
    print(f"Local university logos: {len(seen)}; release {len(manifest['files'])} files / {total} bytes")
def prepare(js,data,manifest):
    from datetime import datetime,timezone
    now=datetime.now(timezone.utc).date().isoformat()
    check(data,manifest)
    LOGOS.mkdir(parents=True,exist_ok=True)
    result=[]
    added=[]
    reserved=sum((ROOT/p).stat().st_size for p in manifest["files"])
    for r in data["records"]:
        rid=r["id"]; m=r.get("logo")
        item={"id":rid,"name":r["name"]}
        if not m:
            result.append(dict(item,status="missing_source_review")); continue
        if m.get("display_review")=="hold":
            result.append(dict(item,status="held")); continue
        if m.get("host"):
            result.append(dict(item,status="host_catalogued",path=m["host"]["path"])); continue
        if m.get("local"):
            result.append(dict(item,status="already_archived",path=m["local"]["path"])); continue
        try:
            require(re.fullmatch(r"[a-z0-9-]+",rid),"invalid record id")
            require(m.get("source","").startswith("https://commons.wikimedia.org/wiki/File:"),"not approved Commons reference")
            info,license=metadata(m)
            png,(w,h)=raster(info)
            sha=digest(png)
            path=f"assets/university-logos/{rid}-{sha[:12]}.png"
            key="public/"+path
            require(len(manifest["files"])<150 and reserved+len(png)+100000<=BUDGET,"deployment budget; leave for next batch")
            target=ROOT/key
            if target.exists():
                require(target.read_bytes()==png,"content-addressed path collision")
            else: target.write_bytes(png)
            m["local"]={"path":path,"sha256":sha,"source_sha1":info["sha1"],"license":license,"retrieved":now,"width":w,"height":h}
            manifest["files"][key]=sha
            reserved+=len(png)
            added.append(rid)
            result.append(dict(item,status="archived_candidate",path=path,source=m["source"],license=license))
        except Exception as exc:
            result.append(dict(item,status="not_archived",reason=str(exc)[:300]))
        finally:
            time.sleep(0.4)
    REPORT.write_text(json.dumps({"review_required":True,"retrieved":now,"added":added,"records":result},ensure_ascii=False,indent=2)+"\n",encoding="utf-8")
    if not added:
        print("No new assets; inspect archive report.")
        return
    js=LINE.sub(lambda _: "const UA_UNIVERSITIES="+json.dumps(data,ensure_ascii=False,separators=(",",":"))+";",js,count=1)
    APP.write_bytes(js.encode("utf-8"))
    h=digest(APP.read_bytes())
    index=re.sub(r"assets/app\.js\?v=[a-f0-9]+","assets/app.js?v="+h[:12],INDEX.read_text(encoding="utf-8"))
    INDEX.write_bytes(index.encode("utf-8"))
    for p in (APP,INDEX):
        manifest["files"][p.relative_to(ROOT).as_posix()]=digest(p.read_bytes())
    MANIFEST.write_bytes((json.dumps(manifest,ensure_ascii=False,indent=4)+"\n").encode("utf-8"))
    check(data,manifest)
    print("Candidate images require visual identity and rights review before merge:",", ".join(added))
if __name__=="__main__":
    parser=argparse.ArgumentParser()
    parser.add_argument("--prepare",action="store_true")
    args=parser.parse_args()
    js,data,manifest=load()
    if args.prepare: prepare(js,data,manifest)
    else: check(data,manifest)
