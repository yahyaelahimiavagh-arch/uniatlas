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
expected={'home','journey','guide','transport','tools','settings'}
assert set(p.routes)==expected and all(v=='#'+k for k,v in p.routes.items())
assert p.seo=={'guides':'seo.php?lang=tr&page=guides','telegram':'seo.php?lang=tr&page=telegram'}
for id in ['page-home','ua-featured','ua-important','home-opportunity','home-calendar','home-universities','home-toolkit','search','language']:
    assert p.ids.count(id)==1,id
assert ".ua-desktop-nav{display:none}" in css and ".ua-home-newsrail{display:contents}" in css
assert "@media(min-width:1024px)" in css and ".ua-desktop-browser .dock{display:none}" in css
assert "!tg?.initData&&(!tg?.platform||tg.platform==='unknown')" in js
# Verify wiring within each function rather than require its first statement to be unchanged.
locale_fn=re.search(r'^function shellLocale\(\)\{.*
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
assert html.index('id="home-my-uniatlas"')<html.index('id="home-shortcuts"')
assert '.ua-my-panel{display:grid;' in css
assert '.ua-my-links,.ua-my-metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))' in css
assert 'myProfileChoice(x)' in js and 'renderMyUniAtlas()' in js
print('My UniAtlas placement and scoped responsive controls (static)')

assert 'details.ua-my-panel{display:block;' in css
assert '.ua-my-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}' in css
assert '.ua-my-picker select{display:block;width:100%;max-width:100%;box-sizing:border-box}' in css
print('Compact My UniAtlas: native collapse, full-width select, three-column metrics (static)')

fg=(root/'public/assets/floating-glass.css').read_text(encoding='utf-8')
assert 'data-ua-glass=full' in fg and 'blur(18px) saturate(1.5)' in fg and 'blur(22px) saturate(1.8)' in fg
assert 'prefers-reduced-motion:reduce' in fg and 'prefers-reduced-transparency:reduce' in fg
assert 'inset-inline-start:' in fg and all(f'data-nav={r}][aria-current]' in fg for r in ('home','journey','guide','transport','tools'))
assert "get('ua_glass')" in js and 'data-ua-glass=' not in html
print('Glass candidate: scoped opt-in, five selected states, logical direction, fallback; static only')

assert p.ids.count('ua-glass-mode')==1
assert 'ua-glass-effects-v1' in js and 'UA_GLASS_MODES' in js
assert '#ua-important' in fg and 'border-inline-start:4px' in css
print('Glass visual preference and surface extensions: static only')

# Architecture A first web slice: retain every legacy route; dedicated real journey route.
assert p.ids.count('page-journey') == p.ids.count('home-journey-entry') == 1
assert 'function architectureParent(r)' in js and 'dataset.uaArchitectureParent=architectureParent(r)' in js
assert 'function renderJourneyPage(epoch)' in js and "else if(page==='journey'){renderJourneyPage(epoch)}" in js
assert "studentToolData('assets/student-journey.json?v=da28704ea833')" in js
assert "host.dataset.locale===locale&&host.dataset.ready==='1'" in js
assert "panel.id='architecture-student-journey'" in js
print('Architecture A initial journey route: static wiring, source reuse and retained view; browser acceptance pending')

assert re.findall(r'data-nav="([^"]+)"', html[html.index('<nav class="dock"'):]) == ['home','journey','guide','transport','tools']
assert all(p.ids.count('page-'+r)==1 for r in ('journey','guide','transport','tools'))
assert 'renderArchitectureHub(page,epoch)' in js and 'architectureParent(r)' in js
assert 'ua-icon-outline' in fg and 'ua-icon-filled' in fg
assert 'background:linear-gradient(145deg,#ffffff35,#ffffff08)' in fg
print('Architecture A five destinations and neutral fallback: static checks only')

# Architecture A: urgent messages are outside the fact carousel and always first.
order=['home-urgent','ua-featured','ua-important','home-journey-entry','home-my-uniatlas','home-calendar','home-shortcuts','home-opportunity']
assert all(p.ids.count(k)==1 for k in order)
assert [html.index('id="'+k+'"') for k in order]==sorted(html.index('id="'+k+'"') for k in order)
assert p.ids.count('page-notices')==1
assert "high=list.filter(x=>x.level===4)" in js and "other.slice(0,2)" in js
assert all(f'.sev-{i}' in css for i in range(1,5))
assert 'renderHomeNotices(locale,aud);featuredCleanup=mountFeatured' in js
print('Architecture A urgent placement, real notice center and four severity styles: static checks')

assert 'function renderHomeJourney(epoch)' in js and 'function journeyProgress(d,raw)' in js
assert "studentJourneyPanel(data,true)" in js and 'revealJourneySection(host)' in js
assert 'ua-home-journey-card' in css and 'ua-fact-counter' in css
assert 'const homeFactState=new Map()' in js and 'history.scrollRestoration' in js and 'function scrollKey(' in js
print('Architecture A real device-only progress, compact facts and scoped scroll restoration: static checks')

# A4: opt-in SVG backdrop trial, fallback remains the default.
assert p.ids.count('ua-dock-optics')==1
assert html.count('<feDisplacementMap ')==3 and html.count('<feColorMatrix ')==3
assert 'data-ua-optics' in js and "get('ua_optics')==='1'" in js
assert 'backdrop-filter:url(#ua-dock-optics)' in fg and '@media not (prefers-reduced-transparency:reduce)' in fg
print('A4 bounded optical filter and accessibility fallback wiring: browser rendering not verified')

assert '--fg-dir:-1' in fg and 'translateX(calc(100% * var(--fg-index) * var(--fg-dir)))' in fg
assert 'transition:transform .48s' in fg

order=['home-opportunity','home-deadline','home-weekend','home-featured-services','home-universities','home-latest','recent-services','ua-community-home']
assert all(p.ids.count(k)==1 for k in order)
assert [html.index('id="'+k+'"') for k in order]==sorted(html.index('id="'+k+'"') for k in order)
assert 'function weekendRange(day)' in js and "renderNoticeCenter(only=preferredRead().only)" in js
,js,re.M).group(0)
route_fn=re.search(r'^function shellRoute\(r,page\)\{.*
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
assert html.index('id="home-my-uniatlas"')<html.index('id="home-shortcuts"')
assert '.ua-my-panel{display:grid;' in css
assert '.ua-my-links,.ua-my-metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))' in css
assert 'myProfileChoice(x)' in js and 'renderMyUniAtlas()' in js
print('My UniAtlas placement and scoped responsive controls (static)')

assert 'details.ua-my-panel{display:block;' in css
assert '.ua-my-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}' in css
assert '.ua-my-picker select{display:block;width:100%;max-width:100%;box-sizing:border-box}' in css
print('Compact My UniAtlas: native collapse, full-width select, three-column metrics (static)')

fg=(root/'public/assets/floating-glass.css').read_text(encoding='utf-8')
assert 'data-ua-glass=full' in fg and 'blur(18px) saturate(1.5)' in fg and 'blur(22px) saturate(1.8)' in fg
assert 'prefers-reduced-motion:reduce' in fg and 'prefers-reduced-transparency:reduce' in fg
assert 'inset-inline-start:' in fg and all(f'data-nav={r}][aria-current]' in fg for r in ('home','journey','guide','transport','tools'))
assert "get('ua_glass')" in js and 'data-ua-glass=' not in html
print('Glass candidate: scoped opt-in, five selected states, logical direction, fallback; static only')

assert p.ids.count('ua-glass-mode')==1
assert 'ua-glass-effects-v1' in js and 'UA_GLASS_MODES' in js
assert '#ua-important' in fg and 'border-inline-start:4px' in css
print('Glass visual preference and surface extensions: static only')

# Architecture A first web slice: retain every legacy route; dedicated real journey route.
assert p.ids.count('page-journey') == p.ids.count('home-journey-entry') == 1
assert 'function architectureParent(r)' in js and 'dataset.uaArchitectureParent=architectureParent(r)' in js
assert 'function renderJourneyPage(epoch)' in js and "else if(page==='journey'){renderJourneyPage(epoch)}" in js
assert "studentToolData('assets/student-journey.json?v=da28704ea833')" in js
assert "host.dataset.locale===locale&&host.dataset.ready==='1'" in js
assert "panel.id='architecture-student-journey'" in js
print('Architecture A initial journey route: static wiring, source reuse and retained view; browser acceptance pending')

assert re.findall(r'data-nav="([^"]+)"', html[html.index('<nav class="dock"'):]) == ['home','journey','guide','transport','tools']
assert all(p.ids.count('page-'+r)==1 for r in ('journey','guide','transport','tools'))
assert 'renderArchitectureHub(page,epoch)' in js and 'architectureParent(r)' in js
assert 'ua-icon-outline' in fg and 'ua-icon-filled' in fg
assert 'background:linear-gradient(145deg,#ffffff35,#ffffff08)' in fg
print('Architecture A five destinations and neutral fallback: static checks only')

# Architecture A: urgent messages are outside the fact carousel and always first.
order=['home-urgent','ua-featured','ua-important','home-journey-entry','home-my-uniatlas','home-calendar','home-shortcuts','home-opportunity']
assert all(p.ids.count(k)==1 for k in order)
assert [html.index('id="'+k+'"') for k in order]==sorted(html.index('id="'+k+'"') for k in order)
assert p.ids.count('page-notices')==1
assert "high=list.filter(x=>x.level===4)" in js and "other.slice(0,2)" in js
assert all(f'.sev-{i}' in css for i in range(1,5))
assert 'renderHomeNotices(locale,aud);featuredCleanup=mountFeatured' in js
print('Architecture A urgent placement, real notice center and four severity styles: static checks')

assert 'function renderHomeJourney(epoch)' in js and 'function journeyProgress(d,raw)' in js
assert "studentJourneyPanel(data,true)" in js and 'revealJourneySection(host)' in js
assert 'ua-home-journey-card' in css and 'ua-fact-counter' in css
assert 'const homeFactState=new Map()' in js and 'history.scrollRestoration' in js and 'function scrollKey(' in js
print('Architecture A real device-only progress, compact facts and scoped scroll restoration: static checks')

# A4: opt-in SVG backdrop trial, fallback remains the default.
assert p.ids.count('ua-dock-optics')==1
assert html.count('<feDisplacementMap ')==3 and html.count('<feColorMatrix ')==3
assert 'data-ua-optics' in js and "get('ua_optics')==='1'" in js
assert 'backdrop-filter:url(#ua-dock-optics)' in fg and '@media not (prefers-reduced-transparency:reduce)' in fg
print('A4 bounded optical filter and accessibility fallback wiring: browser rendering not verified')

assert '--fg-dir:-1' in fg and 'translateX(calc(100% * var(--fg-index) * var(--fg-dir)))' in fg
assert 'transition:transform .48s' in fg

order=['home-opportunity','home-deadline','home-weekend','home-featured-services','home-universities','home-latest','recent-services','ua-community-home']
assert all(p.ids.count(k)==1 for k in order)
assert [html.index('id="'+k+'"') for k in order]==sorted(html.index('id="'+k+'"') for k in order)
assert 'function weekendRange(day)' in js and "renderNoticeCenter(only=preferredRead().only)" in js
,js,re.M).group(0)
assert 'uaDesktopLocale();' in locale_fn and 'UA_NOTICE_CENTER[language][0]' in locale_fn
assert 'uaDesktopRoute(r,page);' in route_fn and "page==='notices'" in route_fn
assert all(p.ids.count(k)==1 for k in ('ua-header-notices','ua-header-theme'))
assert "el('ua-header-notices').onclick=()=>go('notices')" in js
vis=(root/'public/assets/visuals.js').read_text(encoding='utf-8')
assert 'headerTheme.onclick=()=>themeTool.click()' in vis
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
assert html.index('id="home-my-uniatlas"')<html.index('id="home-shortcuts"')
assert '.ua-my-panel{display:grid;' in css
assert '.ua-my-links,.ua-my-metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))' in css
assert 'myProfileChoice(x)' in js and 'renderMyUniAtlas()' in js
print('My UniAtlas placement and scoped responsive controls (static)')

