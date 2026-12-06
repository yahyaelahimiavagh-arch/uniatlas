#!/usr/bin/env python3
import base64, hashlib, json
from pathlib import Path
import cairosvg
root=Path(__file__).resolve().parents[1]
png=cairosvg.svg2png(url=str(root/'branding/uniatlas-header.svg'),output_width=181,output_height=63)
rel='public/assets/cover-packs/runtime-brand.json'
body=json.dumps({'version':1,'sha256':hashlib.sha256(png).hexdigest(),'png':base64.b64encode(png).decode('ascii')},separators=(',',':')).encode()
assert len(body)<100000
(root/rel).write_bytes(body)
mp=root/'deploy/manifest.json'
m=json.loads(mp.read_text())
for p in [rel,'public/bot-cover.php','public/webhook.php','public/version.json']:
    m['files'][p]=hashlib.sha256((root/p).read_bytes()).hexdigest()
mp.write_text(json.dumps(m,indent=4)+'\n')
