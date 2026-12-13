'use strict';
(() => {
const copy={
tr:['Dil','Sınırlı test','Öğrenci hesabınıza güvenli giriş.','Google ile girişe hazırlan','Giriş sırasında Google Kimlik Hizmetleri ve reCAPTCHA yüklenir. Google cihaz ve bağlantı verilerini işleyebilir. Yalnızca onaylı test hesapları giriş yapabilir.','Gizlilik','Ardından güvenlik kontrolünü tamamlayın.','Önce Google hesabınızı seçin.','Giriş yap','Yeniden başlat','Giriş yaptınız.','Çıkış yap','E-posta ile kayıt henüz etkin değil.','Misafir olarak devam et','Cihazdaki araç verileri yalnızca açıkça seçtiğiniz eşitlemeyle hesabınıza aktarılır.','Kontrol ediliyor…','Hesap testi şu anda kullanılamıyor.','Çok fazla istek. Daha sonra yeniden deneyin.','Giriş tamamlanamadı. Yeni bir deneme başlatın.','Çıkış doğrulanamadı. Yeniden deneyin.','Giriş bilgileri hazır.','Oturum sona erdi. Yeni bir deneme başlatın.','İşlem tamamlanıyor…'],
en:['Language','Restricted pilot','Secure access to your student account.','Prepare Google sign-in','Sign-in loads Google Identity Services and reCAPTCHA. Google may process device and connection data. Only approved test accounts may sign in.','Privacy','Then complete the security check.','First select your Google account.','Sign in','Start over','You are signed in.','Sign out','Email registration is not enabled yet.','Continue as a guest','Toolkit data on this device is transferred only when you explicitly choose to sync it.','Checking…','Account testing is currently unavailable.','Too many requests. Try again later.','Sign-in could not be completed. Start a new attempt.','Sign-out could not be confirmed. Try again.','Sign-in details are ready.','The challenge expired. Start a new attempt.','Finishing…'],
fa:['زبان','آزمایش محدود','ورود امن به حساب دانشجویی شما.','آماده‌سازی ورود با گوگل','برای ورود، سرویس هویت گوگل و reCAPTCHA بارگذاری می‌شوند. گوگل ممکن است داده‌های دستگاه و اتصال را پردازش کند. فقط حساب‌های آزمایشی تأییدشده مجاز به ورود هستند.','حریم خصوصی','سپس بررسی امنیتی را تکمیل کنید.','ابتدا حساب گوگل خود را انتخاب کنید.','ورود','شروع دوباره','شما وارد شده‌اید.','خروج از حساب','ثبت‌نام با ایمیل هنوز فعال نیست.','ادامه به‌عنوان مهمان','داده‌های ابزارهای این دستگاه فقط با انتخاب صریح همگام‌سازی به حساب شما منتقل می‌شوند.','در حال بررسی…','آزمایش حساب کاربری فعلاً در دسترس نیست.','تعداد درخواست‌ها زیاد است. بعداً دوباره امتحان کنید.','ورود کامل نشد. تلاش جدیدی آغاز کنید.','خروج تأیید نشد. دوباره امتحان کنید.','اطلاعات ورود آماده است.','مهلت چالش تمام شد. دوباره شروع کنید.','در حال تکمیل…'],
ar:['اللغة','اختبار محدود','دخول آمن إلى حسابك الطلابي.','التحضير للدخول عبر Google','يتم تحميل خدمات الهوية من Google وreCAPTCHA عند الدخول. قد تعالج Google بيانات الجهاز والاتصال. الدخول متاح للحسابات التجريبية المعتمدة فقط.','الخصوصية','ثم أكمل فحص الأمان.','اختر حساب Google الخاص بك أولاً.','تسجيل الدخول','ابدأ من جديد','تم تسجيل الدخول.','تسجيل الخروج','التسجيل بالبريد الإلكتروني غير متاح بعد.','المتابعة كضيف','تُنقل بيانات أدوات هذا الجهاز إلى حسابك فقط عند اختيار المزامنة صراحةً.','جارٍ التحقق…','اختبار الحساب غير متاح حالياً.','طلبات كثيرة. حاول لاحقاً.','تعذر إكمال الدخول. ابدأ محاولة جديدة.','تعذر تأكيد الخروج. حاول مجدداً.','بيانات الدخول جاهزة.','انتهت صلاحية التحدي. ابدأ من جديد.','جارٍ الإكمال…'],
ru:['Язык','Ограниченный тест','Безопасный вход в студенческий аккаунт.','Подготовить вход через Google','При входе загружаются Google Identity Services и reCAPTCHA. Google может обрабатывать данные устройства и подключения. Вход разрешён только одобренным тестовым аккаунтам.','Конфиденциальность','Затем пройдите проверку безопасности.','Сначала выберите аккаунт Google.','Войти','Начать заново','Вы вошли в аккаунт.','Выйти','Регистрация по электронной почте пока недоступна.','Продолжить как гость','Данные инструментов этого устройства передаются в аккаунт только при явном выборе синхронизации.','Проверка…','Тестирование аккаунта сейчас недоступно.','Слишком много запросов. Попробуйте позже.','Вход не завершён. Начните новую попытку.','Не удалось подтвердить выход. Повторите попытку.','Данные для входа готовы.','Срок проверки истёк. Начните заново.','Завершение…']
};
const dashboardCopy={
tr:['Doğrulanmış e-posta','Öğrenci araçlarım','Araç verileri bu tarayıcıda kalır; isteğe bağlı hesap aktarımı aşağıdadır.','Üniversiteler','Kontrol listesi','Bütçe','Tarihler','Kaydedilenler','Formlar','Hesap güvenliği','Google ile giriş doğrulandı. Bu tarayıcıdaki oturumunuzu aşağıdan kapatabilirsiniz.','UniAtlas’a dön','Hesap'],
en:['Verified email','My student tools','Tool data stays in this browser; optional account transfer is below.','Universities','Checklist','Budget','Dates','Saved items','Forms','Account security','Google sign-in verified. You can sign out of this browser below.','Back to UniAtlas','Account'],
fa:['ایمیل تأییدشده','ابزارهای دانشجویی من','اطلاعات ابزارها در همین مرورگر باقی می‌ماند؛ انتقال اختیاری به حساب در پایین است.','دانشگاه‌ها','چک‌لیست','بودجه','تاریخ‌های مهم','ذخیره‌شده‌ها','فرم‌ها','امنیت حساب','ورود با گوگل تأیید شده است. می‌توانید نشست این مرورگر را از پایین ببندید.','بازگشت به UniAtlas','حساب کاربری'],
ar:['بريد إلكتروني مؤكد','أدواتي الطلابية','تبقى بيانات الأدوات في هذا المتصفح؛ النقل الاختياري إلى الحساب أدناه.','الجامعات','قائمة المهام','الميزانية','المواعيد','المحفوظات','النماذج','أمان الحساب','تم التحقق من الدخول عبر Google. يمكنك تسجيل الخروج من هذا المتصفح أدناه.','العودة إلى UniAtlas','الحساب'],
ru:['Почта подтверждена','Мои учебные инструменты','Данные инструментов остаются в браузере; необязательный перенос в аккаунт ниже.','Университеты','Список дел','Бюджет','Даты','Сохранённое','Формы','Безопасность аккаунта','Вход через Google подтверждён. Ниже можно выйти из аккаунта в этом браузере.','Вернуться в UniAtlas','Аккаунт']
};
const profileCopy={
tr:['Profilim','İsteğe bağlı görünen adınız hesabınıza kaydedilir. Silmek için alanı boş bırakın; e-posta değişmez.','Görünen ad','Kaydet','Ad kaydedildi.','Kaydedilemedi. Adı kontrol edin veya sayfayı yenileyin.'],
en:['My profile','Your optional display name is saved to your account. Leave it blank to remove it; email is unchanged.','Display name','Save','Name saved.','Could not save. Check the name or refresh the page.'],
fa:['پروفایل من','نام نمایشی اختیاری در حساب شما ذخیره می‌شود. برای حذف نام، فیلد را خالی کنید؛ ایمیل تغییر نمی‌کند.','نام نمایشی','ذخیره','نام ذخیره شد.','ذخیره انجام نشد. نام را بررسی کنید یا صفحه را تازه کنید.'],
ar:['ملفي الشخصي','يُحفظ اسم العرض الاختياري في حسابك. اتركه فارغاً لإزالته؛ لا يتغير البريد الإلكتروني.','اسم العرض','حفظ','تم حفظ الاسم.','تعذر الحفظ. تحقق من الاسم أو حدّث الصفحة.'],
ru:['Мой профиль','Необязательное отображаемое имя сохраняется в аккаунте. Оставьте поле пустым, чтобы удалить имя; почта не меняется.','Отображаемое имя','Сохранить','Имя сохранено.','Не удалось сохранить. Проверьте имя или обновите страницу.']
};
const academicCopy={
tr:['Öğrenim profilim','Tüm alanlar isteğe bağlıdır ve hesabınızda saklanır. Öğrencilik doğrulaması değildir; yerel araç verileri aktarılmaz.','Bilgileri aç','Üniversite','Bölüm / program','Öğrenim düzeyi','Tercih edilen dil','Seçilmedi','Ön lisans','Lisans','Yüksek lisans','Doktora','Diğer','Bilgileri kaydet','Alanları temizle','Bilgiler kaydedildi.','Öğrenim profili şu anda kullanılamıyor.','Kaydedilemedi. Alanları kontrol edip tekrar deneyin.','Alanlar temizlendi. Silmek için kaydedin.','Önceki üniversite artık listede yok; değiştirmek veya temizlemek için seçin.'],
en:['My academic profile','All fields are optional and stored in your account. This does not verify enrollment; local toolkit data is not transferred.','Open academic details','University','Program / field','Degree level','Preferred language','Not selected','Associate','Bachelor','Master','Doctorate','Other','Save details','Clear fields','Details saved.','Academic profile is currently unavailable.','Could not save. Check the fields and try again.','Fields cleared. Save to remove stored details.','Your previous university is no longer listed; select another or clear it.'],
fa:['پروفایل تحصیلی من','تمام فیلدها اختیاری هستند و در حساب شما ذخیره می‌شوند. این اطلاعات تأیید دانشجویی نیستند و داده‌های ابزارهای محلی منتقل نمی‌شوند.','باز کردن اطلاعات تحصیلی','دانشگاه','رشته تحصیلی','مقطع تحصیلی','زبان ترجیحی','انتخاب نشده','کاردانی','کارشناسی','کارشناسی ارشد','دکتری','سایر','ذخیره اطلاعات','خالی کردن فیلدها','اطلاعات ذخیره شد.','پروفایل تحصیلی فعلاً در دسترس نیست.','ذخیره ناموفق بود؛ فیلدها را بررسی و دوباره امتحان کنید.','فیلدها خالی شدند؛ برای حذف اطلاعات ذخیره‌شده دکمه ذخیره را بزنید.','دانشگاه قبلی دیگر در فهرست نیست؛ آن را تغییر دهید یا پاک کنید.'],
ar:['ملفي الدراسي','كل الحقول اختيارية وتُحفظ في حسابك. لا تثبت التسجيل الجامعي ولا تُنقل بيانات الأدوات المحلية.','فتح البيانات الدراسية','الجامعة','التخصص','الدرجة الدراسية','اللغة المفضلة','غير محدد','دبلوم','بكالوريوس','ماجستير','دكتوراه','أخرى','حفظ البيانات','إفراغ الحقول','تم حفظ البيانات.','الملف الدراسي غير متاح حالياً.','تعذر الحفظ؛ تحقق من الحقول وحاول مجدداً.','تم إفراغ الحقول. احفظ لحذف البيانات المخزنة.','الجامعة السابقة غير مدرجة؛ اختر جامعة أخرى أو امسحها.'],
ru:['Мой учебный профиль','Все поля необязательны и сохраняются в аккаунте. Это не подтверждение зачисления; локальные данные не передаются.','Открыть учебные данные','Университет','Специальность','Уровень обучения','Предпочтительный язык','Не выбрано','Младшая степень','Бакалавриат','Магистратура','Докторантура','Другое','Сохранить данные','Очистить поля','Данные сохранены.','Учебный профиль сейчас недоступен.','Не удалось сохранить. Проверьте поля и повторите попытку.','Поля очищены. Сохраните, чтобы удалить данные.','Прежнего университета нет в списке; выберите другой или очистите поле.']
};
const handoffCopy={
tr:['Üniversitemin hizmetleri','Üniversite profilini aç','Bu tarayıcının üniversite seçimini değiştir ve ana sayfaya dön','Hesapta kayıtlı üniversitenizi bu tarayıcıdaki My UniAtlas seçimi olarak kullanabilirsiniz. Mevcut yerel seçiminiz değiştirilir ve çıkıştan sonra da kalır. Diğer veriler aktarılmaz.','Tarayıcı seçimi kaydedilemedi.'],
en:['My university services','Open university profile','Replace this browser’s university selection and return home','Use your saved account university as the My UniAtlas selection in this browser. It replaces the current local selection and remains after sign-out. No other data is transferred.','Could not save the browser selection.'],
fa:['خدمات دانشگاه من','مشاهده پروفایل دانشگاه','جایگزینی دانشگاه این مرورگر و بازگشت به خانه','می‌توانید دانشگاه ذخیره‌شده در حساب را به‌عنوان دانشگاه My UniAtlas در همین مرورگر انتخاب کنید. انتخاب محلی قبلی جایگزین می‌شود و پس از خروج باقی می‌ماند. هیچ داده دیگری منتقل نمی‌شود.','ذخیره انتخاب در مرورگر انجام نشد.'],
ar:['خدمات جامعتي','فتح ملف الجامعة','استبدال اختيار الجامعة في هذا المتصفح والعودة للرئيسية','يمكنك استخدام الجامعة المحفوظة في حسابك كاختيار My UniAtlas في هذا المتصفح. يحل محل الاختيار المحلي ويبقى بعد تسجيل الخروج. لا تُنقل بيانات أخرى.','تعذر حفظ اختيار المتصفح.'],
ru:['Услуги моего университета','Открыть профиль университета','Заменить выбор университета в браузере и вернуться на главную','Используйте университет из аккаунта в My UniAtlas этого браузера. Текущий локальный выбор заменится и останется после выхода. Другие данные не передаются.','Не удалось сохранить выбор в браузере.']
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
function accountToolHref(route){return './?'+new URLSearchParams({lang,ua_account_entry:route}).toString()+'#'+route;}
for(const [key,route] of Object.entries(routeLinks))$('tool-'+key).href=accountToolHref(route);
$('tool-grade-label').textContent=({"tr":"Not hesaplayıcı","en":"Grade calculator","fa":"محاسبه‌گر نمره","ar":"حاسبة الدرجات","ru":"Калькулятор оценок"})[lang];
$('tool-grade').href='grade-calculator.html?'+new URLSearchParams({lang,from:'account'}).toString();
$('tool-gpa-label').textContent=({"tr":"GPA ve AKTS hesaplayıcı","en":"GPA & ECTS calculator","fa":"محاسبه معدل GPA و AKTS","ar":"حاسبة المعدل GPA و ECTS","ru":"Калькулятор GPA и ECTS"})[lang];
$('tool-gpa').href='gpa-calculator.html?'+new URLSearchParams({lang,from:'account'}).toString();
$('guest-link').href='./?lang='+encodeURIComponent(lang);
$('account-privacy').textContent=t[5];
$('account-privacy').href='privacy.html?lang='+encodeURIComponent(lang);
const profileText=profileCopy[lang];
['profile-title','profile-note','display-name-label','profile-save'].forEach((id,i)=>{$(id).textContent=profileText[i];});
const ac=academicCopy[lang];
['academic-title','academic-note','academic-load','academic-university-label','academic-program-label','academic-degree-label','academic-locale-label'].forEach((id,i)=>{$(id).textContent=ac[i];});
$('academic-save').textContent=ac[13];$('academic-clear').textContent=ac[14];
const academicFields={university_id:'academic-university',program_name:'academic-program',degree_level:'academic-degree',preferred_locale:'academic-locale'};
const academicDegrees=['associate','bachelor','master','doctorate','other'];
const academicLocales=[['tr','Türkçe'],['en','English'],['fa','فارسی'],['ar','العربية'],['ru','Русский']];
let academicLoaded=false,academicUniversities=[],savedUniversity='';
const dashboardLogos={"istanbul-medeniyet":"assets/university-logos/istanbul-medeniyet-524dd0ef1e00.png","istanbul":"assets/university-logos/istanbul-3fd0b86e7c11.png","cerrahpasa":"assets/university-logos/cerrahpasa-2a727d4e29b0.png","marmara":"assets/university-logos/marmara-e580274a5b3b.png","tau":"assets/university-logos/tau-efc26a3a5a6d.png","ytu":"assets/university-logos/ytu-55440862668a.png","altinbas":"assets/university-logos/altinbas-2eab3064bb2a.png","beykoz":"assets/university-logos/beykoz-645c4af6976c.png","biruni":"assets/university-logos/biruni-9b148e62e5b4.png","fsm":"assets/university-logos/fsm-0deba7cbc5f4.png","halic":"assets/university-logos/halic-3287eb84b458.png","ibn-haldun":"assets/university-logos/ibn-haldun-0de756442436.png","29-mayis":"assets/university-logos/29-mayis-4e595b8831eb.png","arel":"assets/university-logos/arel-5e2cca2ad884.png","atlas":"assets/university-logos/atlas-e2831fb7f0ff.png","aydin":"assets/university-logos/aydin-72d45fc2f270.png","bilgi":"assets/university-logos/bilgi-b11842028a43.png","nisantasi":"assets/university-logos/nisantasi-5333db54f52e.png","istun":"assets/university-logos/istun-34a6cc8eb78c.png","topkapi":"assets/university-logos/topkapi-32da5dfa7b87.png","istinye":"assets/university-logos/istinye-e00d58f621d6.png","koc":"assets/university-logos/koc-2adc06aa7b65.png","ozyegin":"assets/university-logos/ozyegin-b81542bc497f.png","sabanci":"assets/university-logos/sabanci-3c997c5ce693.png","adiguzel":"assets/university-logos/adiguzel-d080ce3bd9f3.png","issb":"assets/university-logos/issb-71067af43560.png","sisli":"assets/university-logos/sisli-886fa7568999.png","tju":"assets/university-logos/tju-b69dcfcb0b08.png"};
const overviewText={
tr:['Profilin','Kaydedilen isteğe bağlı alanlar','Bilgiler henüz yüklenmedi.','Üniversiten','Üniversiteyi aç','Hoş geldin','Üniversite seçmek için öğrenim bilgilerini aç.'],
en:['Your profile','Saved optional fields','Details are not available yet.','Your university','Open university','Welcome','Open academic details to select a university.'],
fa:['پروفایل شما','فیلدهای اختیاری ذخیره‌شده','اطلاعات هنوز در دسترس نیست.','دانشگاه شما','مشاهده دانشگاه','خوش آمدید','برای انتخاب دانشگاه، اطلاعات تحصیلی را باز کنید.'],
ar:['ملفك الشخصي','الحقول الاختيارية المحفوظة','البيانات غير متاحة بعد.','جامعتك','فتح الجامعة','أهلاً بك','افتح البيانات الدراسية لاختيار الجامعة.'],
ru:['Ваш профиль','Сохранённые необязательные поля','Данные пока недоступны.','Ваш университет','Открыть университет','Добро пожаловать','Откройте учебные данные, чтобы выбрать университет.']
}[lang];
const settingsLabel={tr:'Hesap ayarları',en:'Account settings',fa:'تنظیمات حساب',ar:'إعدادات الحساب',ru:'Настройки аккаунта'}[lang];
$('settings-summary').textContent=settingsLabel;
let overviewProfile=null,overviewUniversity=null,overviewName='';
$('overview-title').textContent=overviewText[0];
$('overview-university-label').textContent=overviewText[3];
$('overview-link').textContent=overviewText[4];
function renderOverview(){
  const p=overviewProfile,u=overviewUniversity;
  const count=p?Number(!!overviewName)+Number(!!u)+Number(!!p.program_name)+Number(academicDegrees.includes(p.degree_level))+Number(academicLocales.some(x=>x[0]===p.preferred_locale)):null;
  $('completion-count').textContent=count===null?'':(count*20)+'%';
  $('completion-progress').hidden=count===null;
  $('completion-progress').value=count===null?0:count;
  $('overview-note').textContent=count===null?overviewText[2]:overviewText[1]+(!u?' · '+overviewText[6]:'');
  $('overview-university').hidden=!u;
  $('overview-university-name').textContent=u?u.name:'';
  $('overview-program').textContent=u&&p.program_name?p.program_name:'';
  $('overview-degree').textContent=u&&academicDegrees.includes(p.degree_level)?ac[8+academicDegrees.indexOf(p.degree_level)]:'';
  $('overview-locale').textContent=u?(academicLocales.find(x=>x[0]===p.preferred_locale)?.[1]||''):'';
  $('overview-link').href=accountToolHref(u?'university/'+u.id:'universities');
  $('overview-monogram').textContent=u?Array.from(u.name).slice(0,2).join('').toLocaleUpperCase(lang):'';
  const img=$('overview-logo'),logo=u&&Object.hasOwn(dashboardLogos,u.id)?dashboardLogos[u.id]:'';
  img.hidden=true;$('overview-monogram').hidden=false;img.onload=null;img.onerror=null;
  if(logo){
    img.onload=()=>{if(overviewUniversity?.id===u.id){img.hidden=false;$('overview-monogram').hidden=true;}};
    img.onerror=()=>{img.hidden=true;$('overview-monogram').hidden=false;};
    img.src=logo;
  }else img.removeAttribute?.('src');
}
function setOverview(p,u){
  if(!p||Object.keys(p).length!==4||Object.keys(academicFields).some(k=>!Object.hasOwn(p,k)||(p[k]!==null&&typeof p[k]!=='string')))return;
  overviewProfile=p;
  overviewUniversity=u&&typeof u.id==='string'&&u.id===p.university_id&&/^[a-z0-9-]{1,60}$/.test(u.id)&&typeof u.name==='string'&&u.name.length>0&&u.name.length<=300?u:null;
  renderOverview();
}
const handoff=handoffCopy[lang];
['handoff-title','handoff-profile','handoff-apply','handoff-note'].forEach((id,i)=>{$(id).textContent=handoff[i];});
function renderHandoff(id){
  const entry=academicUniversities.find(x=>x.id===id);
  savedUniversity=entry?entry.id:'';
  $('academic-handoff').hidden=!savedUniversity;
  $('handoff-university').textContent=entry?entry.name:'';
  $('handoff-profile').href=accountToolHref(entry?'university/'+entry.id:'universities');
  $('handoff-message').textContent='';
}
function options(id,entries){
  const select=$(id);select.replaceChildren();
  for(const [value,label] of [['',ac[7]],...entries]){const o=document.createElement('option');o.value=value;o.textContent=label;select.append(o);}
}
function academicReset(){
  academicLoaded=false;academicUniversities=[];renderHandoff(null);$('academic-editor').hidden=true;$('academic-form').hidden=true;$('academic-load').hidden=false;
  $('academic-message').textContent='';$('academic-university').replaceChildren();
  for(const id of Object.values(academicFields))$(id).value='';
}
function academicFill(p){
  if(!p||Object.keys(p).length!==4||Object.keys(academicFields).some(k=>!Object.hasOwn(p,k)||(p[k]!==null&&typeof p[k]!=='string')))throw new Error('invalid profile');
  const missing=p.university_id&&!academicUniversities.some(x=>x.id===p.university_id);
  options('academic-university',academicUniversities.map(x=>[x.id,x.name]).concat(missing?[[p.university_id,p.university_id+' — '+ac[19]]]:[]));
  options('academic-degree',academicDegrees.map((x,i)=>[x,ac[i+8]]));options('academic-locale',academicLocales);
  for(const [k,id] of Object.entries(academicFields))$(id).value=p[k]||'';
  return missing;
}
function academicBusy(on){
  busy=on;
  for(const id of [...Object.values(academicFields),'academic-load','academic-save','academic-clear','handoff-apply','profile-save','display-name','logout','sessions-load','sessions-others','sessions-all','export-download','delete-start','delete-cancel','sync-load','sync-upload','sync-download','sync-clear','auto-sync-toggle','avatar-start','avatar-cancel','avatar-clear','assistant-load','assistant-save'])$(id).disabled=on;
}
const sessionText={
tr:['Aktif oturumlar','Yalnızca bu hesaba ait geçerli oturumlar ve tarihleri. Cihaz türü kaydedilmez.','Oturumları göster / yenile','Diğer oturumları kapat','Tüm oturumları kapat','Bu oturum','Diğer oturum','Oluşturulma','Bitiş','Diğer mevcut oturumlar kapatılsın mı?','Bu oturum dahil tüm mevcut oturumlar kapatılsın mı?','Diğer oturumlar kapatıldı. Listeyi yenileyebilirsiniz.','İşlem tamamlanamadı.','İlk 100 oturum gösteriliyor.'],
en:['Active sessions','Only valid sessions for this account and their dates. Device type is not recorded.','Show / refresh sessions','Sign out other sessions','Sign out all sessions','Current session','Other session','Created','Expires','Sign out all other existing sessions?','Sign out all existing sessions, including this one?','Other sessions signed out. You can refresh the list.','Action could not be completed.','Showing the first 100 sessions.'],
fa:['نشست‌های فعال','فقط نشست‌های معتبر همین حساب و تاریخ آن‌ها. نوع دستگاه ثبت نمی‌شود.','نمایش / تازه‌سازی نشست‌ها','خروج از سایر نشست‌ها','خروج از تمام نشست‌ها','نشست فعلی','نشست دیگر','زمان ایجاد','زمان انقضا','از سایر نشست‌های موجود خارج شوید؟','از تمام نشست‌های موجود از جمله نشست فعلی خارج شوید؟','سایر نشست‌ها بسته شدند. می‌توانید فهرست را تازه‌سازی کنید.','عملیات کامل نشد.','۱۰۰ نشست اول نمایش داده می‌شوند.'],
ar:['الجلسات النشطة','الجلسات الصالحة لهذا الحساب وتواريخها فقط. لا يتم تسجيل نوع الجهاز.','عرض / تحديث الجلسات','إنهاء الجلسات الأخرى','إنهاء كل الجلسات','الجلسة الحالية','جلسة أخرى','الإنشاء','الانتهاء','إنهاء الجلسات الأخرى الحالية؟','إنهاء كل الجلسات الحالية بما فيها هذه الجلسة؟','تم إنهاء الجلسات الأخرى. يمكنك تحديث القائمة.','تعذر إكمال العملية.','عرض أول 100 جلسة.'],
ru:['Активные сеансы','Только действующие сеансы этого аккаунта и их даты. Тип устройства не записывается.','Показать / обновить сеансы','Завершить другие сеансы','Завершить все сеансы','Текущий сеанс','Другой сеанс','Создан','Истекает','Завершить остальные существующие сеансы?','Завершить все существующие сеансы, включая текущий?','Другие сеансы завершены. Можно обновить список.','Не удалось завершить действие.','Показаны первые 100 сеансов.']
}[lang];
['sessions-title','sessions-note','sessions-load','sessions-others','sessions-all'].forEach((id,i)=>{$(id).textContent=sessionText[i];});
let sessionsLoaded=false,otherSessions=false;
function resetSessions(){
  sessionsLoaded=false;otherSessions=false;$('sessions-list').replaceChildren();$('sessions-list').hidden=true;$('sessions-controls').hidden=true;$('sessions-message').textContent='';
}
function sessionDate(value){
  if(typeof value!=='string'||!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/.test(value)||!Number.isFinite(Date.parse(value)))throw new Error('invalid date');
  return new Intl.DateTimeFormat(lang,{dateStyle:'medium',timeStyle:'short'}).format(new Date(value));
}
function showSessions(r){
  if(!Array.isArray(r.sessions)||r.sessions.length<1||r.sessions.length>100||typeof r.truncated!=='boolean'||r.sessions.filter(x=>x?.current===true).length!==1)throw new Error('invalid sessions');
  const rows=r.sessions.map(x=>{
    if(!x||Object.keys(x).length!==3||typeof x.current!=='boolean')throw new Error('invalid session');
    const li=document.createElement('li');const label=document.createElement('strong');const dates=document.createElement('span');
    label.textContent=sessionText[x.current?5:6];dates.textContent=sessionText[7]+': '+sessionDate(x.created_at)+' · '+sessionText[8]+': '+sessionDate(x.expires_at);
    li.append(label,dates);return li;
  });
  $('sessions-list').replaceChildren(...rows);$('sessions-list').hidden=false;
  sessionsLoaded=true;otherSessions=r.truncated||r.sessions.length>1;$('sessions-controls').hidden=false;$('sessions-others').hidden=!otherSessions;
  $('sessions-message').textContent=r.truncated?sessionText[13]:'';
}
async function sessionAction(action){
  if(busy||!profileCsrf||$('account-panel').hidden)return;
  if(action!=='sessions_list'){
    if(!sessionsLoaded||(action==='sessions_revoke_others'&&!otherSessions))return;
    if(!window.confirm(sessionText[action==='sessions_revoke_all'?10:9]))return;
  }
  const current=profileCsrf;academicBusy(true);resetSessions();$('sessions-message').textContent=t[15];
  try{
    const r=await api({action,csrf:current});
    if(profileCsrf!==current)return;
    if(action==='sessions_list')showSessions(r);
    else{
      if(r.revoked!==true||r.signed_out!==(action==='sessions_revoke_all'))throw new Error('not confirmed');
      if(r.signed_out){clearAccount();panels(false,false,false);location.reload();}
      else $('sessions-message').textContent=sessionText[11];
    }
  }catch(e){
    if(profileCsrf!==current)return;
    if(e.status===403||e.status===404){clearAccount();panels(false,false,false);$('session-actions').hidden=false;message(16);}
    else $('sessions-message').textContent=e.status===429?t[17]:sessionText[12];
  }finally{academicBusy(false);}
}
$('sessions-load').addEventListener('click',()=>sessionAction('sessions_list'));
$('sessions-others').addEventListener('click',()=>sessionAction('sessions_revoke_others'));
$('sessions-all').addEventListener('click',()=>sessionAction('sessions_revoke_all'));
const exportText={"tr":["Hesap verilerim","Sunucuda saklanan hesabınızın, öğrenim bilgilerinizin, bulut araç kopyanızın, Google fotoğraf adresinizin ve ilk 100 oturum kaydının JSON kopyasını alın. Dosya kişisel bilgiler içerir. Yerel tarayıcı, Telegram, Google, günlükler ve yedekler dahil değildir.","JSON dosyasını indir","İndirme istendi. Dosyayı güvenli saklayın.","Veriler indirilemedi. Tekrar deneyin."],"en":["My account data","Download a JSON copy of your server account, academic profile, cloud toolkit, Google picture URL and up to 100 session records. The file contains personal information. Browser-local data, Telegram, Google, logs and backups are not included.","Download JSON","Download requested. Keep the file secure.","Could not download data. Try again."],"fa":["اطلاعات حساب من","نسخه JSON حساب روی سرور، اطلاعات تحصیلی، نسخه ابری ابزارها، آدرس عکس گوگل و حداکثر ۱۰۰ رکورد نشست را دریافت کنید. فایل حاوی اطلاعات شخصی است. داده‌های محلی مرورگر، تلگرام، گوگل، لاگ‌ها و پشتیبان‌ها در آن نیستند.","دریافت فایل JSON","درخواست دانلود انجام شد. فایل را در جای امن نگه دارید.","دریافت اطلاعات موفق نبود. دوباره تلاش کنید."],"ar":["بيانات حسابي","نزّل نسخة JSON من حسابك على الخادم وملفك الدراسي ونسخة الأدوات السحابية ورابط صورة Google وحتى 100 سجل جلسة. يحتوي الملف على معلومات شخصية. لا يشمل بيانات المتصفح المحلية أو Telegram أو Google أو السجلات أو النسخ الاحتياطية.","تنزيل JSON","طُلب التنزيل. احتفظ بالملف بأمان.","تعذر تنزيل البيانات. حاول مجدداً."],"ru":["Мои данные","Скачайте JSON-копию данных аккаунта на сервере, учебного профиля, облачных инструментов, URL фотографии Google и до 100 записей сеансов. Файл содержит личные данные. Локальные данные браузера, Telegram, Google, журналы и резервные копии не включены.","Скачать JSON","Загрузка запрошена. Храните файл в безопасном месте.","Не удалось скачать данные. Повторите попытку."]}[lang];
['export-title','export-note','export-download'].forEach((id,i)=>{$(id).textContent=exportText[i];});
$('export-download').addEventListener('click',async()=>{
  if(busy||!profileCsrf||$('account-panel').hidden||$('export-center').hidden)return;
  const current=profileCsrf,email=profileEmail;
  academicBusy(true);$('export-message').textContent=t[15];
  try{
    const r=await api({action:'account_export',csrf:current});
    if(profileCsrf!==current||profileEmail!==email||$('account-panel').hidden)return;
    const data=r.export;
    if(!data||data.format!=='uniatlas-account-export-v1'||data.account?.email!==email)throw new Error('invalid export');
    const raw=JSON.stringify(data,null,2);
    if(new TextEncoder().encode(raw).length>100000)throw new Error('export too large');
    const objectURL=URL.createObjectURL(new Blob([raw+'\n'],{type:'application/json;charset=utf-8'}));
    try{
      const link=document.createElement('a');link.href=objectURL;link.download='uniatlas-account-data.json';link.hidden=true;document.body.append(link);
      try{link.click();}finally{link.remove();}
    }finally{setTimeout(()=>URL.revokeObjectURL(objectURL),1000);}
    $('export-message').textContent=exportText[3];
  }catch(e){
    if(profileCsrf!==current)return;
    if(e.status===403||e.status===404){clearAccount();panels(false,false,false);$('session-actions').hidden=false;message(16);}
    else $('export-message').textContent=e.status===429?t[17]:exportText[4];
  }finally{academicBusy(false);}
});
const deleteText={
tr:['Hesabı sil','Sunucudaki hesap, profil ve oturumlar kalıcı olarak silinir. Tarayıcıdaki yerel araçlar ve varsa yedekler otomatik silinmez. Daha sonra yeniden giriş yeni hesap oluşturabilir.','Google ile doğrulamaya başla','İptal','Silmek için aynı Google hesabını seçin.','Hesabınızın kalıcı olarak silinmesini onaylıyor musunuz?','Silme tamamlanamadı. Yeniden başlatın.'],
en:['Delete account','Your server account, profile and sessions are permanently removed. Local browser tools and any backups are not automatically erased. Signing in later may create a new account.','Start Google verification','Cancel','Choose the same Google account to delete it.','Confirm permanent deletion of your account?','Deletion could not be completed. Start again.'],
fa:['حذف حساب کاربری','حساب، پروفایل و نشست‌های شما از دیتابیس فعال حذف می‌شوند. داده‌های محلی مرورگر و نسخه‌های پشتیبان احتمالی خودکار پاک نمی‌شوند. ورود دوباره ممکن است حساب جدیدی بسازد.','شروع تأیید با گوگل','انصراف','برای حذف، همان حساب گوگل را انتخاب کنید.','حذف دائمی حساب خود را تأیید می‌کنید؟','حذف کامل نشد. دوباره شروع کنید.'],
ar:['حذف الحساب','يُحذف الحساب والملف والجلسات من قاعدة البيانات النشطة. لا تُمحى أدوات المتصفح المحلية والنسخ الاحتياطية تلقائياً. قد يؤدي الدخول لاحقاً إلى إنشاء حساب جديد.','بدء التحقق عبر Google','إلغاء','اختر حساب Google نفسه للحذف.','هل تؤكد حذف الحساب نهائياً؟','تعذر إكمال الحذف. ابدأ مجدداً.'],
ru:['Удалить аккаунт','Аккаунт, профиль и сеансы удаляются из активной базы. Локальные данные браузера и резервные копии автоматически не удаляются. При новом входе может создаться новый аккаунт.','Начать проверку Google','Отмена','Выберите тот же аккаунт Google для удаления.','Подтвердить окончательное удаление аккаунта?','Не удалось завершить удаление. Начните заново.']
}[lang];
['delete-title','delete-note','delete-start','delete-cancel'].forEach((id,i)=>{$(id).textContent=deleteText[i];});
let deleteGeneration=0,deleteDeadline=0;
function resetDelete(){
  ++deleteGeneration;deleteDeadline=0;$('delete-google').replaceChildren();$('delete-google').hidden=true;$('delete-cancel').hidden=true;$('delete-start').hidden=false;$('delete-message').textContent='';
}
$('delete-cancel').addEventListener('click',()=>{if(!busy)resetDelete();});
$('delete-start').addEventListener('click',async()=>{
  if(busy||!profileCsrf||$('delete-center').hidden||$('account-panel').hidden)return;
  resetAvatar();resetDelete();const attempt=deleteGeneration,current=profileCsrf;academicBusy(true);$('delete-message').textContent=t[15];
  try{
    const c=await api({action:'delete_challenge',csrf:current});
    if(attempt!==deleteGeneration||profileCsrf!==current)return;
    if(!c||typeof c.nonce!=='string'||!/^[a-f0-9]{64}$/.test(c.nonce)||typeof c.client_id!=='string'||!c.client_id)throw new Error('challenge');
    deleteDeadline=Date.now()+150000;
    if(!window.google?.accounts?.id)await load('https://accounts.google.com/gsi/client',done=>{if(window.google?.accounts?.id)done();});
    if(attempt!==deleteGeneration||profileCsrf!==current||Date.now()>=deleteDeadline)return;
    $('delete-start').hidden=true;$('delete-google').hidden=false;$('delete-cancel').hidden=false;$('delete-message').textContent=deleteText[4];
    window.google.accounts.id.initialize({client_id:c.client_id,nonce:c.nonce,auto_select:false,callback:async r=>{
      if(busy||attempt!==deleteGeneration||profileCsrf!==current||Date.now()>=deleteDeadline)return;
      if(typeof r.credential!=='string'||!r.credential){resetDelete();return;}
      if(!window.confirm(deleteText[5])){resetDelete();return;}
      resetDelete();academicBusy(true);$('delete-message').textContent=t[22];
      try{
        const result=await api({action:'delete_confirm',csrf:current,credential:r.credential});
        if(profileCsrf!==current)return;
        if(result.deleted!==true)throw new Error('not confirmed');
        clearAccount();panels(false,false,false);location.reload();
      }catch(e){if(profileCsrf===current)$('delete-message').textContent=e.status===429?t[17]:deleteText[6];}
      finally{academicBusy(false);}
    }});
    window.google.accounts.id.renderButton($('delete-google'),{theme:'outline',size:'large',text:'continue_with',locale:lang,width:Math.min(320,Math.max(200,$('delete-google').clientWidth))});
  }catch(e){if(attempt===deleteGeneration){resetDelete();$('delete-message').textContent=e.status===429?t[17]:deleteText[6];}}
  finally{academicBusy(false);}
});
const syncText={
tr:['Araçları eşitle','İsteğe bağlı aktarım: kontrol listesi, bütçe, kayıtlı bağlantılar ve tarihler. Otomatik aktarım yalnızca açıkça başlatılırsa yapılır. İndirme bu tarayıcıdaki araç verilerinin yerine geçer; çıkışta yerel veriler kalır. En fazla 20 KB.','Hesaptaki kopyayı kontrol et','Bu tarayıcıdan yükle','Bu tarayıcıya indir','Sunucu kopyasını sil','Sunucuda kayıt yok.','Sunucudaki kopya:','Sunucu kopyası bu tarayıcının verileriyle değiştirilsin mi?','Yerel araç verileri sunucu kopyasıyla değiştirilsin mi?','Sunucu kopyası silinsin mi? Yerel veriler kalır.','İşlem tamamlandı.','Başka bir oturum kopyayı değiştirdi. Yeniden kontrol edin.','Aktarım yapılamadı veya veri sınırı aşıldı.','liste','bütçe kalemi','bağlantı','tarih','Bu tarayıcıda kayıtlı araç verisi yok.'],
en:['Sync student tools','Optional transfer: checklist, budget, saved links and dates. Automatic transfer is off unless explicitly started. Restoring replaces local tools; local data remains after sign-out. Limit 20 KB.','Check cloud copy','Upload from this browser','Restore to this browser','Clear cloud copy','No cloud copy saved.','Cloud copy:','Replace the cloud copy with this browser’s data?','Replace this browser’s tool data with the cloud copy?','Clear the cloud copy? Local data remains.','Action completed.','Another session changed the copy. Check again.','Transfer unavailable or data limit exceeded.','checklist items','budget entries','links','dates','No saved tools in this browser.'],
fa:['همگام‌سازی ابزارهای دانشجویی','انتقال اختیاری چک‌لیست، بودجه، پیوندهای ذخیره‌شده و تاریخ‌ها. انتقال خودکار فقط با فعال‌سازی صریح انجام می‌شود. بازیابی جایگزین داده‌های محلی می‌شود؛ داده محلی پس از خروج باقی می‌ماند. سقف ۲۰ کیلوبایت.','بررسی نسخه ابری','بارگذاری از این مرورگر','بازیابی در این مرورگر','حذف نسخه ابری','نسخه ابری ذخیره نشده است.','نسخه ابری:','نسخه ابری با داده‌های این مرورگر جایگزین شود؟','داده‌های ابزار این مرورگر با نسخه ابری جایگزین شوند؟','نسخه ابری حذف شود؟ داده‌های محلی باقی می‌مانند.','عملیات انجام شد.','نشست دیگری نسخه را تغییر داده است. دوباره بررسی کنید.','انتقال ممکن نشد یا حجم داده بیش از حد مجاز است.','مورد چک‌لیست','ردیف بودجه','پیوند','تاریخ','در این مرورگر داده ابزار ذخیره نشده است.'],
ar:['مزامنة الأدوات','نقل اختياري للقائمة والميزانية والروابط والتواريخ. النقل التلقائي يتطلب بدءه صراحةً. الاستعادة تستبدل البيانات المحلية؛ وتبقى البيانات المحلية بعد الخروج. الحد 20 كيلوبايت.','فحص النسخة السحابية','رفع من هذا المتصفح','استعادة في هذا المتصفح','حذف النسخة السحابية','لا توجد نسخة سحابية.','النسخة السحابية:','استبدال النسخة السحابية ببيانات هذا المتصفح؟','استبدال بيانات أدوات هذا المتصفح بالنسخة السحابية؟','حذف النسخة السحابية؟ تبقى البيانات المحلية.','اكتملت العملية.','غيّرت جلسة أخرى النسخة. افحصها مجدداً.','النقل غير متاح أو تم تجاوز الحد.','عناصر القائمة','بنود الميزانية','روابط','تواريخ','لا توجد بيانات أدوات محفوظة في هذا المتصفح.'],
ru:['Синхронизация инструментов','Необязательный перенос списка, бюджета, ссылок и дат. Автоперенос только после явного запуска. Восстановление заменяет локальные данные; они сохраняются после выхода. Лимит 20 КБ.','Проверить облачную копию','Загрузить из браузера','Восстановить в браузере','Удалить облачную копию','Облачной копии нет.','Облачная копия:','Заменить облачную копию данными этого браузера?','Заменить локальные данные облачной копией?','Удалить облачную копию? Локальные данные сохранятся.','Готово.','Другой сеанс изменил копию. Проверьте снова.','Перенос недоступен или превышен лимит.','пунктов списка','статей бюджета','ссылок','дат','В браузере нет сохранённых инструментов.']
}[lang];
['sync-title','sync-note','sync-load','sync-upload','sync-download','sync-clear'].forEach((id,i)=>{$(id).textContent=syncText[i];});
const autoText={
tr:['Otomatik eşitleme','Yalnızca bu hesap sayfası açıkken, en fazla 15 dakika boyunca iki dakikada bir kontrol edilir. Başlamadan önce yerel ve sunucu kopyaları aynı olmalıdır. Hesap sekmesini açık tutun ve araçları başka sekmede kullanın. Ortak cihazda kullanmayın.','Otomatik eşitlemeyi başlat','Durdur','Etkin; değişiklikler sıradaki kontrolde eşitlenir.','Durduruldu.','Kopyalar farklı veya eksik. Önce elle eşitleyin.','Çakışma veya silinen kopya; durduruldu. Yerel veri korundu.','Eşitleme durduruldu; bağlantıyı ve verileri kontrol edin.','Bu sekmede 15 dakikalık otomatik eşitlemeye izin verilsin mi?'],
en:['Automatic sync','Checks every two minutes for up to 15 minutes while this account tab is open. Local and cloud copies must match before starting. Keep the account tab open and use the tools in another tab. Do not use on shared devices.','Start automatic sync','Stop','Active; changes sync at the next check.','Stopped.','Copies differ or are missing. Sync manually first.','Conflict or removed cloud copy; stopped. Local data retained.','Sync stopped; check connection and data.','Allow automatic syncing in this tab for 15 minutes?'],
fa:['همگام‌سازی خودکار','تا ۱۵ دقیقه، هر دو دقیقه و فقط هنگام باز بودن این تب حساب بررسی می‌شود. ابتدا نسخه محلی و ابری باید یکسان باشند. تب حساب را باز نگه دارید و ابزارها را در تب دیگری استفاده کنید. در دستگاه مشترک استفاده نکنید.','شروع همگام‌سازی خودکار','توقف','فعال؛ تغییرات در بررسی بعدی منتقل می‌شوند.','متوقف شد.','نسخه‌ها متفاوت‌اند یا موجود نیستند. ابتدا انتقال دستی انجام دهید.','تداخل یا حذف نسخه ابری؛ همگام‌سازی متوقف شد. داده محلی حفظ شد.','همگام‌سازی متوقف شد؛ اتصال و داده‌ها را بررسی کنید.','همگام‌سازی خودکار در این تب برای ۱۵ دقیقه فعال شود؟'],
ar:['المزامنة التلقائية','فحص كل دقيقتين لمدة تصل إلى 15 دقيقة أثناء فتح تبويب الحساب. يجب تطابق النسختين قبل البدء. أبقِ تبويب الحساب مفتوحاً واستخدم الأدوات في تبويب آخر. لا تستخدم على جهاز مشترك.','بدء المزامنة التلقائية','إيقاف','نشطة؛ تُنقل التغييرات عند الفحص التالي.','توقفت.','النسختان مختلفتان أو غير موجودتين. انقل يدوياً أولاً.','تعارض أو حذف النسخة السحابية؛ توقفت المزامنة وحُفظت البيانات المحلية.','توقفت المزامنة؛ تحقق من الاتصال والبيانات.','السماح بالمزامنة التلقائية في هذا التبويب لمدة 15 دقيقة؟'],
ru:['Автосинхронизация','Проверка каждые две минуты до 15 минут, пока открыта эта вкладка аккаунта. Сначала копии должны совпадать. Оставьте вкладку аккаунта открытой, а инструменты используйте в другой вкладке. Не используйте на общем устройстве.','Запустить автосинхронизацию','Остановить','Активна; изменения передаются при следующей проверке.','Остановлена.','Копии различаются или отсутствуют. Сначала перенесите вручную.','Конфликт или удалена облачная копия; остановлено. Локальные данные сохранены.','Синхронизация остановлена; проверьте связь и данные.','Разрешить автосинхронизацию в этой вкладке на 15 минут?']
}[lang];
$('auto-sync-title').textContent=autoText[0];$('auto-sync-note').textContent=autoText[1];
$('auto-sync-toggle').textContent=autoText[2];
let syncLoaded=false,syncRevision=null,syncSnapshot=null,autoActive=false,autoGeneration=0,autoTimer=0,autoDeadline=0,autoBase=null;
function stopAuto(note=5){
  ++autoGeneration;autoActive=false;clearTimeout(autoTimer);autoTimer=0;autoDeadline=0;autoBase=null;
  $('auto-sync-toggle').textContent=autoText[2];$('auto-sync-toggle').setAttribute?.('aria-pressed','false');$('auto-sync-status').textContent=autoText[note]||'';
}
function syncCanonical(p){
  if(!syncValid(p))throw new Error('invalid snapshot');
  return JSON.stringify({check:p.check,budget:p.budget,saved:p.saved.map(x=>({path:x.path,title:x.title})),dates:p.dates.map(x=>({id:x.id,title:x.title,date:x.date}))});
}
function localSyncCopy(){
  const raw=localStorage.getItem('ua-toolkit-v1');
  if(raw===null)throw new Error('local copy missing');
  const snapshot=JSON.parse(raw);return {raw,snapshot,canonical:syncCanonical(snapshot)};
}
function scheduleAuto(){
  clearTimeout(autoTimer);
  if(!autoActive)return;
  const remaining=autoDeadline-Date.now();
  if(remaining<=0){stopAuto();return;}
  autoTimer=setTimeout(autoTick,Math.min(120000,remaining));
}
async function autoTick(){
  if(!autoActive)return;
  if(Date.now()>=autoDeadline||!profileCsrf||$('account-panel').hidden){stopAuto();return;}
  if(busy){scheduleAuto();return;}
  const g=autoGeneration,csrfAtStart=profileCsrf,base=autoBase,revision=syncRevision;
  const current=()=>autoActive&&g===autoGeneration&&profileCsrf===csrfAtStart&&Date.now()<autoDeadline;
  academicBusy(true);
  try{
    const local=localSyncCopy();
    const remote=await api({action:'toolkit_get',csrf:csrfAtStart});
    if(!current())return;
    if(!remote||remote.snapshot===null||typeof remote.revision!=='string'||!/^[a-f0-9]{32}$/.test(remote.revision)){stopAuto(7);return;}
    const remoteCanonical=syncCanonical(remote.snapshot);
    if(localStorage.getItem('ua-toolkit-v1')!==local.raw){stopAuto(7);return;}
    const localChanged=local.canonical!==base,remoteChanged=remote.revision!==revision;
    if((!remoteChanged&&remoteCanonical!==base)||(localChanged&&remoteChanged&&local.canonical!==remoteCanonical)){stopAuto(7);return;}
    if(localChanged&&!remoteChanged){
      const saved=await api({action:'toolkit_save',csrf:csrfAtStart,revision,snapshot:local.snapshot});
      if(!current())return;
      if(syncCanonical(saved.snapshot)!==local.canonical)throw new Error('not confirmed');
      showSync(saved);autoBase=local.canonical;
    }else if(remoteChanged&&!localChanged){
      // Only replace an unchanged local copy, never propagate a cloud deletion.
      if(localStorage.getItem('ua-toolkit-v1')!==local.raw){stopAuto(7);return;}
      localStorage.setItem('ua-toolkit-v1',remoteCanonical);
      if(localStorage.getItem('ua-toolkit-v1')!==remoteCanonical)throw new Error('not saved');
      showSync(remote);autoBase=remoteCanonical;
    }else{
      showSync(remote);autoBase=remoteCanonical;
    }
    $('auto-sync-status').textContent=autoText[4];
  }catch(e){
    if(g!==autoGeneration||profileCsrf!==csrfAtStart)return;
    if(e.status===403||e.status===404){clearAccount();panels(false,false,false);$('session-actions').hidden=false;message(16);}
    else stopAuto(e.status===409?7:8);
  }finally{
    academicBusy(false);
    if(autoActive)scheduleAuto();
  }
}
$('auto-sync-toggle').addEventListener('click',async()=>{
  if(busy||!profileCsrf||$('toolkit-sync').hidden||$('account-panel').hidden)return;
  if(autoActive){stopAuto();return;}
  if(!window.confirm(autoText[9]))return;
  const current=profileCsrf,g=++autoGeneration;
  academicBusy(true);
  try{
    const local=localSyncCopy();
    const remote=await api({action:'toolkit_get',csrf:current});
    if(profileCsrf!==current||g!==autoGeneration)return;
    showSync(remote);
    if(remote.snapshot===null||localStorage.getItem('ua-toolkit-v1')!==local.raw||syncCanonical(remote.snapshot)!==local.canonical){stopAuto(6);return;}
    autoBase=local.canonical;autoDeadline=Date.now()+900000;autoActive=true;
    $('auto-sync-toggle').textContent=autoText[3];$('auto-sync-toggle').setAttribute?.('aria-pressed','true');$('auto-sync-status').textContent=autoText[4];scheduleAuto();
  }catch(e){if(g===autoGeneration&&profileCsrf===current)stopAuto(8);}
  finally{academicBusy(false);}
});
function resetSync(){
  stopAuto();
  syncLoaded=false;syncRevision=null;syncSnapshot=null;$('sync-controls').hidden=true;$('sync-summary').textContent='';$('sync-message').textContent='';
}
function syncValid(p){
  if(!p||typeof p!=='object'||Object.keys(p).sort().join(',')!=='budget,check,dates,saved')return false;
  const title=(v,n)=>typeof v==='string'&&v.trim()&&Array.from(v).length<=n&&!/[\x00-\x1f\x7f]/.test(v);
  const date=v=>typeof v==='string'&&/^(20[0-9]{2}|2100)-\d{2}-\d{2}$/.test(v)&&v.slice(0,4)!=='0000'&&Number.isFinite(Date.parse(v+'T00:00:00Z'))&&new Date(v+'T00:00:00Z').toISOString().slice(0,10)===v;
  if(!Array.isArray(p.check)||p.check.length>9||new Set(p.check).size!==p.check.length||p.check.some(x=>!Number.isInteger(x)||x<0||x>8))return false;
  if(!Array.isArray(p.budget)||p.budget.length!==7||p.budget.some(x=>!Number.isSafeInteger(x)||x<0||x>10000000000))return false;
  if(!Array.isArray(p.saved)||p.saved.length>100||p.saved.some(x=>!x||Object.keys(x).length!==2||typeof x.path!=='string'||!/^(article\/[a-z0-9-]{1,100}|university\/[a-z0-9-]{1,60})$/.test(x.path)||!title(x.title,250))||new Set(p.saved.map(x=>x.path)).size!==p.saved.length)return false;
  if(!Array.isArray(p.dates)||p.dates.length>100||p.dates.some(x=>!x||Object.keys(x).length!==3||typeof x.id!=='string'||!/^[a-z0-9-]{1,80}$/.test(x.id)||!title(x.title,100)||!date(x.date))||new Set(p.dates.map(x=>x.id)).size!==p.dates.length)return false;
  return new TextEncoder().encode(JSON.stringify(p)).length<=20000;
}
function showSync(r){
  if(!r||!Object.hasOwn(r,'revision')||!Object.hasOwn(r,'snapshot')||(r.revision!==null&&(typeof r.revision!=='string'||!/^[a-f0-9]{32}$/.test(r.revision)))||(r.snapshot!==null&&(!r.revision||!syncValid(r.snapshot))))throw new Error('invalid copy');
  syncLoaded=true;syncRevision=r.revision;syncSnapshot=r.snapshot;
  $('sync-controls').hidden=false;$('sync-download').hidden=syncSnapshot===null;$('sync-clear').hidden=syncSnapshot===null;
  $('sync-summary').textContent=syncSnapshot===null?syncText[6]:syncText[7]+' '+[syncSnapshot.check.length,syncSnapshot.budget.filter(x=>x>0).length,syncSnapshot.saved.length,syncSnapshot.dates.length].map((n,i)=>n+' '+syncText[14+i]).join(' · ');
}
async function syncAction(mode){
  if(busy||!profileCsrf||$('toolkit-sync').hidden||$('account-panel').hidden)return;
  if(mode!=='load'&&!syncLoaded)return;
  if(autoActive)stopAuto();
  const current=profileCsrf;
  try{
    let snapshot=null;
    if(mode==='upload'){
      const raw=localStorage.getItem('ua-toolkit-v1');
      if(raw===null){$('sync-message').textContent=syncText[18];return;}
      snapshot=JSON.parse(raw);if(!syncValid(snapshot))throw new Error('invalid local copy');
      if(!window.confirm(syncText[8]))return;
    }
    if(mode==='download'){
      if(syncSnapshot===null||!window.confirm(syncText[9]))return;
      const priorLocal=localStorage.getItem('ua-toolkit-v1'),revision=syncRevision;
      academicBusy(true);$('sync-message').textContent=t[15];
      const fresh=await api({action:'toolkit_get',csrf:current});
      if(profileCsrf!==current)return;
      if(fresh.revision!==revision||localStorage.getItem('ua-toolkit-v1')!==priorLocal){resetSync();$('sync-message').textContent=syncText[12];return;}
      showSync(fresh);
      if(syncSnapshot===null)throw new Error('copy unavailable');
      const encoded=JSON.stringify(syncSnapshot);localStorage.setItem('ua-toolkit-v1',encoded);
      if(localStorage.getItem('ua-toolkit-v1')!==encoded)throw new Error('not saved');
      $('sync-message').textContent=syncText[11];return;
    }
    if(mode==='clear'&&(syncSnapshot===null||!window.confirm(syncText[10])))return;
    academicBusy(true);$('sync-message').textContent=t[15];
    const r=await api(mode==='load'?{action:'toolkit_get',csrf:current}:{action:'toolkit_save',csrf:current,revision:syncRevision,snapshot});
    if(profileCsrf!==current)return;
    showSync(r);$('sync-message').textContent=syncText[11];
  }catch(e){
    if(profileCsrf!==current)return;
    if(e.status===403||e.status===404){clearAccount();panels(false,false,false);$('session-actions').hidden=false;message(16);}
    else if(e.status===409){resetSync();$('sync-message').textContent=syncText[12];}
    else $('sync-message').textContent=e.status===429?t[17]:syncText[13];
  }finally{academicBusy(false);}
}
for(const [id,mode] of [['sync-load','load'],['sync-upload','upload'],['sync-download','download'],['sync-clear','clear']])$(id).addEventListener('click',()=>syncAction(mode));
const avatarText={
tr:['Profil fotoğrafı','İsteğe bağlı Google fotoğrafı. Adres hesabınızda saklanır; görüntü tarayıcınızdan Google’dan yüklenir. Google bağlantı verilerini işleyebilir.','Google fotoğrafını kullan / güncelle','İptal','Fotoğrafı kaldır','Aynı Google hesabını seçin.','Google fotoğrafı kullanılacak mı?','Fotoğraf değiştirilemedi.','Fotoğraf tercihi kaydedildi.'],
en:['Profile picture','Optional Google picture. Its URL is stored in your account; your browser loads the image from Google, which may process connection data.','Use / update Google picture','Cancel','Remove picture','Choose the same Google account.','Use your Google picture?','Picture could not be changed.','Picture preference saved.'],
fa:['تصویر پروفایل','عکس گوگل اختیاری است. آدرس آن در حساب ذخیره می‌شود؛ مرورگر عکس را از گوگل بارگذاری می‌کند و گوگل ممکن است داده‌های اتصال را پردازش کند.','استفاده / به‌روزرسانی عکس گوگل','انصراف','حذف عکس','همان حساب گوگل را انتخاب کنید.','از عکس گوگل استفاده شود؟','تصویر تغییر نکرد.','تنظیم تصویر ذخیره شد.'],
ar:['صورة الملف الشخصي','صورة Google اختيارية. يُحفظ عنوانها في الحساب ويحمّل المتصفح الصورة من Google التي قد تعالج بيانات الاتصال.','استخدام / تحديث صورة Google','إلغاء','إزالة الصورة','اختر حساب Google نفسه.','استخدام صورة Google؟','تعذر تغيير الصورة.','تم حفظ تفضيل الصورة.'],
ru:['Фото профиля','Фото Google необязательно. Его адрес хранится в аккаунте; браузер загружает изображение из Google, который может обработать данные подключения.','Использовать / обновить фото Google','Отмена','Удалить фото','Выберите тот же аккаунт Google.','Использовать фото Google?','Не удалось изменить фото.','Настройка фото сохранена.']
}[lang];
['avatar-title','avatar-note','avatar-start','avatar-cancel','avatar-clear'].forEach((id,i)=>{$(id).textContent=avatarText[i];});
let avatarGeneration=0,avatarDeadline=0,avatarUrl=null;
function resetAvatar(){
  ++avatarGeneration;avatarDeadline=0;$('avatar-google').replaceChildren();$('avatar-google').hidden=true;$('avatar-cancel').hidden=true;$('avatar-start').hidden=false;$('avatar-message').textContent='';
}
function validAvatar(v){return typeof v==='string'&&v.length<=1024&&/^https:\/\/lh[3-6]\.googleusercontent\.com\/[A-Za-z0-9_./=+-]{1,950}$/.test(v)&&!v.includes('..');}
function showAvatar(v){
  avatarUrl=validAvatar(v)?v:null;const img=$('account-photo'),fallback=$('account-avatar');
  img.hidden=true;fallback.hidden=false;img.onload=null;img.onerror=null;img.removeAttribute?.('src');
  $('avatar-clear').hidden=avatarUrl===null;
  if(!avatarUrl)return;
  const current=avatarUrl;
  img.onload=()=>{if(avatarUrl===current){img.hidden=false;fallback.hidden=true;}};
  img.onerror=()=>{if(avatarUrl===current){img.hidden=true;fallback.hidden=false;}};
  img.src=current;
}
$('avatar-cancel').addEventListener('click',()=>{if(!busy)resetAvatar();});
$('avatar-start').addEventListener('click',async()=>{
  if(busy||!profileCsrf||$('avatar-center').hidden||$('account-panel').hidden)return;
  resetDelete();resetAvatar();const attempt=avatarGeneration,current=profileCsrf;academicBusy(true);$('avatar-message').textContent=t[15];
  try{
    const c=await api({action:'avatar_challenge',csrf:current});
    if(attempt!==avatarGeneration||profileCsrf!==current)return;
    if(!c||typeof c.nonce!=='string'||!/^[a-f0-9]{64}$/.test(c.nonce)||typeof c.client_id!=='string'||!c.client_id)throw new Error('challenge');
    avatarDeadline=Date.now()+150000;
    if(!window.google?.accounts?.id)await load('https://accounts.google.com/gsi/client',done=>{if(window.google?.accounts?.id)done();});
    if(attempt!==avatarGeneration||profileCsrf!==current||Date.now()>=avatarDeadline)return;
    $('avatar-start').hidden=true;$('avatar-google').hidden=false;$('avatar-cancel').hidden=false;$('avatar-message').textContent=avatarText[5];
    window.google.accounts.id.initialize({client_id:c.client_id,nonce:c.nonce,auto_select:false,callback:async r=>{
      if(busy||attempt!==avatarGeneration||profileCsrf!==current||Date.now()>=avatarDeadline)return;
      if(typeof r.credential!=='string'||!r.credential||!window.confirm(avatarText[6])){resetAvatar();return;}
      resetAvatar();academicBusy(true);$('avatar-message').textContent=t[22];
      try{
        const result=await api({action:'avatar_confirm',csrf:current,credential:r.credential});
        if(profileCsrf!==current)return;
        if(!validAvatar(result.avatar_url))throw new Error('not confirmed');
        showAvatar(result.avatar_url);$('avatar-message').textContent=avatarText[8];
      }catch(e){if(profileCsrf===current)$('avatar-message').textContent=e.status===429?t[17]:avatarText[7];}
      finally{academicBusy(false);}
    }});
    window.google.accounts.id.renderButton($('avatar-google'),{theme:'outline',size:'large',text:'continue_with',locale:lang,width:Math.min(320,Math.max(200,$('avatar-google').clientWidth))});
  }catch(e){if(attempt===avatarGeneration){resetAvatar();$('avatar-message').textContent=e.status===429?t[17]:avatarText[7];}}
  finally{academicBusy(false);}
});
$('avatar-clear').addEventListener('click',async()=>{
  if(busy||!profileCsrf||!avatarUrl||$('avatar-center').hidden)return;
  resetAvatar();const current=profileCsrf;academicBusy(true);
  try{const r=await api({action:'avatar_clear',csrf:current});if(profileCsrf!==current)return;if(r.avatar_url!==null)throw new Error('not confirmed');showAvatar(null);$('avatar-message').textContent=avatarText[8];}
  catch(e){if(profileCsrf===current)$('avatar-message').textContent=e.status===429?t[17]:avatarText[7];}finally{academicBusy(false);}
});
let profileCsrf='',profileEmail='';
function showName(account){
  const name=typeof account.display_name==='string'?account.display_name.trim():'';
  $('account-name').textContent=name;$('account-name').hidden=!name;
  $('account-avatar').textContent=Array.from(name||account.email)[0].toLocaleUpperCase(lang);
  $('display-name').value=name;overviewName=name;$('signed-in-label').textContent=overviewText[5];renderOverview();
}
const message=i=>{$('message').textContent=i===null?'':t[i];};

const modeCopy={"tr":["Google ile giriş","Yeni kayıtlar geçici olarak kapalı","Google Kimlik Hizmetleri giriş için yüklenir; reCAPTCHA yalnızca ek doğrulama gerektiğinde kullanılır. Google cihaz ve bağlantı verilerini işleyebilir.","Yalnızca onaylı test hesapları giriş yapabilir."],"en":["Google sign-in","New registrations temporarily closed","Google Identity Services is loaded for sign-in; reCAPTCHA is used only when additional verification is required. Google may process device and connection data.","Only approved test accounts may sign in."],"fa":["ورود با گوگل","ثبت‌نام جدید موقتاً بسته است","سرویس هویت گوگل برای ورود بارگذاری می‌شود؛ reCAPTCHA فقط در صورت نیاز به بررسی تکمیلی استفاده می‌شود. گوگل ممکن است داده‌های دستگاه و اتصال را پردازش کند.","فقط حساب‌های آزمایشی تأییدشده مجاز به ورود هستند."],"ar":["الدخول عبر Google","التسجيل الجديد مغلق مؤقتاً","تُحمّل خدمة هوية Google للدخول؛ ولا تُستخدم reCAPTCHA إلا عند الحاجة إلى تحقق إضافي. قد تعالج Google بيانات الجهاز والاتصال.","الدخول متاح للحسابات التجريبية المعتمدة فقط."],"ru":["Вход через Google","Новая регистрация временно закрыта","Для входа загружается Google Identity Services; reCAPTCHA используется только при необходимости дополнительной проверки. Google может обрабатывать данные устройства и подключения.","Вход разрешён только одобренным тестовым аккаунтам."]}[lang];
let accountMode='pilot';
function applyAccountMode(mode){
  accountMode=['public_open','public_closed'].includes(mode)?mode:'pilot';
  $('pilot-label').textContent=accountMode==='public_closed'?modeCopy[1]:accountMode==='public_open'?modeCopy[0]:t[1];
  $('consent-note').textContent=modeCopy[2]+(accountMode==='pilot'?' '+modeCopy[3]:'');
}
applyAccountMode('pilot');
const panels=(guest,provider,account)=>{$('pilot-label').hidden=account||accountMode==='public_open';$('intro').hidden=account;$('account-loading').hidden=true;$('account-divider').hidden=false;$('guest-link').hidden=false;$('guest-panel').hidden=!guest;$('provider-panel').hidden=!provider;$('account-panel').hidden=!account;$('account-settings').hidden=!account;if(!account)$('account-settings').open=false;$('session-actions').hidden=!account;$('account-shell').className='ua-account-shell'+(account?' ua-dashboard-shell':'');$('manual-note').hidden=account;$('guest-link').textContent=account?d[11]:t[13];$('local-note').hidden=account;};
function clearAccount(){assistantReset();$('assistant-sync').hidden=true;$('export-center').hidden=true;$('export-message').textContent='';resetAvatar();showAvatar(null);$('avatar-center').hidden=true;resetSync();$('toolkit-sync').hidden=true;resetDelete();$('delete-center').hidden=true;resetSessions();$('session-center').hidden=true;$('account-settings').open=false;$('account-settings').hidden=true;for(const id of ['account-email','account-name','account-avatar'])$(id).textContent='';$('account-name').hidden=true;profileCsrf='';profileEmail='';overviewProfile=null;overviewUniversity=null;overviewName='';renderOverview();$('display-name').value='';$('profile-message').textContent='';$('profile-editor').hidden=true;academicReset();}
let csrf='',credential='',captcha='',deadline=0,busy=false,expiryTimer=0,widget=null;
let loginMode='checkbox',scoreKey='',checkboxKey='',stepProof='',generation=0;
const adaptiveText={
tr:['Güvenlik kontrolü yapılıyor…','Devam etmek için ek güvenlik kontrolünü tamamlayın.'],
en:['Checking security…','Complete the additional security check to continue.'],
fa:['در حال بررسی امنیتی…','برای ادامه، بررسی امنیتی تکمیلی را انجام دهید.'],
ar:['جارٍ التحقق الأمني…','أكمل التحقق الأمني الإضافي للمتابعة.'],
ru:['Проверка безопасности…','Для продолжения пройдите дополнительную проверку.']
}[lang];
const clear=()=>{generation++;csrf='';credential='';captcha='';stepProof='';scoreKey='';checkboxKey='';deadline=0;clearTimeout(expiryTimer);$('submit').disabled=true;};
const fresh=()=>deadline>Date.now();
const update=()=>{
  const ready=loginMode==='smart'?csrf&&credential:loginMode==='adaptive'?csrf&&credential&&scoreKey:loginMode==='stepup'?stepProof&&captcha:csrf&&credential&&captcha;
  $('submit').disabled=busy||!ready||!fresh();
};
const maybeSubmit=()=>{update();if(!$('submit').disabled)void submitLogin();};
function failure(i){clear();$('google-box').replaceChildren();if(widget!==null){try{window.grecaptcha.enterprise.reset(widget);}catch{}}$('captcha-box').hidden=true;$('captcha-label').hidden=true;message(i);}
async function api(body){
  const controller=new AbortController(), timer=setTimeout(()=>controller.abort(),body.action==='adaptive_login'?35000:20000);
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
$('status-retry').textContent={tr:'Tekrar kontrol et',en:'Check again',fa:'بررسی دوباره نشست',ar:'إعادة التحقق',ru:'Проверить снова'}[lang];
$('status-retry').addEventListener('click',()=>location.reload());
let statusEpoch=0,statusPending=false,resumeRequiresReload=true;
function checking(){
  panels(false,false,false);
  $('account-shell').className='ua-account-shell ua-dashboard-shell ua-account-checking';
  $('pilot-label').hidden=true;
  $('intro').hidden=true;
  $('account-loading').hidden=false;
  $('account-divider').hidden=true;
  $('manual-note').hidden=true;
  $('guest-link').hidden=true;
  $('local-note').hidden=true;
  $('status-retry').hidden=true;
  message(15);
}
const assistantWords={"tr":["Öğrenci asistanı · hesabım","Bu özel hesap kopyası misafir verilerinden ayrıdır. Aktarım yalnızca seçiminizle yapılır.","Yenile","Tamamlanan adımlar","Tercih edilen kaynaklar","Yalnızca tercih edilenler ve acil duyurular","Cihaza kaydet","Bulut kopyasını oku","Buluta yükle","Buluttan cihaza indir","Kopya değişti veya bağlantı yok. Yenileyip tekrar inceleyin.","Kaydedildi","İptal","Onayla","Seçili kopya değiştirilecek. Devam edilsin mi?","Bulut kopyası yok","Buluta kaydet"],"en":["Student Assistant · my account","This private account copy is separate from guest data. Transfers are explicit.","Refresh","Completed steps","Preferred sources","Only preferred sources and urgent notices","Save on device","Read cloud copy","Upload to cloud","Download to device","Copy changed or connection unavailable. Refresh and review.","Saved","Cancel","Confirm","The selected copy will be replaced. Continue?","No cloud copy","Save to cloud"],"fa":["دستیار دانشجویی · حساب من","نسخه اختصاصی حساب از داده‌های مهمان جداست. انتقال فقط با انتخاب شما انجام می‌شود.","تازه‌سازی","مراحل انجام‌شده","منابع موردعلاقه","فقط منابع موردعلاقه و اطلاعیه‌های فوری","ذخیره روی دستگاه","خواندن نسخه ابری","ارسال به ابر","دریافت روی دستگاه","نسخه تغییر کرده یا ارتباط برقرار نیست. دوباره تازه‌سازی و بررسی کنید.","ذخیره شد","انصراف","تأیید","نسخه انتخاب‌شده جایگزین خواهد شد. ادامه می‌دهید؟","نسخه ابری وجود ندارد","ذخیره در ابر"],"ar":["مساعد الطلاب · حسابي","نسخة الحساب الخاصة منفصلة عن بيانات الضيف. النقل باختيارك فقط.","تحديث","الخطوات المكتملة","المصادر المفضلة","المصادر المفضلة والتنبيهات العاجلة فقط","حفظ على الجهاز","قراءة النسخة السحابية","رفع إلى السحابة","تنزيل إلى الجهاز","تغيرت النسخة أو الاتصال غير متاح. حدّث وراجع.","تم الحفظ","إلغاء","تأكيد","سيتم استبدال النسخة المختارة. هل تتابع؟","لا توجد نسخة سحابية","حفظ في السحابة"],"ru":["Студенческий помощник · мой аккаунт","Личная копия отделена от гостевых данных. Перенос выполняется только по вашему выбору.","Обновить","Выполненные шаги","Избранные источники","Только избранные и срочные объявления","Сохранить на устройстве","Прочитать облачную копию","Загрузить в облако","Скачать на устройство","Копия изменилась или нет связи. Обновите и проверьте.","Сохранено","Отмена","Подтвердить","Выбранная копия будет заменена. Продолжить?","Нет облачной копии","Сохранить в облаке"]}[lang];
let assistantEpoch=0,assistantDraft=null,assistantRevision=null,assistantCatalog=null;
$('assistant-title').textContent=assistantWords[0];$('assistant-note').textContent=assistantWords[1];$('assistant-load').textContent=assistantWords[2];$('assistant-save').textContent=assistantWords[16];
function assistantReset(){assistantEpoch++;assistantDraft=null;assistantRevision=null;assistantCatalog=null;$('assistant-editor').replaceChildren();$('assistant-editor').hidden=true;$('assistant-save').hidden=true;$('assistant-message').textContent='';}
function assistantParse(raw,catalog){if(!raw||Object.keys(raw).sort().join(',')!=='completed,preferred,preferred_only,version'||raw.version!==1||typeof raw.preferred_only!=='boolean')throw Error('snapshot');const ids=(list,allowed)=>{if(!Array.isArray(list)||list.length>128||new Set(list).size!==list.length||list.some(id=>typeof id!=='string'||!allowed.has(id)))throw Error('ids');return [...list].sort()};return {version:1,completed:ids(raw.completed,catalog.items),preferred:ids(raw.preferred,catalog.sources),preferred_only:raw.preferred_only}}
function assistantCopy(raw,catalog){if(!raw||Object.keys(raw).sort().join(',')!=='revision,snapshot'||(raw.revision===null)!==(raw.snapshot===null)||(raw.revision!==null&&(typeof raw.revision!=='string'||!/^[a-f0-9]{32}$/.test(raw.revision))))throw Error('copy');return {revision:raw.revision,snapshot:raw.snapshot===null?{version:1,completed:[],preferred:[],preferred_only:false}:assistantParse(raw.snapshot,catalog)}}
function assistantDraw(catalog,draft){const host=$('assistant-editor');host.replaceChildren();const add=(parent,title,checked,change)=>{const label=document.createElement('label'),box=document.createElement('input');box.type='checkbox';box.checked=checked;box.addEventListener('change',()=>{if(!busy&&assistantDraft===draft)change(box.checked);else box.checked=!box.checked});label.append(box,document.createTextNode(' '+title));parent.append(label,document.createElement('br'))};const group=(title,rows,key)=>{const details=document.createElement('details'),summary=document.createElement('summary');summary.textContent=title;details.append(summary);for(const r of rows)add(details,r.name,draft[key].includes(r.id),checked=>{draft[key]=draft[key].filter(x=>x!==r.id);if(checked)draft[key].push(r.id)});host.append(details)};for(const section of catalog.sections)group(section.name,section.rows,'completed');group(assistantWords[4],catalog.rows,'preferred');add(host,assistantWords[5],draft.preferred_only,v=>draft.preferred_only=v);host.hidden=false;$('assistant-save').hidden=false}
async function assistantAction(save){if(busy||!profileCsrf||$('assistant-sync').hidden||$('account-panel').hidden)return;if(save&&(!assistantDraft||!assistantCatalog||!window.confirm(assistantWords[14])))return;const token=profileCsrf,epoch=++assistantEpoch,current=()=>epoch===assistantEpoch&&token===profileCsrf&&!$('account-panel').hidden;academicBusy(true);try{let catalog=assistantCatalog;if(!save){assistantReset();const generation=assistantEpoch;const read=async url=>{const r=await fetch(url,{credentials:'same-origin',redirect:'error'});if(!r.ok)throw Error('catalog');return r.json()};const [journey,directory]=await Promise.all([read('assets/student-journey.json'),read('assets/assistant-source-labels.json?v=ceb63a892031')]);if(generation!==assistantEpoch||token!==profileCsrf)return;if(journey.version!==1||directory.version!==1)throw Error('catalog');const sections=journey.sections.map(s=>({name:s.title[lang],rows:s.items.map(x=>({id:x.id,name:x.title[lang]}))}));catalog={sections,rows:directory.records,items:new Set(sections.flatMap(s=>s.rows.map(x=>x.id))),sources:new Set(directory.records.map(x=>x.id))};const copy=assistantCopy(await api({action:'assistant_get',csrf:token}),catalog);if(generation!==assistantEpoch||token!==profileCsrf)return;assistantCatalog=catalog;assistantDraft=copy.snapshot;assistantRevision=copy.revision;assistantDraw(catalog,assistantDraft);$('assistant-message').textContent=copy.revision===null?assistantWords[15]:'';}else{const copy=assistantCopy(await api({action:'assistant_save',csrf:token,revision:assistantRevision,snapshot:assistantParse(assistantDraft,catalog)}),catalog);if(!current())return;assistantDraft=copy.snapshot;assistantRevision=copy.revision;assistantDraw(catalog,assistantDraft);$('assistant-message').textContent=assistantWords[11]}}catch{if(token===profileCsrf){assistantReset();$('assistant-message').textContent=assistantWords[10]}}finally{academicBusy(false)}}
$('assistant-load').addEventListener('click',()=>assistantAction(false));$('assistant-save').addEventListener('click',()=>assistantAction(true));
async function status(){
  const epoch=++statusEpoch;statusPending=true;checking();
  try{
    const r=await api({action:'status'});
    if(epoch!==statusEpoch)return;
    applyAccountMode(r.account_mode);
    if(r.account&&typeof r.account.email==='string'&&r.account.email.length>0){
      $('signed-in-label').hidden=false;
      $('account-email').textContent=r.account.email;
      showName(r.account);
      profileEmail=r.account.email;
      profileCsrf=typeof r.profile_csrf==='string'&&/^[a-f0-9]{64}$/.test(r.profile_csrf)?r.profile_csrf:'';
      $('profile-editor').hidden=!profileCsrf;
      $('academic-editor').hidden=!profileCsrf;
      $('session-center').hidden=!profileCsrf;
      $('export-center').hidden=!profileCsrf;
      $('toolkit-sync').hidden=!(profileCsrf&&r.toolkit_available===true);
      $('assistant-sync').hidden=!(profileCsrf&&r.assistant_available===true);
      $('avatar-center').hidden=!(profileCsrf&&r.avatar_available===true);showAvatar(profileCsrf&&r.avatar_available===true?r.avatar_url:null);
      $('delete-center').hidden=!(profileCsrf&&r.delete_enabled===true);
      if(profileCsrf&&r.academic_overview)setOverview(r.academic_overview.profile,r.academic_overview.university);
      panels(false,false,true);
    }
    else if(r.account===null){panels(true,false,false);}
    else throw new Error('bad response');
    message(null);
  }catch(e){if(epoch!==statusEpoch)return;clearAccount();panels(false,false,false);$('session-actions').hidden=false;$('status-retry').hidden=false;message(e.status===429?17:16);}
  finally{if(epoch===statusEpoch)statusPending=false;}
}
function renderCheckbox(key){
  $('captcha-box').hidden=false;$('captcha-label').hidden=false;
  const current=generation;
  widget=window.grecaptcha.enterprise.render($('captcha-box'),{sitekey:key,size:$('captcha-box').clientWidth<304?'compact':'normal',callback:value=>{
    if(current!==generation||!fresh()||busy)return;
    captcha=typeof value==='string'?value:'';maybeSubmit();
  },'expired-callback':()=>{if(current===generation){captcha='';update();}},'error-callback':()=>{if(current===generation)failure(18);}});
}
$('start').addEventListener('click',async()=>{
  if(busy)return;busy=true;$('start').disabled=true;message(15);
  const current=generation;
  try{
    const c=await api({action:'challenge'});
    applyAccountMode(c.account_mode);
    if(current!==generation)return;
    if(!/^[a-f0-9]{64}$/.test(c.csrf)||!/^[a-f0-9]{64}$/.test(c.nonce)||typeof c.client_id!=='string'||typeof c.site_key!=='string')throw new Error('bad challenge');
    if(c.login_mode!==undefined&&!['adaptive','smart'].includes(c.login_mode))throw new Error('bad login mode');
    loginMode=c.login_mode==='smart'?'smart':c.login_mode==='adaptive'?'adaptive':'checkbox';
    if(loginMode==='adaptive'&&(typeof c.risk_site_key!=='string'||!/^[A-Za-z0-9_-]{20,200}$/.test(c.risk_site_key)||c.risk_site_key===c.site_key))throw new Error('bad score key');
    csrf=c.csrf;checkboxKey=c.site_key;scoreKey=loginMode==='adaptive'?c.risk_site_key:'';
    deadline=Date.now()+270000;
    panels(false,true,false);
    $('captcha-box').hidden=true;$('captcha-label').hidden=true;
    expiryTimer=setTimeout(()=>failure(21),270000);
    await Promise.all([
      load('https://accounts.google.com/gsi/client',done=>{if(window.google?.accounts?.id)done();}),
      ...(loginMode==='smart'?[]:[load('https://www.google.com/recaptcha/enterprise.js?render='+(scoreKey?encodeURIComponent(scoreKey):'explicit')+'&hl='+encodeURIComponent(lang),done=>window.grecaptcha.enterprise.ready(done))])
    ]);
    if(current!==generation)return;
    if(!fresh())throw new Error('expired');
    if(loginMode==='checkbox')renderCheckbox(checkboxKey);
    window.google.accounts.id.initialize({client_id:c.client_id,nonce:c.nonce,auto_select:false,callback:r=>{
      if(current!==generation||!fresh()||busy)return;
      credential=typeof r.credential==='string'?r.credential:'';
      if(credential)message(20);maybeSubmit();
    }});
    window.google.accounts.id.renderButton($('google-box'),{theme:'outline',size:'large',text:'continue_with',locale:lang,width:Math.min(320,Math.max(200,$('google-box').clientWidth))});
    message(null);
  }catch(e){if(current===generation){panels(false,true,false);failure(e.status===429?17:16);}}
  finally{busy=false;maybeSubmit();}
});
async function submitLogin(){
  update();if($('submit').disabled)return;
  busy=true;update();
  const mode=loginMode,key=scoreKey,stepKey=checkboxKey;
  const payload=mode==='smart'?{action:'smart_login',csrf,credential}:mode==='adaptive'?{action:'adaptive_login',csrf,credential,risk_token:''}:mode==='stepup'?{action:'adaptive_stepup',proof:stepProof,captcha}:{action:'login',csrf,credential,captcha};
  clear();const current=generation;
  $('google-box').replaceChildren();$('captcha-box').hidden=true;$('captcha-label').hidden=true;
  let timer=0;
  try{
    if(mode==='adaptive'){
      $('message').textContent=adaptiveText[0];
      payload.risk_token=await Promise.race([window.grecaptcha.enterprise.execute(key,{action:'student_login'}),new Promise((_,reject)=>{timer=setTimeout(()=>reject(new Error('timeout')),15000);})]);
      if(current!==generation)return;
      if(typeof payload.risk_token!=='string'||!payload.risk_token)throw new Error('empty score token');
    }else message(22);
    const r=await api(payload);
    if(current!==generation)return;
    if(r.signed_in===true&&r.step_up_required!==true){location.reload();return;}
    if(['smart','adaptive'].includes(mode)&&r.step_up_required===true&&r.signed_in!==true&&typeof r.proof==='string'&&/^[a-f0-9]{64}$/.test(r.proof)){
      loginMode='stepup';stepProof=r.proof;checkboxKey=stepKey;deadline=Date.now()+110000;
      expiryTimer=setTimeout(()=>failure(21),110000);
      $('google-label').hidden=true;$('captcha-label').textContent=adaptiveText[1];
      $('message').textContent=adaptiveText[1];
      if(mode==='smart')await load('https://www.google.com/recaptcha/enterprise.js?render=explicit&hl='+encodeURIComponent(lang),done=>window.grecaptcha.enterprise.ready(done));
      if(current!==generation||!fresh())return;
      // Render the official widget only when the server requires extra verification.
      // Real-browser compatibility of mixed keys must be confirmed before activation.
      renderCheckbox(stepKey);
      return;
    }
    throw new Error('not confirmed');
  }catch(e){if(current===generation)failure(e.status===429?17:18);}
  finally{
    clearTimeout(timer);
    for(const k of Object.keys(payload))payload[k]='';
    busy=false;update();
  }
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
$('academic-load').addEventListener('click',async()=>{
  if(busy||!profileCsrf||$('account-panel').hidden)return;
  academicBusy(true);$('academic-message').textContent=t[15];
  const current=profileCsrf;
  try{
    const r=await api({action:'academic_get',csrf:current});
    if(profileCsrf!==current)return;
    if(!Array.isArray(r.universities)||r.universities.length<1||r.universities.length>500||r.universities.some(x=>!x||typeof x.id!=='string'||!/^[a-z0-9-]{1,60}$/.test(x.id)||typeof x.name!=='string'||!x.name||x.name.length>300))throw new Error('invalid directory');
    academicUniversities=[...r.universities].sort((a,b)=>a.name.localeCompare(b.name,lang));
    const missing=academicFill(r.profile);renderHandoff(r.profile.university_id);setOverview(r.profile,academicUniversities.find(x=>x.id===r.profile.university_id));academicLoaded=true;$('academic-form').hidden=false;$('academic-load').hidden=true;
    $('academic-message').textContent=missing?ac[19]:'';
  }catch(e){
    if(profileCsrf!==current)return;
    if(e.status===403||e.status===404){clearAccount();panels(false,false,false);$('session-actions').hidden=false;message(16);}
    else $('academic-message').textContent=e.status===429?t[17]:ac[16];
  }finally{academicBusy(false);}
});
$('handoff-apply').addEventListener('click',()=>{
  if(busy||!profileCsrf||!academicLoaded||!savedUniversity||$('account-panel').hidden)return;
  if(!academicUniversities.some(x=>x.id===savedUniversity))return;
  try{
    localStorage.setItem('ua-my-university-v1',savedUniversity);
    if(localStorage.getItem('ua-my-university-v1')!==savedUniversity)throw new Error('not saved');
    location.assign('./?lang='+encodeURIComponent(lang)+'#home');
  }catch{$('handoff-message').textContent=handoff[4];}
});
$('academic-clear').addEventListener('click',()=>{
  if(busy||!academicLoaded||!profileCsrf)return;
  for(const id of Object.values(academicFields))$(id).value='';
  $('academic-message').textContent=ac[18];
});
$('academic-form').addEventListener('submit',async e=>{
  e.preventDefault();
  if(busy||!academicLoaded||!profileCsrf||$('account-panel').hidden)return;
  const profile=Object.fromEntries(Object.entries(academicFields).map(([k,id])=>[k,$(id).value||null]));
  const current=profileCsrf;academicBusy(true);$('academic-message').textContent=t[22];
  try{
    const r=await api({action:'academic_save',csrf:current,profile});
    if(profileCsrf!==current)return;
    academicFill(r.profile);renderHandoff(r.profile.university_id);setOverview(r.profile,academicUniversities.find(x=>x.id===r.profile.university_id));$('academic-message').textContent=ac[15];
  }catch(e){
    if(profileCsrf!==current)return;
    if(e.status===403||e.status===404){clearAccount();panels(false,false,false);$('session-actions').hidden=false;message(16);}
    else $('academic-message').textContent=e.status===429?t[17]:ac[17];
  }finally{academicBusy(false);}
});
$('logout').addEventListener('click',async()=>{
  if(busy)return;stopAuto();busy=true;$('logout').disabled=true;message(22);
  try{const r=await api({action:'logout'});if(r.signed_out!==true)throw new Error('not confirmed');clearAccount();location.reload();}
  catch{message(19);$('logout').disabled=false;}
  finally{busy=false;}
});
window.addEventListener('pagehide',()=>{
  // Keep the history entry free of private data. An idle signed-in dashboard
  // can revalidate in-place; interrupted requests or login flows reload safely.
  resumeRequiresReload=busy||statusPending||$('account-panel').hidden;
  ++statusEpoch;statusPending=false;
  clear();clearAccount();checking();
});
window.addEventListener('pageshow',e=>{
  if(!e.persisted)return;
  if(resumeRequiresReload){location.reload();return;}
  void status();
});
status();
})();