assert 'details.ua-my-panel{display:block;' in css
assert '.ua-my-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}' in css
assert '.ua-my-picker select{display:block;width:100%;max-width:100%;box-sizing:border-box}' in css
print('Compact My UniAtlas: native collapse, full-width select, three-column metrics (static)')

fg=(root/'public/assets/floating-glass.css').read_text(encoding='utf-8')
assert 'data-ua-glass=full' in fg and 'blur(18px) saturate(1.5)' in fg and 'blur(22px) saturate(1.8)' in fg
assert 'prefers-reduced-motion:reduce' in fg and 'prefers-reduced-transparency:reduce' in fg
assert 'inset-inline-start:' in fg and all(f'data-nav={r}][aria-current]' in fg for r in ('home','journey','guide','transport','tools'))
assert "get('ua_glass')" in js and 'data-ua-glass=' not in html
print('Glass candidate: scoped opt-in, five selected states, logical direction, fallback; static only')

assert p.ids.count('ua-glass-mode')==1
assert 'ua-glass-effects-v1' in js and 'UA_GLASS_MODES' in js
assert '#ua-important' in fg and 'border-inline-start:4px' in css
print('Glass visual preference and surface extensions: static only')

# Architecture A first web slice: retain every legacy route; dedicated real journey route.
assert p.ids.count('page-journey') == p.ids.count('home-journey-entry') == 1
assert 'function architectureParent(r)' in js and 'dataset.uaArchitectureParent=architectureParent(r)' in js
assert 'function renderJourneyPage(epoch)' in js and "else if(page==='journey'){renderJourneyPage(epoch)}" in js
assert "studentToolData('assets/student-journey.json?v=da28704ea833')" in js
assert "host.dataset.locale===locale&&host.dataset.ready==='1'" in js
assert "panel.id='architecture-student-journey'" in js
print('Architecture A initial journey route: static wiring, source reuse and retained view; browser acceptance pending')

