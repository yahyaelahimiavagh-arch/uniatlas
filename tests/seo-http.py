"""Local SEO acceptance, independent of JavaScript and live Google indexing."""
import os, json, re, socket, subprocess, time, urllib.request, urllib.error, xml.etree.ElementTree as ET
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit, parse_qs, urljoin
from collections import defaultdict, deque
ROOT=Path(__file__).resolve().parents[1]
HOST='https://uniatlas.elahimiavagh.com/'
LOCALES=('tr','en','fa','ar','ru')
with socket.socket() as sock:
    sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
base=f'http://127.0.0.1:{port}'
p=subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',str(ROOT/'public')],cwd=ROOT,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
def get(path,method='GET',headers=None):
    try:
        with urllib.request.urlopen(urllib.request.Request(base+path,method=method,headers=headers or {}),timeout=10) as x:return x.status,x.headers,x.read()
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
checked_pages={}
page_titles={}
page_desc={}
page_links={}

def check(u,listed):
    if u in checked_pages:return checked_pages[u]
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
    q=parse_qs(urlsplit(u).query)
    all_schemas=[json.loads(x) for x in re.findall(rb'<script type="application/ld[+]json">(.*?)</script>',b,re.S)]
    nodes=next(x['@graph'] for x in all_schemas if '@graph' in x)
    web=next(x for x in nodes if x.get('@id')==u+'#webpage')
    assert web['url']==u and web['inLanguage']==lang and web['isPartOf']['@id']==HOST+'#website'
    assert web['publisher']['@id']==HOST+'#organization'
    assert HOST+'seo.php?lang='+lang+'&page=about' in page.href
    if q.get('page',['home'])[0]!='home':
        schemas=[json.loads(x) for x in re.findall(rb'<script type="application/ld\+json">(.*?)</script>',b,re.S)]
        crumbs=next(x for x in schemas if x.get('@type')=='BreadcrumbList')['itemListElement']
        assert crumbs[-1]['item']==u and len(crumbs)>=2
        for i,c in enumerate(crumbs):
            assert c['position']==i+1 and c['item'] in listed
            if i<len(crumbs)-1:assert c['item'] in page.href
        assert b'class="breadcrumbs"' in b
    for href in page.href:
        if href and href.startswith(HOST+'seo.php?'):assert href in listed,(u,href)
    assert any(a.get('name')=='twitter:card' and a.get('content')=='summary' for a in page.meta)
    assert alt==groups[u],u
    if q.get('page',['home'])[0]=='guide':
        assert len(re.findall(rb'<time datetime="[0-9]{4}-[0-9]{2}-[0-9]{2}">',b))>=2
        article=next(x for x in schemas if x.get('@type')=='Article')
        assert article.get('citation') and 'datePublished' not in article and 'dateModified' not in article
        assert article['@id']==u+'#article' and web['mainEntity']['@id']==article['@id'] and article['mainEntityOfPage']['@id']==web['@id']
    title=re.search(rb'<title>(.*?)</title>',b,re.S)
    assert title and title.group(1).strip(),u
    page_titles[u]=title.group(1).decode('utf-8')
    page_desc[u]=next(a['content'] for a in page.meta if a.get('name')=='description')
    page_links[u]=set(urljoin(u,v) for v in page.href if v)
    if q.get('page',['home'])[0]=='guide':
        assert set(article['citation'])<=page_links[u],u
    checked_pages[u]=alt
    return alt
