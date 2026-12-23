"""Desktop shell wiring regression checks; does not claim real browser rendering."""
from html.parser import HTMLParser
from pathlib import Path
import re
root=Path(__file__).resolve().parents[1]
html=(root/'public/index.html').read_text(encoding='utf-8')
js=(root/'public/assets/app.js').read_text(encoding='utf-8')
css=(root/'public/assets/pages.css').read_text(encoding='utf-8')
class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.ids=[]
        self.feed(html)
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if 'id' in a:self.ids.append(a['id'])
        if a.get('id')=='student-nav':assert tag=='nav'
p=Page()
for id in ['student-nav','student-hero','student-start','student-all','page-tools',
           'page-home','ua-featured','ua-important','home-opportunity','home-calendar',
           'home-universities','home-toolkit','search','language','ua-desktop-language']:
    assert p.ids.count(id)==1,id
nav=js[js.index('nav.replaceChildren(studentLink'):js.index("el('student-title')")]
assert re.findall(r"studentLink\('([^']+)'",nav)==['home','topics','tools','account']
assert 'language-welcome' not in html and 'firstLanguage()' not in js
assert 'home|tools|topics' in js and "page==='tools'){studentTools()" in js
assert "studentLink('toolkit/check'" in js and 'topic/residence' in js
assert "el('student-hero').append(panel)" in js and 'panel.hidden=!home' in js
assert 'alerts.hidden=true;alerts.replaceChildren()' in js
assert '@media(max-width:1023px)' in css and '#student-nav{position:fixed' in css
home=html.split('id="page-home"',1)[1].split('id="page-today"',1)[0]
for key in ['student-title','home-shortcuts','student-start','student-activity','student-more']:
    assert f'id="{key}"' in home
for key in ['home-calendar','home-universities','home-toolkit','home-latest','ua-community-home']:
    assert f'id="{key}"' not in home
assert "studentLink('today'," in js and "page==='today'" in js
assert 'grid-template-columns:1.4fr 1fr' in css
assert 'grid-template-columns:repeat(3,minmax(0,1fr))' in css
assert "!tg?.initData&&(!tg?.platform||tg.platform==='unknown')" in js
assert "el('ua-desktop-language').addEventListener('change',()=>chooseLanguage(el('ua-desktop-language').value))" in js
assert html.index('id="student-hero"') < html.index('id="home-shortcuts"') < html.index('id="ua-featured"')
print('Responsive student navigation, inline search and shortcuts (static)')

# University card regression: shared featured-service flex layout caused RTL title collapse.
profile=js[js.index('function universityProfile('):js.index('const UA_TK=')]
assert 'ua-university-link-grid' in profile and 'ua-university-link-card' in profile
assert 'featured-grid ua-balanced' not in profile and 'ua-university-listed' not in profile
assert 'head.append(icon,title,arrow)' in profile and 'b.append(head,note,date)' in profile
assert 'grid-template-columns:36px minmax(0,1fr) auto' in css
assert '.ua-university-link-card .ua-link-status{display:block;min-width:0' in css
assert '.ua-university-link-date{display:block;' in css and 'unicode-bidi:isolate' in css
assert '.ua-desktop-browser .ua-university-link-grid{grid-template-columns:repeat(3,minmax(0,1fr))' in css
print('University link card structure: status-independent rows, isolated LTR dates, desktop/mobile grid (static checks)')

# Alpha.70: responsive directory, separate from homepage cards.
assert '.ua-directory-grid>.ua-university-card{display:grid;grid-template-columns:64px minmax(0,1fr) auto' in css
assert '.ua-desktop-browser .ua-directory-grid{grid-template-columns:repeat(2,minmax(0,1fr))' in css
assert '@media(min-width:1440px)' in css
assert '[dir=rtl] .ua-directory-grid .ua-university-arrow' in css
assert 'UA_UNI_DIRECTORY_STATE' in js and 'ua-uni-directory-reset' in js
print('Alpha.70 directory controls and adaptive layout: static checks only')

assert p.ids.count('home-my-uniatlas')==1
assert html.index('id="home-my-uniatlas"')>html.index('id="home-shortcuts"')
assert '.ua-my-panel{display:grid;' in css
assert '.ua-my-links,.ua-my-metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))' in css
assert 'myProfileChoice(x)' in js and 'renderMyUniAtlas()' in js
print('My UniAtlas placement and scoped responsive controls (static)')

assert 'details.ua-my-panel{display:block;' in css
assert '.ua-my-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}' in css
assert '.ua-my-picker select{display:block;width:100%;max-width:100%;box-sizing:border-box}' in css
print('Compact My UniAtlas: native collapse, full-width select, three-column metrics (static)')

# Each guide category has one illustration, shared with its detail header.
import json
catalog=json.loads((root/'data/catalog.json').read_text(encoding='utf-8'))
for item in catalog:
    assert html.count('<symbol id="art-'+item['id']+'"') == 1, item['id']
account=(root/'public/student-account.html').read_text(encoding='utf-8')
nav=account.split('<nav id="profile-nav">',1)[1].split('</nav>',1)[0]
assert re.findall(r'<a href="([^"]+)"',nav)==['./#home','./#topics','./?focus=search','./#tools','#account-shell']
assert nav.count('aria-current="page"')==1 and 'assets/profile-nav.js?v=' in account

# Photo refresh is loaded after the shared palette and only changes presentation.
refresh=(root/'public/assets/web-refresh.css').read_text(encoding='utf-8')
visuals=(root/'public/assets/visuals.js').read_text(encoding='utf-8')
photos=(root/'public/assets/visuals.css').read_text(encoding='utf-8')
assert html.index('assets/atlas.css?v=') < html.index('assets/web-refresh.css?v=')
assert re.search(r'assets/web-refresh\.css\?v=[a-f0-9]{12}',html)
assert 'var(--topic-photo,' in refresh
assert 'art.replaceWith(icon)' in visuals and "b.querySelector('.topic-art')" in visuals
for item in catalog:
    assert f'.topic[data-topic="{item["id"]}"]' in photos, item['id']
    assert re.search(r'\b'+item['id']+r":'",visuals),item['id']
assert 'grid-template' not in refresh and not re.search(r'(?<![a-z-])order\s*:',refresh)
assert ':root:has(main#home)[data-theme=dark]' in refresh
assert 'prefers-reduced-motion:reduce' in refresh
print('Web photo refresh: all category photos and icon mappings, cached visual layer, unchanged grid and order (static)')