assert re.findall(r'data-nav="([^"]+)"', html[html.index('<nav class="dock"'):]) == ['home','journey','guide','transport','tools']
assert all(p.ids.count('page-'+r)==1 for r in ('journey','guide','transport','tools'))
assert 'renderArchitectureHub(page,epoch)' in js and 'architectureParent(r)' in js
assert 'ua-icon-outline' in fg and 'ua-icon-filled' in fg
assert 'background:linear-gradient(145deg,#ffffff35,#ffffff08)' in fg
print('Architecture A five destinations and neutral fallback: static checks only')

# Architecture A: urgent messages are outside the fact carousel and always first.
order=['home-urgent','ua-featured','ua-important','home-journey-entry','home-my-uniatlas','home-calendar','home-shortcuts','home-opportunity']
assert all(p.ids.count(k)==1 for k in order)
assert [html.index('id="'+k+'"') for k in order]==sorted(html.index('id="'+k+'"') for k in order)
assert p.ids.count('page-notices')==1
assert "high=list.filter(x=>x.level===4)" in js and "other.slice(0,2)" in js
assert all(f'.sev-{i}' in css for i in range(1,5))
assert 'renderHomeNotices(locale,aud);featuredCleanup=mountFeatured' in js
print('Architecture A urgent placement, real notice center and four severity styles: static checks')

