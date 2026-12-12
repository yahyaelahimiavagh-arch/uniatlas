"""Generate platform launcher icons from the single original UniAtlas SVG.
Requires librsvg's rsvg-convert (Ubuntu: librsvg2-bin; macOS: brew install librsvg).
No remote artwork or runtime dependency.
"""
from pathlib import Path
import json
import shutil
import struct
import subprocess
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "flutter-app"
SVG = ROOT / "public/assets/uniatlas-brand-mark.svg"
NS = "http://www.w3.org/2000/svg"
ANDROID = APP / "android/app/src/main/res"
IOS = APP / "ios/Runner/Assets.xcassets/AppIcon.appiconset"
DENSITIES = {"mdpi": (48, 108), "hdpi": (72, 162), "xhdpi": (96, 216),
             "xxhdpi": (144, 324), "xxxhdpi": (192, 432)}

def render(path, size, fraction, opaque):
    original = ET.parse(SVG).getroot()
    # Nested SVG retains the exact original viewBox, gradients and clip path.
    inset = (1 - fraction) * 512 / 2
    original.set("x", str(inset))
    original.set("y", str(inset))
    original.set("width", str(512 * fraction))
    original.set("height", str(512 * fraction))
    ET.register_namespace("", NS)
    wrapper = ET.Element(f"{{{NS}}}svg", width="512", height="512", viewBox="0 0 512 512")
    if opaque:
        ET.SubElement(wrapper, f"{{{NS}}}rect", width="512", height="512", fill="#ffffff")
    wrapper.append(original)
    path.parent.mkdir(parents=True, exist_ok=True)
    data = subprocess.run(["rsvg-convert", "-w", str(size), "-h", str(size)],
                          input=ET.tostring(wrapper), stdout=subprocess.PIPE, check=True).stdout
    if data[:8] != b"\x89PNG\r\n\x1a\n" or struct.unpack(">II", data[16:24]) != (size,size):
        raise ValueError("Unexpected launcher raster")
    if opaque and data[25] not in (0, 2, 3):
        raise ValueError("Opaque launcher PNG must not carry alpha")
    path.write_bytes(data)

def generate():
    if not shutil.which("rsvg-convert"):
        raise SystemExit("Install librsvg2-bin (Linux) or librsvg (macOS) before bootstrap")
    for density, (legacy, adaptive) in DENSITIES.items():
        folder = ANDROID / f"mipmap-{density}"
        render(folder / "ic_launcher.png", legacy, .82, True)
        render(folder / "ic_launcher_foreground.png", adaptive, .60, False)
    adaptive = ANDROID / "mipmap-anydpi-v26"
    adaptive.mkdir(parents=True, exist_ok=True)
    xml = """<adaptive-icon xmlns:android="http://schemas.android.com/apk/res/android">
    <background android:drawable="@android:color/white"/>
    <foreground android:drawable="@mipmap/ic_launcher_foreground"/>
</adaptive-icon>
"""
    (adaptive / "ic_launcher.xml").write_text(xml)
    # The Flutter iOS template can contain either universal or legacy slots.
    catalog = json.loads((IOS / "Contents.json").read_text())
    for slot in catalog["images"]:
        name = slot.get("filename")
        if not name:
            continue
        if Path(name).name != name or not name.endswith(".png"):
            raise ValueError("Unexpected iOS icon filename")
        side = float(slot["size"].split("x")[0])
        scale = float(slot.get("scale", "1x").removesuffix("x"))
        size = int(round(side * scale))
        if not 16 <= size <= 1024:
            raise ValueError("Unexpected iOS icon size")
        render(IOS / name, size, .82, True)
    if not any(slot.get("filename") for slot in catalog["images"]):
        raise ValueError("No iOS icon slots")
    print("UniAtlas launcher icons generated for Android and iOS")

if __name__ == "__main__":
    generate()
