#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
python3 tool/design_tokens.py
python3 tool/resource_assets.py
mkdir -p assets
cp ../public/assets/uniatlas-brand-mark.svg assets/uniatlas-brand-mark.svg
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
flutter create --platforms=android,ios --org com.elahimiavagh --project-name uniatlas --no-pub "$tmp/uniatlas"
for platform in android ios; do
  if [ ! -d "$platform" ]; then cp -R "$tmp/uniatlas/$platform" "$platform"; fi
done
python3 - <<'PY'
from pathlib import Path
import xml.etree.ElementTree as ET
import plistlib
p = Path("android/app/src/main/AndroidManifest.xml")
s = p.read_text()
if "android.permission.INTERNET" not in s:
    s = s.replace("<application", '<uses-permission android:name="android.permission.INTERNET" />\n    <application', 1)
s = s.replace('android:label="uniatlas"', 'android:label="UniAtlas"')
root = ET.fromstring(s)
app = root.find("application")
if app is None:
    raise ValueError("Android application missing")
if 'android:allowBackup=' not in s:
    s = s.replace("<application", '<application android:allowBackup="false"', 1)
else:
    import re
    s = re.sub(r'android:allowBackup="[^"]*"', 'android:allowBackup="false"', s, count=1)
ET.fromstring(s)
p.write_text(s)
p = Path("ios/Runner/Info.plist")
data = plistlib.loads(p.read_bytes())
data["CFBundleDisplayName"] = "UniAtlas"
p.write_bytes(plistlib.dumps(data, sort_keys=False))
PY
