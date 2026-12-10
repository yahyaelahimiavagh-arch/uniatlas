"""Offline initial-route transfer budget. Not a browser or Core Web Vitals measurement."""
from pathlib import Path
import re, json, gzip
ROOT=Path(__file__).resolve().parents[1]
public=ROOT/'public'
html=(public/'index.html').read_bytes()
head=html.split(b'</head>',1)[0]
assets=list(dict.fromkeys(re.findall(rb'(?:src|href)="(assets/[^"?]+[.](?:js|css))[?]v=[^"]+"',head)))
assert assets, 'no initial assets found'
sizes={'index.html':len(html)}
compressed={'index.html':len(gzip.compress(html,mtime=0))}
for raw in assets:
    path=raw.decode('ascii')
    b=(public/path).read_bytes()
    sizes[path]=len(b)
    compressed[path]=len(gzip.compress(b,mtime=0))
total=sum(sizes.values())
assert total<=900_000, f'initial raw payload budget exceeded: {total}'
assert sizes.get('assets/app.js',0)<=700_000, 'app.js growth budget exceeded'
print(json.dumps({'raw_bytes':sizes,'raw_total':total,'offline_gzip_estimate':sum(compressed.values()),'note':'Excludes third-party requests and runtime assets; gzip estimate not actual host transfer'},indent=2))
