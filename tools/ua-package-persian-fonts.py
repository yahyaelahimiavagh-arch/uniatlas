#!/usr/bin/env python3
import base64,hashlib,json,sys
from pathlib import Path
from fontTools.ttLib import TTFont
root=Path(__file__).resolve().parents[1]
php=(root/'public/bot-cover.php').read_text()
forms={ord(c) for c in php if 0xFB50<=ord(c)<=0xFDFF or 0xFE70<=ord(c)<=0xFEFC}
forms.update(map(ord,'پچژگکی۱۲۳۴۵۶۷۸۹۰MHRS e-Devlet'))
assert len(forms)>100
mp=root/'deploy/manifest.json'
m=json.loads(mp.read_text())
for slug,name,filename,licensefile in [
    ('vazirmatn','Vazirmatn Bold',sys.argv[1],sys.argv[2]),
    ('amiri','Amiri Bold',sys.argv[3],sys.argv[4])]:
    path=Path(filename); font=path.read_bytes(); license_text=Path(licensefile).read_text()
    cmap=TTFont(path).getBestCmap()
    missing=forms-set(cmap)
    if missing:raise RuntimeError(f'{name}: missing contextual glyphs: {sorted(missing)}')
    assert 50000<len(font)<=800000 and font[:4]==bytes([0,1,0,0])
    rel=f'public/assets/cover-packs/runtime-font-{slug}.json'
    body=json.dumps({'version':1,'name':name,'sha256':hashlib.sha256(font).hexdigest(),'license':license_text,'ttf':base64.b64encode(font).decode('ascii')},ensure_ascii=True,separators=(',',':')).encode()
    assert len(body)<1100000
    (root/rel).write_bytes(body);m['files'][rel]=hashlib.sha256(body).hexdigest()
    print(name,'verified:',len(forms),'required Unicode glyphs')
for p in ['public/bot-cover.php','public/webhook.php','public/version.json']:
    m['files'][p]=hashlib.sha256((root/p).read_bytes()).hexdigest()
mp.write_text(json.dumps(m,indent=4)+'\n')
