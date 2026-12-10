<?php
declare(strict_types=1);
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){http_response_code(404);header('X-Robots-Tag: noindex');exit;}
const UA_SEO_BASE='https://uniatlas.elahimiavagh.com/';
const UA_SEO_LOCALES=['tr','en','fa','ar','ru'];
function uaSeoWords(string $lang): array {
    static $words=null;
    if($words===null)$words=json_decode(<<<'JSON'
{"tr":["İstanbul öğrenci rehberi","İstanbul’da okuyan yerli ve uluslararası öğrenciler için ücretsiz, bağımsız rehber. Üniversiteler, ikamet, ulaşım, burslar, belgeler ve öğrenci yaşamı hakkında kaynaklar.","Ana sayfa","Rehberler","Konular","Üniversiteler","Telegram öğrenci topluluğu","Uygulamayı aç","Resmî kaynaklar","Son kaynak kontrolü","Tekrar kontrol tarihi","Öğrenci grubuna katıl","UniAtlas botunu aç","UniAtlas bağımsız bir bilgilendirme projesidir; resmî kurum değildir. İşlemden önce güncel şartları ilgili kurumdan doğrulayın.","Kaynak dizini: bağlantıların güncelliği ayrıca doğrulanmalıdır.","Sayfa bulunamadı","Üniversite dizini, mevcut 61 kaydın kısmi derlemesidir; eksiksiz veya güncel bir YÖK listesi değildir.","Araştırma tarihi","İlgili rehberler","Türkçe","Öğrenci araçları ve belgeler","Grup ve bot, İstanbul’da öğrenci yaşamı hakkında bilgi ve iletişim için farklı araçlardır. Gruba katılın veya bot üzerinden rehberleri açın.","Kurum bağlantıları","Tüm öğrenciler","Uluslararası öğrenciler","Türkiye vatandaşları","Bu konuda henüz yayımlanmış rehber yok.","Kaynak bilgisi","Gizlilik"],"en":["Istanbul student guide","A free independent guide for local and international students in Istanbul. Find resources on universities, residence permits, transport, scholarships, documents and student life.","Home","Guides","Topics","Universities","Istanbul student Telegram community","Open the app","Official sources","Last source check","Next review date","Join the student group","Open UniAtlas bot","UniAtlas is an independent information project, not a government authority. Verify current requirements with the responsible institution before acting.","Source directory: the currency of links needs separate verification.","Page not found","This partial university directory contains the existing 61 records; it is not a complete or current YÖK census.","Research date","Related guides","English","Student tools and documents","The group and bot offer different ways to find information and connect about student life in Istanbul. Join the discussion or open guides in the bot.","Institution links","All students","International students","Turkish citizens","No published guide for this topic yet.","Source information","Privacy"],"fa":["راهنمای دانشجویان استانبول","راهنمای رایگان و مستقل دانشجویان ایرانی، خارجی و ترک در استانبول؛ منابع دانشگاه‌ها، اقامت، حمل‌ونقل، بورسیه، مدارک و زندگی دانشجویی.","خانه","راهنماها","موضوعات","دانشگاه‌ها","جامعه تلگرامی دانشجویان استانبول","ورود به برنامه","منابع رسمی","آخرین بررسی منبع","تاریخ بازبینی بعدی","عضویت در گروه دانشجویان","ورود به ربات UniAtlas","UniAtlas یک پروژه اطلاع‌رسانی مستقل است و مرجع دولتی نیست. پیش از اقدام شرایط به‌روز را از مرجع مربوط تأیید کنید.","فهرست منابع؛ به‌روز بودن پیوندها نیازمند بررسی جداگانه است.","صفحه یافت نشد","این فهرست ناقص شامل ۶۱ رکورد موجود دانشگاهی است؛ فهرست کامل یا به‌روز YÖK محسوب نمی‌شود.","تاریخ پژوهش","راهنماهای مرتبط","فارسی","ابزارها و مدارک دانشجویی","گروه و ربات دو راه متفاوت برای دریافت اطلاعات و ارتباط درباره زندگی دانشجویی استانبول هستند. به گروه بپیوندید یا راهنماها را در ربات باز کنید.","پیوندهای دانشگاه","همه دانشجویان","دانشجویان خارجی","دانشجویان ترک","هنوز راهنمای منتشرشده‌ای برای این موضوع وجود ندارد.","اطلاعات منبع","حریم خصوصی"],"ar":["دليل الطلاب في إسطنبول","دليل مجاني ومستقل للطلاب المحليين والدوليين في إسطنبول. مصادر الجامعات والإقامة والمواصلات والمنح والوثائق والحياة الطلابية.","الرئيسية","الأدلة","المواضيع","الجامعات","مجتمع طلاب إسطنبول على تيليجرام","افتح التطبيق","المصادر الرسمية","آخر تحقق من المصدر","موعد المراجعة التالية","انضم إلى مجموعة الطلاب","افتح بوت UniAtlas","UniAtlas مشروع معلومات مستقل وليس جهة حكومية. تحقق من الشروط الحالية لدى الجهة المختصة قبل اتخاذ إجراء.","دليل المصادر: يجب التحقق من حداثة الروابط بشكل منفصل.","الصفحة غير موجودة","هذا دليل جزئي يضم السجلات الـ61 الحالية، وليس قائمة شاملة أو محدثة من YÖK.","تاريخ البحث","الأدلة ذات الصلة","العربية","أدوات ووثائق الطلاب","توفر المجموعة والبوت طريقتين مختلفتين للمعلومات والتواصل حول الحياة الطلابية في إسطنبول. انضم للنقاش أو افتح الأدلة في البوت.","روابط المؤسسة","جميع الطلاب","الطلاب الدوليون","المواطنون الأتراك","لا يوجد دليل منشور لهذا الموضوع بعد.","معلومات المصدر","الخصوصية"],"ru":["Студенческий гид по Стамбулу","Бесплатный независимый гид для местных и иностранных студентов Стамбула. Университеты, ВНЖ, транспорт, стипендии, документы и студенческая жизнь.","Главная","Руководства","Темы","Университеты","Студенческое сообщество Стамбула в Telegram","Открыть приложение","Официальные источники","Последняя проверка источника","Дата следующей проверки","Вступить в группу студентов","Открыть бот UniAtlas","UniAtlas — независимый информационный проект, а не государственный орган. Уточняйте актуальные условия у компетентного учреждения. Переводы подготовлены и сверены с помощью ИИ.","Справочник источников: актуальность ссылок требует отдельной проверки.","Страница не найдена","Частичный справочник содержит 61 существующую запись; это не полный и не актуализированный перечень YÖK.","Дата исследования","Другие руководства","Русский","Студенческие инструменты и документы","Группа и бот — разные способы получать информацию и общаться о студенческой жизни в Стамбуле. Вступите в группу или откройте руководства в боте.","Ссылки учреждения","Все студенты","Иностранные студенты","Граждане Турции","Опубликованных руководств по этой теме пока нет.","Информация об источнике","Конфиденциальность"]}
JSON
,true,512,JSON_THROW_ON_ERROR);
    return $words[$lang];
}
function uaSeoExtraWords(string $l): array {
    static $words=null;if($words===null)$words=json_decode(<<<'JSON'
{"tr":["Gezinme yolu","İlgili konular","Kampüs bilgileri","Devlet üniversitesi","Vakıf üniversitesi","Şehir","Bölge","Adres","Bütçe hesaplayıcı","Formlar ve belgeler","Metro haritası"],"en":["Breadcrumb","Related topics","Campus information","Public university","Foundation university","City","District","Address","Budget calculator","Forms and documents","Metro map"],"fa":["مسیر صفحه","موضوعات مرتبط","اطلاعات پردیس‌ها","دانشگاه دولتی","دانشگاه وقفی","شهر","منطقه","نشانی","محاسبه بودجه","فرم‌ها و مدارک","نقشه مترو"],"ar":["مسار التنقل","مواضيع ذات صلة","معلومات الحرم الجامعي","جامعة حكومية","جامعة وقفية","المدينة","المنطقة","العنوان","حاسبة الميزانية","النماذج والوثائق","خريطة المترو"],"ru":["Навигационная цепочка","Связанные темы","Информация о кампусах","Государственный университет","Университет фонда","Город","Район","Адрес","Калькулятор бюджета","Бланки и документы","Карта метро"]}
JSON
,true,512,JSON_THROW_ON_ERROR);return $words[$l];
}
function uaSeoBreadcrumbs(string $l,string $p,string $id,string $title): array {
    $w=uaSeoWords($l);$crumbs=[['name'=>$w[2],'url'=>uaSeoUrl($l)]];
    if($p==='home')return $crumbs;
    if(in_array($p,['guide','topic'],true))$crumbs[]=['name'=>$w[3],'url'=>uaSeoUrl($l,'guides')];
    if($p==='guide'){
        $cat=uaSeoPublished($l)[$id]['category_id'];
        if(uaSeoAvailable($l,'topic',$cat))$crumbs[]=['name'=>uaSeoTopics($l)[$cat]['title'],'url'=>uaSeoUrl($l,'topic',$cat)];
    }
    if($p==='line')$crumbs[]=['name'=>uaSeoToolData()['metro']['text'][$l][0],'url'=>uaSeoUrl($l,'tool','metro')];
    if($p==='form')$crumbs[]=['name'=>uaSeoToolData()['forms']['text'][$l][0],'url'=>uaSeoUrl($l,'tool','forms')];
    if($p==='tool')$crumbs[]=['name'=>uaSeoToolWords($l)['hub'][0],'url'=>uaSeoUrl($l,'tools')];
    if($p==='university')$crumbs[]=['name'=>$w[5],'url'=>uaSeoUrl($l,'universities')];
    $crumbs[]=['name'=>$title,'url'=>uaSeoUrl($l,$p,$id)];return $crumbs;
}
function uaSeoBreadcrumbJson(array $crumbs): string {
    $items=[];foreach($crumbs as $i=>$c)$items[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$c['name'],'item'=>$c['url']];
    return json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$items],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
}
function uaSeoRelatedTopics(string $l,string $cat): string {
    $related=['residence'=>['career','health','universities','rights'],'career'=>['residence','universities','rights'],'health'=>['residence','living'],'transport'=>['universities','living','museums'],'universities'=>['residence','scholarships','career','transport'],'benefits'=>['courses','universities'],'courses'=>['benefits','career'],'museums'=>['transport','living'],'rights'=>['residence','career','living'],'living'=>['transport','rights','health'],'scholarships'=>['universities','living']];
    $out=[];foreach($related[$cat]??[] as $id)if(uaSeoAvailable($l,'topic',$id))$out[]=uaSeoA(uaSeoUrl($l,'topic',$id),uaSeoTopics($l)[$id]['title']);
    return $out?'<h2>'.uaSeoH(uaSeoExtraWords($l)[1]).'</h2><ul><li>'.implode('</li><li>',$out).'</li></ul>':'';
}
function uaSeoUniversityFacts(string $l,array $x): string {
    $w=uaSeoWords($l);$e=uaSeoExtraWords($l);$out='';
    if(!empty($x['city']))$out.='<p>'.uaSeoH($e[5].': '.$x['city']).'</p>';
    $type=['public'=>3,'foundation'=>4][$x['type']??'']??null;
    if($type!==null&&uaSeoSafe($x['type_source']??''))$out.='<p>'.uaSeoH($e[$type]).' · '.uaSeoA($x['type_source'],$w[27]).'</p>';
    $campuses=[];
    foreach($x['campuses']??[] as $c){
        if(empty($c['name'])||!uaSeoSafe($c['source']??''))continue;
        $s='<li><strong>'.uaSeoH($c['name']).'</strong>';
        foreach(['district'=>6,'address'=>7] as $key=>$n)if(!empty($c[$key]))$s.=' · '.uaSeoH($e[$n].': '.$c[$key]);
        $campuses[]=$s.' · '.uaSeoA($c['source'],$w[27]).'</li>';
    }
    if($campuses)$out.='<h2>'.uaSeoH($e[2]).'</h2><ul>'.implode('',$campuses).'</ul>';
    return $out;
}
function uaSeoH(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function uaSeoUrl(string $l,string $p='home',string $id=''): string {
    return UA_SEO_BASE.'seo.php?'.http_build_query(['lang'=>$l]+($p==='home'?[]:['page'=>$p])+($id===''?[]:['id'=>$id]),'','&',PHP_QUERY_RFC3986);
}
function uaSeoApp(string $l,string $route='home'): string {return UA_SEO_BASE.'?'.http_build_query(['lang'=>$l,'ua_route'=>$route],'','&',PHP_QUERY_RFC3986);}
function uaSeoSafe(string $u): bool {return str_starts_with($u,'https://')&&filter_var($u,FILTER_VALIDATE_URL)!==false&&parse_url($u,PHP_URL_USER)===null&&parse_url($u,PHP_URL_PASS)===null;}
function uaSeoA(string $u,string $label): string {return uaSeoSafe($u)?'<a href="'.uaSeoH($u).'">'.uaSeoH($label).'</a>':uaSeoH($label);}
function uaSeoCatalog(string $l): array {return array_column(catalog($l),'title','id');}
function uaSeoTopics(string $l): array {static $cache=[];return $cache[$l]??=array_column(catalog($l),null,'id');}
function uaSeoAppSource(): string {
    static $raw=null;if($raw!==null)return $raw;
    $s=file_get_contents(__DIR__.'/assets/app.js',false,null,0,8000001);
    if(!is_string($s)||strlen($s)>8000000)throw new RuntimeException('Public catalog unavailable');
    return $raw=$s;
}
function uaSeoUniversities(): array {
    static $records=null;if($records!==null)return $records;
    $raw=uaSeoAppSource();
    if(!is_string($raw)||strlen($raw)>8000000||preg_match('/^const UA_UNIVERSITIES=(.+);$/m',$raw,$m)!==1)throw new RuntimeException('University directory unavailable');
    $d=json_decode($m[1],true,512,JSON_THROW_ON_ERROR);
    return $records=array_column($d['records'],null,'id');
}
function uaSeoUniName(array $x,string $l): string {
    if(in_array($l,['ru','fa'],true)){
        $rx=$l==='ru'?'/\p{Cyrillic}/u':'/\p{Arabic}/u';
        foreach($x['aliases'] as $a)if(preg_match($rx,$a)===1)return $a.' · '.$x['name'];
    }
    return $x['name'];
}
function uaSeoUniLinks(array $x): array {return array_values(array_filter($x['links'],fn($a)=>uaSeoSafe($a['url']??'')&&uaSeoSafe($a['source']??'')));}
function uaSeoUniStatus(string $l,?string $status): string {$words=['tr'=>['researched'=>'Kamuya açık sayfa daha önce incelenmiş; güncel erişimi kontrol edin.','source_listed'=>'Kaynakta listelenmiş; doğrudan erişim doğrulanmadı.','directory_listed'=>'Dizin kaydı; güncellik doğrulanmadı.','unreviewed'=>'İnceleme durumu doğrulanmadı.'],'en'=>['researched'=>'Public page previously reviewed; check current access.','source_listed'=>'Listed by a source; direct access not verified.','directory_listed'=>'Directory listing; currency not verified.','unreviewed'=>'Review status not verified.'],'fa'=>['researched'=>'صفحه عمومی قبلاً بررسی شده؛ دسترسی فعلی را بررسی کنید.','source_listed'=>'در منبع معرفی شده؛ دسترسی مستقیم تأیید نشده.','directory_listed'=>'ثبت در فهرست؛ به‌روز بودن تأیید نشده.','unreviewed'=>'وضعیت بررسی تأیید نشده است.'],'ar'=>['researched'=>'تمت مراجعة الصفحة العامة سابقاً؛ تحقق من الوصول الحالي.','source_listed'=>'مدرج في مصدر؛ لم يتم التحقق من الوصول المباشر.','directory_listed'=>'مدرج في دليل؛ لم يتم التحقق من حداثته.','unreviewed'=>'حالة المراجعة غير مؤكدة.'],'ru'=>['researched'=>'Публичная страница ранее изучена; проверьте текущий доступ.','source_listed'=>'Указано в источнике; прямой доступ не проверен.','directory_listed'=>'Запись каталога; актуальность не проверена.','unreviewed'=>'Статус проверки не подтверждён.']];$t=$words[$l]??$words['en'];return $t[$status??'unreviewed']??$t['unreviewed'];}
function uaSeoUniLabels(string $l): array {
    $k=['website','calendar','obs','international','library','student','campuses','announcements','forms','programs'];
    $v=['tr'=>['Web sitesi','Akademik takvim','Öğrenci bilgi sistemi','Uluslararası ofis','Kütüphane','Öğrenci işleri','Kampüsler','Duyurular','Formlar','Programlar'],'en'=>['Website','Academic calendar','Student system','International office','Library','Student affairs','Campuses','Announcements','Forms','Programs'],'fa'=>['وب‌سایت','تقویم آموزشی','سامانه دانشجویی','دفتر بین‌الملل','کتابخانه','امور دانشجویی','پردیس‌ها','اطلاعیه‌ها','فرم‌ها','رشته‌ها'],'ar'=>['الموقع','التقويم الأكاديمي','نظام الطلاب','المكتب الدولي','المكتبة','شؤون الطلاب','الحرم الجامعي','الإعلانات','النماذج','البرامج'],'ru'=>['Сайт','Учебный календарь','Студенческая система','Международный отдел','Библиотека','Студенческий отдел','Кампусы','Объявления','Бланки','Программы']];
    return array_combine($k,$v[$l]);
}
// Search titles are based on actual listed resources; no assumed service availability.
function uaSeoUniServices(string $l,array $x): array {
    $labels=uaSeoUniLabels($l);$available=array_column(uaSeoUniLinks($x),'kind');
    $out=[];foreach(['calendar','student','obs','international','programs','library','campuses','announcements','forms','website'] as $kind)
        if(in_array($kind,$available,true))$out[$kind]=$labels[$kind];
    return $out;
}
function uaSeoUniTitle(string $l,array $x): string {
    $labels=array_slice(array_values(uaSeoUniServices($l,$x)),0,2);
    return uaSeoUniName($x,$l).' — '.($labels?implode(', ',$labels):uaSeoWords($l)[22]);
}
function uaSeoUniDescription(string $l,array $x): string {
    $labels=implode(', ',array_slice(array_values(uaSeoUniServices($l,$x)),0,4));
    $w=['tr'=>'%s için öğrenci bağlantıları: %s. Kaynak tarihlerini ve erişim durumunu inceleyin. Bağımsız rehber.',
        'en'=>'Student resources for %s: %s. See source dates and access status in this independent guide.',
        'fa'=>'راهنمای مستقل پیوندهای دانشجویی %s: %s. تاریخ منابع و وضعیت دسترسی را بررسی کنید.',
        'ar'=>'دليل مستقل لروابط الطلاب في %s: %s. راجع تواريخ المصادر وحالة الوصول.',
        'ru'=>'Независимый справочник для студентов %s: %s. Смотрите даты источников и статус доступа.'];
    return sprintf($w[$l],uaSeoUniName($x,$l),$labels);
}
function uaSeoUniversityDirectoryTitle(string $l): string {
    return ['tr'=>'İstanbul üniversiteleri ve öğrenci işleri bağlantıları','en'=>'Universities in Istanbul: student services and links','fa'=>'دانشگاه‌های استانبول؛ پیوندهای امور دانشجویی','ar'=>'جامعات إسطنبول: روابط وخدمات الطلاب','ru'=>'Университеты Стамбула: студенческие службы и ссылки'][$l];
}
function uaSeoUniversityDirectoryDesc(string $l): string {
    return ['tr'=>'İstanbul üniversitelerinin kısmi rehberi: akademik takvimler, öğrenci işleri, OBS, uluslararası ofisler ve diğer kaynaklar. Kaynak durumunu kontrol edin.','en'=>'A partial directory of Istanbul universities: academic calendars, student affairs, student systems, international offices and other resources. Check source status.','fa'=>'فهرست جزئی دانشگاه‌های استانبول، تقویم آموزشی، امور دانشجویی، سامانه‌ها و دفاتر بین‌الملل. وضعیت منابع را بررسی کنید.','ar'=>'دليل جزئي لجامعات إسطنبول: التقويم الأكاديمي وشؤون الطلاب وأنظمة الطلاب والمكاتب الدولية. تحقق من حالة المصادر.','ru'=>'Частичный каталог университетов Стамбула: учебные календари, студенческие отделы, системы и международные офисы. Проверяйте статус источников.'][$l];
}
function uaSeoUniversityGuideLinks(string $l): string {
    $ids=['student-certificate-edevlet','transcript-edevlet','student-istanbulkart-online','mandatory-internship-exemption','university-edevlet-services','kyk-scholarship-loan-application','international-dormitory-application'];
    $titles=['tr'=>'Öğrenciler için ilgili rehberler','en'=>'Related student guides','fa'=>'راهنماهای مرتبط دانشجویی','ar'=>'أدلة ذات صلة للطلاب','ru'=>'Полезные руководства для студентов'];
    $links=[];foreach($ids as $id)if(uaSeoAvailable($l,'guide',$id)){
        $g=uaSeoPublished($l)[$id];$links[]=uaSeoA(uaSeoUrl($l,'guide',$id),uaSeoGuideTitle($l,$g));
    }
    return $links?'<h2>'.uaSeoH($titles[$l]).'</h2><ul><li>'.implode('</li><li>',$links).'</li></ul>':'';
}
function uaSeoPublished(string $l): array {static $cache=[];return $cache[$l]??=array_column(uaPublicGuides($l),null,'slug');}
function uaSeoCategoryGuides(string $l,string $id): array {return array_values(array_filter(uaSeoPublished($l),fn($g)=>$g['category_id']===$id));}
// Server-rendered discovery pages for existing tools; no personal input in these URLs.
function uaSeoToolData(): array {
    static $data=null;
    if($data===null)$data=json_decode(<<<'UA_SEO_TOOLS_JSON'
{"final-grade":{"route":null,"file":"grade-calculator.html","guides":["student-certificate-edevlet","transcript-edevlet"],"text":{"tr":["Vize final notu hesaplama ve finalden kaç almalıyım?","Vize ve diğer ders içi notların ortalaması, final ağırlığı ve hedef not ile gerekli final puanını hesaplayın.","Ders içi ortalamanızı 0–100 arasında girin. Finalin yüzdelik ağırlığını ve hedef ders notunu seçin; varsa üniversitenizin asgari final şartını ekleyin. Sonuç, girdiğiniz kurallara göre hesaplanır.","Örnek: ders içi ortalama 60, final ağırlığı %60 ve hedef 70 ise gereken final en az 76,67 olur. Üniversitenizin geçme ve yuvarlama kurallarını ayrıca kontrol edin."],"en":["Final exam grade calculator: what score do I need?","Calculate the final exam score needed for your target using your coursework average and exam weight.","Enter coursework average, final weight and target from 0–100. Add a minimum final score if your university requires one. The result uses your inputs, not a universal pass rule.","Example: coursework 60, final weight 60%, target 70 requires at least 76.67. Check your institution's rounding and passing rules."],"fa":["محاسبه نمره پایان‌ترم؛ فاینال چند بگیرم؟","با میانگین نمرات کلاسی، وزن فاینال و نمره هدف، نمره لازم امتحان پایان‌ترم را حساب کنید.","میانگین نمرات، درصد وزن فاینال و نمره هدف را از صفر تا صد وارد کنید. اگر دانشگاه حداقل نمره فاینال دارد، آن را نیز وارد کنید. نتیجه بر اساس ورودی شماست.","مثال: میانگین ۶۰، وزن فاینال ۶۰ درصد و هدف ۷۰، نمره فاینال حداقل ۷۶٫۶۷ می‌خواهد. مقررات قبولی و گرد کردن دانشگاه را بررسی کنید."],"ar":["حساب درجة الامتحان النهائي: كم أحتاج للنجاح؟","احسب الدرجة المطلوبة في النهائي باستخدام متوسط الأعمال ووزن الامتحان والهدف.","أدخل المتوسط والوزن والهدف من صفر إلى 100. أضف الحد الأدنى للنهائي إذا اشترطته جامعتك. النتيجة تعتمد على مدخلاتك.","مثال: متوسط 60 ووزن النهائي 60% وهدف 70 يتطلب 76.67 على الأقل. تحقق من قواعد النجاح والتقريب في جامعتك."],"ru":["Калькулятор оценки за финальный экзамен","Рассчитайте нужный балл за экзамен по текущей средней оценке, весу экзамена и целевому баллу.","Введите средний балл, вес финального экзамена и цель от 0 до 100. При необходимости укажите минимальный балл за экзамен. Расчёт зависит от ваших параметров.","Пример: средний балл 60, вес 60%, цель 70 — потребуется не менее 76,67. Уточните правила округления и зачёта в вузе."]}},"gpa":{"route":null,"file":"gpa-calculator.html","guides":["transcript-edevlet","student-certificate-edevlet"],"text":{"tr":["Üniversite not ortalaması hesaplama (GPA, GANO, AKTS)","Ders kredileri ve 4.00 üzerinden katsayılarla dönem ortalamanızı ve tahmini genel ortalamanızı hesaplayın.","Tek bir kredi türü seçin: AKTS veya üniversite kredisi. Her dersin kredisini ve 0–4 katsayısını girin. Önceki kredi ve ortalama bilgisiyle tahmini genel ortalamayı da hesaplayabilirsiniz.","Örnek: 3 kredilik 4.00 ve 2 kredilik 3.00 dersin ağırlıklı ortalaması (3×4+2×3)/5 = 3.60. Harf katsayıları ve tekrar kuralları üniversiteye göre değişir; AKTS ve yerel kredileri karıştırmayın."],"en":["University GPA calculator (ECTS and credits)","Calculate semester GPA and approximate cumulative GPA using course credits and grade points out of 4.","Choose one credit basis: ECTS or local credits. Enter each course's credits and grade points from 0 to 4. Optionally add prior credits and cumulative GPA.","Example: 3 credits at 4.0 and 2 at 3.0 give (3×4+2×3)/5 = 3.60. Use your university's actual grade scale and repeat rules; do not mix credit types."],"fa":["محاسبه معدل دانشگاه در ترکیه (GPA و AKTS)","معدل ترم و معدل کل تقریبی را با تعداد واحدها و ضرایب نمره از ۴ محاسبه کنید.","یک نوع واحد انتخاب کنید: AKTS یا واحد دانشگاه. تعداد واحد و ضریب هر درس از صفر تا چهار را وارد کنید. معدل و واحدهای پیشین برای محاسبه تقریبی معدل کل اختیاری‌اند.","مثال: درس ۳ واحدی با ضریب ۴ و درس ۲ واحدی با ضریب ۳، معدل وزنی ۳٫۶۰ دارند. واحدها را مخلوط نکنید و جدول نمرات دانشگاه را ملاک قرار دهید."],"ar":["حاسبة المعدل الجامعي GPA وECTS","احسب معدل الفصل والمعدل التراكمي التقريبي باستخدام الساعات ومعامل الدرجات من 4.","اختر نوعاً واحداً من الأرصدة: ECTS أو أرصدة الجامعة. أدخل رصيد كل مقرر ومعامله من 0 إلى 4. يمكنك إضافة الرصيد والمعدل السابقين.","مثال: 3 أرصدة بمعامل 4 و2 بمعامل 3 تعطي 3.60. لا تخلط أنواع الأرصدة واستعمل سلم جامعتك وقواعد الإعادة."],"ru":["Калькулятор GPA и ECTS для университета","Рассчитайте средний балл за семестр и приблизительный общий GPA по кредитам и баллам от 0 до 4.","Выберите один тип кредитов: ECTS или местные. Введите кредиты и коэффициенты дисциплин. Для приблизительного общего GPA добавьте предыдущие кредиты и средний балл.","Пример: 3 кредита с 4,0 и 2 с 3,0 дают 3,60. Не смешивайте типы кредитов; используйте правила своего вуза."]}},"budget":{"route":"toolkit/budget","file":null,"guides":["istanbul-transport-fare-directory","kent-lokantalari"],"text":{"tr":["İstanbul öğrenci aylık yaşam gideri ve bütçe hesaplayıcı","Kendi kira, ulaşım, yemek ve diğer giderlerinizi TL olarak girerek aylık toplamı hesaplayın.","Kişisel aylık giderlerinizi girin ve toplamı kontrol edin. Yıllık tahmin aylık toplamın 12 katıdır. Farklı barınma seçeneklerini kendi rakamlarınızla karşılaştırabilirsiniz.","Örnek: toplam aylık gideriniz 10.000 TL ise yıllık basit tahmin 120.000 TL'dir. Bu örnek İstanbul'un güncel fiyatı veya yaşam maliyeti tahmini değildir."],"en":["Istanbul student monthly budget calculator","Enter your own rent, transport, food and other expenses in Turkish lira to estimate your monthly budget.","Enter your own monthly expenses, inspect the total and compare scenarios. The annual estimate is the monthly total multiplied by 12.","Example: a hypothetical monthly total of TRY 10,000 gives TRY 120,000 per year. These are not current Istanbul prices or an official cost estimate."],"fa":["محاسبه هزینه زندگی و بودجه دانشجویی استانبول","هزینه‌های شخصی اجاره، خوراک، حمل‌ونقل و سایر مخارج را به لیر وارد کنید.","مبالغ ماهانه خود را وارد کنید و جمع را ببینید. برآورد سالانه برابر ۱۲ برابر جمع ماهانه است. سناریوهای مختلف را با اعداد واقعی خود مقایسه کنید.","مثال فرضی: ۱۰ هزار لیر در ماه برابر ۱۲۰ هزار لیر در سال است. این عدد قیمت روز استانبول یا برآورد رسمی نیست."],"ar":["حاسبة ميزانية الطالب الشهرية في إسطنبول","أدخل مصاريفك الخاصة للسكن والنقل والطعام وغيرها بالليرة التركية.","أدخل مبالغك الشهرية وراجع المجموع وقارن السيناريوهات. التقدير السنوي هو المجموع الشهري مضروباً في 12.","مثال افتراضي: 10,000 ليرة شهرياً تعطي 120,000 سنوياً. هذه ليست أسعار إسطنبول الحالية أو تقديراً رسمياً."],"ru":["Калькулятор ежемесячного бюджета студента в Стамбуле","Введите собственные расходы на жильё, транспорт, питание и другое в турецких лирах.","Введите свои ежемесячные расходы и сравните варианты. Годовая оценка равна месячной сумме, умноженной на 12.","Условный пример: 10 000 лир в месяц дают 120 000 в год. Это не текущие цены Стамбула и не официальный расчёт."]}},"forms":{"route":"forms","file":null,"guides":["student-certificate-edevlet","registered-address-document","mandatory-internship-exemption"],"text":{"tr":["Öğrenci dilekçe örnekleri ve Türkçe form hazırlama","Kira sözleşmesi, mazeret sınavı, kayıt dondurma, staj ve diğer öğrenci dilekçesi şablonlarını inceleyin.","Şablonu seçin, alanları cihazınızda doldurun veya boş yazdırın. Form arayüzü çok dillidir; hazırlanan belge Türkçedir. Resmî bağlantılar ayrıca sunulur.","Bunlar örnek şablonlardır, kurumun onaylı formu veya başvurusu değildir. Üniversitenizin ve ilgili kurumun güncel imza, belge, teslim ve noter koşullarını doğrulayın."],"en":["Student petition templates and Turkish forms","Find editable Turkish examples for rental contracts, makeup exams, enrollment freeze, internships and other requests.","Choose a template and fill it on your device or print a blank copy. The interface is multilingual and the generated document is Turkish. Official service links are listed separately.","These are sample templates, not institution-approved forms or submitted applications. Verify current signature, document, submission and notarization requirements."],"fa":["نمونه فرم و درخواست دانشجویی به زبان ترکی","نمونه قرارداد اجاره، درخواست امتحان جبرانی، توقف تحصیل، کارآموزی و سایر درخواست‌ها را ببینید.","قالب را انتخاب کنید و روی دستگاه پر کنید یا خالی چاپ کنید. رابط چندزبانه و خروجی فرم ترکی است. لینک‌های رسمی جداگانه ارائه می‌شوند.","این‌ها نمونه هستند و فرم رسمی تأییدشده یا درخواست ارسال‌شده محسوب نمی‌شوند. شرایط امضا، مدارک، تحویل و دفتر اسناد رسمی را بررسی کنید."],"ar":["نماذج طلبات الطلاب باللغة التركية","نماذج قابلة للتعبئة لعقد الإيجار والامتحان التعويضي وتجميد التسجيل والتدريب وغيرها.","اختر النموذج واملأه على جهازك أو اطبعه فارغاً. الواجهة متعددة اللغات والوثيقة الناتجة بالتركية. الروابط الرسمية منفصلة.","هذه نماذج إرشادية وليست استمارات معتمدة أو طلبات مقدمة. تحقق من متطلبات التوقيع والوثائق والتسليم والتوثيق."],"ru":["Образцы заявлений студентов на турецком языке","Заполняемые образцы договора аренды, заявлений на пересдачу, приостановку обучения, стажировку и другое.","Выберите шаблон, заполните на устройстве или распечатайте пустой. Интерфейс многоязычный, итоговый документ на турецком. Официальные ссылки даны отдельно.","Это примеры, не утверждённые бланки и не поданные заявления. Уточните требования к подписи, документам, подаче и нотариальному заверению."]}},"metro":{"route":"metro","file":null,"guides":["student-istanbulkart-online","istanbul-transport-fare-directory"],"text":{"tr":["İstanbul metro haritası, Marmaray ve metrobüs hatları","İstanbul toplu ulaşım ağının haritasını ve metro, tramvay, Marmaray, metrobüs hat rehberini açın.","Haritayı yakınlaştırın, hatları filtreleyin ve istasyon rehberinden bağlantıları inceleyin. Harita noktaları yalnızca eşleştirilmiş görselde kullanılabilir; resmî kaynak ayrıca bağlantılıdır.","Bu ağ rehberi canlı sefer, arıza, ücret veya yolculuk süresi bilgisi değildir. Hareket etmeden önce işletmecinin güncel bilgilerini kontrol edin."],"en":["Istanbul metro map, Marmaray and Metrobus lines","Explore Istanbul's public transport map and metro, tram, Marmaray and Metrobus line directory.","Zoom the map, filter lines and use the station directory to examine connections. Map hotspots depend on a matched image; the official source is also linked.","This network guide is not live service, fare or journey-time information. Check the operator before travelling."],"fa":["نقشه مترو استانبول، مارمارای و متروبوس","نقشه شبکه حمل‌ونقل استانبول و راهنمای خطوط مترو، تراموا، مارمارای و متروبوس را باز کنید.","روی نقشه زوم کنید، خطوط را فیلتر کنید و ارتباط ایستگاه‌ها را در راهنما ببینید. نقاط روی نقشه به تطبیق تصویر بستگی دارند؛ لینک منبع رسمی نیز موجود است.","این راهنما اطلاعات زنده حرکت، خرابی، کرایه یا زمان سفر نیست. قبل از حرکت اطلاعات اپراتور را بررسی کنید."],"ar":["خريطة مترو إسطنبول وخطوط مرمراي والمتروبوس","استعرض خريطة النقل العام في إسطنبول ودليل خطوط المترو والترام ومرمراي والمتروبوس.","كبّر الخريطة وصفّ الخطوط واستعرض وصلات المحطات. نقاط الخريطة تعتمد على تطابق الصورة؛ رابط المصدر الرسمي متاح أيضاً.","الدليل ليس معلومات مباشرة عن التشغيل أو الأسعار أو زمن الرحلة. راجع المشغّل قبل السفر."],"ru":["Карта метро Стамбула, Мармарай и метробус","Откройте карту общественного транспорта и справочник линий метро, трамвая, Мармарай и метробуса.","Увеличивайте карту, фильтруйте линии и проверяйте пересадки в справочнике станций. Точки на карте доступны только для согласованного изображения; есть ссылка на официальный источник.","Справочник не содержит оперативных данных о движении, тарифах и времени поездки. Проверяйте сведения оператора."]}},"checklist":{"route":"toolkit/check","file":null,"guides":["student-istanbulkart-online","student-certificate-edevlet","residence-renewal-window"],"text":{"tr":["İstanbul'da yeni öğrenciler için hazırlık listesi","Üniversiteye yeni başlayan öğrenciler için kişisel hazırlık adımlarınızı takip edin.","Öğrenci türünüzü seçin ve tamamladığınız maddeleri işaretleyin. Gerektiğinde kaynaklı rehberleri açarak resmî işlemleri ayrıca kontrol edin.","Liste kişisel hazırlık içindir; herkes için geçerli yasal zorunluluk veya tamamlanmış başvuru anlamına gelmez."],"en":["New student checklist for Istanbul","Track your personal preparation steps when starting university in Istanbul.","Select your student type and mark completed items. Open the source-backed guides to check official procedures separately.","This is a personal checklist, not a universal legal requirement or confirmation of an application."],"fa":["چک‌لیست دانشجویان تازه‌وارد استانبول","کارهای آماده‌سازی شخصی برای شروع دانشگاه در استانبول را پیگیری کنید.","نوع دانشجو را انتخاب کنید و موارد انجام‌شده را علامت بزنید. برای مراحل رسمی راهنماهای مستند را جداگانه بررسی کنید.","این فهرست شخصی است، نه الزام قانونی برای همه یا تأیید انجام درخواست."],"ar":["قائمة استعداد الطلاب الجدد في إسطنبول","تابع خطوات استعدادك الشخصي عند بدء الجامعة في إسطنبول.","اختر نوع الطالب وحدد المهام المنجزة. افتح الأدلة ذات المصادر للتحقق من الإجراءات الرسمية.","هذه قائمة شخصية وليست متطلبات قانونية عامة أو تأكيد تقديم طلب."],"ru":["Чек-лист нового студента в Стамбуле","Отмечайте личные шаги подготовки к началу учёбы в Стамбуле.","Выберите тип студента и отмечайте выполненные пункты. Проверяйте официальные процедуры по справочникам с источниками.","Это личный список, а не универсальные правовые требования или подтверждение заявки."]}},"deadlines":{"route":"toolkit/dates","file":null,"guides":["residence-renewal-window","kyk-scholarship-loan-application"],"text":{"tr":["Öğrenci kişisel tarih ve geri sayım takip aracı","Sınav, başvuru ve belge tarihleriniz için kendi geri sayım listenizi oluşturun.","Başlık ve son gün girerek kişisel tarih ekleyin. Araç İstanbul tarihine göre kalan günleri gösterir; yanlış tarihi düzenlemek için kaydı kaldırıp yeniden ekleyin.","Bu tarihler sizin girdilerinizdir, resmî duyuru veya otomatik hatırlatma değildir. Son başvuru tarihini kurumdan doğrulayın."],"en":["Student deadline countdown and date tracker","Create a personal countdown list for exams, applications and document deadlines.","Enter a title and due date. The tool shows remaining days using Istanbul dates; remove and re-add an item to correct it.","Dates are your own entries, not official announcements or automatic reminders. Confirm deadlines with the institution."],"fa":["شمارش معکوس و پیگیری تاریخ‌های دانشجویی","برای امتحان، درخواست و مهلت مدارک فهرست تاریخ شخصی بسازید.","عنوان و تاریخ پایان را وارد کنید. ابزار روزهای باقی‌مانده بر اساس تاریخ استانبول را نشان می‌دهد؛ برای اصلاح، مورد را حذف و دوباره اضافه کنید.","تاریخ‌ها ورودی خود شما هستند، نه اطلاعیه رسمی یا یادآوری خودکار. مهلت را از مؤسسه تأیید کنید."],"ar":["أداة العد التنازلي لمواعيد الطلاب","أنشئ قائمة شخصية لمواعيد الامتحانات والطلبات والوثائق.","أدخل عنواناً وتاريخاً نهائياً. تعرض الأداة الأيام المتبقية حسب تاريخ إسطنبول؛ احذف العنصر وأعد إضافته لتصحيحه.","هذه مواعيد تدخلها بنفسك وليست إعلانات رسمية أو تذكيرات تلقائية. تحقق من الموعد لدى المؤسسة."],"ru":["Трекер личных сроков и обратный отсчёт для студентов","Создайте личный список сроков экзаменов, заявок и документов.","Введите название и дату окончания. Инструмент показывает оставшиеся дни по дате Стамбула; для исправления удалите и добавьте запись.","Это введённые вами даты, не официальные объявления или автоматические напоминания. Уточняйте сроки у учреждения."]}}}
UA_SEO_TOOLS_JSON
,true,512,JSON_THROW_ON_ERROR);
    return $data;
}
function uaSeoToolWords(string $l): array {
    static $words=null;
    if($words===null)$words=json_decode(<<<'UA_SEO_TOOL_WORDS'
{"tr":{"hub":["Öğrenci araçları ve hesaplayıcılar","Not ve GPA hesaplama, bütçe, Türkçe dilekçe örnekleri, ulaşım haritası ve kişisel planlama araçları."],"open":"Aracı aç","other":"Diğer öğrenci araçları","source":"Resmî ağ haritası"},"en":{"hub":["Student tools and calculators","Grade and GPA calculators, budget, Turkish forms, transport map and personal planning tools."],"open":"Open the tool","other":"Other student tools","source":"Official network map"},"fa":{"hub":["ابزارها و ماشین‌حساب‌های دانشجویی","محاسبه نمره و معدل، بودجه، فرم ترکی، نقشه حمل‌ونقل و برنامه‌ریزی شخصی."],"open":"باز کردن ابزار","other":"سایر ابزارهای دانشجویی","source":"نقشه رسمی شبکه"},"ar":{"hub":["أدوات وحاسبات الطلاب","حساب الدرجات والمعدل والميزانية والنماذج التركية وخريطة النقل والتخطيط الشخصي."],"open":"افتح الأداة","other":"أدوات طلابية أخرى","source":"خريطة الشبكة الرسمية"},"ru":{"hub":["Инструменты и калькуляторы для студентов","Расчёт оценок и GPA, бюджет, турецкие бланки, карта транспорта и личное планирование."],"open":"Открыть инструмент","other":"Другие инструменты","source":"Официальная карта сети"}}
UA_SEO_TOOL_WORDS
,true,512,JSON_THROW_ON_ERROR);
    return $words[$l];
}
function uaSeoToolTarget(string $l,string $id): string {
    $t=uaSeoToolData()[$id];
    return $t['file']!==null?UA_SEO_BASE.$t['file'].'?lang='.rawurlencode($l):uaSeoApp($l,$t['route']);
}
function uaSeoToolCards(string $l,string $exclude=''): string {
    $out='<div class="cards">';
    foreach(uaSeoToolData() as $id=>$t){
        if($id===$exclude)continue;
        $a=$t['text'][$l];
        $out.='<article><h3>'.uaSeoA(uaSeoUrl($l,'tool',$id),$a[0]).'</h3><p>'.uaSeoH($a[1]).'</p></article>';
    }
    return $out.'</div>';
}
function uaSeoToolGuideLinks(string $l,array $ids): string {
    $guides=[];foreach($ids as $id)if(uaSeoAvailable($l,'guide',$id))$guides[]=uaSeoPublished($l)[$id];
    return $guides?'<h2>'.uaSeoH(uaSeoWords($l)[18]).'</h2>'.uaSeoGuides($l,$guides):'';
}
// Only existing editable templates, not official service URLs or personal form data.
function uaSeoFormCatalog(): array {
    static $data=null;if($data!==null)return $data;
    if(preg_match('/^const UA_FORMS=(.+);$/m',uaSeoAppSource(),$m)!==1)throw new RuntimeException('Form catalog unavailable');
    $d=json_decode($m[1],true,512,JSON_THROW_ON_ERROR);
    $d['templates']=array_column($d['templates'],null,'id');
    return $data=$d;
}
function uaSeoFormWords(string $l): array {
    static $w=null;
    if($w===null)$w=json_decode(<<<'UA_SEO_FORM_WORDS'
{"tr":["örneği ve doldurma","Türkçe hazırlanabilen örnek belge: %s. İçerik, alanlar ve yazdırma seçeneğini inceleyin; resmî form değildir.","Bu örneği aç","Belgenin alanları","Belge metni (önizleme)","Diğer form örnekleri","Kaynak / referans","Doldur ve yazdır veya HTML olarak kaydet. Tarayıcı yazdırma seçeneğiyle PDF oluşturabilirsin."],"en":["template and how to fill it","Editable Turkish sample: %s. Review the fields, preview and print option; this is not an official form.","Open this template","Fields in the template","Sample document text","Other form templates","Source / reference","Fill and print, or save as HTML. Your browser print option can create a PDF."],"fa":["؛ نمونه و نحوه تکمیل","نمونه قابل تکمیل به زبان ترکی: %s. فیلدها، پیش‌نمایش و امکان چاپ را ببینید؛ فرم رسمی نیست.","باز کردن همین قالب","فیلدهای نمونه فرم","پیش‌نمایش متن نمونه","سایر نمونه فرم‌ها","منبع و مرجع","فرم را تکمیل و چاپ کنید یا HTML ذخیره کنید. با گزینه چاپ مرورگر می‌توانید PDF بسازید."],"ar":["— نموذج وطريقة التعبئة","نموذج تركي قابل للتعبئة: %s. راجع الحقول والمعاينة وخيار الطباعة؛ ليس نموذجاً رسمياً.","افتح هذا النموذج","حقول النموذج","معاينة نص الوثيقة","نماذج أخرى","المصدر / المرجع","املأ النموذج واطبعه أو احفظه بصيغة HTML. يمكن إنشاء PDF من خيار الطباعة في المتصفح."],"ru":["— образец и заполнение","Заполняемый турецкий образец: %s. Посмотрите поля, текст и печать; это не официальный бланк.","Открыть этот образец","Поля образца","Текст образца","Другие образцы","Источник / справка","Заполните и распечатайте или сохраните HTML. PDF можно создать через печать браузера."]}
UA_SEO_FORM_WORDS
,true,512,JSON_THROW_ON_ERROR);
    return $w[$l];
}
function uaSeoFormTitle(string $l,array $f): string {
    return $f['title'][$l].($l==='fa'?'':' ').uaSeoFormWords($l)[0];
}
function uaSeoFormAvailable(string $l,string $id): bool {
    $d=uaSeoFormCatalog();$f=$d['templates'][$id]??null;
    if(!is_array($f)||empty($f['title'][$l])||!uaSeoSafe($f['source']??'')||empty($f['fields'])||empty($f['bodyUi']))return false;
    foreach($f['fields'] as $field)if(empty($field['ui'][$l]))return false;
    foreach($f['bodyUi'] as $line)if(empty($line[$l]))return false;
    return true;
}
function uaSeoFormCards(string $l,string $exclude=''): string {
    $out='<div class="cards">';
    foreach(uaSeoFormCatalog()['templates'] as $id=>$f)if($id!==$exclude&&uaSeoFormAvailable($l,$id)){
        $out.='<article><h3>'.uaSeoA(uaSeoUrl($l,'form',$id),uaSeoFormTitle($l,$f)).'</h3><p>'.uaSeoH(implode(' · ',array_map(fn($v)=>$v['ui'][$l],array_slice($f['fields'],-3)))).'</p></article>';
    }
    return $out.'</div>';
}
function uaSeoFormRelated(string $id): array {
    static $r=null;
    if($r===null)$r=json_decode('{"rent":["rental-deposit-limit","address-change-deadline"],"handover":["rental-deposit-limit"],"deposit":["rental-deposit-limit"],"repair":["rental-deposit-limit"],"general":["student-certificate-edevlet"],"makeup":["student-certificate-edevlet"],"freeze":["student-certificate-edevlet"],"grade":["transcript-edevlet"],"exemption":["transcript-edevlet"],"registration":["student-certificate-edevlet"],"internship":["mandatory-internship-exemption","student-work-permit"],"internship-exempt":["mandatory-internship-exemption"],"refund":["consumer-complaint-tubis"]}',true,512,JSON_THROW_ON_ERROR);
    return $r[$id]??[];
}
function uaSeoFormBody(string $l,array $f): string {
    $w=uaSeoFormWords($l);$copy=uaSeoFormCatalog()['copy'];
    $out='<p>'.uaSeoH(sprintf($w[1],$f['title'][$l])).'</p><p>'.uaSeoH($copy['notice'][$l]).'</p><p>'.uaSeoH($w[7].' '.$copy['privacy'][$l].' '.$copy['lang'][$l]).'</p>';
    if($f['cat']==='housing')$out.='<p>'.uaSeoH($copy['rentnote'][$l]).'</p>';
    $out.='<h2>'.uaSeoH($w[3]).'</h2><ul>';
    foreach($f['fields'] as $field)$out.='<li>'.uaSeoH($field['ui'][$l]).'</li>';
    $out.='</ul><h2>'.uaSeoH($w[4]).'</h2><p lang="tr" dir="ltr"><strong>'.uaSeoH($f['subject']).'</strong></p>';
    foreach($f['bodyUi'] as $line)$out.='<p>'.uaSeoH($line[$l]).'</p>';
    $out.='<p>'.uaSeoH($copy['entry'][$l]).'</p><h2>'.uaSeoH($w[6]).'</h2><p>'.uaSeoA($f['source'],$w[6]).'</p>';
    $out.=uaSeoToolGuideLinks($l,uaSeoFormRelated($f['id']));
    return $out.'<h2>'.uaSeoH($w[5]).'</h2>'.uaSeoFormCards($l,$f['id']);
}
// Public transport discovery uses the same dated dataset as the interactive map.
function uaSeoTransitData(): array {
    static $d=null;if($d!==null)return $d;
    $raw=file_get_contents(__DIR__.'/assets/metro-data.json',false,null,0,1000001);
    if(!is_string($raw)||strlen($raw)>1000000)throw new RuntimeException('Transit catalog unavailable');
    $v=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    $v['lines']=array_combine(array_map(fn($x)=>strtolower($x['id']),$v['lines']),$v['lines']);
    return $d=$v;
}
function uaSeoTransitWords(string $l): array {
    static $w=null;
    if($w===null)$w=json_decode(<<<'UA_SEO_TRANSIT_WORDS'
{"tr":["İstanbul %s hattı durakları","%s: kayıtlı durak sırası, bağlantılar ve kaynaklar. Canlı sefer bilgisi değildir.","Hatlar ve duraklar","Ana hat / durak sırası","Kol / ek duraklar","Kayıtlı aktarma bağlantıları","Diğer hatlar","Veri kontrol tarihi","İşletmeci ve kaynaklar","Bu liste kayıtlı ağ verilerini gösterir; güncel hizmet, yön, süre ve ücret bilgisi değildir. Aktarmalar yürüyüş gerektirebilir. Seyahatten önce işletmeciyi kontrol edin.","Döngü hattı; ilk ve son kayıt uç istasyon anlamına gelmez.","Haritayı ve istasyon rehberini aç","metro","tramvay","füniküler","teleferik","banliyö","metrobüs"],"en":["Istanbul %s line stations","%s: recorded station sequence, connections and sources. Not live service information.","Lines and stations","Main line / station sequence","Branch / additional stations","Recorded connections","Other lines","Dataset check date","Operator and sources","This directory reflects recorded network data, not current service, direction, journey times or fares. Transfers may require walking. Check the operator before travelling.","Circular route; first and last entries are not terminal stations.","Open map and station guide","metro","tram","funicular","cable car","suburban rail","Metrobus"],"fa":["ایستگاه‌های خط %s استانبول","%s؛ ترتیب ثبت‌شده ایستگاه‌ها، ارتباط خطوط و منابع. این اطلاعات زنده نیست.","خطوط و ایستگاه‌ها","خط اصلی / ترتیب ایستگاه‌ها","انشعاب / ایستگاه‌های اضافی","ارتباط‌های ثبت‌شده خطوط","سایر خطوط","تاریخ بررسی داده‌ها","اپراتور و منابع","این فهرست داده‌های ثبت‌شده شبکه است، نه وضعیت زنده حرکت، جهت، زمان سفر یا کرایه. تعویض خط ممکن است نیاز به پیاده‌روی داشته باشد. قبل از سفر اپراتور را بررسی کنید.","مسیر حلقوی است؛ اولین و آخرین مورد الزاماً پایانه نیستند.","باز کردن نقشه و راهنمای ایستگاه‌ها","مترو","تراموا","فونیکولار","تله‌کابین","قطار حومه‌ای","متروبوس"],"ar":["محطات خط %s في إسطنبول","%s: ترتيب المحطات المسجل والوصلات والمصادر. ليست معلومات تشغيل مباشرة.","الخطوط والمحطات","الخط الرئيسي / ترتيب المحطات","الفرع / محطات إضافية","الوصلات المسجلة","خطوط أخرى","تاريخ مراجعة البيانات","المشغل والمصادر","يعرض الدليل بيانات الشبكة المسجلة، وليس التشغيل المباشر أو الاتجاه أو زمن الرحلة أو الأسعار. قد يتطلب الانتقال المشي. تحقق من المشغل قبل السفر.","مسار دائري؛ أول وآخر محطة في القائمة ليستا بالضرورة محطتي نهاية.","افتح الخريطة ودليل المحطات","مترو","ترام","قطار مائل","تلفريك","قطار الضواحي","متروبوس"],"ru":["Станции линии %s в Стамбуле","%s: записанный порядок станций, пересадки и источники. Не оперативная информация.","Линии и станции","Основная линия / порядок станций","Ответвление / дополнительные станции","Указанные пересадки","Другие линии","Дата проверки данных","Оператор и источники","Справочник отражает записанные данные сети, а не текущее движение, направление, время поездки или тарифы. При пересадках может понадобиться пройти пешком. Перед поездкой проверьте информацию оператора.","Кольцевой маршрут; первая и последняя записи не обязательно конечные станции.","Открыть карту и справочник станций","метро","трамвай","фуникулёр","канатная дорога","пригородная железная дорога","метробус"]}
UA_SEO_TRANSIT_WORDS
,true,512,JSON_THROW_ON_ERROR);
    return $w[$l];
}
function uaSeoTransitAvailable(string $id): bool {
    $x=uaSeoTransitData()['lines'][$id]??null;
    // F3 and B2 have insufficient specific operator evidence for standalone discovery.
    if(!is_array($x)||in_array($id,['f3','b2'],true)||count($x['stations']??[])<2)return false;
    $host=strtolower((string)parse_url($x['source']??'',PHP_URL_HOST));
    return uaSeoSafe($x['source']??'')&&in_array($host,['metro.istanbul','www.metro.istanbul','iett.istanbul','www.iett.istanbul','www.tcddtasimacilik.gov.tr','tcddtasimacilik.gov.tr','www.uab.gov.tr','uab.gov.tr'],true);
}
function uaSeoTransitName(string $l,array $x): string {
    $w=uaSeoTransitWords($l);$types=['metro'=>12,'tram'=>13,'funicular'=>14,'cable'=>15,'rail'=>16,'brt'=>17];
    $n=$x['id'].' '.($w[$types[$x['type']]??12]);
    if(isset($x['name']))$n=$x['name'].' ('.$x['id'].')';
    if($x['id']==='T3')return $n.' · Kadıköy–Moda';
    if($x['id']==='M11')return $n.' · Gayrettepe–İstanbul Havalimanı–Halkalı';
    return $n.' · '.$x['stations'][0].'–'.$x['stations'][count($x['stations'])-1];
}
function uaSeoTransitCards(string $l,string $exclude=''): string {
    $out='<div class="cards">';
    foreach(uaSeoTransitData()['lines'] as $id=>$x)if($id!==$exclude&&uaSeoTransitAvailable($id)){
        $out.='<article><h3>'.uaSeoA(uaSeoUrl($l,'line',$id),uaSeoTransitName($l,$x)).'</h3></article>';
    }
    return $out.'</div>';
}
function uaSeoTransitBody(string $l,string $id,array $x): string {
    $d=uaSeoTransitData();$w=uaSeoTransitWords($l);
    $out='<p>'.uaSeoH($w[9]).'</p><p class="meta">'.uaSeoH($w[7].': ').'<time datetime="'.uaSeoH($d['checked']).'">'.uaSeoH($d['checked']).'</time></p>';
    if(!empty($x['loop']))$out.='<p>'.uaSeoH($w[10]).'</p>';
    $out.='<h2>'.uaSeoH($w[3]).'</h2><ol>';
    foreach($x['stations'] as $station)$out.='<li>'.uaSeoH($station).'</li>';
    $out.='</ol>';
    if(!empty($x['branch'])){
        $out.='<h2>'.uaSeoH($w[4]).'</h2><ol>';
        foreach($x['branch'] as $station)$out.='<li>'.uaSeoH($station).'</li>';
        $out.='</ol>';
    }
    $connections=[];
    foreach($d['transfers']??[] as $group){
        $ours=[];$other=[];
        foreach($group as $node){
            [$line,$station]=array_pad(explode(':',$node,2),2,'');$key=strtolower($line);
            if($key===$id&&in_array($station,array_merge($x['stations'],$x['branch']??[]),true))$ours[]=$station;
            elseif($key!==$id&&isset($d['lines'][$key])&&in_array($station,array_merge($d['lines'][$key]['stations'],$d['lines'][$key]['branch']??[]),true)){
                $label=$line.' · '.$station;
                $other[$node]=uaSeoTransitAvailable($key)?uaSeoA(uaSeoUrl($l,'line',$key),$label):uaSeoH($label);
            }
        }
        if($ours&&$other)$connections[]='<li><strong>'.uaSeoH(implode(' / ',array_unique($ours))).'</strong> — '.implode(' · ',$other).'</li>';
    }
    if($connections)$out.='<h2>'.uaSeoH($w[5]).'</h2><ul>'.implode('',$connections).'</ul>';
    $out.='<h2>'.uaSeoH($w[8]).'</h2><ul><li>'.uaSeoA($x['source'],$x['id'].' · '.$w[8]).'</li>';
    if($id==='m11')$out.='<li>'.uaSeoA('https://www.uab.gov.tr/haberler/rekorlar-pes-pese-geldi','Ulaştırma ve Altyapı Bakanlığı · M11').'</li>';
    if(uaSeoSafe($x['additionalSource']??''))$out.='<li>'.uaSeoA($x['additionalSource'],uaSeoWords($l)[27]).'</li>';
    $out.='<li>'.uaSeoA($d['officialMap'],uaSeoToolWords($l)['source']).'</li></ul>';
    $out.=uaSeoToolGuideLinks($l,['student-istanbulkart-online','istanbul-transport-fare-directory']);
    $out.='<p>'.uaSeoA(uaSeoUrl($l,'universities'),uaSeoUniversityDirectoryTitle($l)).'</p>';
    return $out.'<h2>'.uaSeoH($w[6]).'</h2>'.uaSeoTransitCards($l,$id);
}
function uaSeoAboutWords(string $l): array {
    static $w=null;
    if($w===null)$w=json_decode(<<<'UA_ABOUT_WORDS'
{"tr":["UniAtlas hakkında ve kaynak politikası","UniAtlas, İstanbul'daki yerli ve uluslararası öğrenciler için Yahya Elahi Miavagh tarafından geliştirilen bağımsız, ücretsiz bir bilgi projesidir.","Kaynaklar ve güncellik","Rehberler ilgili kurumların kaynaklarını ve kaynak kontrol tarihini gösterir. Kontrol tarihi yayın tarihi değildir. İnceleme süresi dolan rehberler mevcut yayın kuralına göre erişimden kaldırılır. Üniversite ve ulaşım dizinleri kısmi ve tarihli kayıtlardır; canlı durum garantisi vermez.","Bağımsızlık ve sınırlar","UniAtlas bir üniversite, kamu kurumu veya resmî başvuru hizmeti değildir. Formlar örnektir; hesaplayıcılar kullanıcının girdiği değerlere dayanır. Başvurudan veya yolculuktan önce ilgili kurumun güncel koşullarını kontrol edin.","Düzeltme ve iletişim","Hatalı bir bilgi görürseniz sayfanın bağlantısını ve mümkünse resmî kaynağı proje sahibine iletin. Kişisel belge veya şifre göndermeyin. Türkçe, İngilizce, Farsça, Arapça ve Rusça sürümlerde çeviri farkları olabilir.","Kurucu ve geliştirici","Proje iletişimi","Hakkımızda ve kaynaklar"],"en":["About UniAtlas and its sources","UniAtlas is a free independent information project for local and international students in Istanbul, developed by Yahya Elahi Miavagh.","Sources and freshness","Guides identify institutional sources and their source-check dates. A check date is not a publication date. Under the current publication rule, guides past their review window become unavailable. University and transport directories are partial, dated records, not guarantees of live status.","Independence and limitations","UniAtlas is not a university, government authority or official application service. Forms are examples and calculators use entered values. Confirm current requirements with the relevant institution before applying or travelling.","Corrections and contact","If you find an error, send the page link and, if possible, the official source to the project owner. Do not send personal documents or passwords. Turkish, English, Persian, Arabic and Russian translations may differ.","Founder and developer","Project contact","About and sources"],"fa":["درباره UniAtlas و سیاست منابع","UniAtlas پروژه مستقل و رایگان اطلاعات دانشجویی استانبول برای دانشجویان ترک و بین‌المللی است که توسط Yahya Elahi Miavagh توسعه یافته است.","منابع و اعتبار زمانی","راهنماها منابع سازمان‌های مربوط و تاریخ بررسی آن‌ها را نشان می‌دهند. تاریخ بررسی همان تاریخ انتشار نیست. طبق قاعده فعلی انتشار، راهنماهای خارج از مهلت بازبینی از دسترس خارج می‌شوند. فهرست دانشگاه‌ها و حمل‌ونقل جزئی و تاریخ‌دار است و وضعیت زنده را تضمین نمی‌کند.","استقلال و محدودیت‌ها","UniAtlas دانشگاه، نهاد دولتی یا سامانه رسمی درخواست نیست. فرم‌ها نمونه‌اند و محاسبه‌گرها بر اساس ورودی کاربر کار می‌کنند. قبل از درخواست یا سفر شرایط فعلی را از نهاد مربوط تأیید کنید.","اصلاح اطلاعات و ارتباط","اگر خطایی دیدید، لینک صفحه و در صورت امکان منبع رسمی را به صاحب پروژه ارسال کنید. مدارک شخصی یا رمز عبور نفرستید. ترجمه‌های ترکی، انگلیسی، فارسی، عربی و روسی ممکن است تفاوت داشته باشند.","بنیان‌گذار و توسعه‌دهنده","ارتباط با پروژه","درباره ما و منابع"],"ar":["حول UniAtlas وسياسة المصادر","UniAtlas مشروع معلومات مستقل ومجاني للطلاب المحليين والدوليين في إسطنبول، طوّره Yahya Elahi Miavagh.","المصادر وحداثة المعلومات","تعرض الأدلة المصادر المؤسسية وتواريخ مراجعتها. تاريخ المراجعة ليس تاريخ النشر. وفق قاعدة النشر الحالية تصبح الأدلة المنتهية المراجعة غير متاحة. أدلة الجامعات والنقل سجلات جزئية مؤرخة وليست ضماناً للوضع المباشر.","الاستقلال والحدود","UniAtlas ليس جامعة أو جهة حكومية أو خدمة تقديم طلبات رسمية. النماذج أمثلة والحاسبات تعتمد على المدخلات. تحقق من الشروط الحالية لدى الجهة المختصة قبل التقديم أو السفر.","التصحيحات والتواصل","إذا وجدت خطأ فأرسل رابط الصفحة والمصدر الرسمي إن أمكن إلى صاحب المشروع. لا ترسل وثائق شخصية أو كلمات مرور. قد تختلف الترجمات التركية والإنجليزية والفارسية والعربية والروسية.","المؤسس والمطور","التواصل مع المشروع","حول المشروع والمصادر"],"ru":["О UniAtlas и политике источников","UniAtlas — бесплатный независимый информационный проект для местных и иностранных студентов Стамбула, разработанный Yahya Elahi Miavagh.","Источники и актуальность","Руководства содержат ссылки на учреждения и даты проверки источников. Дата проверки не является датой публикации. По действующему правилу материалы с истёкшим сроком проверки недоступны. Каталоги вузов и транспорта частичные и датированные, без гарантии текущего состояния.","Независимость и ограничения","UniAtlas не университет, государственный орган или официальный сервис подачи заявлений. Бланки — образцы, калькуляторы используют введённые данные. Перед подачей документов или поездкой уточняйте условия у соответствующей организации.","Исправления и связь","Если нашли ошибку, отправьте владельцу ссылку на страницу и по возможности официальный источник. Не отправляйте личные документы и пароли. Переводы на турецкий, английский, персидский, арабский и русский могут различаться.","Основатель и разработчик","Связь с проектом","О проекте и источниках"]}
UA_ABOUT_WORDS
,true,512,JSON_THROW_ON_ERROR);
    return $w[$l];
}
function uaSeoBrandAlt(string $l): string {
    return ['tr'=>'UniAtlas logosu: mavi ve mor konum işareti, dünya çizgileri','en'=>'UniAtlas logo: blue and purple location pin with globe lines','fa'=>'لوگوی UniAtlas؛ نشان موقعیت آبی و بنفش با خطوط کره زمین','ar'=>'شعار UniAtlas: علامة موقع زرقاء وبنفسجية مع خطوط الكرة الأرضية','ru'=>'Логотип UniAtlas: сине-фиолетовая метка с линиями глобуса'][$l];
}
function uaSeoAboutBody(string $l): string {
    $w=uaSeoAboutWords($l);
    $out='<figure><img src="'.uaSeoH(UA_SEO_BASE.'assets/uniatlas-brand-mark.svg').'" width="128" height="128" alt="'.uaSeoH(uaSeoBrandAlt($l)).'" decoding="async"><figcaption>UniAtlas İstanbul</figcaption></figure><p>'.uaSeoH($w[1]).'</p><p>'.uaSeoH($w[8].': ').uaSeoA('https://elahimiavagh.com/','Yahya Elahi Miavagh').'</p>';
    for($i=2;$i<=6;$i+=2)$out.='<h2>'.uaSeoH($w[$i]).'</h2><p>'.uaSeoH($w[$i+1]).'</p>';
    $projectLinks=['tr'=>['Proje vaka incelemesi','Kaynak kod deposu'],'en'=>['Project case study','Source code repository'],'fa'=>['مطالعه موردی پروژه','مخزن کد پروژه'],'ar'=>['دراسة حالة المشروع','مستودع الشفرة المصدرية'],'ru'=>['Описание проекта','Репозиторий исходного кода']][$l];
    $out.='<p>'.uaSeoA('https://elahimiavagh.com/projects/uniatlas/',$projectLinks[0]).' · '.uaSeoA('https://github.com/yahyaelahimiavagh-arch/uniatlas',$projectLinks[1]).'</p>';
    return $out.'<p>'.uaSeoA('https://t.me/YahyaElahi',$w[9].' · @YahyaElahi').'</p><p>'.uaSeoA(UA_SEO_BASE.'privacy.html',uaSeoWords($l)[28]).' · '.uaSeoA(uaSeoUrl($l,'guides'),uaSeoWords($l)[3]).' · '.uaSeoA(uaSeoUrl($l,'tools'),uaSeoToolWords($l)['hub'][0]).' · '.uaSeoA(uaSeoUrl($l,'telegram'),uaSeoWords($l)[6]).'</p>';
}
function uaSeoPageEntity(string $l,string $p,string $id,string $title,string $desc): array {
    $url=uaSeoUrl($l,$p,$id);
    $type=match($p){'about'=>'AboutPage','guides','universities','tools','topic'=>'CollectionPage',default=>'WebPage'};
    $node=['@type'=>$type,'@id'=>$url.'#webpage','url'=>$url,'name'=>$title,'description'=>$desc,'inLanguage'=>$l,'isPartOf'=>['@id'=>UA_SEO_BASE.'#website'],'publisher'=>['@id'=>UA_SEO_BASE.'#organization']];
    if($p==='about')$node['mainEntity']=['@id'=>UA_SEO_BASE.'#organization'];
    if($p==='guide')$node['mainEntity']=['@id'=>$url.'#article'];
    return $node;
}
function uaSeoAvailable(string $l,string $p,string $id): bool {
    if(in_array($p,['home','guides','universities','telegram','tools','about'],true))return $id==='';
    if($p==='line')return uaSeoTransitAvailable($id);
    if($p==='form')return uaSeoFormAvailable($l,$id);
    if($p==='tool')return isset(uaSeoToolData()[$id]['text'][$l]);
    if($p==='guide')return isset(uaSeoPublished($l)[$id]);
    if($p==='topic')return isset(uaSeoTopics($l)[$id])&&count(uaSeoCategoryGuides($l,$id))>0;
    if($p==='university'){ $x=uaSeoUniversities()[$id]??null;return $x!==null&&count(uaSeoUniLinks($x))>=2; }
    return false;
}
function uaSeoAlternates(string $p,string $id): array {
    static $cache=[]; $key=$p.':'.$id;
    if(isset($cache[$key]))return $cache[$key];
    $a=[];foreach(UA_SEO_LOCALES as $v)if(uaSeoAvailable($v,$p,$id))$a[$v]=uaSeoUrl($v,$p,$id);
    if(isset($a['tr']))$a['x-default']=$a['tr'];
    return $cache[$key]=$a;
}
function uaSeoEntries(string $l): array {
    $a=[];foreach(['home','guides','universities','telegram','tools','about'] as $p)$a[]=[$p,''];
    foreach(uaSeoToolData() as $id=>$t)if(uaSeoAvailable($l,'tool',$id))$a[]=['tool',$id];
    foreach(uaSeoFormCatalog()['templates'] as $id=>$f)if(uaSeoFormAvailable($l,$id))$a[]=['form',$id];
    foreach(uaSeoTransitData()['lines'] as $id=>$x)if(uaSeoTransitAvailable($id))$a[]=['line',$id];
    foreach(uaSeoTopics($l) as $id=>$x)if(uaSeoAvailable($l,'topic',$id))$a[]=['topic',$id];
    foreach(uaSeoPublished($l) as $id=>$x)$a[]=['guide',$id];
    foreach(uaSeoUniversities() as $id=>$x)if(uaSeoAvailable($l,'university',$id))$a[]=['university',$id];
    return $a;
}
function uaSeoLinks(array $sources): string {
    $out='<ul>';foreach($sources as $s)if(uaSeoSafe($s['url']??''))$out.='<li>'.uaSeoA($s['url'],$s['name']).'</li>';return $out.'</ul>';
}
// Search-intent titles: only existing, source-backed guide topics. No new routes or claims.
function uaSeoGuideTitle(string $l,array $g): string {
    static $titles=null;
    if($titles===null)$titles=json_decode(<<<'UA_SEO_TITLES_JSON'
{"student-work-permit":{"tr":"Yabancı öğrenciler için çalışma izni: Türkiye’de ne zaman çalışılabilir?","en":"Work permits for international students in Turkey: when can you work?","fa":"اجازه کار دانشجویان خارجی در ترکیه؛ از چه زمانی می‌توان کار کرد؟","ar":"تصريح العمل للطلاب الأجانب في تركيا: متى يمكن العمل؟","ru":"Разрешение на работу для иностранных студентов в Турции: когда можно работать?"},"residence-renewal-window":{"tr":"İkamet izni uzatma başvurusu ne zaman yapılır?","en":"When to apply for residence permit renewal in Turkey","fa":"چه زمانی برای تمدید اقامت ترکیه اقدام کنیم؟","ar":"متى يجب تقديم طلب تجديد الإقامة في تركيا؟","ru":"Когда подавать заявление на продление ВНЖ в Турции?"},"student-istanbulkart-online":{"tr":"Öğrenci İstanbulkart başvurusu nasıl yapılır?","en":"How to apply for a student Istanbulkart","fa":"نحوه درخواست کارت حمل‌ونقل دانشجویی استانبول (Istanbulkart)","ar":"كيفية التقديم للحصول على بطاقة إسطنبول كارت للطلاب","ru":"Как оформить студенческую карту Istanbulkart"},"student-certificate-edevlet":{"tr":"e-Devlet öğrenci belgesi nasıl alınır?","en":"How to get a student certificate from e-Devlet","fa":"نحوه دریافت گواهی دانشجویی از ای‌دولت ترکیه","ar":"كيفية الحصول على شهادة الطالب من e-Devlet","ru":"Как получить справку об обучении через e-Devlet"},"mandatory-internship-exemption":{"tr":"Yabancı öğrencilerde zorunlu staj ve çalışma izni muafiyeti","en":"Mandatory internship work permit exemption for international students in Turkey","fa":"معافیت اجازه کار برای کارآموزی اجباری دانشجویان خارجی در ترکیه","ar":"إعفاء الطلاب الأجانب من تصريح العمل للتدريب الإلزامي في تركيا","ru":"Освобождение иностранных студентов от разрешения на работу при обязательной стажировке в Турции"},"discounted-museum-card-international":{"tr":"Yabancı öğrenciler için indirimli MüzeKart nasıl alınır?","en":"How to get a discounted MüzeKart as an international student in Turkey","fa":"نحوه دریافت کارت موزه تخفیف‌دار برای دانشجویان خارجی در ترکیه","ar":"كيفية الحصول على بطاقة MüzeKart المخفضة للطلاب الأجانب في تركيا","ru":"Как получить льготную музейную карту MüzeKart иностранному студенту"},"kyk-scholarship-loan-application":{"tr":"KYK burs ve öğrenim kredisi başvurusu nasıl yapılır?","en":"How to apply for KYK scholarships and student loans in Turkey","fa":"نحوه درخواست بورسیه و وام دانشجویی KYK در ترکیه","ar":"كيفية التقديم على منحة وقرض الطلاب KYK في تركيا","ru":"Как подать заявку на стипендию или студенческий кредит KYK в Турции"},"international-dormitory-application":{"tr":"Yabancı öğrenciler için GSB yurt başvurusu nasıl yapılır?","en":"How international students apply for GSB dormitories in Turkey","fa":"نحوه درخواست خوابگاه GSB برای دانشجویان خارجی در ترکیه","ar":"كيفية التقديم على سكن GSB للطلاب الدوليين في تركيا","ru":"Как иностранным студентам подать заявку на общежитие GSB в Турции"},"istanbul-transport-fare-directory":{"tr":"İstanbul toplu taşıma ücretleri: güncel İETT tarifesi nereden öğrenilir?","en":"Istanbul public transport fares: where to check current IETT prices","fa":"هزینه حمل‌ونقل عمومی استانبول؛ نرخ‌های به‌روز IETT را از کجا ببینیم؟","ar":"أسعار المواصلات العامة في إسطنبول: أين تجد تعرفة IETT الحالية؟","ru":"Стоимость общественного транспорта Стамбула: где проверить тарифы IETT"},"registered-address-document":{"tr":"e-Devlet ikametgâh belgesi nasıl alınır?","en":"How to get a registered address certificate from e-Devlet","fa":"نحوه دریافت گواهی آدرس محل سکونت از ای‌دولت ترکیه","ar":"كيفية الحصول على وثيقة عنوان السكن من e-Devlet","ru":"Как получить справку о зарегистрированном адресе через e-Devlet"},"transcript-edevlet":{"tr":"e-Devlet transkript belgesi nasıl alınır?","en":"How to get a university transcript from e-Devlet","fa":"نحوه دریافت ریزنمرات دانشگاه از ای‌دولت ترکیه","ar":"كيفية الحصول على كشف الدرجات الجامعي من e-Devlet","ru":"Как получить выписку с оценками через e-Devlet"},"foreign-student-gss":{"tr":"Yabancı öğrenciler için GSS sağlık sigortası başvurusu","en":"GSS public health insurance application for international students in Turkey","fa":"درخواست بیمه درمانی GSS برای دانشجویان خارجی در ترکیه","ar":"التقديم على التأمين الصحي العام GSS للطلاب الأجانب في تركيا","ru":"Подача заявления на государственное медицинское страхование GSS для иностранных студентов в Турции"},"graduate-certificate-edevlet":{"tr":"e-Devlet üniversite mezuniyet belgesi nasıl alınır?","en":"How to check your university graduation certificate on e-Devlet","fa":"نحوه دریافت گواهی فارغ‌التحصیلی دانشگاه از ای‌دولت","ar":"كيفية الاستعلام عن شهادة التخرج الجامعي عبر e-Devlet","ru":"Как получить справку об окончании вуза через e-Devlet"},"verify-barcode-document":{"tr":"e-Devlet barkodlu belge doğrulama nasıl yapılır?","en":"How to verify an e-Devlet barcoded document","fa":"نحوه تأیید اصالت مدرک بارکددار ای‌دولت","ar":"كيفية التحقق من وثيقة e-Devlet ذات الباركود","ru":"Как проверить документ e-Devlet по штрихкоду"},"foreign-tax-number":{"tr":"Yabancılar için vergi kimlik numarası nasıl alınır?","en":"How foreigners can obtain a tax identification number in Turkey","fa":"نحوه دریافت شماره مالیاتی برای اتباع خارجی در ترکیه","ar":"كيفية الحصول على رقم ضريبي للأجانب في تركيا","ru":"Как иностранцу получить налоговый номер в Турции"},"post-graduation-residence":{"tr":"Türkiye’de mezuniyet sonrası ikamet izni","en":"Residence permits after university graduation in Turkey","fa":"اقامت پس از فارغ‌التحصیلی از دانشگاه در ترکیه","ar":"الإقامة بعد التخرج الجامعي في تركيا","ru":"ВНЖ после окончания университета в Турции"},"address-change-deadline":{"tr":"Türkiye’de adres değişikliği bildirimi","en":"Reporting an address change in Turkey","fa":"نحوه اعلام تغییر آدرس در ترکیه","ar":"الإبلاغ عن تغيير العنوان في تركيا","ru":"Уведомление о смене адреса в Турции"},"github-education-students":{"tr":"GitHub Education öğrenci erişimi","en":"GitHub Education access for students","fa":"دسترسی دانشجویی به GitHub Education","ar":"الوصول الطلابي إلى GitHub Education","ru":"Доступ студентов к GitHub Education"},"figma-education":{"tr":"Figma Education öğrenci erişimi","en":"Figma Education access for students","fa":"دسترسی دانشجویی به Figma Education","ar":"الوصول الطلابي إلى Figma Education","ru":"Доступ студентов к Figma Education"},"jetbrains-education":{"tr":"JetBrains öğrenci lisansı nasıl alınır?","en":"How to get a JetBrains student license","fa":"نحوه دریافت لایسنس دانشجویی JetBrains","ar":"كيفية الحصول على ترخيص JetBrains للطلاب","ru":"Как получить студенческую лицензию JetBrains"},"ibb-library-membership-guide":{"tr":"İBB kütüphane üyeliği nasıl yapılır?","en":"How to join Istanbul municipal libraries","fa":"نحوه عضویت در کتابخانه‌های شهرداری استانبول","ar":"كيفية التسجيل في مكتبات بلدية إسطنبول","ru":"Как записаться в муниципальные библиотеки Стамбула"},"kent-lokantalari":{"tr":"İstanbul Kent Lokantaları nereden bulunur?","en":"Where to find Istanbul Kent Lokantaları","fa":"رستوران‌های شهری Kent Lokantaları استانبول را از کجا پیدا کنیم؟","ar":"أين تجد مطاعم Kent Lokantaları في إسطنبول؟","ru":"Где найти муниципальные столовые Kent Lokantaları в Стамбуле"},"kyk-scholarship-loan-result":{"tr":"KYK burs ve kredi sonucu nereden sorgulanır?","en":"Where to check KYK scholarship and loan results","fa":"نحوه مشاهده نتایج بورسیه و وام KYK","ar":"أين تستعلم عن نتائج المنح والقروض KYK؟","ru":"Где проверить результаты стипендии и кредита KYK"},"international-dormitory-result":{"tr":"Yabancı öğrenci GSB yurt başvuru sonucu sorgulama","en":"How to check GSB dormitory results for international students","fa":"نحوه مشاهده نتیجه خوابگاه GSB برای دانشجویان خارجی","ar":"الاستعلام عن نتيجة طلب سكن GSB للطلاب الدوليين","ru":"Как проверить результат заявки иностранного студента на общежитие GSB"}}
UA_SEO_TITLES_JSON
,true,512,JSON_THROW_ON_ERROR);
    return $titles[$g['slug']][$l]??$g['title'];
}
function uaSeoGuides(string $l,array $guides): string {
    $out='<div class="cards">';foreach($guides as $g)$out.='<article><h3>'.uaSeoA(uaSeoUrl($l,'guide',$g['slug']),uaSeoGuideTitle($l,$g)).'</h3><p>'.uaSeoH($g['summary']).'</p></article>';return $out.'</div>';
}
function uaSeoTopicsHtml(string $l): string {
    $w=uaSeoWords($l);$out='<div class="cards">';foreach(uaSeoTopics($l) as $id=>$x){
        $link=uaSeoAvailable($l,'topic',$id)?uaSeoUrl($l,'topic',$id):uaSeoApp($l,'topic/'.$id);
        $out.='<article><h3>'.uaSeoA($link,$x['title']).'</h3>'.uaSeoLinks($x['sources']).'</article>';
    }return $out.'</div>';
}
// First-application orientation: university workflows are examples, not universal rules.
function uaSeoResidenceIntro(string $l): string {
    static $w=null;
    if($w===null)$w=json_decode(<<<'UA_RESIDENCE_INTRO'
{"tr":["İlk öğrenci ikamet izni başvurusu nasıl yapılır?","Üniversiteye kaydolduktan sonra yasal kalış süreniz dolmadan e-İkamet üzerinden uygun başvuru türünü seçin. Öğrenci ikameti için üniversitenizin uluslararası ofisine veya öğrenci işlerine güncel dosya teslimi, parmak izi ve belge koşullarını sorun. Başvuru formu, pasaport, öğrenci belgesi, adres kanıtı ve sağlık güvencesi gibi belgeleri kendi durumunuza göre hazırlayın. Üniversitelerin teslim süreleri ve iş akışları farklı olabilir; tek bir üniversitenin talimatını herkes için geçerli saymayın. Kararı Göç İdaresi verir. Aşağıdaki resmî sistem ve üniversite örnekleri 10 Aralık 2026 tarihinde incelendi."],"en":["How to apply for a first student residence permit","After university registration, select the appropriate application type on e-İkamet before your lawful stay ends. Ask your international office or student affairs about current file submission, fingerprints and documents. Prepare relevant documents such as the application form, passport, student certificate, proof of address and health coverage. University deadlines and workflows may differ; do not assume one school's instructions apply everywhere. Migration authorities decide the application. The official system and university examples below were reviewed on 10 December 2026."],"fa":["نحوه اولین درخواست اقامت دانشجویی ترکیه","پس از ثبت‌نام دانشگاه و پیش از پایان مدت اقامت قانونی، نوع مناسب درخواست را در e-İkamet انتخاب کنید. درباره تحویل پرونده، اثر انگشت و مدارک فعلی از دفتر بین‌الملل یا امور دانشجویی دانشگاه بپرسید. مدارک متناسب با شرایط خود مانند فرم درخواست، پاسپورت، گواهی دانشجویی، مدرک آدرس و پوشش درمانی را آماده کنید. مهلت و روند تحویل دانشگاه‌ها ممکن است متفاوت باشد؛ دستورالعمل یک دانشگاه را برای همه تعمیم ندهید. تصمیم با اداره مهاجرت است. سامانه رسمی و نمونه‌های دانشگاهی زیر در ۱۰ دسامبر ۲۰۲۶ بررسی شدند."],"ar":["كيفية تقديم طلب إقامة الطالب لأول مرة","بعد التسجيل الجامعي وقبل انتهاء إقامتك القانونية اختر نوع الطلب المناسب عبر e-İkamet. اسأل المكتب الدولي أو شؤون الطلاب عن تسليم الملف والبصمات والوثائق الحالية. جهّز الوثائق المناسبة مثل نموذج الطلب وجواز السفر وشهادة الطالب وإثبات العنوان والتغطية الصحية. قد تختلف المواعيد والإجراءات بين الجامعات؛ لا تعمم تعليمات جامعة واحدة. القرار للجهات المختصة بالهجرة. تمت مراجعة النظام الرسمي والأمثلة الجامعية أدناه في 10 ديسمبر 2026."],"ru":["Как впервые подать заявление на студенческий ВНЖ","После регистрации в университете и до окончания законного пребывания выберите подходящий тип заявления на e-İkamet. Уточните в международном или студенческом отделе порядок подачи документов, отпечатков пальцев и актуальные требования. Подготовьте необходимые в вашем случае документы: анкету, паспорт, справку об обучении, подтверждение адреса и медицинского покрытия. Сроки и процедуры вузов могут различаться; не распространяйте правила одного вуза на всех. Решение принимает миграционная служба. Официальная система и примеры вузов ниже проверены 10 декабря 2026 года."]}
UA_RESIDENCE_INTRO
,true,512,JSON_THROW_ON_ERROR);
    return '<h2>'.uaSeoH($w[$l][0]).'</h2><p>'.uaSeoH($w[$l][1]).'</p><ul><li>'.uaSeoA('https://www.goc.gov.tr/ikamet-genel-bilgiler/','Göç İdaresi').'</li><li>'.uaSeoA('https://e-ikamet.goc.gov.tr/','e-İkamet').'</li><li>'.uaSeoA('https://international.uskudar.edu.tr/en/residence-permit','Üsküdar University').'</li><li>'.uaSeoA('https://iro.sabanciuniv.edu/en/degree-students-guide/residence-permit','Sabancı University').'</li></ul>';
}
// Distinct, localized descriptions for collection pages; never reuse an article summary.
function uaSeoCollectionDescription(string $l,string $id): string {
    static $d=null;
    if($d===null)$d=json_decode(<<<'UA_COLLECTION_DESCRIPTIONS'
{"guides":{"tr":"İstanbul öğrencileri için kaynak bağlantıları ve kontrol tarihleriyle yayımlanan rehberleri konu konu inceleyin.","en":"Browse published Istanbul student guides by topic, with source links and review dates for each article.","fa":"راهنماهای منتشرشده دانشجویان استانبول را موضوع‌به‌موضوع، همراه با لینک منابع و تاریخ بررسی هر مقاله بخوانید.","ar":"تصفح أدلة طلاب إسطنبول المنشورة حسب الموضوع، مع روابط المصادر وتواريخ مراجعة كل مقال.","ru":"Просмотрите опубликованные студенческие руководства Стамбула по темам, со ссылками на источники и датами проверки."},"career":{"tr":"Yabancı öğrencilerin çalışma izni, işveren başvurusu, zorunlu staj muafiyeti ve İŞKUR rehberlerine ulaşın.","en":"Explore student work authorization, employer applications, mandatory internship exemptions and İŞKUR guides.","fa":"راهنماهای اجازه کار دانشجویان خارجی، درخواست کارفرما، معافیت کارآموزی اجباری و خدمات İŞKUR را بررسی کنید.","ar":"اطلع على أدلة تصاريح العمل للطلاب وطلبات أصحاب العمل وإعفاء التدريب الإلزامي وخدمات İŞKUR.","ru":"Руководства по разрешению на работу студентов, заявкам работодателей, освобождению для обязательной стажировки и İŞKUR."},"residence":{"tr":"İlk öğrenci ikameti, uzatma, mezuniyet sonrası ikamet, adres işlemleri ve vergi numarası için kaynaklı rehberler.","en":"Find source-linked guidance on first student residence applications, renewal, post-graduation residence, address records and tax numbers.","fa":"راهنماهای مستند اولین اقامت دانشجویی، تمدید، اقامت پس از فارغ‌التحصیلی، امور آدرس و شماره مالیاتی را بخوانید.","ar":"أدلة موثقة لطلب إقامة الطالب لأول مرة والتجديد والإقامة بعد التخرج وإجراءات العنوان والرقم الضريبي.","ru":"Руководства с источниками по первому студенческому ВНЖ, продлению, проживанию после выпуска, регистрации адреса и налоговому номеру."},"transport":{"tr":"Öğrenci İstanbulkart başvurusu ve toplu ulaşım tarifelerine ilişkin rehberleri ve resmî işletmeci kaynaklarını inceleyin.","en":"Find student Istanbulkart application guidance, public transport fare directories and official operator sources.","fa":"راهنمای درخواست استانبول‌کارت دانشجویی، فهرست تعرفه‌های حمل‌ونقل عمومی و منابع رسمی اپراتورها را بررسی کنید.","ar":"أدلة التقديم لبطاقة Istanbulkart للطلاب وتعرفة النقل العام ومصادر المشغلين الرسمية.","ru":"Руководства по оформлению студенческой Istanbulkart, тарифам общественного транспорта и официальным источникам операторов."},"museums":{"tr":"İstanbul'da öğrenci MüzeKart seçeneklerine ilişkin rehberleri ve müze giriş koşullarının resmî kaynaklarını inceleyin.","en":"Explore guidance on student museum card options in Istanbul and official sources for museum admission conditions.","fa":"راهنماهای گزینه‌های موزه‌کارت دانشجویی استانبول و منابع رسمی شرایط ورود به موزه‌ها را بررسی کنید.","ar":"اطلع على أدلة خيارات بطاقات المتاحف للطلاب في إسطنبول والمصادر الرسمية لشروط الدخول.","ru":"Руководства по студенческим музейным картам в Стамбуле и официальные источники условий посещения музеев."},"health":{"tr":"MHRS, 112, yabancı öğrenci sağlık sigortası, SGK ve e-Nabız hakkında kaynaklı öğrenci rehberlerini bulun.","en":"Explore student guides to MHRS, emergency number 112, international student insurance, SGK and e-Nabız.","fa":"راهنماهای دانشجویی نوبت MHRS، شماره اضطراری ۱۱۲، بیمه دانشجویان خارجی، SGK و e-Nabız را بخوانید.","ar":"أدلة الطلاب حول MHRS ورقم الطوارئ 112 وتأمين الطلاب الدوليين وSGK وe-Nabız.","ru":"Студенческие руководства по MHRS, экстренному номеру 112, страховке иностранных студентов, SGK и e-Nabız."},"rights":{"tr":"Kira güvencesi, tüketici hakem heyeti, adli sicil, mobil hat ve belge doğrulama rehberlerini inceleyin.","en":"Explore guides on rental deposits, consumer arbitration, criminal records, mobile lines and document verification.","fa":"راهنماهای ودیعه اجاره، هیئت داوری مصرف‌کننده، سوءپیشینه، خطوط موبایل و تأیید مدارک را بررسی کنید.","ar":"أدلة حول ضمان الإيجار ولجان تحكيم المستهلك والسجل العدلي وخطوط الهاتف والتحقق من الوثائق.","ru":"Руководства по залогу за аренду, защите потребителей, справкам о судимости, мобильным номерам и проверке документов."},"universities":{"tr":"Öğrenci belgesi, transkript, mezuniyet belgesi ve üniversitelerin e-Devlet hizmetlerine ilişkin rehberleri inceleyin.","en":"Explore guides to student certificates, transcripts, graduation records and university e-Devlet services.","fa":"راهنماهای گواهی دانشجویی، ریزنمرات، گواهی فارغ‌التحصیلی و خدمات ای‌دولت دانشگاه‌ها را بخوانید.","ar":"أدلة شهادات القيد وكشوف الدرجات وشهادات التخرج وخدمات الجامعات عبر e-Devlet.","ru":"Руководства по справкам об обучении, выпискам оценок, документам о выпуске и услугам вузов на e-Devlet."},"courses":{"tr":"Enstitü İstanbul İSMEK ve YTB E-Akademi eğitimleri hakkında öğrenci rehberleri ve resmî kayıt kaynakları.","en":"Student guides to Enstitü İstanbul İSMEK and YTB E-Akademi courses, with official registration sources.","fa":"راهنماهای دوره‌های Enstitü İstanbul İSMEK و YTB E-Akademi همراه با منابع رسمی ثبت‌نام.","ar":"أدلة دورات Enstitü İstanbul İSMEK وYTB E-Akademi مع المصادر الرسمية للتسجيل.","ru":"Руководства по курсам Enstitü İstanbul İSMEK и YTB E-Akademi со ссылками на официальную регистрацию."},"benefits":{"tr":"GitHub Education, JetBrains, Autodesk, Microsoft, Unity ve Figma öğrenci planlarının uygunluk ve kullanım rehberlerini karşılaştırın.","en":"Explore eligibility and usage guides for GitHub Education, JetBrains, Autodesk, Microsoft, Unity and Figma student plans.","fa":"راهنماهای شرایط دریافت و استفاده از طرح‌های دانشجویی GitHub، JetBrains، Autodesk، Microsoft، Unity و Figma را بررسی کنید.","ar":"أدلة الأهلية والاستخدام لخطط الطلاب لدى GitHub وJetBrains وAutodesk وMicrosoft وUnity وFigma.","ru":"Руководства по условиям доступа и использования студенческих программ GitHub, JetBrains, Autodesk, Microsoft, Unity и Figma."},"living":{"tr":"İstanbul'da öğrenci yaşamı: yurt başvuruları, kütüphaneler, Kent Lokantaları, su, gaz ve elektrik işlemleri için rehberler.","en":"Istanbul student life guides covering dorm applications, libraries, municipal dining and water, gas and electricity services.","fa":"راهنماهای زندگی دانشجویی استانبول؛ درخواست خوابگاه، کتابخانه، غذاخوری‌های شهری و خدمات آب، گاز و برق.","ar":"أدلة الحياة الطلابية في إسطنبول: طلبات السكن والمكتبات والمطاعم البلدية وخدمات المياه والغاز والكهرباء.","ru":"Руководства по студенческой жизни в Стамбуле: общежития, библиотеки, городские столовые, вода, газ и электричество."},"scholarships":{"tr":"Türkiye Bursları ile KYK burs ve öğrenim kredisi başvuru ve sonuç rehberlerine, resmî kaynaklarıyla ulaşın.","en":"Explore Türkiye Scholarships and KYK scholarship and student loan application and result guides with official sources.","fa":"راهنماهای بورسیه ترکیه و درخواست و مشاهده نتیجه بورسیه و وام دانشجویی KYK همراه با منابع رسمی.","ar":"أدلة منح Türkiye Bursları وطلبات ونتائج منح وقروض الطلاب KYK مع المصادر الرسمية.","ru":"Руководства по Türkiye Bursları, заявкам и результатам стипендий и образовательных кредитов KYK со ссылками на официальные источники."}}
UA_COLLECTION_DESCRIPTIONS
,true,512,JSON_THROW_ON_ERROR);
    if(isset($d[$id][$l]))return $d[$id][$l];
    $title=uaSeoTopics($l)[$id]['title']??'';
    $fallback=['tr'=>'%s: yayımlanan öğrenci rehberleri ve kaynak bağlantıları.','en'=>'%s: browse published student guides and source links.','fa'=>'%s؛ راهنماهای منتشرشده دانشجویی و لینک منابع.','ar'=>'%s: الأدلة الطلابية المنشورة وروابط المصادر.','ru'=>'%s: опубликованные студенческие руководства и ссылки на источники.'];
    return sprintf($fallback[$l],$title);
}
function uaSeoRender(string $l,string $p,string $id): array {
    $w=uaSeoWords($l);$e=uaSeoExtraWords($l);$title=$w[0];$desc=$w[1];$route='home';$body='';$extra='';
    if($p==='home'){
        $body='<p>'.uaSeoH($desc).'</p><h2>'.uaSeoH($w[4]).'</h2>'.uaSeoTopicsHtml($l).'<p>'.uaSeoH($w[14]).'</p><h2>'.uaSeoH($w[3]).'</h2>'.uaSeoGuides($l,array_slice(uaSeoPublished($l),0,8)).'<p>'.uaSeoA(uaSeoUrl($l,'guides'),$w[3]).'</p><h2>'.uaSeoH($w[20]).'</h2><p>'.uaSeoA(uaSeoUrl($l,'tools'),uaSeoToolWords($l)['hub'][0]).'</p>';
    }elseif($p==='about'){
        $about=uaSeoAboutWords($l);$title=$about[0];$desc=$about[1];$body=uaSeoAboutBody($l);
    }elseif($p==='tools'){
        [$title,$desc]=uaSeoToolWords($l)['hub'];$body='<p>'.uaSeoH($desc).'</p>'.uaSeoToolCards($l);
    }elseif($p==='line'){
        $x=uaSeoTransitData()['lines'][$id];$words=uaSeoTransitWords($l);$name=uaSeoTransitName($l,$x);$title=sprintf($words[0],$name);$desc=sprintf($words[1],$name);$route='metro';$body=uaSeoTransitBody($l,$id,$x);
    }elseif($p==='form'){
        $f=uaSeoFormCatalog()['templates'][$id];$title=uaSeoFormTitle($l,$f);$desc=sprintf(uaSeoFormWords($l)[1],$f['title'][$l]);$route='forms/'.$id;$body=uaSeoFormBody($l,$f);
    }elseif($p==='tool'){
        $t=uaSeoToolData()[$id];[$title,$desc,$instructions,$example]=$t['text'][$l];$words=uaSeoToolWords($l);
        $body='<p>'.uaSeoH($desc).'</p><p>'.uaSeoH($instructions).'</p><p>'.uaSeoH($example).'</p>';
        if($id==='forms')$body.=uaSeoFormCards($l);
        if($id==='metro')$body.='<p>'.uaSeoA('https://www.metro.istanbul/resim/resimad/agharitasi2',$words['source']).'</p><h2>'.uaSeoH(uaSeoTransitWords($l)[2]).'</h2>'.uaSeoTransitCards($l);
        $body.=uaSeoToolGuideLinks($l,$t['guides']).'<h2>'.uaSeoH($words['other']).'</h2>'.uaSeoToolCards($l,$id);
    }elseif($p==='guides'){
        $title=$w[3].' · '.$w[0];$desc=uaSeoCollectionDescription($l,'guides');$route='topics';$body='<p>'.uaSeoH($desc).'</p>'.uaSeoGuides($l,uaSeoPublished($l));if(!uaSeoPublished($l))$body='<p>'.uaSeoH($w[26]).'</p>';
    }elseif($p==='topic'){
        $x=uaSeoTopics($l)[$id];$title=$x['title'].' · '.$w[0];$route='topic/'.$id;$gs=uaSeoCategoryGuides($l,$id);$desc=uaSeoCollectionDescription($l,$id);$body='<p>'.uaSeoH($desc).'</p><h2>'.uaSeoH($w[18]).'</h2>'.uaSeoGuides($l,$gs).'<h2>'.uaSeoH($w[8]).'</h2>'.uaSeoLinks($x['sources']).'<p>'.uaSeoH($w[14]).'</p>';
        if($id==='residence')$body=uaSeoResidenceIntro($l).$body;
        $body.=uaSeoRelatedTopics($l,$id);
    }elseif($p==='guide'){
        $g=uaSeoPublished($l)[$id];$title=uaSeoGuideTitle($l,$g);$desc=$g['summary'];$route='article/'.$id;
        $aud=['all'=>23,'international'=>24,'local'=>25];$body='<p class="lead">'.uaSeoH($desc).'</p><p class="meta">'.uaSeoH($w[$aud[$g['audience']]??23].' · '.$w[9].': ').'<time datetime="'.uaSeoH($g['verified_at']).'">'.uaSeoH($g['verified_at']).'</time>'.uaSeoH(' · '.$w[10].': ').'<time datetime="'.uaSeoH($g['review_due_at']).'">'.uaSeoH($g['review_due_at']).'</time>'.'</p>';
        foreach(preg_split('/\R{2,}/u',$g['body']) as $paragraph)$body.='<p>'.nl2br(uaSeoH($paragraph),false).'</p>';
        $body.='<h2>'.uaSeoH($w[8]).'</h2>'.uaSeoLinks($g['sources']).'<h2>'.uaSeoH($w[18]).'</h2>'.uaSeoGuides($l,array_slice(array_values(array_filter(uaSeoCategoryGuides($l,$g['category_id']),fn($x)=>$x['slug']!==$id)),0,4));
        $body.=uaSeoRelatedTopics($l,$g['category_id']);
        foreach(uaSeoToolData() as $toolId=>$tool)if(in_array($id,$tool['guides'],true))$body.='<p>'.uaSeoA(uaSeoUrl($l,'tool',$toolId),$tool['text'][$l][0]).'</p>';
        if(in_array($g['category_id'],['universities','career','transport','scholarships','residence'],true))$body.='<p>'.uaSeoA(uaSeoUrl($l,'universities'),uaSeoUniversityDirectoryTitle($l)).'</p>';
        $extra=json_encode(['@context'=>'https://schema.org','@type'=>'Article','@id'=>uaSeoUrl($l,$p,$id).'#article','headline'=>$title,'description'=>$desc,'inLanguage'=>$l,'mainEntityOfPage'=>['@id'=>uaSeoUrl($l,$p,$id).'#webpage'],'publisher'=>['@id'=>UA_SEO_BASE.'#organization'],'citation'=>array_column($g['sources'],'url')],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
    }elseif($p==='universities'){
        $title=uaSeoUniversityDirectoryTitle($l);$desc=uaSeoUniversityDirectoryDesc($l);$route='universities';$body='<p>'.uaSeoH($desc).'</p><p>'.uaSeoH($w[16]).'</p><div class="cards">';
        foreach(uaSeoUniversities() as $x){$u=uaSeoAvailable($l,'university',$x['id'])?uaSeoUrl($l,'university',$x['id']):uaSeoApp($l,'university/'.$x['id']);$body.='<article><h3>'.uaSeoA($u,uaSeoUniName($x,$l)).'</h3><p>'.uaSeoH(implode(' · ',array_slice(array_values(uaSeoUniServices($l,$x)),0,4))).'</p><p class="meta">'.uaSeoH($w[17].': '.$x['research_date']).'</p></article>';}
        $body.='</div>';
    }elseif($p==='university'){
        $x=uaSeoUniversities()[$id];$title=uaSeoUniTitle($l,$x);$desc=uaSeoUniDescription($l,$x);$route='university/'.$id;$body='<p>'.uaSeoH($w[16]).'</p><p class="meta">'.uaSeoH($w[17].': '.$x['research_date']).'</p>';
        $body.=uaSeoUniversityFacts($l,$x);
        if(isset($x['scope_note'][$l]))$body.='<p>'.uaSeoH($x['scope_note'][$l]).'</p>';
        $body.='<h2>'.uaSeoH($w[22]).'</h2><ul>';$kinds=uaSeoUniLabels($l);foreach(uaSeoUniLinks($x) as $link)$body.='<li>'.uaSeoA($link['url'],$kinds[$link['kind']]??$link['kind']).' · '.uaSeoH($link['research_date']).' · '.uaSeoH(uaSeoUniStatus($l,$link['status']??null)).' · '.uaSeoA($link['source'],$w[27]).'</li>';$body.='</ul><p>'.uaSeoA($x['source'],$w[27]).'</p>';
        $body.=uaSeoUniversityGuideLinks($l).uaSeoRelatedTopics($l,'universities');
    }elseif($p==='telegram'){
        $title=$w[6];$desc=$w[21];$body='<p>'.uaSeoH($desc).'</p><ul><li>'.uaSeoA('https://t.me/IstanbulStudents',$w[11]).' · @IstanbulStudents</li><li>'.uaSeoA('https://t.me/UniAtlasBot?start='.$l,$w[12]).' · @UniAtlasBot</li></ul><p>'.uaSeoA(uaSeoUrl($l,'guides'),$w[3]).' · '.uaSeoA(uaSeoUrl($l,'universities'),$w[5]).'</p>';
    }
    return [$title,$desc,$body,$route,$extra];
}
