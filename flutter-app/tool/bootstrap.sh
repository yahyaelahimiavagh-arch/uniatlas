#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
python3 tool/design_tokens.py
python3 tool/resource_assets.py
python3 tool/editorial_photos.py
mkdir -p assets
cp ../public/assets/uniatlas-brand-mark.svg assets/uniatlas-brand-mark.svg
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
flutter create --platforms=android,ios --org com.elahimiavagh --project-name uniatlas --no-pub "$tmp/uniatlas"
for platform in android ios; do
  if [ ! -d "$platform" ]; then cp -R "$tmp/uniatlas/$platform" "$platform"; fi
done
python3 tool/launcher_icons.py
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
# Scheduled reminders use inexact alarms only, never exact alarm permission.
for permission in ("POST_NOTIFICATIONS", "RECEIVE_BOOT_COMPLETED", "ACCESS_COARSE_LOCATION", "ACCESS_FINE_LOCATION"):
    if "android.permission."+permission not in s:
        s=s.replace("<application", '<uses-permission android:name="android.permission.'+permission+'" />\n    <application',1)
if "com.dexterous.flutterlocalnotifications.ScheduledNotificationReceiver" not in s:
    s=s.replace("</application>", '''    <receiver android:exported="false" android:name="com.dexterous.flutterlocalnotifications.ScheduledNotificationReceiver" />
        <receiver android:exported="false" android:name="com.dexterous.flutterlocalnotifications.ScheduledNotificationBootReceiver">
            <intent-filter>
                <action android:name="android.intent.action.BOOT_COMPLETED" />
                <action android:name="android.intent.action.MY_PACKAGE_REPLACED" />
                <action android:name="android.intent.action.QUICKBOOT_POWERON" />
                <action android:name="com.htc.intent.action.QUICKBOOT_POWERON" />
            </intent-filter>
        </receiver>
    </application>''',1)
root = ET.fromstring(s)
android = "http://schemas.android.com/apk/res/android"
ET.register_namespace("android", android)
attr = lambda name: "{"+android+"}"+name
activity = next((a for a in root.findall("application/activity") if a.get(attr("name")) == ".MainActivity"), None)
if activity is None:
    raise ValueError("MainActivity missing")
meta = next((m for m in activity.findall("meta-data") if m.get(attr("name")) == "flutter_deeplinking_enabled"), None)
if meta is None:
    meta = ET.SubElement(activity, "meta-data", {attr("name"):"flutter_deeplinking_enabled"})
meta.set(attr("value"), "false")
# Scope exclusively to the public opt-in path; do not intercept account pages.
if not any(d.get(attr("host")) == "uniatlas.elahimiavagh.com" and d.get(attr("path")) == "/open/" for d in activity.findall("intent-filter/data")):
    filt = ET.SubElement(activity, "intent-filter", {attr("autoVerify"):"true"})
    ET.SubElement(filt, "action", {attr("name"):"android.intent.action.VIEW"})
    for category in ("DEFAULT","BROWSABLE"):
        ET.SubElement(filt, "category", {attr("name"):"android.intent.category."+category})
    ET.SubElement(filt, "data", {attr("scheme"):"https",attr("host"):"uniatlas.elahimiavagh.com",attr("path"):"/open/"})
p.write_text(ET.tostring(root, encoding="unicode"))
g=Path("android/app/build.gradle.kts")
gradle=g.read_text()
if "isCoreLibraryDesugaringEnabled" not in gradle:
    if "compileOptions {" not in gradle: raise ValueError("compile options missing")
    gradle=gradle.replace("compileOptions {","compileOptions {\n        isCoreLibraryDesugaringEnabled = true",1)
if "desugar_jdk_libs" not in gradle:
    gradle+='\n dependencies { coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.4") }\n'
g.write_text(gradle)
icon=Path("android/app/src/main/res/drawable/uniatlas_reminder.xml")
icon.parent.mkdir(parents=True,exist_ok=True)
icon.write_text('<vector xmlns:android="http://schemas.android.com/apk/res/android" android:width="24dp" android:height="24dp" android:viewportWidth="24" android:viewportHeight="24"><path android:fillColor="#FFFFFFFF" android:pathData="M7,4L17,4L17,6L20,6L20,21L4,21L4,6L7,6ZM6,10L6,19L18,19L18,10ZM8,12L11,12L11,15L8,15ZM13,12L16,12L16,15L13,15Z"/></vector>')
p = Path("ios/Runner/Info.plist")
data = plistlib.loads(p.read_bytes())
data["CFBundleDisplayName"] = "UniAtlas"
data["FlutterDeepLinkingEnabled"] = False
data["NSLocationWhenInUseUsageDescription"] = "Find nearby transit stations when you request it. Your location is processed only on your device."
p.write_bytes(plistlib.dumps(data, sort_keys=False))
PY
