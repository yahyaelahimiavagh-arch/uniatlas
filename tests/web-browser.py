"""Local real Chromium shell smoke. No real account, external page calls or deployment."""
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
import os

out=Path('browser-artifacts')
out.mkdir(exist_ok=True)
base='http://127.0.0.1:8765'
with sync_playwright() as pw:
    browser=pw.chromium.launch()
    for lang in ('en','fa'):
        context=browser.new_context(viewport={'width':390,'height':844},device_scale_factor=1)
        context.route('**/*',lambda route: route.continue_() if route.request.url.startswith(base+'/') or route.request.url.startswith('data:') else route.abort())
        context.add_init_script("localStorage.setItem('locale','"+lang+"');localStorage.setItem('ua-locale-confirmed-v1','1');localStorage.setItem('ua-audience-v1','all')")
        page=context.new_page()
        errors=[]
        page.on('pageerror',lambda err:errors.append(str(err)))
        page.goto(base+'/?ua_glass=full&ua_optics=1#home',wait_until='domcontentloaded')
        expect(page.locator('html')).to_have_attribute('dir','rtl' if lang=='fa' else 'ltr')
        expect(page.locator('html')).to_have_attribute('data-ua-glass','full')
        dock=page.locator('.dock')
        expect(dock).to_be_visible()
        def active(name,view=None):
            expect(dock.locator('[aria-current]')).to_have_attribute('data-nav',name)
            expect(dock.locator('[aria-current] .ua-icon-filled')).to_be_visible()
            expect(dock.locator('[aria-current] .ua-icon-outline')).to_be_hidden()
            expect(page.locator('#page-'+(view or name))).to_be_visible()
        active('home')
        expect(page.locator('#home-journey-entry progress')).to_be_visible()
        # The visible fact must determine the track height, not the longest hidden slide.
        track=page.locator('#ua-featured .ua-feature-track')
        expect(track).to_be_visible()
        page.wait_for_function("""()=>{const t=document.querySelector('#ua-featured .ua-feature-track');return t?.children.length&&Math.abs(t.clientHeight-t.children[0].offsetHeight)<=2}""")
        assert page.locator('#ua-featured').bounding_box()['height']<320
        controls=page.locator('#ua-featured .ua-feature-controls')
        assert controls.bounding_box()['height']<=50
        page.locator('#ua-featured .ua-feature-arrow').last.click()
        page.wait_for_function("""()=>document.querySelector('.ua-fact-counter')?.textContent.startsWith('2 /')""")
        page.wait_for_timeout(400)
        page.wait_for_function("""()=>{const t=document.querySelector('#ua-featured .ua-feature-track');return t?.children[1]&&Math.abs(t.clientHeight-t.children[1].offsetHeight)<=2}""")
        before=dock.evaluate("(el)=>getComputedStyle(el,'::before').transform")
        for dest in ('journey','guide','transport','tools'):
            dock.locator('[data-nav='+dest+']').click()
            active(dest)
        page.wait_for_timeout(650)
        after=dock.evaluate("(el)=>getComputedStyle(el,'::before').transform")
        assert before!=after,(lang,before,after)
        # Compare computed geometry, not a claim of optical pixel correctness.
        x=dock.evaluate("(el)=>new DOMMatrix(getComputedStyle(el,'::before').transform).m41")
        assert x<0 if lang=='fa' else x>0,(lang,x)
        page.screenshot(path=str(out/(lang+'-tools-full.png')))
        # Controlled stripes behind the real dock; isolate the filter by toggling only its backdrop-filter.
        if lang=='en':
            probe=page.add_style_tag(content="body::after{content:'';position:fixed;z-index:4;bottom:0;left:0;right:0;height:100px;pointer-events:none;background:repeating-linear-gradient(90deg,#fff 0 4px,#142d58 4px 8px,#e84c56 8px 12px)}")
            page.wait_for_timeout(200)
            computed=dock.evaluate("(el)=>getComputedStyle(el,'::before').backdropFilter")
            print('Optical filter computed:',computed)
            dock.screenshot(path=str(out/'optics-probe-on.png'))
            off=page.add_style_tag(content=":root[data-ua-glass=full][data-ua-optics] .dock::before{backdrop-filter:none!important}")
            dock.screenshot(path=str(out/'optics-probe-off.png'))
            off.evaluate("(el)=>el.remove()")
            probe.evaluate("(el)=>el.remove()")
        page.evaluate("location.hash='#forms'")
        active('tools','forms')
        page.evaluate("location.hash='#notices'")
        active('guide','notices')
        page.evaluate("location.hash='#home'")
        active('home')
        page.wait_for_timeout(650)
        page.screenshot(path=str(out/(lang+'-home-full.png')))
        page.emulate_media(reduced_motion='reduce',color_scheme='dark')
        expect(dock).to_be_visible()
        assert dock.evaluate("(el)=>getComputedStyle(el,'::before').transitionDuration")=='0s'
        page.screenshot(path=str(out/(lang+'-reduced-motion.png')))
        for mode in ('lite','classic'):
            page.goto(base+'/?ua_glass='+mode+'&ua_optics=1#home',wait_until='domcontentloaded')
            active('home')
            assert page.locator('html').get_attribute('data-ua-optics') is None
            assert page.locator('html').get_attribute('data-ua-glass')==(None if mode=='classic' else mode)
            page.screenshot(path=str(out/(lang+'-'+mode+'.png')))
        assert not errors, errors
        context.close()
    browser.close()
print('Chromium navigation, RTL, modes, reduced motion and screenshot checks passed; pixel refraction and device FPS require review.')
