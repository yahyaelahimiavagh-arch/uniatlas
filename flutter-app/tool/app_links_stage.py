"""Generate review-only public app-link association files; never deploy."""
import argparse
import json
from pathlib import Path
import re

HOST = "uniatlas.elahimiavagh.com"
PACKAGE = "com.elahimiavagh.uniatlas"
FALLBACK = """<!doctype html>
<html lang="en"><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="no-referrer">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; base-uri 'none'; form-action 'none'">
<title>UniAtlas</title><body><p>UniAtlas · <a href="/">Open website</a></p>
<script>
'use strict';
const p=new URLSearchParams(location.search);
const keys=[...p.keys()];
const route=p.get('ua_route'),lang=p.get('lang');
const ok=keys.every(k=>['ua_route','lang'].includes(k))&&new Set(keys).size===keys.length&&
  route!==null&&/^(home|topics|metro|forms|services|universities|article\\/[a-z0-9-]{1,100}|university\\/[a-z0-9-]{1,60}|topic\\/[a-z0-9-]{1,40}|forms\\/(rent|handover|deposit|repair|general|makeup|freeze|grade|exemption|registration|internship|internship-exempt|refund))$/.test(route)&&
  (lang===null||['tr','en','fa','ar','ru'].includes(lang))&&!location.hash;
if(ok){const target=new URL('/',location.origin);target.searchParams.set('ua_route',route);
if(lang!==null)target.searchParams.set('lang',lang);location.replace(target.href);}
</script></body></html>
"""

def fingerprint(value):
    if not re.fullmatch(r"(?:[0-9a-fA-F]{2}:){31}[0-9a-fA-F]{2}", value):
        raise ValueError("Supply actual signer SHA-256 as 32 colon-separated octets")
    return value.upper()

def association(sha256):
    return [{"relation": ["delegate_permission/common.handle_all_urls"],
             "target": {"namespace": "android_app", "package_name": PACKAGE,
                        "sha256_cert_fingerprints": [fingerprint(sha256)]}}]

def apple_association(team):
    if not re.fullmatch(r"[A-Z0-9]{10}", team):
        raise ValueError("Invalid Apple Team ID")
    return {"applinks": {"details": [{"appIDs": [team + "." + PACKAGE],
                                      "components": [{"/": "/open/"}]}]}}

def stage(out, sha256, team=None):
    android = association(sha256)
    apple = apple_association(team) if team is not None else None
    # Never overwrite an existing directory or publish directly.
    out = Path(out)
    out.mkdir(parents=True, exist_ok=False)
    well = out / ".well-known"
    well.mkdir()
    (well / "assetlinks.json").write_text(json.dumps(android, indent=2)+"\n")
    if apple is not None:
        (well / "apple-app-site-association").write_text(json.dumps(apple, indent=2)+"\n")
    (out / "open").mkdir()
    (out / "open/index.html").write_text(FALLBACK, encoding="utf-8")

if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--sha256", required=True, help="Public verified APK signing certificate fingerprint")
    parser.add_argument("--apple-team")
    parser.add_argument("--out", type=Path, required=True, help="New review-only directory")
    args = parser.parse_args()
    stage(args.out, args.sha256, args.apple_team)
    print("Staged only; inspect and approve before deployment:", args.out)