assert 'function renderHomeJourney(epoch)' in js and 'function journeyProgress(d,raw)' in js
assert "studentJourneyPanel(data,true)" in js and 'revealJourneySection(host)' in js
assert 'ua-home-journey-card' in css and 'ua-fact-counter' in css
assert 'const homeFactState=new Map()' in js and 'history.scrollRestoration' in js and 'function scrollKey(' in js
print('Architecture A real device-only progress, compact facts and scoped scroll restoration: static checks')

# A4: opt-in SVG backdrop trial, fallback remains the default.
assert p.ids.count('ua-dock-optics')==1
assert html.count('<feDisplacementMap ')==3 and html.count('<feColorMatrix ')==3
assert 'data-ua-optics' in js and "get('ua_optics')==='1'" in js
assert 'backdrop-filter:url(#ua-dock-optics)' in fg and '@media not (prefers-reduced-transparency:reduce)' in fg
print('A4 bounded optical filter and accessibility fallback wiring: browser rendering not verified')

assert '--fg-dir:-1' in fg and 'translateX(calc(100% * var(--fg-index) * var(--fg-dir)))' in fg
assert 'transition:transform .48s' in fg

order=['home-opportunity','home-deadline','home-weekend','home-featured-services','home-universities','home-latest','recent-services','ua-community-home']
assert all(p.ids.count(k)==1 for k in order)
assert [html.index('id="'+k+'"') for k in order]==sorted(html.index('id="'+k+'"') for k in order)
assert 'function weekendRange(day)' in js and "renderNoticeCenter(only=preferredRead().only)" in js
