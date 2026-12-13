"""Bundle the exact web editorial stock photos at build time, not on device.

Existing Pexels photo identifiers only. Never use arbitrary URLs from users.
Preserve source provenance; use the images as part of the app, not as a stock
collection. Verify applicable image rights before distribution.
"""
from pathlib import Path
from concurrent.futures import ThreadPoolExecutor
import io
import re
import time
import urllib.request
from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / "flutter-app/assets/editorial-photos"
MAX_BYTES = 4 * 1024 * 1024
FALLBACK_PHOTO = 13121804

def sources():
    css = (ROOT / "public/assets/visuals.css").read_text()
    pairs = re.findall(r'\.topic\[data-topic="([a-z-]+)"\]\{--topic-photo:url\("https://images\.pexels\.com/photos/(\d+)/pexels-photo-\2\.jpeg\?auto=compress&cs=tinysrgb&w=480"\)\}', css)
    if len(pairs) != 13 or len(dict(pairs)) != 13:
        raise ValueError("Web topic photo mapping changed; review before build")
    dart = (ROOT / "flutter-app/lib/topic_cards.dart").read_text()
    native = dict(re.findall(r"'([a-z-]+)':(\d+)", dart.split("const topicPhotoIds",1)[1].split(";",1)[0]))
    if dict(pairs) != native:
        raise ValueError("Native and web photo mappings differ")
    return sorted({int(photo) for _,photo in pairs} | {FALLBACK_PHOTO})

def valid(path):
    try:
        if path.stat().st_size > 400000:
            return False
        with Image.open(path) as image:
            if image.format != "JPEG" or image.width > 800 or image.height > 800 or min(image.size) < 120:
                return False
            image.load()
        return True
    except (OSError, ValueError):
        return False

def download(photo):
    target = OUT / f"{photo}.jpg"
    if valid(target):
        return
    url = f"https://images.pexels.com/photos/{photo}/pexels-photo-{photo}.jpeg?auto=compress&cs=tinysrgb&w=800"
    for attempt in range(3):
        try:
            request = urllib.request.Request(url, headers={"User-Agent":"UniAtlas-build/1.0"})
            with urllib.request.urlopen(request, timeout=20) as response:
                if response.geturl().split("/")[2] != "images.pexels.com":
                    raise ValueError("Unexpected image redirect")
                raw = response.read(MAX_BYTES + 1)
            if len(raw) > MAX_BYTES:
                raise ValueError("Photo response too large")
            with Image.open(io.BytesIO(raw)) as source:
                if source.format != "JPEG" or source.width * source.height > 16000000:
                    raise ValueError("Unexpected photo format or dimensions")
                image = ImageOps.exif_transpose(source).convert("RGB")
                image.thumbnail((800,800), Image.Resampling.LANCZOS)
                image.save(target, "JPEG", quality=82, optimize=True)
            if not valid(target):
                raise ValueError("Invalid generated photo")
            return
        except (OSError, ValueError) as error:
            target.unlink(missing_ok=True)
            if attempt == 2:
                raise RuntimeError(f"Unable to bundle photo {photo}: {error}") from error
            time.sleep(1 + attempt)

def main():
    OUT.mkdir(parents=True, exist_ok=True)
    photos = sources()
    with ThreadPoolExecutor(max_workers=4) as pool:
        list(pool.map(download, photos))
    for path in OUT.glob("*.jpg"):
        if path.stem not in {str(photo) for photo in photos}:
            path.unlink()
    print(f"Bundled {len(photos)} local editorial photos: {sum((OUT / f'{photo}.jpg').stat().st_size for photo in photos)} bytes")

if __name__ == "__main__":
    main()
