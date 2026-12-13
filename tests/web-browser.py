"""Local real Chromium shell smoke. No real account, external page calls or deployment."""
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
import base64
import json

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
        # Empty fact input must not silently substitute unrelated navigation cards.
        page.evaluate("""()=>{const h=document.createElement('section');const cleanup=mountFeatured(h,[],'en');if(h.querySelector('button')||!h.textContent.includes('verified'))throw Error('incorrect empty fact state');cleanup()}""")
        page.locator('#ua-header-notices').click()
        active('guide','notices')
        expect(page.locator('#ua-header-notices')).to_have_attribute('aria-current','page')
        dock.locator('[data-nav=home]').click()
        active('home')
        expect(page.locator('#ua-header-notices')).not_to_have_attribute('aria-current','page')
        page.locator('#ua-header-theme').click()
        expect(page.locator('html')).to_have_attribute('data-theme','dark')
        page.locator('#ua-header-theme').click()
        expect(page.locator('html')).to_have_attribute('data-theme','light')
        page.locator('#ua-header-theme').click()
        expect(page.locator('#home-journey-entry progress')).to_be_visible()
        assert page.locator('.ua-header-actions').bounding_box()['x']>=0
        assert page.locator('.ua-header-actions').bounding_box()['x']+page.locator('.ua-header-actions').bounding_box()['width']<=391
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
            if dest=='journey':
                expect(page.locator('#architecture-student-journey [data-journey-section]').first).to_be_visible()
                assert page.locator('#architecture-student-journey [data-journey-section]').count()>=4
            if dest=='guide':
                expect(page.locator('#page-guide [data-guide-filter]')).to_have_count(4)
                expect(page.locator('#page-guide input[type=search]')).to_be_visible()
                page.locator('#page-guide [data-guide-filter="3"]').click()
                expect(page.locator('#page-guide [data-guide-filter="3"]')).to_have_attribute('aria-pressed','true')
            if dest=='tools':
                expect(page.locator('#page-tools section h2')).to_have_count(4)
                expect(page.locator('#page-tools input[type=search]')).to_be_visible()
                page.locator('#page-tools input[type=search]').fill('GPA')
                expect(page.locator('#page-tools .featured-service').first).to_be_visible()
                page.locator('#page-tools input[type=search]').fill('')
                expect(page.locator('#page-tools section h2')).to_have_count(4)
            if dest=='transport':
                expect(page.locator('#page-transport .ua-map-first')).to_be_visible()
                expect(page.locator('#page-transport .tx-search')).to_be_visible()
                expect(page.locator('#page-transport .ua-category-grid button').first).to_be_visible()
                page.screenshot(path=str(out/(lang+'-transport-full.png')))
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
            on_png=dock.screenshot(path=str(out/'optics-probe-on.png'))
            off=page.add_style_tag(content=":root[data-ua-glass=full][data-ua-optics] .dock::before{backdrop-filter:none!important}")
            off_png=dock.screenshot(path=str(out/'optics-probe-off.png'))
            # Decode only local screenshots in a browser canvas; no third-party image dependency.
            encoded=[base64.b64encode(v).decode('ascii') for v in (on_png,off_png)]
            stats=page.evaluate("""async (images)=>{
                const decoded=await Promise.all(images.map(async s=>{
                    const img=new Image();img.src='data:image/png;base64,'+s;await img.decode();
                    const c=document.createElement('canvas');c.width=img.width;c.height=img.height;
                    const ctx=c.getContext('2d');ctx.drawImage(img,0,0);
                    return {w:c.width,h:c.height,p:ctx.getImageData(0,0,c.width,c.height).data};
                }));
                const [a,b]=decoded;if(a.w!==b.w||a.h!==b.h)throw Error('probe size mismatch');
                let changed=0,outside=0,peak=0,total=0;
                for(let i=0;i<a.p.length;i+=4){
                    const d=Math.max(...[0,1,2].map(j=>Math.abs(a.p[i+j]-b.p[i+j])));
                    if(d>1){changed++;if((i/4)%a.w<a.w*.70)outside++;}
                    peak=Math.max(peak,d);total+=d;
                }
                return {width:a.w,height:a.h,changed,outside,peak,mean:total/(a.w*a.h)};
            }""",encoded)
            (out/'optics-probe-metrics.json').write_text(json.dumps(stats,indent=2))
            print('Optics probe:',stats)
            assert 'ua-dock-optics' in computed,computed
            assert stats['changed']>50 and stats['peak']>=10,stats
            assert stats['outside']<=10,stats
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
    # Extend basic route coverage to all other locales and desktop navigation.
    for lang in ('tr','ar','ru'):
        context=browser.new_context(viewport={'width':390,'height':844})
        context.route('**/*',lambda route: route.continue_() if route.request.url.startswith(base+'/') or route.request.url.startswith('data:') else route.abort())
        context.add_init_script("localStorage.setItem('locale','"+lang+"');localStorage.setItem('ua-locale-confirmed-v1','1');localStorage.setItem('ua-audience-v1','all')")
        page=context.new_page()
        page.goto(base+'/?ua_glass=lite#home',wait_until='domcontentloaded')
        expect(page.locator('html')).to_have_attribute('dir','rtl' if lang=='ar' else 'ltr')
        expect(page.locator('html')).to_have_attribute('lang',lang)
        expect(page.locator('.dock [data-nav=home]')).to_have_attribute('aria-current','true')
        page.locator('.dock [data-nav=guide]').click()
        expect(page.locator('#page-guide')).to_be_visible()
        page.screenshot(path=str(out/(lang+'-guide-lite.png')))
        context.close()
    context=browser.new_context(viewport={'width':1366,'height':900})
    context.route('**/*',lambda route: route.continue_() if route.request.url.startswith(base+'/') or route.request.url.startswith('data:') else route.abort())
    context.add_init_script("localStorage.setItem('locale','en');localStorage.setItem('ua-locale-confirmed-v1','1');localStorage.setItem('ua-audience-v1','all')")
    page=context.new_page()
    page.goto(base+'/?ua_glass=full#home',wait_until='domcontentloaded')
    nav=page.locator('.ua-desktop-nav')
    expect(nav).to_be_visible()
    expect(page.locator('.dock')).to_be_hidden()
    for dest in ('journey','guide','transport','tools','home'):
        nav.locator('[data-ua-desktop-route='+dest+']').click()
        expect(page.locator('#page-'+dest)).to_be_visible()
        expect(nav.locator('[data-ua-desktop-route='+dest+']')).to_have_attribute('aria-current','page')
    page.screenshot(path=str(out/'desktop-home.png'))
    context.close()
    browser.close()
print('Chromium navigation, RTL, modes, reduced motion and screenshot checks passed; pixel refraction and device FPS require review.')
