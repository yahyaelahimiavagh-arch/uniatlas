'use strict';
(()=>{
const labels={
tr:['Resmî etkileşimli harita','Yakınlaştır','Uzaklaştır','Sığdır','Tam ekran','Kapat','İndir','Dokunarak veya sürükleyerek haritayı gez; iki parmakla yakınlaştır.','İstasyon noktalarını kullanmak için yakınlaştır.','Bu görselin koordinatları doğrulanmadı; harita salt görüntüleme modunda.','Harita yüklenemedi. Resmî kaynağı açın.','İstasyon seçin','Eşleştirilen istasyon kayıtları','Harita kaynağı','Henüz eşleştirilmemiş istasyonlar hat rehberinden açılabilir.','Seçilen hat üzerinde eşleştirilmiş nokta yok.'],
en:['Official interactive map','Zoom in','Zoom out','Fit','Full screen','Close','Download','Drag to pan; pinch with two fingers to zoom.','Zoom in to activate station hotspots.','Image coordinates not verified; view-only mode.','Map unavailable. Open the official source.','Choose a station','Mapped station records','Map source','Unmapped stations remain available in the line guide.','No mapped hotspots on the selected line.'],
fa:['نقشه تعاملی رسمی','بزرگ‌نمایی','کوچک‌نمایی','اندازه اولیه','تمام‌صفحه','بستن','دانلود','نقشه را بکشید و با دو انگشت بزرگ‌نمایی کنید.','برای فعال شدن نقاط ایستگاه‌ها بزرگ‌نمایی کنید.','مختصات این تصویر هنوز تأیید نشده‌اند؛ نقشه فعلاً فقط قابل مشاهده است.','نقشه بارگذاری نشد؛ منبع رسمی را باز کنید.','ایستگاه را انتخاب کنید','رکوردهای دارای نقطه روی نقشه','منبع نقشه','ایستگاه‌های بدون نقطه از فهرست خطوط قابل انتخاب‌اند.','برای خط انتخاب‌شده هنوز نقطه‌ای ثبت نشده است.'],
ar:['الخريطة الرسمية التفاعلية','تكبير','تصغير','ملاءمة','ملء الشاشة','إغلاق','تنزيل','اسحب الخريطة أو كبّر بإصبعين.','كبّر الخريطة لتفعيل نقاط المحطات.','لم تتحقق إحداثيات هذه الصورة؛ الخريطة للعرض فقط.','تعذر تحميل الخريطة. افتح المصدر الرسمي.','اختر محطة','سجلات المحطات المحددة','مصدر الخريطة','المحطات غير المحددة متاحة في دليل الخطوط.','لا توجد نقاط محددة على الخط المختار.'],ru:["Официальная интерактивная карта","Увеличить","Уменьшить","Вписать","Полноэкранный режим","Закрыть","Скачать","Перетаскивайте карту; масштабируйте двумя пальцами.","Увеличьте масштаб, чтобы активировать точки станций.","Координаты изображения не проверены; только просмотр.","Карта недоступна. Откройте официальный источник.","Выберите станцию","Сопоставленные станции","Источник карты","Несопоставленные станции доступны в справочнике линий.","На выбранной линии нет сопоставленных точек."]};
const missingLabels={
 tr:'Resmî görselde ayrı işareti bulunmayan istasyonlar',
 en:'Stations without an individual marker on the official image',
 fa:'ایستگاه‌های بدون علامت مستقل در تصویر رسمی',
 ar:'محطات بلا علامة مستقلة على الصورة الرسمية',ru:'Станции без отдельной отметки на официальном изображении'
};
const E=(tag,txt,cls)=>{const e=document.createElement(tag);if(txt!==undefined)e.textContent=txt;if(cls)e.className=cls;return e};
const button=(txt,fn,cls='tx-button')=>{const b=E('button',txt,cls);b.type='button';b.addEventListener('click',fn);return b};
const link=(txt,url)=>{const a=E('a',txt,'tx-button');a.href=url;a.target='_blank';a.rel='noopener noreferrer';return a};
function cluster(points,radius=12){
 const groups=[];
 for(const p of points){
   const near=groups.find(g=>Math.hypot(g.x-p.x,g.y-p.y)<=radius);
   if(near)near.points.push(p);else groups.push({x:p.x,y:p.y,points:[p]});
 }
 return groups;
}
function mount(target,locale,data,bundle,onStation){
 const t=labels[locale]||labels.en;
 const byId=new Map(data.lines.map(l=>[l.id,l]));
 const valid=Array.isArray(bundle?.points)&&bundle.width===5315&&bundle.height===3366&&bundle.source===data.officialMap&&bundle.sha256==='387362043c58f2b5614e6d5df9e1e05825fd4068d4572159632a793b7f0a31cb';
 const points=valid?bundle.points.filter(p=>Number.isFinite(p.x)&&Number.isFinite(p.y)&&p.x>=0&&p.x<5315&&p.y>=0&&p.y<3366&&byId.has(p.line)&&[...byId.get(p.line).stations,...byId.get(p.line).branch].includes(p.station)):[];
 const total=data.lines.reduce((n,l)=>n+new Set([...l.stations,...l.branch]).size,0);
 let focused=null,pendingFocus=null,lastPinKey='',zoom=1,installed=false,loaded=false,filter='',groupType='',full=false,dragged=false,suppressUntil=0,prevDistance=0,prevMid=null;
 const box=E('section',undefined,'official-map-viewer'),title=E('h2',t[0]),tools=E('div',undefined,'om-tools'),status=E('p',undefined,'om-status'),help=E('p',t[7],'muted'),coverage=E('p',undefined,'muted');
 const view=E('div',undefined,'om-viewport');view.tabIndex=0;view.setAttribute('aria-label',t[0]);
 const stage=E('div',undefined,'om-stage'),img=E('img',undefined,'om-image'),overlay=E('div',undefined,'om-overlay');
 img.alt=({tr:'İstanbul raylı sistemler ağ haritası',en:'Istanbul rail transit network map',fa:'نقشه شبکه حمل‌ونقل ریلی استانبول',ar:'خريطة شبكة النقل بالسكك الحديدية في إسطنبول',ru:'Карта рельсового транспорта Стамбула'})[locale]||'Istanbul rail transit network map';img.draggable=false;img.referrerPolicy='no-referrer';stage.append(img,overlay);view.append(stage);
 const chooser=E('div',undefined,'om-chooser');chooser.hidden=true;chooser.setAttribute('role','region');
 const download=link('↓ '+t[6],data.officialMap),official=link(t[13]+' ↗',data.officialMap);download.classList.add('ua-map-download');
 const fullButton=button(t[4],()=>toggleFull());
 tools.append(button('−',()=>zoomAt(zoom/1.5), 'tx-button om-zoom'),button('+',()=>zoomAt(zoom*1.5),'tx-button om-zoom'),button(t[3],()=>{zoomAt(1);view.scrollLeft=0;view.scrollTop=0}),fullButton,download,official);
 tools.children[0].setAttribute('aria-label',t[2]);tools.children[1].setAttribute('aria-label',t[1]);
 const missingHost=E('div',undefined,'om-chooser');missingHost.hidden=true;missingHost.setAttribute('role','region');missingHost.setAttribute('aria-label',missingLabels[locale]||missingLabels.en);
 const meta=E('details',undefined,'ua-map-meta');meta.append(E('summary',t[12]),coverage,help,missingHost);status.setAttribute('role','status');box.append(title,view,tools,status,chooser,meta);target.append(box);
 function toggleFull(force){full=typeof force==='boolean'?force:!full;box.classList.toggle('om-full',full);fullButton.textContent=full?t[5]:t[4];requestAnimationFrame(()=>layout());if(full)view.focus({preventScroll:true})}
 box.addEventListener('keydown',e=>{if(e.key==='Escape'&&full){e.preventDefault();toggleFull(false)}});
 function filtered(){return points.filter(p=>filter?p.line===filter:!groupType||byId.get(p.line).type===groupType)}
 function currentTotal(){return data.lines.filter(l=>filter?l.id===filter:!groupType||l.type===groupType).reduce((n,l)=>n+new Set([...l.stations,...l.branch]).size,0)}
 function drawPins(){
   const pp=filtered();const n=currentTotal();coverage.textContent=t[12]+': '+pp.length+' / '+n+(pp.length<n?' · '+t[14]:'');meta.firstChild.textContent=t[12]+' · '+pp.length+' / '+n;
   const covered=new Set(pp.map(p=>p.line+':'+p.station));
   const missing=valid?data.lines.filter(l=>filter?l.id===filter:!groupType||l.type===groupType).flatMap(l=>[...new Set([...l.stations,...l.branch])].filter(s=>!covered.has(l.id+':'+s)).map(station=>({line:l.id,station}))):[];
   missingHost.replaceChildren();missingHost.hidden=!missing.length;
   if(missing.length){missingHost.append(E('h3',missingLabels[locale]||missingLabels.en));for(const p of missing)missingHost.append(button(p.line+' · '+p.station,()=>openPoint(p)));}
   const key=[filter,groupType,loaded,installed,Math.round(stage.clientWidth/150),pp.length,focused?.line,focused?.station].join('|');if(key===lastPinKey)return;lastPinKey=key;
   overlay.replaceChildren();chooser.hidden=true;
   if(!loaded)return;
   if(!installed){status.textContent=t[9];return;}
   if(!pp.length){status.textContent=t[15];return;}
   if(stage.clientWidth<1450){status.textContent=t[8];return;}
   status.textContent='';
   for(const g of cluster(pp,Math.min(42,16*5315/Math.max(1,stage.clientWidth)))){
     const pin=button('',()=>{if(Date.now()<suppressUntil)return;openGroup(g)},'om-pin');
     pin.style.left=(g.x/5315*100)+'%';pin.style.top=(g.y/3366*100)+'%';
     pin.style.setProperty('--pin',byId.get(g.points[0].line).color);
     const name=g.points.map(p=>p.line+' · '+p.station).join(' / ');pin.setAttribute('aria-label',name);pin.title=name;if(focused&&g.points.some(p=>p.line===focused.line&&p.station===focused.station))pin.classList.add('om-focused');
     if(g.points.length>1){pin.classList.add('om-multiple');pin.textContent=String(g.points.length);}
     overlay.append(pin);
   }
 }
 function openPoint(p){chooser.hidden=true;if(full)toggleFull(false);const l=byId.get(p.line);onStation(l,p.station,l.branch.includes(p.station)&&!l.stations.includes(p.station))}
 function openGroup(g){if(g.points.length===1){openPoint(g.points[0]);return;}chooser.replaceChildren(E('h3',t[11]));for(const p of g.points)chooser.append(button(p.line+' · '+p.station,()=>openPoint(p)));chooser.append(button(t[5],()=>{chooser.hidden=true}));chooser.hidden=false;chooser.scrollIntoView({block:'nearest'})}
 function layout(){const width=Math.max(1,view.clientWidth)*zoom;stage.style.width=width+'px';drawPins();if(pendingFocus&&loaded&&installed){const p=pendingFocus;pendingFocus=null;focus(p.id,p.s,p.scroll)}}
 function zoomAt(next,x,y){if(!loaded)return;next=Math.max(1,Math.min(16,next));const r=view.getBoundingClientRect(),px=x===undefined?view.clientWidth/2:x-r.left,py=y===undefined?view.clientHeight/2:y-r.top;
   const oldWidth=stage.clientWidth||view.clientWidth;const fx=(view.scrollLeft+px)/Math.max(1,oldWidth),fy=(view.scrollTop+py)/Math.max(1,oldWidth);
   zoom=next;const width=Math.max(1,view.clientWidth)*zoom;stage.style.width=width+'px';view.scrollLeft=fx*width-px;view.scrollTop=fy*width-py;drawPins();
 }
 const pointers=new Map();
 function distance(a,b){return Math.hypot(a.x-b.x,a.y-b.y)}
 function mid(a,b){return {x:(a.x+b.x)/2,y:(a.y+b.y)/2}}
 view.addEventListener('pointerdown',e=>{
   if(e.pointerType==='mouse'&&e.button!==0)return;
   pointers.set(e.pointerId,{x:e.clientX,y:e.clientY,startX:e.clientX,startY:e.clientY});
   if(pointers.size===1)dragged=false;
   if(pointers.size===2){const [a,b]=pointers.values();prevDistance=distance(a,b);prevMid=mid(a,b);dragged=true;for(const id of pointers.keys())try{view.setPointerCapture(id)}catch{}}
 });
 view.addEventListener('pointermove',e=>{
   const p=pointers.get(e.pointerId);if(!p)return;const dx=e.clientX-p.x,dy=e.clientY-p.y;p.x=e.clientX;p.y=e.clientY;
   if(pointers.size>=2){const [a,b]=pointers.values(),dist=distance(a,b),m=mid(a,b);if(prevDistance>0&&dist>0){zoomAt(zoom*dist/prevDistance,m.x,m.y);if(prevMid){view.scrollLeft+=prevMid.x-m.x;view.scrollTop+=prevMid.y-m.y}}prevDistance=dist;prevMid=m;dragged=true;e.preventDefault();}
   else if(dragged||Math.hypot(p.x-p.startX,p.y-p.startY)>5){dragged=true;try{view.setPointerCapture(e.pointerId)}catch{}view.scrollLeft-=dx;view.scrollTop-=dy;e.preventDefault();}
 },{passive:false});
 function end(e){if(!pointers.has(e.pointerId))return;pointers.delete(e.pointerId);if(dragged)suppressUntil=Date.now()+400;prevDistance=0;prevMid=null;if(!pointers.size)dragged=false;}
 view.addEventListener('pointerup',end);view.addEventListener('pointercancel',end);view.addEventListener('lostpointercapture',end);
 view.addEventListener('click',e=>{if(Date.now()<suppressUntil){e.preventDefault();e.stopPropagation()}},true);
 view.addEventListener('wheel',e=>{if(!loaded||(!e.ctrlKey&&!e.metaKey))return;e.preventDefault();zoomAt(zoom*Math.exp(-e.deltaY*.007),e.clientX,e.clientY)},{passive:false});
 view.addEventListener('keydown',e=>{if(e.key==='+'||e.key==='='){e.preventDefault();zoomAt(zoom*1.5)}else if(e.key==='-'){e.preventDefault();zoomAt(zoom/1.5)}});
 let sourceMode='pinned';
 img.addEventListener('load',()=>{loaded=true;installed=sourceMode==='pinned'&&valid&&img.naturalWidth===5315&&img.naturalHeight===3366;stage.style.aspectRatio=img.naturalWidth+' / '+img.naturalHeight;if(sourceMode!=='remote'){download.href='map-reference.php?download=1'+(installed?'&pinned=1':'');download.removeAttribute('target');download.setAttribute('download','');}layout();});
 img.addEventListener('error',()=>{if(sourceMode==='pinned'){sourceMode='local';installed=false;img.src='map-reference.php?v=063'}else if(sourceMode==='local'){sourceMode='remote';installed=false;img.src=data.officialMap}else{loaded=false;installed=false;overlay.replaceChildren();status.textContent=t[10];}});
 img.src='map-reference.php?v=063&pinned=1';
 if(typeof ResizeObserver!=='undefined'){const ro=new ResizeObserver(()=>{if(!box.isConnected){ro.disconnect();return;}layout()});ro.observe(view);}
 function focus(id,s,scroll=false){const p=points.find(p=>p.line===id&&p.station===s);if(!p)return false;if(!loaded){pendingFocus={id,s,scroll};return true}if(!installed)return false;focused=p;filter=id;groupType='';zoomAt(Math.min(16,Math.max(zoom,2300/Math.max(1,view.clientWidth))));const w=stage.clientWidth;view.scrollLeft=p.x/5315*w-view.clientWidth/2;view.scrollTop=p.y/3366*stage.clientHeight-view.clientHeight/2;lastPinKey='';drawPins();if(scroll)box.scrollIntoView({block:'start',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});return true}
 return {filter(id,type){filter=id||'';groupType=type||'';if(focused&&filter!==focused.line)focused=null;drawPins()},focus,element:box};
}
window.UAOfficialMap={mount,cluster};
})();
