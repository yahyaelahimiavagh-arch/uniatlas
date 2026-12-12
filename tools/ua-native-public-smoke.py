#!/usr/bin/env python3
"""Read-only public UniAtlas contract probe. No cookies, auth, POST or writes."""
import argparse
import json
import hashlib
import socket
import time
import urllib.error
import urllib.parse
import urllib.request

HOST = "https://uniatlas.elahimiavagh.com"
PIN = "387362043c58f2b5614e6d5df9e1e05825fd4068d4572159632a793b7f0a31cb"
MAX_JSON = 1024 * 1024  # Match native ApiClient's public envelope limit.
MAX_IMAGE = 15 * 1024 * 1024

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None

def read_public(path, limit=MAX_JSON):
    # Fixed origin and internally assembled paths; no credentials or redirects.
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}), NoRedirect())
    request = urllib.request.Request(HOST + path, headers={
        "Accept": "*/*", "Cache-Control": "no-cache", "User-Agent": "UniAtlas-Public-Contract-Check/1"
    }, method="GET")
    started = time.monotonic()
    try:
        with opener.open(request, timeout=8) as response:
            data = bytearray()
            while True:
                if time.monotonic() - started > 25:
                    return None, b"", "deadline"
                part = response.read1(min(65536, limit + 1 - len(data)))
                if not part:
                    break
                data.extend(part)
                if len(data) > limit:
                    return response.status, b"", "response_too_large"
            return response.status, bytes(data), response.headers.get_content_type()
    except urllib.error.HTTPError as exc:
        status = exc.code
        exc.close()
        return status, b"", "http_error"
    except (OSError, urllib.error.URLError, socket.timeout, ValueError):
        return None, b"", "transport_error"

def classify(name, status, body, mime, lang=None, audience=None, kind=None):
    result = {"check": name, "http": status}
    if status != 200:
        result["state"] = "missing" if status == 404 else "unavailable"
        return result
    if mime == "response_too_large":
        result.update(state="incompatible", reason="response_too_large")
        return result
    if name == "map":
        result["state"] = "compatible" if mime in ("image/jpeg", "image/png", "image/webp") and hashlib.sha256(body).hexdigest() == PIN else "incompatible"
        return result
    try:
        if mime != "application/json":
            raise ValueError("mime")
        limit = 8192 if name == "home-layout" else MAX_JSON
        if len(body) > limit:
            result.update(state="incompatible", reason="response_too_large")
            return result
        obj = json.loads(body.decode("utf-8"))
        if not isinstance(obj, dict):
            raise ValueError("shape")
        if name == "version":
            if obj.get("project") != "UniAtlas" or not isinstance(obj.get("version"), str) or not __import__("re").fullmatch(r"[0-9A-Za-z.+-]{1,80}", obj["version"]):
                raise ValueError("version")
            result.update(state="compatible", version=obj["version"])
            return result
        if name == "home-layout":
            sections = obj.get("sections")
            if type(obj.get("version")) is not int or obj["version"] != 1 or not isinstance(sections,list) or not all(isinstance(s,str) for s in sections) or len(set(sections)) != len(sections) or not set(sections).issubset({"hero","explore","notices","opportunities","universities","guides"}) or not {"hero","explore","guides"}.issubset(sections) or type(obj.get("guide_limit")) is not int or not 1 <= obj["guide_limit"] <= 8:
                raise ValueError("layout")
            result["state"] = "compatible"
            return result
        if obj.get("version") != "1" or obj.get("language") != lang or not isinstance(obj.get("items"), list) or not all(isinstance(row,dict) for row in obj["items"]):
            raise ValueError("envelope")
        if "audience" in obj and obj["audience"] != audience:
            raise ValueError("scope")
        if kind is not None and (obj.get("kind") != kind or obj.get("audience") != audience):
            raise ValueError("discovery_scope")
        if name.startswith("articles") and type(obj.get("has_more")) is not bool:
            raise ValueError("pagination")
        result["items"] = len(obj["items"])
        cache_required = kind == "universities" or name.startswith(("catalog", "articles"))
        # Python bool is an int subclass; Dart true does not equal numeric 1.
        offline = obj.get("offline_copy")
        numeric_permission = type(offline) in (int, float) and offline == 1
        cache_allowed = numeric_permission and obj.get("audience") == audience
        if not cache_required and numeric_permission:
            raise ValueError("unexpected_offline_permission")
        result["state"] = "legacy_online_only" if cache_required and not cache_allowed else "compatible"
        return result
    except (ValueError, TypeError, UnicodeError):
        result["state"] = "incompatible"
        return result

def checks(include_map=False):
    yield ("version", "/version.json", MAX_JSON, None, None, None)
    yield ("home-layout", "/assets/native-home.json", 8192, None, None, None)
    # Five locales across three scopes, not a full 75-case load test.
    for lang, audience in [("tr","all"),("en","local"),("fa","international"),("ar","all"),("ru","all")]:
        q = urllib.parse.urlencode({"lang":lang,"audience":audience})
        for endpoint in ["catalog","articles"]:
            suffix = "&page=1" if endpoint == "articles" else ""
            yield (endpoint+":"+lang, "/api/v1/"+endpoint+".php?"+q+suffix, MAX_JSON, lang, audience, None)
    for kind in ["facts","notices","opportunities","calendar","universities"]:
        q = urllib.parse.urlencode({"kind":kind,"lang":"fa","audience":"all"})
        yield (kind, "/api/v1/discovery.php?"+q, MAX_JSON, "fa", "all", kind)
    if include_map:
        yield ("map", "/map-reference.php?v=063&pinned=1", MAX_IMAGE, None, None, None)

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--map", action="store_true", help="Also download the pinned public map once (up to 15 MiB)")
    args = parser.parse_args()
    results = []
    for name,path,limit,lang,audience,kind in checks(args.map):
        status,body,mime = read_public(path,limit)
        result = classify(name,status,body,mime,lang,audience,kind)
        results.append(result)
        print(json.dumps(result, ensure_ascii=False), flush=True)
        if status is None:
            print(json.dumps({"summary":"transport unavailable; remaining checks not attempted"}))
            return 2
    print(json.dumps({"summary":"public envelope checks only","all_compatible":all(r["state"]=="compatible" for r in results)}))
    return 0 if all(r["state"]=="compatible" for r in results) else 1

if __name__ == "__main__":
    raise SystemExit(main())
