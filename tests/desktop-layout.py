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
        super().__init__();self.routes={};self.seo={};self.ids=[];self.nav=False;self.dock=False;self.feed(html)
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if 'id' in a:self.ids.append(a['id'])
        if tag=='nav' and a.get('class')=='ua-desktop-nav':
            self.nav=True;assert 'hidden' in a
        if tag=='nav' and a.get('class')=='dock':self.dock=True
        if tag=='a' and 'data-ua-desktop-route' in a:self.routes[a['data-ua-desktop-route']]=a['href']
        if tag=='a' and 'data-ua-desktop-seo' in a:self.seo[a['data-ua-desktop-seo']]=a['href']
p=Page()
assert p.nav and p.dock
expected={'home','topics','universities','services','metro','forms','toolkit/check','settings'}
assert set(p.routes)==expected and all(v=='#'+k for k,v in p.routes.items())
assert p.seo=={'guides':'seo.php?lang=tr&page=guides','telegram':'seo.php?lang=tr&page=telegram'}
for id in ['page-home','ua-featured','ua-important','home-opportunity','home-calendar','home-universities','home-toolkit','search','language']:
    assert p.ids.count(id)==1,id
assert ".ua-desktop-nav{display:none}" in css and ".ua-home-newsrail{display:contents}" in css
assert "@media(min-width:1024px)" in css and ".ua-desktop-browser .dock{display:none}" in css
assert "!tg?.initData&&(!tg?.platform||tg.platform==='unknown')" in js
assert "function shellLocale(){uaDesktopLocale();" in js
assert "function shellRoute(r,page){uaDesktopRoute(r,page);" in js
assert "nav.hidden=!browser" in js
assert "data-ua-desktop-seo" in js and "seo.php?lang='+language+'&page='+p" in js
assert "function validAppRoute(" in js and "toolkit" in js
print('Desktop shell static acceptance: routes, mobile fallback, locale wiring, Telegram guard')

assert p.ids.count('ua-desktop-language')==1
assert '.ua-home-main{display:contents}' in css
assert 'grid-row:1 / 3;align-self:start' in css
assert 'grid-column:1;grid-row:2;display:grid' in css
assert "el('ua-desktop-language').addEventListener('change',()=>chooseLanguage(el('ua-desktop-language').value))" in js
assert html.index('class="ua-home-newsrail"') < html.index('class="ua-home-main"') < html.index('id="home-shortcuts"')
print('Desktop refinement: independent columns and locale selector wired')
