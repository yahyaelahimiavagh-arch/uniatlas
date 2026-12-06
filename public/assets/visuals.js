'use strict';
(()=>{
 const app=window.Telegram?.WebApp;
 const supported=!!app?.initData;
 const words={tr:['Tam ekran','Ana ekrana ekle','Görünüm','Kapat'],en:['Full screen','Add to home','Appearance','Exit full screen'],fa:['تمام‌صفحه','افزودن به صفحه اصلی','ظاهر','خروج از تمام‌صفحه'],ar:['ملء الشاشة','أضف إلى الشاشة','المظهر','خروج من ملء الشاشة']};
 const paths={residence:'M3 6h18v12H3z M7 10h4v4H7z M14 10h4 M14 14h4',transport:'M6 3h12a3 3 0 0 1 3 3v10H3V6a3 3 0 0 1 3-3z M3 11h18 M7 20l2-4 M17 20l-2-4',health:'M12 22s-8-4-8-11V5l8-3 8 3v6c0 7-8 11-8 11z M12 8v7 M8.5 11.5h7',benefits:'M3 9h18v4H3z M5 13v8h14v-8 M12 9v12 M12 9C3 9 5 0 10 5z M12 9c9 0 7-9 2-4z',museums:'M2 8l10-6 10 6H2z M5 10v8 M10 10v8 M14 10v8 M19 10v8 M3 21h18',courses:'M3 4h7l2 2 2-2h7v15h-7l-2 2-2-2H3z M12 6v15',events:'M3 5h18v16H3z M7 2v6 M17 2v6 M3 10h18 M8 14h2 M14 14h2 M8 17h2',universities:'M2 9l10-5 10 5-10 5z M6 11v6q6 5 12 0v-6 M22 9v8',career:'M3 7h18v14H3z M8 7V3h8v4 M3 13h18 M10 13v3h4v-3',rights:'M12 3v17 M5 21h14 M3 7h18 M6 7l-4 8h8z M18 7l-4 8h8z',community:'M3 20v-3a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v3 M8 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M16 13a4 4 0 0 1 5 4v3 M16 3a4 4 0 0 1 0 7',living:'M2 11l10-9 10 9 M5 9v12h14V9 M10 21v-7h4v7',scholarships:'M7 2h10l-2 8h-6z M12 10a6 6 0 1 0 0 12 6 6 0 0 0 0-12z M12 13l1 2 2 .5-1.5 1.5.3 2-1.8-1-1.8 1 .3-2L9 15.5l2-.5z'};
 const colors=['teal','blue','rose','amber','violet'];
 function decorate(){document.querySelectorAll('.topic[data-topic]').forEach((b)=>{const key=b.dataset.topic, icon=b.querySelector('.icon');if(!icon||icon.dataset.svg||!paths[key])return;icon.dataset.svg='1';b.dataset.accent=colors[Object.keys(paths).indexOf(key)%colors.length];const s=document.createElementNS('http://www.w3.org/2000/svg','svg');s.setAttribute('viewBox','0 0 24 24');s.setAttribute('aria-hidden','true');const p=document.createElementNS(s.namespaceURI,'path');p.setAttribute('d',paths[key]);s.append(p);icon.replaceChildren(s);});}
 function haptic(){try{if(supported&&app.isVersionAtLeast('6.1'))app.HapticFeedback.selectionChanged();}catch{}}
 const bar=document.createElement('nav');bar.className='visual-tools';bar.setAttribute('aria-label','UniAtlas');document.getElementById('settings-tools').append(bar);
 const tool=(key,fn)=>{const b=document.createElement('button');b.type='button';b.dataset.tool=key;b.addEventListener('click',()=>{haptic();try{fn();}catch{}});bar.append(b);return b;};
 const can8=supported&&typeof app.isVersionAtLeast==='function'&&app.isVersionAtLeast('8.0');
 if(can8&&typeof app.requestFullscreen==='function')tool('0',()=>app.isFullscreen?app.exitFullscreen():app.requestFullscreen());
 if(can8&&typeof app.addToHomeScreen==='function'){const home=tool('1',()=>app.addToHomeScreen());try{app.checkHomeScreenStatus?.(s=>{if(s==='unsupported'||s==='added')home.hidden=true;});}catch{}}
 let mode='auto';try{mode=localStorage.getItem('ua-theme')||'auto';}catch{}
 if(!['auto','light','dark'].includes(mode))mode='auto';
 function theme(){const dark=mode==='dark'||(mode==='auto'&&(supported?app.colorScheme==='dark':matchMedia('(prefers-color-scheme: dark)').matches));document.documentElement.dataset.theme=dark?'dark':'light';try{if(supported&&app.isVersionAtLeast('6.1')){app.setHeaderColor(dark?'#0D0F11':'#FEFDFB');app.setBackgroundColor(dark?'#0D0F11':'#FEFDFB');}}catch{}}
 tool('2',()=>{mode=mode==='dark'?'light':mode==='light'?'auto':'dark';try{localStorage.setItem('ua-theme',mode);}catch{}theme();labels();});
 const navWords={tr:['Ana sayfa','Ara','Kategoriler','Ayarlar'],en:['Home','Search','Topics','Settings'],fa:['خانه','جستجو','موضوعات','تنظیمات'],ar:['الرئيسية','بحث','المواضيع','الإعدادات']};
 const navs=[...document.querySelectorAll('.dock button')];
 const settings=document.getElementById('settings-area');
 function navLabels(){const t=navWords[document.documentElement.lang]||navWords.tr;navs.forEach((b,i)=>{b.querySelector('span').textContent=t[i];});document.getElementById('settings-label').textContent=t[3];}
 navs.forEach(b=>b.addEventListener('click',()=>{haptic();const key=b.dataset.nav;navs.forEach(n=>n.removeAttribute('aria-current'));b.setAttribute('aria-current','true');if(key==='home'){window.scrollTo({top:0,behavior:'auto'});}if(key==='search'){document.getElementById('search-area').scrollIntoView({block:'center'});document.getElementById('search').focus({preventScroll:true});}if(key==='topics')document.getElementById('topic-area').scrollIntoView({block:'start'});if(key==='settings'){settings.open=true;settings.scrollIntoView({block:'center'});}}));navs[0]?.setAttribute('aria-current','true');
 function labels(){navLabels();const t=words[document.documentElement.lang]||words.tr;bar.querySelectorAll('button').forEach(b=>{const k=Number(b.dataset.tool);b.textContent=(k===0?(app?.isFullscreen?'↙ '+t[3]:'↗ '+t[0]):k===1?'＋ '+t[1]:'◐ '+t[2]+' · '+({auto:'A',dark:'●',light:'☀'})[mode]);});}
 function safe(){if(!supported)return;const n=Math.max(app.safeAreaInset?.top||0,app.contentSafeAreaInset?.top||0);document.documentElement.style.setProperty('--ua-safe-top',Math.min(150,n)+'px');document.documentElement.classList.toggle('ua-fullscreen',!!app.isFullscreen);}
 new MutationObserver(decorate).observe(document.getElementById('cards'),{childList:true});new MutationObserver(labels).observe(document.documentElement,{attributes:true,attributeFilter:['lang']});document.getElementById('cards').addEventListener('click',haptic);document.getElementById('language').addEventListener('change',haptic);
 try{if(supported){app.expand();app.onEvent('themeChanged',theme);if(can8){app.onEvent('fullscreenChanged',()=>{safe();labels();});app.onEvent('safeAreaChanged',safe);app.onEvent('contentSafeAreaChanged',safe);}}}catch{}
 theme();safe();labels();decorate();
})();
