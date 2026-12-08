'use strict';
(() => {
const copy={
tr:['Dil','Sınırlı test','Öğrenci hesabınıza güvenli giriş.','Google ile girişe hazırlan','Giriş sırasında Google Kimlik Hizmetleri ve reCAPTCHA yüklenir. Google cihaz ve bağlantı verilerini işleyebilir. Yalnızca onaylı test hesapları giriş yapabilir.','Gizlilik','Önce güvenlik kontrolünü tamamlayın.','Ardından Google hesabınızı seçin.','Giriş yap','Yeniden başlat','Giriş yaptınız.','Çıkış yap','E-posta ile kayıt henüz etkin değil.','Misafir olarak devam et','Cihazdaki mevcut araç verileri hesabınıza aktarılmaz.','Kontrol ediliyor…','Hesap testi şu anda kullanılamıyor.','Çok fazla istek. Daha sonra yeniden deneyin.','Giriş tamamlanamadı. Yeni bir deneme başlatın.','Çıkış doğrulanamadı. Yeniden deneyin.','Giriş bilgileri hazır.','Oturum sona erdi. Yeni bir deneme başlatın.','İşlem tamamlanıyor…'],
en:['Language','Restricted pilot','Secure access to your student account.','Prepare Google sign-in','Sign-in loads Google Identity Services and reCAPTCHA. Google may process device and connection data. Only approved test accounts may sign in.','Privacy','First complete the security check.','Then select your Google account.','Sign in','Start over','You are signed in.','Sign out','Email registration is not enabled yet.','Continue as a guest','Existing toolkit data on this device is not transferred to your account.','Checking…','Account testing is currently unavailable.','Too many requests. Try again later.','Sign-in could not be completed. Start a new attempt.','Sign-out could not be confirmed. Try again.','Sign-in details are ready.','The challenge expired. Start a new attempt.','Finishing…'],
fa:['زبان','آزمایش محدود','ورود امن به حساب دانشجویی شما.','آماده‌سازی ورود با گوگل','برای ورود، سرویس هویت گوگل و reCAPTCHA بارگذاری می‌شوند. گوگل ممکن است داده‌های دستگاه و اتصال را پردازش کند. فقط حساب‌های آزمایشی تأییدشده مجاز به ورود هستند.','حریم خصوصی','ابتدا بررسی امنیتی را تکمیل کنید.','سپس حساب گوگل خود را انتخاب کنید.','ورود','شروع دوباره','شما وارد شده‌اید.','خروج از حساب','ثبت‌نام با ایمیل هنوز فعال نیست.','ادامه به‌عنوان مهمان','اطلاعات فعلی ابزارهای این دستگاه به حساب شما منتقل نمی‌شود.','در حال بررسی…','آزمایش حساب کاربری فعلاً در دسترس نیست.','تعداد درخواست‌ها زیاد است. بعداً دوباره امتحان کنید.','ورود کامل نشد. تلاش جدیدی آغاز کنید.','خروج تأیید نشد. دوباره امتحان کنید.','اطلاعات ورود آماده است.','مهلت چالش تمام شد. دوباره شروع کنید.','در حال تکمیل…'],
ar:['اللغة','اختبار محدود','دخول آمن إلى حسابك الطلابي.','التحضير للدخول عبر Google','يتم تحميل خدمات الهوية من Google وreCAPTCHA عند الدخول. قد تعالج Google بيانات الجهاز والاتصال. الدخول متاح للحسابات التجريبية المعتمدة فقط.','الخصوصية','أكمل فحص الأمان أولاً.','ثم اختر حساب Google الخاص بك.','تسجيل الدخول','ابدأ من جديد','تم تسجيل الدخول.','تسجيل الخروج','التسجيل بالبريد الإلكتروني غير متاح بعد.','المتابعة كضيف','لا تُنقل بيانات الأدوات الحالية على هذا الجهاز إلى حسابك.','جارٍ التحقق…','اختبار الحساب غير متاح حالياً.','طلبات كثيرة. حاول لاحقاً.','تعذر إكمال الدخول. ابدأ محاولة جديدة.','تعذر تأكيد الخروج. حاول مجدداً.','بيانات الدخول جاهزة.','انتهت صلاحية التحدي. ابدأ من جديد.','جارٍ الإكمال…'],
ru:['Язык','Ограниченный тест','Безопасный вход в студенческий аккаунт.','Подготовить вход через Google','При входе загружаются Google Identity Services и reCAPTCHA. Google может обрабатывать данные устройства и подключения. Вход разрешён только одобренным тестовым аккаунтам.','Конфиденциальность','Сначала пройдите проверку безопасности.','Затем выберите аккаунт Google.','Войти','Начать заново','Вы вошли в аккаунт.','Выйти','Регистрация по электронной почте пока недоступна.','Продолжить как гость','Данные инструментов на этом устройстве не переносятся в аккаунт.','Проверка…','Тестирование аккаунта сейчас недоступно.','Слишком много запросов. Попробуйте позже.','Вход не завершён. Начните новую попытку.','Не удалось подтвердить выход. Повторите попытку.','Данные для входа готовы.','Срок проверки истёк. Начните заново.','Завершение…']
};
const dashboardCopy={
tr:['Doğrulanmış e-posta','Öğrenci araçlarım','Araç verileri bu tarayıcıda kalır; henüz hesabınızla eşitlenmez.','Üniversiteler','Kontrol listesi','Bütçe','Tarihler','Kaydedilenler','Formlar','Hesap güvenliği','Google ile giriş doğrulandı. Bu tarayıcıdaki oturumunuzu aşağıdan kapatabilirsiniz.','UniAtlas’a dön','Hesap'],
en:['Verified email','My student tools','Tool data stays in this browser; it is not synced to your account yet.','Universities','Checklist','Budget','Dates','Saved items','Forms','Account security','Google sign-in verified. You can sign out of this browser below.','Back to UniAtlas','Account'],
fa:['ایمیل تأییدشده','ابزارهای دانشجویی من','اطلاعات ابزارها در همین مرورگر باقی می‌ماند و هنوز با حساب شما همگام نمی‌شود.','دانشگاه‌ها','چک‌لیست','بودجه','تاریخ‌های مهم','ذخیره‌شده‌ها','فرم‌ها','امنیت حساب','ورود با گوگل تأیید شده است. می‌توانید نشست این مرورگر را از پایین ببندید.','بازگشت به UniAtlas','حساب کاربری'],
ar:['بريد إلكتروني مؤكد','أدواتي الطلابية','تبقى بيانات الأدوات في هذا المتصفح ولا تتم مزامنتها مع حسابك بعد.','الجامعات','قائمة المهام','الميزانية','المواعيد','المحفوظات','النماذج','أمان الحساب','تم التحقق من الدخول عبر Google. يمكنك تسجيل الخروج من هذا المتصفح أدناه.','العودة إلى UniAtlas','الحساب'],
ru:['Почта подтверждена','Мои учебные инструменты','Данные инструментов остаются в этом браузере и пока не синхронизируются с аккаунтом.','Университеты','Список дел','Бюджет','Даты','Сохранённое','Формы','Безопасность аккаунта','Вход через Google подтверждён. Ниже можно выйти из аккаунта в этом браузере.','Вернуться в UniAtlas','Аккаунт']
};
const profileCopy={
tr:['Profilim','İsteğe bağlı görünen adınız hesabınıza kaydedilir. Silmek için alanı boş bırakın; e-posta değişmez.','Görünen ad','Kaydet','Ad kaydedildi.','Kaydedilemedi. Adı kontrol edin veya sayfayı yenileyin.'],
en:['My profile','Your optional display name is saved to your account. Leave it blank to remove it; email is unchanged.','Display name','Save','Name saved.','Could not save. Check the name or refresh the page.'],
fa:['پروفایل من','نام نمایشی اختیاری در حساب شما ذخیره می‌شود. برای حذف نام، فیلد را خالی کنید؛ ایمیل تغییر نمی‌کند.','نام نمایشی','ذخیره','نام ذخیره شد.','ذخیره انجام نشد. نام را بررسی کنید یا صفحه را تازه کنید.'],
ar:['ملفي الشخصي','يُحفظ اسم العرض الاختياري في حسابك. اتركه فارغاً لإزالته؛ لا يتغير البريد الإلكتروني.','اسم العرض','حفظ','تم حفظ الاسم.','تعذر الحفظ. تحقق من الاسم أو حدّث الصفحة.'],
ru:['Мой профиль','Необязательное отображаемое имя сохраняется в аккаунте. Оставьте поле пустым, чтобы удалить имя; почта не меняется.','Отображаемое имя','Сохранить','Имя сохранено.','Не удалось сохранить. Проверьте имя или обновите страницу.']
};
const $=id=>document.getElementById(id);
const url=new URL(location.href);
const selected=url.searchParams.get('lang') || (navigator.language||'tr').split('-')[0];
const lang=Object.hasOwn(copy,selected)?selected:'tr',t=copy[lang];
document.documentElement.lang=lang;document.documentElement.dir=['fa','ar'].includes(lang)?'rtl':'ltr';
$('language').value=lang;
$('language').addEventListener('change',()=>{location.assign('student-account.html?lang='+encodeURIComponent($('language').value));});
['language-label','pilot-label','intro','start','consent-note','privacy-link','captcha-label','google-label','submit','restart','signed-in-label','logout','manual-note','guest-link','local-note'].forEach((id,i)=>{$(id).textContent=t[i];});
const d=dashboardCopy[lang];
const routeLinks={universities:'universities',check:'toolkit/check',budget:'toolkit/budget',dates:'toolkit/dates',saved:'toolkit/saved',forms:'forms'};
['verified-label','tools-title','tools-note','tool-universities-label','tool-check-label','tool-budget-label','tool-dates-label','tool-saved-label','tool-forms-label','security-title','security-note'].forEach((id,i)=>{$(id).textContent=d[i];});
for(const [key,route] of Object.entries(routeLinks))$('tool-'+key).href='./?lang='+encodeURIComponent(lang)+'#'+route;
$('guest-link').href='./?lang='+encodeURIComponent(lang);
$('account-privacy').textContent=t[5];
$('account-privacy').href='privacy.html?lang='+encodeURIComponent(lang);
const profileText=profileCopy[lang];
['profile-title','profile-note','display-name-label','profile-save'].forEach((id,i)=>{$(id).textContent=profileText[i];});
let profileCsrf='',profileEmail='';
function showName(account){
  const name=typeof account.display_name==='string'?account.display_name.trim():'';
  $('account-name').textContent=name;$('account-name').hidden=!name;
  $('account-avatar').textContent=Array.from(name||account.email)[0].toLocaleUpperCase(lang);
  $('display-name').value=name;
}
const message=i=>{$('message').textContent=i===null?'':t[i];};
const panels=(guest,provider,account)=>{$('guest-panel').hidden=!guest;$('provider-panel').hidden=!provider;$('account-panel').hidden=!account;$('session-actions').hidden=!account;$('account-shell').className='ua-account-shell'+(account?' ua-dashboard-shell':'');$('manual-note').hidden=account;$('guest-link').textContent=account?d[11]:t[13];$('local-note').hidden=account;};
function clearAccount(){for(const id of ['account-email','account-name','account-avatar'])$(id).textContent='';$('account-name').hidden=true;profileCsrf='';profileEmail='';$('display-name').value='';$('profile-message').textContent='';$('profile-editor').hidden=true;}
let csrf='',credential='',captcha='',deadline=0,busy=false,expiryTimer=0,widget=null;
const clear=()=>{csrf='';credential='';captcha='';deadline=0;clearTimeout(expiryTimer);$('submit').disabled=true;};
const fresh=()=>deadline>Date.now();
const update=()=>{$('submit').disabled=busy||!csrf||!credential||!captcha||!fresh();};
const maybeSubmit=()=>{update();if(!$('submit').disabled)void submitLogin();};
function failure(i){clear();$('google-box').replaceChildren();if(widget!==null){try{window.grecaptcha.enterprise.reset(widget);}catch{}}$('captcha-box').hidden=true;message(i);}
async function api(body){
  const controller=new AbortController(), timer=setTimeout(()=>controller.abort(),20000);
  try{
    const res=await fetch('/api/v1/student-auth.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',headers:{'Content-Type':'application/json'},body:JSON.stringify(body),signal:controller.signal});
    if(!res.ok)throw Object.assign(new Error('request failed'),{status:res.status});
    return await res.json();
  }finally{clearTimeout(timer);}
}
function load(src,ready){
  return new Promise((resolve,reject)=>{
    let finished=false;const s=document.createElement('script');
    const timer=setTimeout(()=>finish(false),15000);
    function finish(ok){if(finished)return;finished=true;clearTimeout(timer);if(!ok)s.remove();ok?resolve():reject(new Error('provider unavailable'));}
    s.async=true;s.src=src;s.onerror=()=>finish(false);s.onload=()=>{try{ready(()=>finish(true));}catch{finish(false);}};
    document.head.append(s);
  });
}
async function status(){
  message(15);
  try{
    const r=await api({action:'status'});
    if(r.account&&typeof r.account.email==='string'&&r.account.email.length>0){
      $('signed-in-label').hidden=false;
      $('account-email').textContent=r.account.email;
      showName(r.account);
      profileEmail=r.account.email;
      profileCsrf=typeof r.profile_csrf==='string'&&/^[a-f0-9]{64}$/.test(r.profile_csrf)?r.profile_csrf:'';
      $('profile-editor').hidden=!profileCsrf;
      panels(false,false,true);
    }
    else if(r.account===null){panels(true,false,false);}
    else throw new Error('bad response');
    message(null);
  }catch(e){clearAccount();panels(false,false,false);$('session-actions').hidden=false;message(e.status===429?17:16);}
}
$('start').addEventListener('click',async()=>{
  if(busy)return;busy=true;$('start').disabled=true;message(15);
  try{
    const c=await api({action:'challenge'});
    if(!/^[a-f0-9]{64}$/.test(c.csrf)||!/^[a-f0-9]{64}$/.test(c.nonce)||typeof c.client_id!=='string'||typeof c.site_key!=='string')throw new Error('bad challenge');
    csrf=c.csrf;deadline=Date.now()+270000;
    panels(false,true,false);
    expiryTimer=setTimeout(()=>failure(21),270000);
    await Promise.all([
      load('https://accounts.google.com/gsi/client',done=>{if(window.google?.accounts?.id)done();}),
      load('https://www.google.com/recaptcha/enterprise.js?render=explicit&hl='+encodeURIComponent(lang),done=>window.grecaptcha.enterprise.ready(done))
    ]);
    if(!fresh())throw new Error('expired');
    widget=window.grecaptcha.enterprise.render($('captcha-box'),{sitekey:c.site_key,size:$('captcha-box').clientWidth<304?'compact':'normal',callback:value=>{if(!fresh()||busy)return;captcha=typeof value==='string'?value:'';maybeSubmit();},'expired-callback':()=>{captcha='';update();},'error-callback':()=>failure(18)});
    window.google.accounts.id.initialize({client_id:c.client_id,nonce:c.nonce,auto_select:false,callback:r=>{if(!fresh()||busy)return;credential=typeof r.credential==='string'?r.credential:'';if(credential)message(20);maybeSubmit();}});
    window.google.accounts.id.renderButton($('google-box'),{theme:'outline',size:'large',text:'continue_with',locale:lang,width:Math.min(320,Math.max(200,$('google-box').clientWidth))});
    message(null);
  }catch(e){panels(false,true,false);failure(e.status===429?17:16);}
  finally{busy=false;maybeSubmit();}
});
async function submitLogin(){
  if(busy||!csrf||!credential||!captcha||!fresh())return;
  busy=true;update();message(22);
  const payload={action:'login',csrf,credential,captcha};clear();$('google-box').replaceChildren();$('captcha-box').hidden=true;
  try{const r=await api(payload);if(r.signed_in!==true)throw new Error('not confirmed');location.reload();}
  catch(e){failure(e.status===429?17:18);}
  finally{payload.csrf='';payload.credential='';payload.captcha='';busy=false;}
}
$('submit').addEventListener('click',submitLogin);
$('restart').addEventListener('click',()=>location.reload());
$('profile-form').addEventListener('submit',async e=>{
  e.preventDefault();
  if(busy||!profileCsrf||!profileEmail||$('account-panel').hidden)return;
  busy=true;$('profile-save').disabled=true;$('display-name').disabled=true;$('logout').disabled=true;
  $('profile-message').textContent=t[22];
  try{
    const r=await api({action:'profile_name',csrf:profileCsrf,display_name:$('display-name').value});
    if(!profileCsrf||!r.account||r.account.email!==profileEmail||typeof r.account.display_name!=='string')throw new Error('not confirmed');
    showName(r.account);$('profile-message').textContent=profileText[4];
  }catch(e){
    if(!profileCsrf)return;
    $('profile-message').textContent=e.status===429?t[17]:profileText[5];
    if(e.status===403||e.status===404){clearAccount();panels(false,false,false);$('session-actions').hidden=false;message(16);}
  }finally{busy=false;$('profile-save').disabled=false;$('display-name').disabled=false;$('logout').disabled=false;}
});
$('logout').addEventListener('click',async()=>{
  if(busy)return;busy=true;$('logout').disabled=true;message(22);
  try{const r=await api({action:'logout'});if(r.signed_out!==true)throw new Error('not confirmed');clearAccount();location.reload();}
  catch{message(19);$('logout').disabled=false;}
  finally{busy=false;}
});
window.addEventListener('pagehide',()=>{clear();clearAccount();});
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
status();
})();
