"""Local PHP HTTP acceptance; no real credentials, Telegram calls or host mutations."""
import json, os, socket, subprocess, time, urllib.request, urllib.error, tempfile, secrets
from pathlib import Path
from zoneinfo import ZoneInfo
from datetime import datetime
ROOT=Path(__file__).resolve().parents[1]
with socket.socket() as sock:
    sock.bind(('127.0.0.1',0))
    port=sock.getsockname()[1]
base=f'http://127.0.0.1:{port}'
env=dict(os.environ)
for k in ('TELEGRAM_BOT_TOKEN','TELEGRAM_WEBHOOK_SECRET','MINI_APP_URL'):
    env.pop(k,None)
p=subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',str(ROOT/'public')],cwd=ROOT,env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
def req(path,method='GET',body=None):
    r=urllib.request.Request(base+path,data=body,method=method)
    try:
        with urllib.request.urlopen(r,timeout=5) as x:return x.status,x.headers,x.read()
    except urllib.error.HTTPError as x:return x.code,x.headers,x.read()
def obj(path):
    code,h,b=req(path)
    assert code==200,(path,code)
    assert 'application/json' in h.get('Content-Type',''),path
    return json.loads(b)
try:
    for _ in range(40):
        try:
            req('/version.json')
            break
        except OSError:time.sleep(.1)
    else:raise RuntimeError('PHP server did not start')
    assert obj('/version.json')['version']==json.loads((ROOT/'public/version.json').read_text())['version']
    assert req('/')[0]==200
    assert req('/ru/')[0]==200
    code,_,body=req('/?lang=ru')
    assert code==200 and b'id="ua-bot-language-link"' in body
    assert b'lang=ru' in body
    assert req('/telegram/')[0]==200
    for lang in ('tr','en','fa','ar','ru'):
        cat=obj('/api/v1/catalog.php?lang='+lang)
        assert cat['language']==lang and len(cat['items'])==13
        articles=obj('/api/v1/articles.php?lang='+lang)
        assert articles['language']==lang
        # Verify date-dependent publication without forcing expired material to appear.
        today=datetime.now(ZoneInfo('Europe/Istanbul')).date().isoformat()
        if '2026-12-07'<=today<='2027-01-05':
            assert len(articles['items'])==50 and articles['has_more'],(lang,len(articles['items']))
            second=obj('/api/v1/articles.php?lang='+lang+'&page=2')
            assert len(second['items'])==10 and not second['has_more'],(lang,len(second['items']))
            assert len({x['slug'] for x in articles['items']+second['items']})==60
            articles['items']+=second['items']
        for row in articles['items']:
            assert row['title'] and row['summary'] and 'body' not in row
        if articles['items']:
            detail=obj('/api/v1/articles.php?lang='+lang+'&slug='+articles['items'][0]['slug'])
            assert len(detail['items'])==1 and detail['items'][0]['body']
    for path in ('/api/v1/articles.php?page=0','/api/v1/articles.php?audience=invalid','/api/v1/articles.php?slug=%2Fetc'):
        assert req(path)[0]==400,path
    assert req('/api/v1/articles.php?slug=missing-article-test')[0]==404
    for path in ('/api/v1/articles.php','/api/v1/catalog.php'):
        assert req(path,'POST',b'{}')[0]==405,path
    assert req('/prepare-share.php')[0]==405
    assert req('/prepare-share.php','POST',b'{}')[0]==400
    assert req('/story-cover.php')[0]==400
    assert req('/privacy.html')[0]==200
    assert req('/webhook.php')[0]==405
    assert req('/webhook.php','POST',b'{}')[0] in (403,503)
    assert req('/admin.php')[0]==403 # HTTP only; real host HTTPS auth checked separately
    # PHP's development server may return index.html for missing paths.
    # A 200 is acceptable only when the response is exactly the public shell,
    # never a private file, and the requested path is absent from the docroot.
    home_code,_,home_body=req('/')
    assert home_code==200 and b'UniAtlas' in home_body
    def isolated(path):
        assert not (ROOT/'public'/path.lstrip('/')).exists(),('Unexpected public file',path)
        code,h,body=req(path)
        assert code in (403,404) or (code==200 and body==home_body and 'text/html' in h.get('Content-Type','')), (path,code)
        return body
    for path in ('/db-config.php','/telegram-config.php','/data/catalog.json','/src/catalog.php','/deploy/manifest.json','/.git/config'):
        isolated(path)
    # Positive control: a real file outside the public root must not be served.
    token=secrets.token_hex(24).encode()
    with tempfile.NamedTemporaryFile(dir=ROOT,prefix='ua-private-canary-',suffix='.txt') as probe:
        probe.write(token);probe.flush()
        body=isolated('/'+Path(probe.name).name)
        assert token not in body,'Private canary was exposed'
    print('Local HTTP acceptance passed: five languages, public API, method guards, private path isolation')
