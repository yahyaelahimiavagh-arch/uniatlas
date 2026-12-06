#!/usr/bin/env python3
"""Read-only official-source candidate discovery. Never publishes or assigns dates."""
import argparse
import json
import re
import time
import unicodedata
from datetime import datetime
from html.parser import HTMLParser
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import urljoin, urlsplit, urldefrag
from urllib.request import Request, build_opener, HTTPRedirectHandler
from urllib.robotparser import RobotFileParser
from zoneinfo import ZoneInfo

ROOT = Path(__file__).resolve().parents[1]
UA = "UniAtlasNoticeMonitor/1.0"
LIMIT = 2_000_000
MAX_ITEMS = 40

def fold(s):
    return ''.join(c for c in unicodedata.normalize('NFKD', s.casefold().replace('ı','i')) if not unicodedata.combining(c))

def allowed(url, host):
    try:
        u = urlsplit(url)
        return u.scheme == 'https' and u.hostname == host and not u.username and not u.password and u.port in (None,443)
    except ValueError:
        return False

class SameHostRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        if not allowed(newurl, urlsplit(req.full_url).hostname):
            raise ValueError('cross-host redirect')
        return super().redirect_request(req, fp, code, msg, headers, newurl)

def fetch(url):
    opener = build_opener(SameHostRedirect())
    with opener.open(Request(url, headers={'User-Agent':UA, 'Accept':'text/html,text/plain'}), timeout=12) as r:
        raw = r.read(LIMIT+1)
        if len(raw)>LIMIT:
            raise ValueError('response too large')
        return raw.decode(r.headers.get_content_charset() or 'utf-8', errors='replace')

def can_fetch(url):
    origin = 'https://' + urlsplit(url).netloc
    robots = RobotFileParser()
    try:
        robots.parse(fetch(origin+'/robots.txt').splitlines())
    except HTTPError as e:
        if e.code == 404:
            return True
        return False
    return robots.can_fetch(UA, url)

class Links(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.href = None
        self.parts = []
        self.links = []
    def handle_starttag(self, tag, attrs):
        if tag == 'a':
            self.href = dict(attrs).get('href')
            self.parts = []
    def handle_data(self, data):
        if self.href is not None:
            self.parts.append(data)
    def handle_endtag(self, tag):
        if tag == 'a' and self.href is not None:
            title = ' '.join(' '.join(self.parts).split())
            self.links.append((self.href,title))
            self.href = None

def candidates(source, html, existing):
    parser = Links()
    parser.feed(html)
    host = urlsplit(source['url']).hostname
    seen = set()
    out = []
    for href,title in parser.links:
        url = urldefrag(urljoin(source['url'],href))[0]
        if not allowed(url,host) or len(url)>2000 or urlsplit(url).path.rstrip('/')==urlsplit(source['url']).path.rstrip('/'):
            continue
        key = url.rstrip('/').lower()
        if key in seen or key in existing or len(title)<22 or len(title)>500:
            continue
        if not any(fold(t) in fold(title) for t in source['terms']):
            continue
        if re.search(r'\.(pdf|docx?|zip|xlsx?|png|jpe?g)$',urlsplit(url).path,re.I):
            continue
        seen.add(key)
        out.append({'source':source['name'],'url':url,'title_tr_unreviewed':title,'status':'needs_review'})
        if len(out)>=MAX_ITEMS:
            break
    return out

def main():
    p=argparse.ArgumentParser()
    p.add_argument('--output',type=Path,required=True)
    args=p.parse_args()
    sources=json.loads((ROOT/'data/notice-sources.json').read_text(encoding='utf-8'))
    approved=json.loads((ROOT/'data/official-notices.json').read_text(encoding='utf-8'))
    existing={urldefrag(x['url'])[0].rstrip('/').lower() for x in approved['items']}
    result={'scanned_at':datetime.now(ZoneInfo('Europe/Istanbul')).isoformat(),'sources':[],'candidates':[]}
    for source in sources:
        row={'id':source['id'],'url':source['url']}
        try:
            if not can_fetch(source['url']):
                row['status']='robots_not_permitted'
            else:
                time.sleep(1)
                items=candidates(source,fetch(source['url']),existing)
                result['candidates'].extend(items)
                row.update(status='scanned',candidate_count=len(items))
        except Exception as e:
            row.update(status='unavailable',error_type=type(e).__name__)
        result['sources'].append(row)
    args.output.write_text(json.dumps(result,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    print('Candidate scan complete:',len(result['candidates']),'unreviewed links; no publishing.')
    if not any(x['status']=='scanned' for x in result['sources']):
        raise SystemExit('No source could be scanned')

if __name__=='__main__':
    main()
