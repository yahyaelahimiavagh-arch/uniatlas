'use strict';
(()=>{
const text={
tr:['Tüm hatlar','Metro','Tramvay','Füniküler','Teleferik','Banliyö','Metrobüs','İstasyon veya hat ara…','Hat rehberi','İstasyon','Aktarmalar (yürüme gerekebilir)','Önceki','Sonraki','Resmî ağ haritası','Haritayı aç / kaydet','Resmî haritalar','Şemayı indir','Kapat','Hat kaynağı','Canlı sefer bilgisi değildir. Şematik çizim coğrafi konum göstermez.','Hat veya istasyon seçin','Harita yüklenemedi','Sonuç yok','Tümünü göster','Ağ görünümü','Ek kaynak','Döngü hattı','Ana güzergâh','Seyrantepe kolu','Hatlar'],
en:['All lines','Metro','Tram','Funicular','Cable car','Suburban rail','Metrobus','Search stations or lines…','Line guide','Stations','Connections (walking may be required)','Previous','Next','Official network map','Open / save map','Official maps','Download diagram','Close','Line source','Not live service information. Schematic drawing does not show geographic positions.','Choose a line or station','Map unavailable','No results','Show all','Network overview','Additional source','Circular route','Main route','Seyrantepe branch','Lines'],
fa:['همه خطوط','مترو','تراموا','فونیکولر','تله‌کابین','قطار حومه','متروبوس','جستجوی خط یا ایستگاه…','راهنمای خط','ایستگاه','اتصالات (ممکن است نیاز به پیاده‌روی باشد)','قبلی','بعدی','نقشه رسمی شبکه','باز کردن / ذخیره نقشه','نقشه‌های رسمی','دانلود شماتیک','بستن','منبع خط','اطلاعات لحظه‌ای نیست. نمای شماتیک موقعیت جغرافیایی ایستگاه‌ها را نشان نمی‌دهد.','خط یا ایستگاه را انتخاب کنید','نقشه بارگذاری نشد','نتیجه‌ای یافت نشد','نمایش همه','نمای کلی شبکه','منبع تکمیلی','مسیر حلقه‌ای','مسیر اصلی','شاخه Seyrantepe','خط'],
ar:['كل الخطوط','مترو','ترام','قطار جبلي','تلفريك','قطار الضواحي','متروبوس','ابحث عن خط أو محطة…','دليل الخط','محطة','الربط (قد يتطلب المشي)','السابق','التالي','خريطة الشبكة الرسمية','فتح / حفظ الخريطة','الخرائط الرسمية','تنزيل المخطط','إغلاق','مصدر الخط','ليست معلومات مباشرة. الرسم تخطيطي ولا يمثل المواقع الجغرافية.','اختر خطاً أو محطة','تعذر تحميل الخريطة','لا توجد نتائج','عرض الكل','نظرة عامة على الشبكة','مصدر إضافي','مسار دائري','المسار الرئيسي','فرع Seyrantepe','خطوط']};
const types=['','metro','tram','funicular','cable','rail','brt'];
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
async function data(){if(cache)return cache;const r=await fetch('assets/metro-data.json?v=060');if(!r.ok)throw Error();return cache=await r.json()}
// Deliberately abstract orientation sketch, not station coordinates or a transfer map.
// West and east corridors are inspired by the official network illustration.
const paths={
M1A:[[410,418],[382,392],[343,338],[310,338],[280,365],[239,365],[205,408],[188,445]],
M1B:[[410,418],[382,392],[343,338],[310,338],[275,340],[249,350],[222,350]],
M2:[[410,418],[454,364],[454,282],[465,240],[465,163],[458,110],[480,82]],
M3:[[285,456],[285,411],[252,375],[223,350],[222,289],[224,245],[198,220],[198,174],[160,164],[140,190]],
M4:[[552,403],[575,372],[626,372],[666,400],[755,410],[837,410],[875,428],[923,389],[923,365]],
M5:[[548,349],[579,316],[614,286],[690,286],[760,286],[854,286],[916,286]],
M6:[[465,163],[487,150],[515,133]],
M7:[[492,268],[465,241],[420,230],[390,224],[335,224],[282,248],[224,245]],
M8:[[660,459],[660,387],[716,333],[760,286],[789,255]],
M9:[[255,456],[255,405],[186,328],[186,258],[198,220],[198,195],[167,195]],
M11:[[465,241],[420,220],[396,185],[396,142],[360,102],[240,28],[175,28],[175,95],[135,145],[135,235],[135,350],[111,403]],
T1:[[496,289],[484,319],[454,343],[438,366],[413,376],[377,375],[347,389],[310,411],[262,395],[229,363]],
T2:[[465,260],[469,276],[457,296]],
T3:[[550,405],[574,416],[581,442],[560,452],[540,433],[550,405]],
T4:[[332,388],[351,363],[328,326],[275,295],[260,260],[260,225],[260,175]],
T5:[[454,343],[416,322],[384,310],[367,282],[369,249],[360,222],[345,210]],
T6:[[438,366],[446,401],[425,429],[386,437],[354,442]],
F1:[[465,260],[496,289]],F2:[[454,317],[484,319]],F3:[[454,123],[433,123]],F4:[[515,133],[531,116]],TF1:[[477,226],[491,241]],TF2:[[367,282],[353,266]],
B1:[[111,403],[111,425],[145,459],[241,463],[325,463],[410,448],[438,366],[548,349],[575,372],[599,445],[660,459],[850,459],[917,459],[970,400]],
B2:[[111,403],[74,379],[74,340],[47,302]],MB:[[25,341],[68,390],[111,403],[186,405],[239,405],[305,405],[332,388],[367,343],[416,312],[440,270],[465,241],[514,241],[589,304],[590,363],[599,445]]
};
function overview(lines,t,choose,exporting=false){
 const root=S('svg',{xmlns:'http://www.w3.org/2000/svg',viewBox:'0 0 1000 520',width:1000,height:520,role:exporting?'img':'group','aria-label':t[24]});
 root.append(S('rect',{width:1000,height:510,rx:20,fill:'#f7f9fc'}),S('path',{d:'M528 0 C485 130 565 175 520 280 S520 440 485 510 H565 C610 440 570 385 600 295 S549 140 602 0Z',fill:'#deebf7'}),S('path',{d:'M0 485 Q300 505 490 475 T1000 475 V510 H0Z',fill:'#deebf7'}));
 root.append(S('text',{x:25,y:23,fill:'#54708e','font-size':13,'font-family':'Arial', 'font-weight':700},'EUROPE'),S('text',{x:780,y:23,fill:'#54708e','font-size':13,'font-family':'Arial','font-weight':700},'ASIA'));
 for(const l of lines){const coords=paths[l.id];if(!coords)continue;const d='M'+coords.map(p=>p.join(' ')).join(' L');const group=S('g',{class:'tx-network-line',tabindex:exporting?-1:0,role:'button','aria-label':label(l)+' '+endpoints(l)});group.append(S('title',{},label(l)+' · '+endpoints(l)),S('path',{d,fill:'none',stroke:'#fff','stroke-width':9,'stroke-linejoin':'round','stroke-linecap':'round'}),S('path',{d,fill:'none',stroke:l.color,'stroke-width':5,'stroke-linejoin':'round','stroke-linecap':'round',...(l.type==='brt'?{'stroke-dasharray':'8 4'}:{})}));
 for(const [x,y] of [coords[0],coords.at(-1)])group.append(S('circle',{cx:x,cy:y,r:4,fill:'#fff',stroke:l.color,'stroke-width':2}));
 group.append(S('path',{d,fill:'none',stroke:'transparent','stroke-width':18}));const [x,y]=coords.at(-1);group.append(S('rect',{x:x-17,y:y-10,width:34,height:20,rx:7,fill:l.color,stroke:'#fff','stroke-width':1}),S('text',{x,y:y+4,fill:'#fff','font-size':10,'font-weight':700,'font-family':'Arial','text-anchor':'middle'},l.id));if(!exporting)keyboard(group,()=>choose(l.id));root.append(group);}
 root.append(S('text',{x:500,y:512,fill:'#536579','font-size':10,'font-family':'Arial','text-anchor':'middle'},'UniAtlas · illustrative schematic · not geographic / not a transfer map'));
 return root
}
function exportSvg(lines,t){let root;if(lines.length!==1){root=overview(lines,t,()=>{},true)}else{const l=lines[0],all=[...l.stations,...l.branch.filter(n=>!l.stations.includes(n))],height=100+all.length*32;root=S('svg',{xmlns:'http://www.w3.org/2000/svg',viewBox:'0 0 560 '+height,width:560,height});root.append(S('rect',{width:560,height,fill:'#fff'}),S('text',{x:24,y:34,fill:'#17283c','font-size':21,'font-family':'Arial','font-weight':700},label(l)),S('text',{x:24,y:57,fill:'#536579','font-size':12,'font-family':'Arial'},endpoints(l)),S('path',{d:'M38 80 V'+(80+(l.stations.length-1)*32),stroke:l.color,'stroke-width':5,fill:'none'}));all.forEach((s,i)=>{const y=80+i*32;root.append(S('circle',{cx:38,cy:y,r:6,fill:'#fff',stroke:l.color,'stroke-width':3}),S('text',{x:57,y:y+5,fill:'#17283c','font-size':14,'font-family':'Arial'},s+(i>=l.stations.length?' (branch)':'')))});}
 const url=URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(root)],{type:'image/svg+xml;charset=utf-8'}));const a=N('a');a.href=url;a.download='UniAtlas-'+(lines.length===1?lines[0].id:'Network')+'.svg';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),30000)
}
async function render(target,locale,active){
 const t=text[locale]||text.en;
 try{const d=await data();if(!active())return;
 const byId=new Map(d.lines.map(l=>[l.id,l]));const byStation=new Map();for(const g of d.transfers)for(const k of g)byStation.set(k,g.filter(x=>x!==k));
 let type='',selected='',q='',zoom=1;
 const top=N('section',undefined,'tx-top'),stats=N('div',undefined,'tx-stats');stats.append(N('b',d.lines.length+' '+t[29]),N('span',d.lines.reduce((n,l)=>n+count(l),0)+' '+t[9]));top.append(stats,N('p',t[19],'muted'));target.append(top);
 const search=N('input',undefined,'tx-search');search.type='search';search.placeholder=t[7];search.setAttribute('aria-label',t[7]);target.append(search);
 const chips=N('div',undefined,'tx-chips'),lineChips=N('div',undefined,'tx-chips tx-line-chips');target.append(chips,lineChips);
 const content=N('section',undefined,'tx-content');target.append(content);
 const official=N('details',undefined,'official-map-panel');official.open=true;official.append(N('summary',t[13]));const img=N('img',undefined,'official-network-map');img.alt=t[13];img.loading='lazy';img.referrerPolicy='no-referrer';img.addEventListener('error',()=>{img.hidden=true},{once:true});img.src=d.officialMap;const imgLink=N('a');imgLink.href=d.officialMap;imgLink.target='_blank';imgLink.rel='noopener noreferrer';imgLink.append(img);official.append(imgLink,A(t[14],d.officialMap),A(t[15],d.mapPortal));target.append(official);
 const dialog=N('dialog',undefined,'tx-sheet');dialog.setAttribute('aria-label',t[9]);target.append(dialog);
 const connections=(l,s)=>byStation.get(l.id+':'+s)||[];
 function closeSheet(){if(typeof dialog.close==='function')dialog.close();else dialog.removeAttribute('open')}
 function showStation(l,s,branch=false){
  tactile();dialog.replaceChildren();const head=color(N('div',undefined,'tx-sheet-head'),l);head.append(N('small',label(l)),N('h2',s),N('p',endpoints(l)));dialog.append(head);
  const seq=branch?l.branch:l.stations,i=seq.indexOf(s),prev=i>0?seq[i-1]:l.loop?seq.at(-1):null,next=i<seq.length-1?seq[i+1]:l.loop?seq[0]:null;const nav=N('div',undefined,'tx-adjacent');
  if(prev)nav.append(B(t[11]+' · '+prev,()=>showStation(l,prev,branch)));if(next)nav.append(B(t[12]+' · '+next,()=>showStation(l,next,branch)));if(!branch&&l.branch[0]===s)nav.append(B(t[28]+' · '+l.branch[1],()=>showStation(l,l.branch[1],true)));dialog.append(N('p',t[9]+' '+(i+1)+' / '+seq.length,'muted'),nav);
  const cs=connections(l,s);if(cs.length){dialog.append(N('h3',t[10]));const box=N('div',undefined,'tx-transfer');for(const k of cs){const idx=k.indexOf(':'),id=k.slice(0,idx),name=k.slice(idx+1),other=byId.get(id);if(other)box.append(color(B(label(other)+' · '+name,()=>{closeSheet();choose(id);showStation(other,name,other.branch.includes(name)&&!other.stations.includes(name))},'tx-transfer-button'),other))}dialog.append(box);}
  dialog.append(A(t[18],l.source));const extra=l.additionalSource||(l.id==='M11'?d.m11Additional:null);if(extra)dialog.append(A(t[25],extra));dialog.append(N('p',t[19],'muted'),B(t[17],closeSheet,'tx-close'));if(!dialog.open){if(typeof dialog.showModal==='function')dialog.showModal();else dialog.setAttribute('open','');}
 }
 function current(){return selected?[byId.get(selected)]:d.lines.filter(l=>!type||l.type===type)}
 function choose(id){selected=id;type=byId.get(id)?.type||'';q='';search.value='';zoom=1;tactile();draw();content.scrollIntoView({block:'start',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})}
 function reset(){selected='';type='';q='';search.value='';zoom=1;draw()}
 function row(l,s,i,branch=false){const b=color(B('',()=>showStation(l,s,branch),'tx-stop'),l);const dot=N('span',undefined,'tx-dot');if(connections(l,s).length)dot.classList.add('is-transfer');const body=N('span',undefined,'tx-stop-body');body.append(N('b',s));const cs=connections(l,s);if(cs.length){const badges=N('span',undefined,'tx-badges');for(const id of new Set(cs.map(k=>k.split(':')[0]))){const other=byId.get(id);if(other)badges.append(color(N('small',id,'tx-badge'),other))}body.append(badges)}b.append(N('small',String(i+1).padStart(2,'0'),'tx-index'),dot,body,N('span','›','tx-arrow'));return b}
 function lineCard(l){const b=color(B('',()=>choose(l.id),'tx-line-card'),l);const title=N('div',undefined,'tx-line-card-title');title.append(N('strong',label(l),'tx-code'),N('small',count(l)+' '+t[9]));b.append(title,N('b',endpoints(l),'tx-endpoints'));const s=S('svg',{viewBox:'0 0 160 16','aria-hidden':'true'});s.append(S('path',{d:'M8 8 H152',stroke:l.color,'stroke-width':4,'stroke-linecap':'round',...(l.type==='brt'?{'stroke-dasharray':'7 3'}:{})}));for(let i=0;i<Math.min(8,count(l));i++)s.append(S('circle',{cx:8+i*144/Math.max(1,Math.min(8,count(l))-1),cy:8,r:3.5,fill:'#fff',stroke:l.color,'stroke-width':2}));b.append(s);return b}
 function draw(){
  chips.replaceChildren(...types.map((key,i)=>{const b=B(t[i],()=>{type=key;selected='';q='';search.value='';zoom=1;draw()},'tx-chip');b.setAttribute('aria-pressed',String(key===type));return b}));
  lineChips.replaceChildren(...d.lines.filter(l=>!type||l.type===type).map(l=>{const b=color(B(label(l),()=>choose(l.id),'tx-line-chip'),l);b.setAttribute('aria-pressed',String(l.id===selected));return b}));
  content.replaceChildren();
  if(q){const results=N('div',undefined,'tx-results');for(const l of current()){const hit=norm(label(l)+' '+endpoints(l)).includes(norm(q));if(hit)results.append(lineCard(l));for(const [i,s] of l.stations.entries())if(norm(s).includes(norm(q)))results.append(row(l,s,i));for(const [i,s] of l.branch.entries())if(!l.stations.includes(s)&&norm(s).includes(norm(q)))results.append(row(l,s,i,true));}if(!results.children.length)results.append(N('p',t[22],'muted'));content.append(results);return}
  if(selected){const l=byId.get(selected),hero=color(N('div',undefined,'tx-route-hero'),l);hero.append(N('span',label(l),'tx-route-code'),N('h2',endpoints(l)),N('p',count(l)+' '+t[9]+(l.loop?' · '+t[26]:'')));content.append(B('← '+t[23],reset),hero);
    const route=N('div',undefined,'tx-route');l.stations.forEach((s,i)=>route.append(row(l,s,i)));content.append(route);
    if(l.branch.length){content.append(N('h3',t[28]));const br=N('div',undefined,'tx-route');l.branch.forEach((s,i)=>br.append(row(l,s,i,true)));content.append(br)}
    content.append(B('↓ '+t[16],()=>exportSvg([l],t)),A(t[18],l.source));return
  }
  const mapBox=N('section',undefined,'tx-mapbox');mapBox.append(N('h2',t[24]));const tools=N('div',undefined,'tx-map-tools'),viewport=N('div',undefined,'tx-map-scroll');viewport.tabIndex=0;viewport.setAttribute('aria-label',t[24]);const map=overview(current(),t,choose);const fit=()=>{map.style.width=(zoom*100)+'%';map.style.minWidth=(zoom*600)+'px'};fit();viewport.append(map);tools.append(B('−',()=>{zoom=Math.max(.75,zoom-.25);fit()}),B('+',()=>{zoom=Math.min(2.5,zoom+.25);fit()}),B('↓ '+t[16],()=>exportSvg(current(),t)));mapBox.append(tools,viewport,N('p',t[19],'muted'));content.append(mapBox);
  const grid=N('div',undefined,'tx-line-grid');for(const l of current())grid.append(lineCard(l));content.append(grid);
 }
 search.addEventListener('input',()=>{q=search.value.trim();draw()});draw();
 }catch{if(active())target.append(N('p',t[21],'muted'))}
}
window.UAMetro={render};
})();