try:
    for _ in range(40):
        try:get('/version.json');break
        except OSError:time.sleep(.1)
    else:raise RuntimeError('PHP did not start')
    status,h,b=get('/robots.txt');assert status==200 and ('Sitemap: '+HOST+'sitemap.php').encode() in b
    ns={'s':'http://www.sitemaps.org/schemas/sitemap/0.9'}
    status,h,b=get('/sitemap.php');assert status==200 and 'xml' in h.get('Content-Type','')
    urls=[x.text for x in ET.fromstring(b).findall('s:url/s:loc',ns)]
    listed=set(urls);assert len(urls)==len(listed) and HOST in listed
    ns['xhtml']='http://www.w3.org/1999/xhtml'
    groups={}
    for entry in ET.fromstring(b).findall('s:url',ns):
        u=entry.find('s:loc',ns).text
        alt={x.attrib['hreflang']:x.attrib['href'] for x in entry.findall('xhtml:link',ns)}
        assert entry.find('s:lastmod',ns) is None, 'no unverified modification dates'
        groups[u]=alt
        if u==HOST:assert not alt;continue
        lang=parse_qs(urlsplit(u).query)['lang'][0]
        assert alt[lang]==u and set(alt.values())<=listed
        if 'tr' in alt:assert alt['x-default']==alt['tr']
    for u,alt in groups.items():
        for target in alt.values():assert groups[target]==alt,(u,target)
    status,h,sitemap=get('/sitemap.php');assert status==200
    sitemap_tag=h.get('ETag');assert sitemap_tag and 'must-revalidate' in h.get('Cache-Control','')
    status,h,unchanged=get('/sitemap.php',headers={'If-None-Match':sitemap_tag})
    assert status==304 and unchanged==b'' and h.get('ETag')==sitemap_tag
    status,h,unchanged=get('/sitemap.php',headers={'If-None-Match':sitemap_tag[2:]})
    assert status==304 and unchanged==b''
    status,h,changed=get('/sitemap.php',headers={'If-None-Match':'"old"'})
    assert status==200 and changed==sitemap
    status,h,empty=get('/sitemap.php','HEAD')
    assert status==200 and empty==b'' and h.get('ETag')==sitemap_tag
    print('Sitemap transfer bytes:',len(sitemap),'conditional:',len(unchanged))
    status,h,icon=get('/favicon.php')
    assert status==200 and h.get('Content-Type')=='image/png' and icon[:8]==bytes.fromhex('89504e470d0a1a0a')
    assert int.from_bytes(icon[16:20],'big')==96 and int.from_bytes(icon[20:24],'big')==96
    import struct,zlib
    offset=8;ended=False
    while offset<len(icon):
        assert offset+12<=len(icon)
        size=struct.unpack('>I',icon[offset:offset+4])[0]
        data=icon[offset+4:offset+8+size]
        assert offset+12+size<=len(icon)
        assert zlib.crc32(data)==struct.unpack('>I',icon[offset+8+size:offset+12+size])[0], 'PNG CRC'
        offset+=12+size
        if data[:4]==b'IEND':ended=True;break
    assert ended and offset==len(icon)
    assert get('/favicon.php','HEAD')[2]==b''
    root=Page(get('/')[2])
    assert any(x.get('rel')=='icon' and x.get('href')=='/favicon.php' for x in root.links)
    assert all(u==HOST or u.startswith(HOST+'seo.php?lang=') for u in listed)
    for l in LOCALES:
        home=HOST+'seo.php?lang='+l
        for u in [home]+[home+'&page='+page for page in ('guides','telegram','universities','about')]:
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
    path='/seo.php?lang=fa'
    status,h,body=get(path);assert status==200 and body
    tag=h.get('ETag');assert tag and 'must-revalidate' in h.get('Cache-Control','')
    status,h,b=get(path,headers={'If-None-Match':tag});assert status==304 and not b
    status,h,b=get(path,headers={'If-None-Match':'"old"'});assert status==200 and b==body
    status,h,b=get('/seo.php?lang=en',headers={'If-None-Match':tag});assert status==200 and h.get('ETag')!=tag
    status,h,b=get(path,'HEAD');assert status==200 and not b and h.get('ETag')==tag
    status,h,b=get('/seo.php?lang=fa&page=guide&id=not-found',headers={'If-None-Match':tag});assert status==404 and 'no-store' in h.get('Cache-Control','')
    status,h,b=get('/seo.php?lang=en&page=university&id=bogazici');assert status==200 and b'City' in b and b'Public university' in b
    assert b'Academic calendar, Student affairs' in b
    for l in LOCALES:
        directory=HOST+'seo.php?lang='+l+'&page=universities'
        profiles=sorted(u for u in listed if u.startswith(HOST+'seo.php?lang='+l+'&page=university&id='))
        titles=set()
        for u in profiles:
            status,h,html=get(local(u));assert status==200,u
            title=re.search(rb'<title>(.*?)</title>',html,re.S).group(1)
            assert title not in titles,(u,title);titles.add(title)
            page=Page(html)
            assert directory in page.href,u
            for href in page.href:
                if href and href.startswith(HOST+'seo.php?'):assert href in listed,(u,href)
            guide=HOST+'seo.php?lang='+l+'&page=guide&id=student-certificate-edevlet'
            if guide in listed:assert guide in page.href,u
    tools={'final-grade':'grade-calculator.html','gpa':'gpa-calculator.html','budget':'toolkit/budget','forms':'forms','metro':'metro','checklist':'toolkit/check','deadlines':'toolkit/dates'}
    for l in LOCALES:
        hub=HOST+'seo.php?lang='+l+'&page=tools'
        assert hub in listed
        assert set(check(hub,listed))==set(LOCALES)|{'x-default'}
        for key,target in tools.items():
            u=HOST+'seo.php?lang='+l+'&page=tool&id='+key
            assert u in listed
            assert set(check(u,listed))==set(LOCALES)|{'x-default'}
            status,h,html=get(local(u));assert status==200
            page=Page(html)
            expected=HOST+target+'?lang='+l if target.endswith('.html') else HOST+'?lang='+l+'&ua_route='+target.replace('/','%2F')
            assert expected in page.href,(u,expected)
            if target.endswith('.html'):
                status,h,raw=get('/'+target+'?lang='+l)
                assert status==200 and any(x.get('name')=='robots' and 'noindex' in x.get('content','') for x in Page(raw).meta)
        assert get('/seo.php?lang='+l+'&page=tool&id=invalid')[0]==404
    form_ids=["rent","handover","deposit","repair","general","makeup","freeze","grade","exemption","registration","internship","internship-exempt","refund"]
    for l in LOCALES:
        hub=HOST+'seo.php?lang='+l+'&page=tool&id=forms'
        hub_page=Page(get(local(hub))[2])
        titles=set()
        for key in form_ids:
            u=HOST+'seo.php?lang='+l+'&page=form&id='+key
            assert u in listed and u in hub_page.href,u
            assert set(check(u,listed))==set(LOCALES)|{'x-default'}
            status,h,html=get(local(u));assert status==200
            title=re.search(rb'<title>(.*?)</title>',html,re.S).group(1)
            assert title not in titles;titles.add(title)
            assert HOST+'?lang='+l+'&ua_route=forms%2F'+key in Page(html).href,u
            assert hub in Page(html).href,u
        assert get('/seo.php?lang='+l+'&page=form&id=unknown')[0]==404
    transit_ids=["m1a","m1b","m2","m3","m4","m5","m6","m7","m8","m9","m11","t1","t2","t3","t4","t5","t6","f1","f2","f4","tf1","tf2","b1","mb"]
    transit_data=json.loads((ROOT/'public/assets/metro-data.json').read_text(encoding='utf-8'))
    transit_rows={x['id'].lower():x for x in transit_data['lines']}
    for l in LOCALES:
        hub=HOST+'seo.php?lang='+l+'&page=tool&id=metro'
        hub_page=Page(get(local(hub))[2])
        titles=set()
        for key in transit_ids:
            u=HOST+'seo.php?lang='+l+'&page=line&id='+key
            assert u in listed and u in hub_page.href,u
            assert set(check(u,listed))==set(LOCALES)|{'x-default'}
            status,h,html=get(local(u));assert status==200
            title=re.search(rb'<title>(.*?)</title>',html,re.S).group(1)
            assert title not in titles;titles.add(title)
            page=Page(html)
            assert HOST+'?lang='+l+'&ua_route=metro' in page.href and hub in page.href,u
            assert transit_rows[key]['source'] in page.href,u
            for station in transit_rows[key]['stations']+transit_rows[key]['branch']:
                import html as html_lib
                assert ('<li>'+html_lib.escape(station).replace('&#x27;','&#039;')+'</li>').encode() in html,u
        for key in ('f3','b2','unknown'):
            assert HOST+'seo.php?lang='+l+'&page=line&id='+key not in listed
            assert get('/seo.php?lang='+l+'&page=line&id='+key)[0]==404
    for l in LOCALES:
        u=HOST+'seo.php?lang='+l+'&page=about'
        status,h,html=get(local(u));assert status==200
        page=Page(html);assert 'https://elahimiavagh.com/' in page.href and 'https://t.me/YahyaElahi' in page.href
        assert 'https://elahimiavagh.com/projects/uniatlas/' in page.href and 'https://github.com/yahyaelahimiavagh-arch/uniatlas' in page.href
        assert 'seo.php?lang='+l+'&page=about' in root.href
        graph=next(x['@graph'] for x in [json.loads(x) for x in re.findall(rb'<script type="application/ld[+]json">(.*?)</script>',html,re.S)] if '@graph' in x)
        node=next(x for x in graph if x.get('@type')=='AboutPage')
        assert node['mainEntity']['@id']==HOST+'#organization'
        assert get('/seo.php?lang='+l+'&page=about&id=invalid')[0]==404
    for l in LOCALES:
        u=HOST+'seo.php?lang='+l+'&page=topic&id=residence'
        if u in listed:
            status,h,raw=get(local(u));assert status==200
            page=Page(raw)
            assert 'https://international.uskudar.edu.tr/en/residence-permit' in page.href
            assert 'https://iro.sabanciuniv.edu/en/degree-students-guide/residence-permit' in page.href
    # Brand asset is the original inline mark, not a resampled favicon.
    import xml.etree.ElementTree as XML
    status,h,svg=get('/assets/uniatlas-brand-mark.svg')
    assert status==200 and 'image/svg+xml' in h.get('Content-Type','')
    mark=XML.fromstring(svg)
    assert mark.attrib['width']=='512' and mark.attrib['height']=='512'
    original=re.search(rb'<svg class="ua-app-symbol"[^>]*>.*?</svg>',get('/')[2],re.S).group(0)
    orig=XML.fromstring(original)
    assert orig.attrib['viewBox']==mark.attrib['viewBox']
    assert [XML.tostring(x) for x in orig]==[XML.tostring(x) for x in mark]
    img_ns={'s':'http://www.sitemaps.org/schemas/sitemap/0.9','image':'http://www.google.com/schemas/sitemap-image/1.1'}
    img_entries={}
    for entry in XML.fromstring(get('/sitemap.php')[2]).findall('s:url',img_ns):
        images=entry.findall('image:image/image:loc',img_ns)
        if images:img_entries[entry.find('s:loc',img_ns).text]=[x.text for x in images]
    logo=HOST+'assets/uniatlas-brand-mark.svg'
    assert img_entries=={HOST+'seo.php?lang='+l+'&page=about':[logo] for l in LOCALES}
    for l in LOCALES:
        _,_,raw=get('/seo.php?lang='+l+'&page=about')
        assert ('src="'+logo+'"').encode() in raw
        assert re.search(rb'<img[^>]+alt="[^"]+"',raw)
        schemas=[json.loads(x) for x in re.findall(rb'<script type="application/ld[+]json">(.*?)</script>',raw,re.S)]
        org=next(n for x in schemas for n in x.get('@graph',[]) if n.get('@type')=='Organization')
        assert org['logo']['url']==logo and org['logo']['width']==512 and org['logo']['height']==512
    # Full canonical crawl: no sampling gaps. Cached check results avoid repeat requests.
    for u in sorted(listed-{HOST}):check(u,listed)
    assert len(checked_pages)==len(listed)-1
    page_links[HOST]=set(urljoin(HOST,v) for v in root.href if v)
    reached={HOST}
    todo=deque([HOST])
    while todo:
        for v in page_links.get(todo.popleft(),set()) & listed:
            if v not in reached:reached.add(v);todo.append(v)
    assert reached==listed,('orphan canonical pages',sorted(listed-reached)[:20])
    by_title=defaultdict(list);by_desc=defaultdict(list)
    for u in sorted(page_titles):
        l=parse_qs(urlsplit(u).query)['lang'][0]
        by_title[(l,page_titles[u])].append(u)
        by_desc[(l,page_desc[u])].append(u)
    title_dupes=[v for v in by_title.values() if len(v)>1]
    desc_dupes=[v for v in by_desc.values() if len(v)>1]
    print('Full SEO crawl:',len(checked_pages),'localized pages; reachable:',len(reached),'of',len(listed))
    print('Same-language duplicate title groups:',len(title_dupes),'description groups:',len(desc_dupes))
    for v in title_dupes[:10]:print('Title review:',', '.join(v))
    for v in desc_dupes[:10]:print('Description review:',', '.join(v))
    # Project editorial release gate: exact same-language duplicates must be reviewed and resolved.
    assert not title_dupes,('duplicate titles',title_dupes)
    assert not desc_dupes,('duplicate descriptions',desc_dupes)
    for u in listed:
        assert urlsplit(u).netloc=='uniatlas.elahimiavagh.com'
        assert urlsplit(u).path in ('/','/seo.php')
        assert not (set(parse_qs(urlsplit(u).query)) - {'lang','page','id'})
    for path in ('/seo.php?lang=tr&page[]=guide','/seo.php?lang=tr&page=guide&id[]=x','/seo.php?lang=tr&page=guide&id=%3Cscript%3E','/seo.php?lang=tr&page=guide&id=..%2Fprivate','/seo.php?lang=tr&page=unknown'):
        st,h,raw=get(path)
        assert st==404 and 'noindex' in h.get('X-Robots-Tag','') and 'no-store' in h.get('Cache-Control',''),path
        assert b'<script>' not in raw,path
    st,h,raw=get('/seo.php?lang=en&page=about',headers={'Host':'untrusted.invalid'})
    assert st==200 and b'untrusted.invalid' not in raw
    assert [a['href'] for a in Page(raw).links if a.get('rel')=='canonical']==[HOST+'seo.php?lang=en&page=about']
    st,h,raw=get('/seo.php?lang=en&page=about&utm_source=fixture')
    assert st==200 and [a['href'] for a in Page(raw).links if a.get('rel')=='canonical']==[HOST+'seo.php?lang=en&page=about']
    for path in ('/student-account.html','/grade-calculator.html','/gpa-calculator.html'):
        st,h,raw=get(path)
        assert st==200 and any(a.get('name')=='robots' and 'noindex' in a.get('content','') for a in Page(raw).meta),path
    assert len(body)<200000
    print('SEO HTML bytes (fa home):',len(body))
    assert get('/seo.php','POST')[0]==405
    assert get('/sitemap.php','POST')[0]==405
    print('SEO HTTP acceptance:',len(urls),'canonical URLs; five locales, reciprocal alternates, sitemap, invalid paths')
finally:
    p.terminate()
    try:p.wait(timeout=5)
    except subprocess.TimeoutExpired:p.kill();p.wait()
