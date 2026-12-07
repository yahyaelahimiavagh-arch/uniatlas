"""Local SEO acceptance, independent of JavaScript and live Google indexing."""
import os, socket, subprocess, time, urllib.request, urllib.error, xml.etree.ElementTree as ET
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit, parse_qs
ROOT=Path(__file__).resolve().parents[1]
HOST='https://uniatlas.elahimiavagh.com/'
LOCALES=('tr','en','fa','ar','ru')
with socket.socket() as sock:
    sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
base=f'http://127.0.0.1:{port}'
p=subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',str(ROOT/'public')],cwd=ROOT,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
def get(path,method='GET'):
    try:
        with urllib.request.urlopen(urllib.request.Request(base+path,method=method),timeout=10) as x:return x.status,x.headers,x.read()
    except urllib.error.HTTPError as x:return x.code,x.headers,x.read()
def local(url):
    u=urlsplit(url);assert u.scheme=='https' and u.netloc=='uniatlas.elahimiavagh.com',url
    return u.path+('?' + u.query if u.query else '')
class Page(HTMLParser):
    def __init__(self,b):
        super().__init__();self.links=[];self.meta=[];self.lang=None;self.dir=None;self.h1=0;self.href=[];self.feed(b.decode('utf-8'))
    def handle_starttag(self,t,a):
        a=dict(a)
        if t=='html':self.lang=a.get('lang');self.dir=a.get('dir')
        if t=='link':self.links.append(a)
        if t=='meta':self.meta.append(a)
        if t=='a':self.href.append(a.get('href'))
        if t=='h1':self.h1+=1
def check(u,listed):
    status,h,b=get(local(u));assert status==200,(u,status)
    assert 'text/html' in h.get('Content-Type','') and 'noindex' not in h.get('X-Robots-Tag','')
    page=Page(b);lang=parse_qs(urlsplit(u).query)['lang'][0]
    assert page.lang==lang and page.dir==('rtl' if lang in ('fa','ar') else 'ltr') and page.h1==1,u
    assert [a['href'] for a in page.links if a.get('rel')=='canonical']==[u],u
    alt={a['hreflang']:a['href'] for a in page.links if a.get('rel')=='alternate'}
    assert alt[lang]==u and set(alt).issubset(set(LOCALES)|{'x-default'}),u
    for v,target in alt.items():
        assert target in listed,(u,v,target)
        if v!='x-default':assert parse_qs(urlsplit(target).query)['lang']==[v]
    assert any(a.get('name')=='description' and a.get('content') for a in page.meta)
    assert 'https://t.me/IstanbulStudents' in page.href
    assert 'https://t.me/UniAtlasBot?start='+lang in page.href
    assert not any(a.get('name')=='robots' and 'noindex' in a.get('content','') for a in page.meta)
    return alt
try:
    for _ in range(40):
        try:get('/version.json');break
        except OSError:time.sleep(.1)
    else:raise RuntimeError('PHP did not start')
    status,h,b=get('/robots.txt');assert status==200 and ('Sitemap: '+HOST+'sitemap.xml').encode() in b
    ns={'s':'http://www.sitemaps.org/schemas/sitemap/0.9'}
    status,h,b=get('/sitemap.xml');assert status==200
    root=ET.fromstring(b);assert root.findtext('s:sitemap/s:loc',namespaces=ns)==HOST+'sitemap.php'
    status,h,b=get('/sitemap.php');assert status==200 and 'xml' in h.get('Content-Type','')
    urls=[x.text for x in ET.fromstring(b).findall('s:url/s:loc',ns)]
    listed=set(urls);assert len(urls)==len(listed) and HOST in listed
    assert all(u==HOST or u.startswith(HOST+'seo.php?lang=') for u in listed)
    for l in LOCALES:
        home=HOST+'seo.php?lang='+l
        for u in [home]+[home+'&page='+page for page in ('guides','telegram','universities')]:
            assert u in listed
            assert set(check(u,listed))==set(LOCALES)|{'x-default'}
        for page in ('guide','topic','university'):
            samples=sorted(u for u in listed if u.startswith(home+'&page='+page+'&id='))
            if samples:
                alt=check(samples[0],listed)
                for v,u in alt.items():
                    if v!='x-default':assert check(u,listed)[l]==samples[0]
    for path in ('/seo.php?lang=xx','/seo.php?lang[]=ru','/seo.php?lang=ru&page=guide&id=not-found','/seo.php?lang=ru&page=home&id=wrong','/seo-content.php'):
        status,h,_=get(path);assert status==404 and 'noindex' in h.get('X-Robots-Tag',''),path
    assert get('/seo.php','POST')[0]==405
    assert get('/sitemap.php','POST')[0]==405
    print('SEO HTTP acceptance:',len(urls),'canonical URLs; five locales, reciprocal alternates, sitemap, invalid paths')
finally:
    p.terminate()
    try:p.wait(timeout=5)
    except subprocess.TimeoutExpired:p.kill();p.wait()