finally:
    p.terminate()
    try:p.wait(timeout=5)
    except subprocess.TimeoutExpired:p.kill();p.wait()


# Private fixture tests PHP's actual files-session reopen/consume behavior.
# It is not a deployed route and never invokes Google or touches an account DB.
from http.cookies import SimpleCookie
from concurrent.futures import ThreadPoolExecutor
with tempfile.TemporaryDirectory(prefix='ua-adaptive-http-') as tmp:
    private=Path(tmp)/'uniatlas_private'
    (private/'student-auth-runtime').mkdir(parents=True,mode=0o700)
    (private/'fixture-only').touch()
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0))
        port=sock.getsockname()[1]
    base=f'http://127.0.0.1:{port}'
    fixture_env=dict(env,UA_ADAPTIVE_HTTP_FIXTURE='1',UA_ADAPTIVE_HTTP_ROOT=str(private))
    process=subprocess.Popen(['php','-S',f'127.0.0.1:{port}',str(ROOT/'tests/student-adaptive-session-http.php')],cwd=ROOT,env=fixture_env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    second_process=None
    def fixture(path,cookie='',endpoint=base):
        request=urllib.request.Request(endpoint+path,headers={'Cookie':cookie} if cookie else {})
        with urllib.request.urlopen(request,timeout=5) as response:
            assert response.status==200
            data=json.loads(response.read())
            cookies=SimpleCookie()
            for header in response.headers.get_all('Set-Cookie',[]):
                cookies.load(header)
            if 'UAStudentChallenge' in cookies:
                value=cookies['UAStudentChallenge']
                assert value['secure'] and value['httponly']
                cookie='UAStudentChallenge='+value.value
            return data['fixture_ok'],cookie
    try:
        for _ in range(40):
            try:
                ok,first=fixture('/begin')
                break
            except OSError:
                time.sleep(.1)
        else:raise RuntimeError('PHP fixture server did not start')
        assert ok and first
        assert fixture('/reopen',first)[0], 'same-session reopen must persist generation'
        assert not fixture('/finish',first)[0], 'consumed generation cannot be replayed'
        ok,first=fixture('/begin',first)
        assert ok
        ok,other=fixture('/begin')
        assert ok and other!=first
        assert fixture('/cancel',other)[0]
        assert fixture('/finish',first)[0], 'other session cancellation is isolated'
        ok,first=fixture('/begin',first)
        assert ok and fixture('/cancel',first)[0]
        assert not fixture('/reopen',first)[0], 'cancelled state remains invalid after reopen'
        # Two independent PHP servers share the same private files-session directory.
        # A fixture barrier pauses the first request outside the session lock.
        with socket.socket() as sock:
            sock.bind(('127.0.0.1',0))
            second_port=sock.getsockname()[1]
        second=f'http://127.0.0.1:{second_port}'
        second_process=subprocess.Popen(['php','-S',f'127.0.0.1:{second_port}',str(ROOT/'tests/student-adaptive-session-http.php')],cwd=ROOT,env=fixture_env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
        for _ in range(40):
            try:
                assert fixture('/begin',endpoint=second)[0]
                break
            except OSError:
                time.sleep(.1)
        else:raise RuntimeError('Second PHP fixture server did not start')
        for competing in ['/cancel','/begin']:
            assert fixture('/begin',first)[0]
            ready=private/'fixture-ready'
            release=private/'fixture-release'
            ready.unlink(missing_ok=True)
            release.unlink(missing_ok=True)
            with ThreadPoolExecutor(max_workers=1) as executor:
                delayed=executor.submit(fixture,'/hold-reopen',first)
                try:
                    deadline=time.monotonic()+2
                    while not ready.exists() and time.monotonic()<deadline:
                        time.sleep(.02)
                    assert ready.exists(), 'delayed request released session lock'
                    assert fixture(competing,first,second)[0], 'competing request completed'
                finally:
                    release.touch()
                assert not delayed.result(timeout=5)[0], 'overlapping cancellation or supersession invalidates delayed result'
            if competing=='/begin':
                assert fixture('/finish',first)[0], 'newer generation remains usable'
        print('Adaptive PHP files-session reopen, isolation, cancellation, replay and overlapping-request checks passed')
    finally:
        if second_process is not None:
            second_process.terminate()
            try:second_process.wait(timeout=5)
            except subprocess.TimeoutExpired:second_process.kill();second_process.wait()
        process.terminate()
        try:process.wait(timeout=5)
        except subprocess.TimeoutExpired:process.kill();process.wait()
