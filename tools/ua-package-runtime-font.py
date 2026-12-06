#!/usr/bin/env python3
"""Package the distribution-provided DejaVu font with its copyright notice."""
import base64, hashlib, json
from pathlib import Path
root=Path(__file__).resolve().parents[1]
font=Path('/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf').read_bytes()
license_text=Path('/usr/share/doc/fonts-dejavu-core/copyright').read_text()
assert 100000 < len(font) <= 800000 and font[:4] == bytes([0,1,0,0])
rel='public/assets/cover-packs/runtime-font.json'
package={'version':1,'name':'DejaVu Sans Bold','sha256':hashlib.sha256(font).hexdigest(),'license':license_text,'ttf':base64.b64encode(font).decode('ascii')}
body=json.dumps(package,ensure_ascii=True,separators=(',',':')).encode()
assert len(body)<1100000
(root/rel).write_bytes(body)
mp=root/'deploy/manifest.json'
manifest=json.loads(mp.read_text())
for p in [rel,'public/bot-cover.php','public/webhook.php','public/version.json']:
    manifest['files'][p]=hashlib.sha256((root/p).read_bytes()).hexdigest()
mp.write_text(json.dumps(manifest,indent=4)+'\n')
print('Packaged licensed runtime font and refreshed deployment hashes')
