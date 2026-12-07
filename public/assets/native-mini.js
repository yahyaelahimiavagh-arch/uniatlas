/* UniAtlas native Mini App controls — no automatic permissions or personal data upload. */
(function(root){
'use strict';
const words={
 fa:['امکانات تلگرام','افزودن به صفحه اصلی','نمای تمام‌صفحه','خروج از تمام‌صفحه','اشتراک راهنما','دانلود نقشه در تلگرام','ذخیره زبان و نوع مخاطب در تلگرام','بازیابی تنظیمات دستگاه','پاک کردن تنظیمات تلگرام','درخواست ارسال شد؛ نتیجه را در تلگرام بررسی کن.','در این دستگاه در دسترس نیست.','تنظیمات ذخیره شد.','تنظیمات بازیابی شد.','تنظیمات پاک شد.','فقط زبان و نوع مخاطب؛ بدون بودجه، مدارک یا موقعیت مکانی.','تنظیمات ذخیره‌شده‌ای وجود ندارد.'],
 en:['Telegram features','Add to home screen','Enter fullscreen','Exit fullscreen','Share guide','Download map in Telegram','Save language and audience to Telegram','Restore device preferences','Clear Telegram preferences','Request opened; check Telegram for the result.','Unavailable on this device.','Preferences saved.','Preferences restored.','Preferences cleared.','Only language and audience; no budget, documents or location.','No saved preferences.'],
 tr:['Telegram özellikleri','Ana ekrana ekle','Tam ekran','Tam ekrandan çık','Rehberi paylaş','Haritayı Telegram’da indir','Dil ve öğrenci türünü Telegram’a kaydet','Cihaz tercihlerini geri yükle','Telegram tercihlerini sil','İstek açıldı; sonucu Telegram’da kontrol edin.','Bu cihazda kullanılamıyor.','Tercihler kaydedildi.','Tercihler geri yüklendi.','Tercihler silindi.','Yalnızca dil ve öğrenci türü; bütçe, belge veya konum yok.','Kayıtlı tercih yok.'],
 ar:['ميزات تيليغرام','أضف إلى الشاشة الرئيسية','ملء الشاشة','الخروج من ملء الشاشة','شارك الدليل','نزّل الخريطة في تيليغرام','احفظ اللغة ونوع الطالب في تيليغرام','استعد تفضيلات الجهاز','امسح تفضيلات تيليغرام','تم فتح الطلب؛ تحقق من النتيجة في تيليغرام.','غير متاح على هذا الجهاز.','تم حفظ التفضيلات.','تمت استعادة التفضيلات.','تم مسح التفضيلات.','اللغة ونوع الطالب فقط؛ لا ميزانية أو وثائق أو موقع.','لا توجد تفضيلات محفوظة.']
,ru:["Возможности Telegram","Добавить на главный экран","Полноэкранный режим","Выйти из полноэкранного режима","Поделиться руководством","Скачать карту в Telegram","Сохранить язык и тип студента в Telegram","Восстановить настройки устройства","Очистить настройки Telegram","Запрос открыт; проверьте результат в Telegram.","Недоступно на этом устройстве.","Настройки сохранены.","Настройки восстановлены.","Настройки очищены.","Только язык и тип студента; без бюджета, документов или местоположения.","Нет сохранённых настроек."]};
const langs=['fa','en','tr','ar','ru'],audiences=['all','local','international'],key='ua-mini-preferences-v1';
const web=()=>root.Telegram?.WebApp;
function supports(method,version,app=web()){
 return !!(app?.initData&&typeof app.isVersionAtLeast==='function'&&app.isVersionAtLeast(version)&&typeof app[method]==='function');
}
function device(app=web()){
 return app?.initData&&typeof app.isVersionAtLeast==='function'&&app.isVersionAtLeast('9.0')&&['setItem','getItem','removeItem'].every(m=>typeof app.DeviceStorage?.[m]==='function')?app.DeviceStorage:null;
}
function prefs(raw){
 try{const x=JSON.parse(raw);return langs.includes(x?.language)&&audiences.includes(x?.audience)?{language:x.language,audience:x.audience}:null}catch{return null}
}
function publicArticle(slug,base=root.location.href,locale){
 if(typeof slug!=='string'||!/^[a-z0-9-]{1,100}$/.test(slug))return null;
 const u=new URL(base);u.search='';u.hash='';u.searchParams.set('ua_route','article/'+slug);if(langs.includes(locale))u.searchParams.set('lang',locale);return u.href;
}
function shareUrl(url,title){return 'https://t.me/share/url?'+new URLSearchParams({url,text:title});}
function mapDownloadUrl(href,base=root.location.href){
 try{const u=new URL(href,base),b=new URL(base);if(u.origin!==b.origin||u.protocol!=='https:'||!u.pathname.endsWith('/map-reference.php')||u.searchParams.get('download')!=='1')return null;u.hash='';return u.href}catch{return null}
}
function locate(success,error,options){
 const app=web(),m=app?.LocationManager;
 if(app?.initData&&app.isVersionAtLeast?.('8.0')&&typeof m?.init==='function'&&typeof m?.getLocation==='function'){
   try{m.init(()=>{try{if(!m.isLocationAvailable){error();return}m.getLocation(p=>{if(!p||!Number.isFinite(p.latitude)||!Number.isFinite(p.longitude)){error();return}success({coords:{latitude:p.latitude,longitude:p.longitude}})})}catch{error()}});return}catch{error();return}
 }
 if(root.navigator?.geolocation){root.navigator.geolocation.getCurrentPosition(success,error,options);return}
 error();
}
function haptic(){try{const app=web();if(app?.initData&&app.isVersionAtLeast?.('6.1'))app.HapticFeedback?.impactOccurred('light')}catch{}}
function text(locale){return words[locale]||words.en}
function node(tag,value,cls){const n=root.document.createElement(tag);if(value!==undefined)n.textContent=value;if(cls)n.className=cls;return n}
function button(label,fn){const b=node('button',label,'tx-button');b.type='button';b.addEventListener('click',()=>{haptic();fn()});return b}
function article(target,slug,title,locale){
 const url=publicArticle(slug,root.location.href,locale);if(!url)return;
 const w=text(locale);
 const labels={fa:['اشتراک در استوری','اشتراک پیام بومی'],en:['Share to Story','Share native message'],tr:['Hikâyede paylaş','Yerel mesajı paylaş'],ar:['شارك في القصة','شارك رسالة أصلية'],ru:['Поделиться в истории','Поделиться сообщением']}[locale]||['Share to Story','Share native message'];
 const fallback=()=>{const link=shareUrl(url,title);if(supports('openTelegramLink','6.1')){try{web().openTelegramLink(link);return}catch{}}root.open(link,'_blank','noopener,noreferrer')};
 target.append(button('↗ '+w[4],fallback));
 if(supports('shareMessage','8.0')){
   const b=button(labels[1],async()=>{
     b.disabled=true;
     try{
       const r=await root.fetch('prepare-share.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({initData:web().initData,slug,locale})});
       const x=await r.json();if(!r.ok||typeof x.id!=='string')throw Error();
       web().shareMessage(x.id);
     }catch{fallback()}finally{b.disabled=false}
   });target.append(b);
 }
 if(supports('shareToStory','7.8')){
   const media=new URL('story-cover.php',url);media.searchParams.set('slug',slug);media.searchParams.set('lang',locale);
   const b=button(labels[0],()=>{try{web().shareToStory(media.href,{text:Array.from(title+' · UniAtlas').slice(0,180).join('')})}catch{fallback()}});
   root.fetch(media.href,{method:'HEAD'}).then(r=>{if(r.ok&&r.headers.get('Content-Type')?.startsWith('image/jpeg')&&target.isConnected&&target.contains(b))b.hidden=false}).catch(()=>{});
   b.hidden=true;target.append(b);
 }
}
function route(page,locale,aud,restore){
 const d=root.document,w=text(locale),app=web();
 d.querySelectorAll('[data-ua-native-controls]').forEach(n=>n.remove());
 if(page!=='settings'&&page!=='metro')return;
 const host=d.getElementById(page==='settings'?'settings-area':'page-metro');
 if(!host||!app?.initData)return;
 const block=node('section',undefined,'settings-panel');block.dataset.uaNativeControls='1';
 const status=node('p','','muted');status.setAttribute('role','status');
 block.append(node('h3',w[0]));
 const run=(fn)=>{try{fn();status.textContent=w[9]}catch{status.textContent=w[10]}};
 if(page==='settings'&&supports('addToHomeScreen','8.0')){
   const b=button(w[1],()=>run(()=>app.addToHomeScreen()));block.append(b);
   if(supports('checkHomeScreenStatus','8.0'))try{app.checkHomeScreenStatus(s=>{if(s==='added'||s==='unsupported')b.hidden=true})}catch{}
 }
 if(page==='metro'&&supports('requestFullscreen','8.0')&&supports('exitFullscreen','8.0')){
   const b=button(app.isFullscreen?w[3]:w[2],()=>run(()=>app.isFullscreen?app.exitFullscreen():app.requestFullscreen()));
   block.append(b);
   // Label is refreshed on the actual native fullscreen event.
   const sync=()=>{if(!b.isConnected){app.offEvent?.('fullscreenChanged',sync);return}b.textContent=app.isFullscreen?w[3]:w[2]};
   try{app.onEvent?.('fullscreenChanged',sync)}catch{}
 }
 const storage=device(app);
 if(page==='settings'&&storage){
   block.append(node('p',w[14],'muted'),
    button(w[6],()=>{try{storage.setItem(key,JSON.stringify({language:locale,audience:aud}),(err,ok)=>{status.textContent=!err&&ok?w[11]:w[10]})}catch{status.textContent=w[10]}}),
    button(w[7],()=>{try{storage.getItem(key,(err,raw)=>{const p=!err&&prefs(raw);if(p){restore(p);status.textContent=w[12]}else status.textContent=err?w[10]:w[15]})}catch{status.textContent=w[10]}}),
    button(w[8],()=>{try{storage.removeItem(key,(err,ok)=>{status.textContent=!err&&ok?w[13]:w[10]})}catch{status.textContent=w[10]}}));
 }
 if(page==='metro'&&supports('downloadFile','8.0')){
   block.append(button(w[5],()=>{
    const link=d.querySelector('#page-metro a.ua-map-download');
    const url=link&&mapDownloadUrl(link.href);
    if(!url){status.textContent=w[10];return}
    try{app.downloadFile({url,file_name:'Istanbul-official-map.jpg'},()=>{});status.textContent=w[9]}catch{status.textContent=w[10]}
   }));
 }
 if(page==='settings'){
   const labels={fa:['حریم خصوصی','پیشنهاد و پشتیبانی'],en:['Privacy','Feedback & support'],tr:['Gizlilik','Geri bildirim ve destek'],ar:['الخصوصية','الاقتراحات والدعم'],ru:['Конфиденциальность','Отзывы и поддержка']}[locale]||['Privacy','Feedback'];
   block.append(button(labels[0],()=>root.open(new URL('privacy.html',root.location.href).href,'_blank','noopener,noreferrer')),
    button(labels[1],()=>{const u='https://t.me/YahyaElahi';if(supports('openTelegramLink','6.1'))web().openTelegramLink(u);else root.open(u,'_blank','noopener,noreferrer')}));
 }
 if(block.children.length===1)return;
 block.append(status);host.append(block);
}
root.UANative={supports,device,prefs,publicArticle,shareUrl,mapDownloadUrl,locate,haptic,article,route};
})(typeof window!=='undefined'?window:globalThis);
