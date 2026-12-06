'use strict';
(()=>{
const words={
tr:['Tüm hatlar','İstasyon ara…','Şematik hat haritası · ölçekli coğrafi harita değildir.','Resmî haritayı aç / indir','Güncel resmî haritalar','Şemayı indir (SVG)','İstasyonlar','Önceki','Sonraki','Bağlantılar','Hat bilgisi','Ana güzergâh','Seyrantepe kolu','İstasyon seçin','Harita yüklenemedi','Bu şema canlı sefer bilgisi içermez.','Resmî ağ haritası','İstasyon','Kaynaklar','M11 ek kaynak'],
en:['All lines','Search stations…','Schematic line map · not a geographic map to scale.','Open / save official map','Current official maps','Download schematic (SVG)','Stations','Previous','Next','Connections','Line information','Main route','Seyrantepe branch','Select a station','Map unavailable','This diagram does not contain live service information.','Official network map','Station','Sources','M11 additional source'],
fa:['همه خطوط','جستجوی ایستگاه…','نقشه شماتیک خطوط؛ جغرافیایی و مقیاس‌دار نیست.','باز کردن / ذخیره نقشه رسمی','نقشه‌های رسمی به‌روز','دانلود نقشه شماتیک (SVG)','ایستگاه‌ها','ایستگاه قبلی','ایستگاه بعدی','اتصالات','اطلاعات خط','مسیر اصلی','شاخه Seyrantepe','یک ایستگاه انتخاب کنید','نقشه بارگذاری نشد','این نقشه اطلاعات لحظه‌ای حرکت قطار ندارد.','نقشه رسمی شبکه','ایستگاه','منابع','منبع تکمیلی M11'],
ar:['كل الخطوط','ابحث عن محطة…','مخطط خطوط غير جغرافي وغير مقياسي.','فتح / حفظ الخريطة الرسمية','الخرائط الرسمية الحديثة','تنزيل المخطط (SVG)','المحطات','السابق','التالي','الروابط','معلومات الخط','المسار الرئيسي','فرع Seyrantepe','اختر محطة','تعذر تحميل الخريطة','لا يتضمن المخطط معلومات مباشرة عن الخدمة.','خريطة الشبكة الرسمية','المحطة','المصادر','مصدر إضافي M11']};
const ns='http://www.w3.org/2000/svg';
const node=(tag,txt,cls)=>{const e=document.createElement(tag);if(txt!==undefined)e.textContent=txt;if(cls)e.className=cls;return e};
const svg=(tag,attrs={},txt)=>{const n=document.createElementNS(ns,tag);for(const [k,v] of Object.entries(attrs))n.setAttribute(k,String(v));if(txt!==undefined)n.textContent=txt;return n};
const button=(txt,fn,cls)=>{const b=node('button',txt,cls);b.type='button';b.addEventListener('click',fn);return b};
const link=(txt,url)=>{const a=node('a',txt+' ↗','resource-link');a.href=url;a.target='_blank';a.rel='noopener noreferrer';return a};
const normalize=s=>s.toLocaleLowerCase('tr').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/ı/g,'i');
const transfers={
'M1A|Yenikapı':['M1B','M2','Marmaray','T6'],'M1B|Yenikapı':['M1A','M2','Marmaray','T6'],'M2|Yenikapı':['M1A','M1B','Marmaray','T6'],
'M1A|Yenibosna':['M9','Metrobüs'],'M9|Yenibosna':['M1A','Metrobüs'],'M1B|Kirazlı-Bağcılar':['M3'],'M3|Kirazlı-Bağcılar':['M1B'],
'M2|Levent':['M6'],'M6|Levent':['M2'],'M2|Gayrettepe':['M11'],'M11|Gayrettepe':['M2'],'M7|Kağıthane':['M11'],'M11|Kağıthane':['M7'],
'M4|Kozyatağı':['M8'],'M8|Kozyatağı':['M4'],'M8|Bostancı':['Marmaray','YHT'],'M3|İkitelli Sanayi':['M9'],'M9|İkitelli Sanayi':['M3'],
'M3|Mahmutbey':['M7'],'M7|Mahmutbey':['M3'],'M5|Dudullu':['M8'],'M8|Dudullu':['M5'],'M4|Ayrılık Çeşmesi':['Marmaray'],'M5|Üsküdar':['Marmaray'],'M11|Halkalı':['Marmaray']
};
let cached=null;
async function getData(){if(cached)return cached;const r=await fetch('assets/metro-data.json?v=051');if(!r.ok)throw Error();return cached=await r.json()}
function diagram(lines,selectStation,selectLine,exportMode=false){
 const width=1450,rowHeight=145,height=lines.length*rowHeight+38;
 const map=svg('svg',{xmlns:ns,viewBox:'0 0 '+width+' '+height,width,height,role:'img','aria-label':'Istanbul metro line schematic'});
 map.append(svg('rect',{width,height,fill:'#f8fafc'}));
 lines.forEach((line,i)=>{
   const y=32+i*rowHeight,x1=100,x2=width-155,step=(x2-x1)/Math.max(1,line.stations.length-1);
   const g=svg('g',{'font-family':'Arial, sans-serif'});map.append(g);
   const badge=svg('g',{role:'button',tabindex:exportMode?-1:0,'aria-label':line.id,class:'metro-svg-click'});
   badge.append(svg('rect',{x:10,y:y-16,width:70,height:32,rx:9,fill:line.color}),svg('text',{x:45,y:y+5,'text-anchor':'middle',fill:'#fff','font-size':14,'font-weight':700},line.id));g.append(badge);
   if(!exportMode){badge.addEventListener('click',()=>selectLine(line.id));badge.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();selectLine(line.id)}})}
   const track=svg('path',{d:'M'+x1+' '+y+' H'+x2,stroke:line.color,'stroke-width':6,fill:'none','stroke-linecap':'round',class:'metro-svg-click'});g.append(track);if(!exportMode){track.addEventListener('click',()=>selectLine(line.id));const hit=svg('path',{d:'M'+x1+' '+y+' H'+x2,stroke:'transparent','stroke-width':22,fill:'none',class:'metro-svg-click'});hit.addEventListener('click',()=>selectLine(line.id));g.append(hit);}
   function dot(name,x,yy,branch=false){
      const item=svg('g',{role:'button',tabindex:exportMode?-1:0,'aria-label':line.id+' '+name,class:'metro-svg-click'});
      item.append(svg('title',{},name),svg('circle',{cx:x,cy:yy,r:15,fill:'transparent'}),svg('circle',{cx:x,cy:yy,r:5,fill:'#fff',stroke:line.color,'stroke-width':3}),svg('text',{x:x+4,y:yy+13,transform:'rotate(45 '+(x+4)+' '+(yy+13)+')','font-size':10,fill:'#253449'},name));
      if(!exportMode){item.addEventListener('click',()=>selectStation(line,name,branch));item.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();selectStation(line,name,branch)}})}g.append(item)
   }
   line.stations.forEach((name,j)=>dot(name,x1+j*step,y));
   if(line.branch.length){const x=x1+line.stations.indexOf(line.branch[0])*step;g.append(svg('path',{d:'M'+x+' '+y+' V'+(y-21)+' H'+(x+68),stroke:line.color,'stroke-width':5,fill:'none'}));const b=svg('g',{role:'button',tabindex:exportMode?-1:0,'aria-label':line.branch[1],class:'metro-svg-click'});b.append(svg('circle',{cx:x+68,cy:y-21,r:11,fill:'transparent'}),svg('circle',{cx:x+68,cy:y-21,r:5,fill:'#fff',stroke:line.color,'stroke-width':3}),svg('text',{x:x+78,y:y-17,'font-size':10,fill:'#253449'},line.branch[1]));if(!exportMode){b.addEventListener('click',()=>selectStation(line,line.branch[1],true));b.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();selectStation(line,line.branch[1],true)}})}g.append(b)}
 });
 return map
}
function download(lines){
 const map=diagram(lines,()=>{},()=>{},true);
 const url=URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(map)],{type:'image/svg+xml;charset=utf-8'}));
 const a=node('a');a.href=url;a.download='UniAtlas-Metro-'+(lines.length===1?lines[0].id:'Istanbul')+'.svg';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),30000);
}
async function render(target,locale,active){
 const t=words[locale]||words.en;
 try{
 const data=await getData();if(!active())return;
 let selected='',query='',station=null;
 target.append(node('p',t[2],'muted'),node('p',t[15],'muted'));
 const controls=node('div',undefined,'metro-filters'),filter=node('input');filter.type='search';filter.placeholder=t[1];filter.setAttribute('aria-label',t[1]);target.append(filter,controls);
 const info=node('section',undefined,'station-info');info.setAttribute('aria-live','polite');
 const viewport=node('div',undefined,'metro-viewport');viewport.tabIndex=0;viewport.setAttribute('aria-label',t[2]);
 const tools=node('div',undefined,'metro-tools');let zoom=1;
 const changeZoom=delta=>{zoom=Math.max(.65,Math.min(1.8,zoom+delta));const s=viewport.querySelector('svg');if(s)s.style.width=Math.round(1450*zoom)+'px'};
 tools.append(button('−',()=>changeZoom(-.2),'plain-action'),button('+',()=>changeZoom(.2),'plain-action'),button(t[5],()=>download(current()),'plain-action'));
 const list=node('div',undefined,'station-list');target.append(tools,viewport,info,list);
 const official=node('section',undefined,'official-map-panel');official.append(node('h2',t[16]));
 const image=node('img',undefined,'official-network-map');image.src=data.officialMap;image.alt=t[16];image.referrerPolicy='no-referrer';image.loading='lazy';
 image.addEventListener('error',()=>{image.hidden=true;official.append(node('p',t[14],'muted'));},{once:true});
 const anchor=node('a');anchor.href=data.officialMap;anchor.target='_blank';anchor.rel='noopener noreferrer';anchor.append(image);official.append(anchor,link(t[3],data.officialMap),link(t[4],data.mapPortal));
 target.insertBefore(official,target.querySelector('.metro-filters')?.previousElementSibling||controls);
 function current(){return selected?data.lines.filter(l=>l.id===selected):data.lines}
 function showStation(line,name,branch=false){
   station={line,name};info.replaceChildren(node('small',line.id,'line-chip'),node('h2',name),node('p',line.stations[0]+' — '+line.stations.at(-1),'muted'));
   const seq=branch?line.branch:line.stations,idx=seq.indexOf(name);
   if(idx>=0){info.append(node('p',t[17]+' '+(idx+1)+' / '+seq.length));if(idx>0)info.append(button(t[7]+': '+seq[idx-1],()=>showStation(line,seq[idx-1],branch),'plain-action'));if(idx<seq.length-1)info.append(button(t[8]+': '+seq[idx+1],()=>showStation(line,seq[idx+1],branch),'plain-action'));if(!branch&&line.branch[0]===name)info.append(button(t[12]+': '+line.branch[1],()=>showStation(line,line.branch[1],true),'plain-action'));if(branch&&name===line.branch[0])info.append(button(t[11],()=>showStation(line,name,false),'plain-action'))}
   const connections=transfers[line.id+'|'+name];if(connections){info.append(node('p',t[9]+': '+connections.join(' · ')));for(const c of connections.filter(id=>data.lines.some(l=>l.id===id)))info.append(button(c,()=>choose(c),'line-filter'))}
   info.append(link(t[10],line.source));if(line.id==='M11')info.append(link(t[19],data.m11Additional));
   info.classList.remove('station-open');void info.offsetWidth;info.classList.add('station-open');
   info.scrollIntoView({block:'nearest',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
 }
 function choose(id){selected=id;station=null;draw()}
 function draw(){
   controls.replaceChildren(...[['',t[0]],...data.lines.map(l=>[l.id,l.id])].map(([id,label])=>{const b=button(label,()=>choose(id),'line-filter');b.setAttribute('aria-pressed',String(selected===id));if(id)b.style.setProperty('--line-color',data.lines.find(l=>l.id===id).color);return b}));
   const map=diagram(current(),showStation,choose);map.style.width=Math.round(1450*zoom)+'px';viewport.replaceChildren(map);
   if(!station)info.replaceChildren(node('p',t[13],'muted'));
   list.replaceChildren(node('h2',t[6]));
   for(const line of current()){
     const section=node('section',undefined,'line-section');const b=button(line.id+' · '+line.stations[0]+' — '+line.stations.at(-1),()=>choose(line.id),'line-title');b.style.setProperty('--line-color',line.color);section.append(b);
     const names=[...line.stations.map(n=>[n,false]),...line.branch.filter(n=>!line.stations.includes(n)).map(n=>[n,true])].filter(([n])=>!query||normalize(n).includes(normalize(query)));
     if(!names.length)continue;
     for(const [name,branch] of names){if(branch)section.append(node('small',t[12],'muted'));const row=button(name,()=>showStation(line,name,branch),'station-row');row.style.setProperty('--line-color',line.color);section.append(row)}
     list.append(section);
   }
 }
 filter.addEventListener('input',()=>{query=filter.value.trim();draw()});
 draw();
 }catch{if(active())target.append(node('p',t[14],'muted'))}
}
window.UAMetro={render};
})();
