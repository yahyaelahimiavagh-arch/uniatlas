'use strict';
(()=>{
const text={
tr:['Tüm hatlar','Metro','Tramvay','Füniküler','Teleferik','Banliyö','Metrobüs','İstasyon veya hat ara…','Hat rehberi','İstasyon','Aktarmalar (yürüme gerekebilir)','Önceki','Sonraki','Resmî ağ haritası','Haritayı aç / kaydet','Resmî haritalar','Şemayı indir','Kapat','Hat kaynağı','Canlı sefer bilgisi değildir. Orijinal harita ve istasyon rehberi.','Hat veya istasyon seçin','Harita yüklenemedi','Sonuç yok','Tümünü göster','Ağ görünümü','Ek kaynak','Döngü hattı','Ana güzergâh','Seyrantepe kolu','Hatlar'],
en:['All lines','Metro','Tram','Funicular','Cable car','Suburban rail','Metrobus','Search stations or lines…','Line guide','Stations','Connections (walking may be required)','Previous','Next','Official network map','Open / save map','Official maps','Download diagram','Close','Line source','Not live service information. Original map and station directory.','Choose a line or station','Map unavailable','No results','Show all','Network overview','Additional source','Circular route','Main route','Seyrantepe branch','Lines'],
fa:['همه خطوط','مترو','تراموا','فونیکولر','تله‌کابین','قطار حومه','متروبوس','جستجوی خط یا ایستگاه…','راهنمای خط','ایستگاه','اتصالات (ممکن است نیاز به پیاده‌روی باشد)','قبلی','بعدی','نقشه رسمی شبکه','باز کردن / ذخیره نقشه','نقشه‌های رسمی','دانلود شماتیک','بستن','منبع خط','اطلاعات لحظه‌ای نیست؛ نقشه اصلی و راهنمای ایستگاه‌ها.','خط یا ایستگاه را انتخاب کنید','نقشه بارگذاری نشد','نتیجه‌ای یافت نشد','نمایش همه','نمای کلی شبکه','منبع تکمیلی','مسیر حلقه‌ای','مسیر اصلی','شاخه Seyrantepe','خط'],
ar:['كل الخطوط','مترو','ترام','قطار جبلي','تلفريك','قطار الضواحي','متروبوس','ابحث عن خط أو محطة…','دليل الخط','محطة','الربط (قد يتطلب المشي)','السابق','التالي','خريطة الشبكة الرسمية','فتح / حفظ الخريطة','الخرائط الرسمية','تنزيل المخطط','إغلاق','مصدر الخط','ليست معلومات مباشرة. الخريطة الأصلية ودليل المحطات.','اختر خطاً أو محطة','تعذر تحميل الخريطة','لا توجد نتائج','عرض الكل','نظرة عامة على الشبكة','مصدر إضافي','مسار دائري','المسار الرئيسي','فرع Seyrantepe','خطوط']};
const types=['','metro','tram','funicular','cable','rail','brt'];
const mapsLabels={tr:'Google Maps’te ara',en:'Find on Google Maps',fa:'یافتن در گوگل مپ',ar:'ابحث في خرائط Google'};
function stationMapsUrl(l,s){
 const modes={metro:'metro istasyonu',tram:'tramvay durağı',funicular:'füniküler istasyonu',cable:'teleferik istasyonu',rail:'tren istasyonu',brt:'metrobüs durağı'};
 const context=l.id==='B1'?'Marmaray':l.id==='B2'?'Halkalı Bahçeşehir banliyö':l.id==='MB'?'Metrobüs':l.id==='T2'?'T2 İstiklal Beyoğlu':l.id==='T3'?'T3 Kadıköy Moda':l.id;
 return 'https://www.google.com/maps/search/?api=1&query='+encodeURIComponent(s+' '+context+' '+(modes[l.type]||'istasyon')+' İstanbul Türkiye');
}
const N=(tag,value,cls)=>{const n=document.createElement(tag);if(value!==undefined)n.textContent=value;if(cls)n.className=cls;return n};
const S=(tag,attrs={},value)=>{const n=document.createElementNS('http://www.w3.org/2000/svg',tag);for(const [k,v] of Object.entries(attrs))n.setAttribute(k,String(v));if(value!==undefined)n.textContent=value;return n};
const B=(label,fn,cls='tx-button')=>{const b=N('button',label,cls);b.type='button';b.addEventListener('click',fn);return b};
const A=(label,url,cls='tx-button')=>{const a=N('a',label+' ↗',cls);a.href=url;a.target='_blank';a.rel='noopener noreferrer';return a};
const norm=s=>s.toLocaleLowerCase('tr').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/ı/g,'i');
const count=l=>new Set([...l.stations,...l.branch]).size;
const label=l=>l.name?l.id+' · '+l.name:l.id;
const endpoints=l=>l.stations[0]+' — '+(l.loop?l.stations[0]:l.stations.at(-1));
const color=(n,l)=>{n.style.setProperty('--line',l.color);return n};
function tactile(){try{window.Telegram?.WebApp?.HapticFeedback?.selectionChanged()}catch{}}
function keyboard(n,fn){n.addEventListener('click',fn);n.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();fn()}})}
let cache;
async function data(){if(cache)return cache;const r=await fetch('assets/metro-data.json?v=061');if(!r.ok)throw Error();return cache=await r.json()}
async function render(target,locale,active){
 const t=text[locale]||text.en;
 try{const [d,bundle]=await Promise.all([data(),fetch('assets/map-hotspots.json?v=064').then(r=>r.ok?r.json():null).catch(()=>null)]);if(!active())return;
 const byId=new Map(d.lines.map(l=>[l.id,l]));const byStation=new Map();for(const g of d.transfers)for(const k of g)byStation.set(k,g.filter(x=>x!==k));
 let type='',selected='',q='',zoom=1;
 const top=N('section',undefined,'tx-top'),stats=N('div',undefined,'tx-stats');stats.append(N('b',d.lines.length+' '+t[29]),N('span',d.lines.reduce((n,l)=>n+count(l),0)+' '+t[9]));top.append(stats,N('p',t[19],'muted'));target.append(top);
 const search=N('input',undefined,'tx-search');search.type='search';search.placeholder=t[7];search.setAttribute('aria-label',t[7]);target.append(search);
 const chips=N('div',undefined,'tx-chips'),lineChips=N('div',undefined,'tx-chips tx-line-chips');target.append(chips,lineChips);
 const mapHost=N('div');target.append(mapHost);const map=window.UAOfficialMap?.mount(mapHost,locale,d,bundle,showStation);
 const content=N('section',undefined,'tx-content');target.append(content);
 const dialog=N('dialog',undefined,'tx-sheet');dialog.setAttribute('aria-label',t[9]);target.append(dialog);
 const connections=(l,s)=>byStation.get(l.id+':'+s)||[];
 function closeSheet(){if(typeof dialog.close==='function')dialog.close();else dialog.removeAttribute('open')}
 function showStation(l,s,branch=false){
  tactile();dialog.replaceChildren();const head=color(N('div',undefined,'tx-sheet-head'),l);head.append(N('small',label(l)),N('h2',s),N('p',endpoints(l)));dialog.append(head);
  const seq=branch?l.branch:l.stations,i=seq.indexOf(s),prev=i>0?seq[i-1]:l.loop?seq.at(-1):null,next=i<seq.length-1?seq[i+1]:l.loop?seq[0]:null;const nav=N('div',undefined,'tx-adjacent');
  if(prev)nav.append(B(t[11]+' · '+prev,()=>showStation(l,prev,branch)));if(next)nav.append(B(t[12]+' · '+next,()=>showStation(l,next,branch)));if(!branch&&l.branch[0]===s)nav.append(B(t[28]+' · '+l.branch[1],()=>showStation(l,l.branch[1],true)));dialog.append(N('p',t[9]+' '+(i+1)+' / '+seq.length,'muted'),nav);
  const cs=connections(l,s);if(cs.length){dialog.append(N('h3',t[10]));const box=N('div',undefined,'tx-transfer');for(const k of cs){const idx=k.indexOf(':'),id=k.slice(0,idx),name=k.slice(idx+1),other=byId.get(id);if(other)box.append(color(B(label(other)+' · '+name,()=>{closeSheet();choose(id);showStation(other,name,other.branch.includes(name)&&!other.stations.includes(name))},'tx-transfer-button'),other))}dialog.append(box);}
  dialog.append(A(mapsLabels[locale]||mapsLabels.en,stationMapsUrl(l,s)),A(t[18],l.source));const extra=l.additionalSource||(l.id==='M11'?d.m11Additional:null);if(extra)dialog.append(A(t[25],extra));dialog.append(N('p',t[19],'muted'),B(t[17],closeSheet,'tx-close'));if(!dialog.open){if(typeof dialog.showModal==='function')dialog.showModal();else dialog.setAttribute('open','');}
 }
 function current(){return selected?[byId.get(selected)]:d.lines.filter(l=>!type||l.type===type)}
 function choose(id){selected=id;type=byId.get(id)?.type||'';q='';search.value='';zoom=1;tactile();draw();content.scrollIntoView({block:'start',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})}
 function reset(){selected='';type='';q='';search.value='';zoom=1;draw()}
 function row(l,s,i,branch=false){const b=color(B('',()=>showStation(l,s,branch),'tx-stop'),l);const dot=N('span',undefined,'tx-dot');if(connections(l,s).length)dot.classList.add('is-transfer');const body=N('span',undefined,'tx-stop-body');body.append(N('b',s));const cs=connections(l,s);if(cs.length){const badges=N('span',undefined,'tx-badges');for(const id of new Set(cs.map(k=>k.split(':')[0]))){const other=byId.get(id);if(other)badges.append(color(N('small',id,'tx-badge'),other))}body.append(badges)}b.append(N('small',String(i+1).padStart(2,'0'),'tx-index'),dot,body,N('span','›','tx-arrow'));return b}
 function lineCard(l){const b=color(B('',()=>choose(l.id),'tx-line-card'),l);const title=N('div',undefined,'tx-line-card-title');title.append(N('strong',label(l),'tx-code'),N('small',count(l)+' '+t[9]));b.append(title,N('b',endpoints(l),'tx-endpoints'));const s=S('svg',{viewBox:'0 0 160 16','aria-hidden':'true'});s.append(S('path',{d:'M8 8 H152',stroke:l.color,'stroke-width':4,'stroke-linecap':'round',...(l.type==='brt'?{'stroke-dasharray':'7 3'}:{})}));for(let i=0;i<Math.min(8,count(l));i++)s.append(S('circle',{cx:8+i*144/Math.max(1,Math.min(8,count(l))-1),cy:8,r:3.5,fill:'#fff',stroke:l.color,'stroke-width':2}));b.append(s);return b}
 function draw(){
  chips.replaceChildren(...types.map((key,i)=>{const b=B(t[i],()=>{type=key;selected='';q='';search.value='';zoom=1;draw()},'tx-chip');b.setAttribute('aria-pressed',String(key===type));return b}));
  lineChips.replaceChildren(...d.lines.filter(l=>!type||l.type===type).map(l=>{const b=color(B(label(l),()=>choose(l.id),'tx-line-chip'),l);b.setAttribute('aria-pressed',String(l.id===selected));return b}));
  content.replaceChildren();map?.filter(selected,type);
  if(q){const results=N('div',undefined,'tx-results');for(const l of current()){const hit=norm(label(l)+' '+endpoints(l)).includes(norm(q));if(hit)results.append(lineCard(l));for(const [i,s] of l.stations.entries())if(norm(s).includes(norm(q)))results.append(row(l,s,i));for(const [i,s] of l.branch.entries())if(!l.stations.includes(s)&&norm(s).includes(norm(q)))results.append(row(l,s,i,true));}if(!results.children.length)results.append(N('p',t[22],'muted'));content.append(results);return}
  if(selected){const l=byId.get(selected),hero=color(N('div',undefined,'tx-route-hero'),l);hero.append(N('span',label(l),'tx-route-code'),N('h2',endpoints(l)),N('p',count(l)+' '+t[9]+(l.loop?' · '+t[26]:'')));content.append(B('← '+t[23],reset),hero);
    const route=N('div',undefined,'tx-route');l.stations.forEach((s,i)=>route.append(row(l,s,i)));content.append(route);
    if(l.branch.length){content.append(N('h3',t[28]));const br=N('div',undefined,'tx-route');l.branch.forEach((s,i)=>br.append(row(l,s,i,true)));content.append(br)}
    content.append(A(t[18],l.source));return
  }
  const grid=N('div',undefined,'tx-line-grid');for(const l of current())grid.append(lineCard(l));content.append(grid);
 }
 search.addEventListener('input',()=>{q=search.value.trim();draw()});draw();
 }catch{if(active())target.append(N('p',t[21],'muted'))}
}
window.UAMetro={render};
})();
