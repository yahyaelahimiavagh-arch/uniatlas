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
function uaSeoUniversities(): array {
    static $records=null;if($records!==null)return $records;
    $raw=file_get_contents(__DIR__.'/assets/app.js',false,null,0,8000001);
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
function uaSeoAvailable(string $l,string $p,string $id): bool {
    if(in_array($p,['home','guides','universities','telegram'],true))return $id==='';
    if($p==='guide')return isset(uaSeoPublished($l)[$id]);
    if($p==='topic')return isset(uaSeoTopics($l)[$id])&&count(uaSeoCategoryGuides($l,$id))>0;
    if($p==='university'){ $x=uaSeoUniversities()[$id]??null;return $x!==null&&count(uaSeoUniLinks($x))>=2; }
    return false;
}
function uaSeoAlternates(string $p,string $id): array {
    $a=[];foreach(UA_SEO_LOCALES as $v)if(uaSeoAvailable($v,$p,$id))$a[$v]=uaSeoUrl($v,$p,$id);
    if(isset($a['tr']))$a['x-default']=$a['tr'];
    return $a;
}
function uaSeoEntries(string $l): array {
    $a=[];foreach(['home','guides','universities','telegram'] as $p)$a[]=[$p,''];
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
{"student-work-permit":{"tr":"Yabancı öğrenciler için çalışma izni: Türkiye’de ne zaman çalışılabilir?","en":"Work permits for international students in Turkey: when can you work?","fa":"اجازه کار دانشجویان خارجی در ترکیه؛ از چه زمانی می‌توان کار کرد؟","ar":"تصريح العمل للطلاب الأجانب في تركيا: متى يمكن العمل؟","ru":"Разрешение на работу для иностранных студентов в Турции: когда можно работать?"},"residence-renewal-window":{"tr":"İkamet izni uzatma başvurusu ne zaman yapılır?","en":"When to apply for residence permit renewal in Turkey","fa":"چه زمانی برای تمدید اقامت ترکیه اقدام کنیم؟","ar":"متى يجب تقديم طلب تجديد الإقامة في تركيا؟","ru":"Когда подавать заявление на продление ВНЖ в Турции?"},"student-istanbulkart-online":{"tr":"Öğrenci İstanbulkart başvurusu nasıl yapılır?","en":"How to apply for a student Istanbulkart","fa":"نحوه درخواست کارت حمل‌ونقل دانشجویی استانبول (Istanbulkart)","ar":"كيفية التقديم للحصول على بطاقة إسطنبول كارت للطلاب","ru":"Как оформить студенческую карту Istanbulkart"},"student-certificate-edevlet":{"tr":"e-Devlet öğrenci belgesi nasıl alınır?","en":"How to get a student certificate from e-Devlet","fa":"نحوه دریافت گواهی دانشجویی از ای‌دولت ترکیه","ar":"كيفية الحصول على شهادة الطالب من e-Devlet","ru":"Как получить справку об обучении через e-Devlet"},"mandatory-internship-exemption":{"tr":"Yabancı öğrencilerde zorunlu staj ve çalışma izni muafiyeti","en":"Mandatory internship work permit exemption for international students in Turkey","fa":"معافیت اجازه کار برای کارآموزی اجباری دانشجویان خارجی در ترکیه","ar":"إعفاء الطلاب الأجانب من تصريح العمل للتدريب الإلزامي في تركيا","ru":"Освобождение иностранных студентов от разрешения на работу при обязательной стажировке в Турции"},"discounted-museum-card-international":{"tr":"Yabancı öğrenciler için indirimli MüzeKart nasıl alınır?","en":"How to get a discounted MüzeKart as an international student in Turkey","fa":"نحوه دریافت کارت موزه تخفیف‌دار برای دانشجویان خارجی در ترکیه","ar":"كيفية الحصول على بطاقة MüzeKart المخفضة للطلاب الأجانب في تركيا","ru":"Как получить льготную музейную карту MüzeKart иностранному студенту"},"kyk-scholarship-loan-application":{"tr":"KYK burs ve öğrenim kredisi başvurusu nasıl yapılır?","en":"How to apply for KYK scholarships and student loans in Turkey","fa":"نحوه درخواست بورسیه و وام دانشجویی KYK در ترکیه","ar":"كيفية التقديم على منحة وقرض الطلاب KYK في تركيا","ru":"Как подать заявку на стипендию или студенческий кредит KYK в Турции"},"international-dormitory-application":{"tr":"Yabancı öğrenciler için GSB yurt başvurusu nasıl yapılır?","en":"How international students apply for GSB dormitories in Turkey","fa":"نحوه درخواست خوابگاه GSB برای دانشجویان خارجی در ترکیه","ar":"كيفية التقديم على سكن GSB للطلاب الدوليين في تركيا","ru":"Как иностранным студентам подать заявку на общежитие GSB в Турции"},"istanbul-transport-fare-directory":{"tr":"İstanbul toplu taşıma ücretleri: güncel İETT tarifesi nereden öğrenilir?","en":"Istanbul public transport fares: where to check current IETT prices","fa":"هزینه حمل‌ونقل عمومی استانبول؛ نرخ‌های به‌روز IETT را از کجا ببینیم؟","ar":"أسعار المواصلات العامة في إسطنبول: أين تجد تعرفة IETT الحالية؟","ru":"Стоимость общественного транспорта Стамбула: где проверить тарифы IETT"},"registered-address-document":{"tr":"e-Devlet ikametgâh belgesi nasıl alınır?","en":"How to get a registered address certificate from e-Devlet","fa":"نحوه دریافت گواهی آدرس محل سکونت از ای‌دولت ترکیه","ar":"كيفية الحصول على وثيقة عنوان السكن من e-Devlet","ru":"Как получить справку о зарегистрированном адресе через e-Devlet"},"transcript-edevlet":{"tr":"e-Devlet transkript belgesi nasıl alınır?","en":"How to get a university transcript from e-Devlet","fa":"نحوه دریافت ریزنمرات دانشگاه از ای‌دولت ترکیه","ar":"كيفية الحصول على كشف الدرجات الجامعي من e-Devlet","ru":"Как получить выписку с оценками через e-Devlet"},"foreign-student-gss":{"tr":"Yabancı öğrenciler için GSS sağlık sigortası başvurusu","en":"GSS public health insurance application for international students in Turkey","fa":"درخواست بیمه درمانی GSS برای دانشجویان خارجی در ترکیه","ar":"التقديم على التأمين الصحي العام GSS للطلاب الأجانب في تركيا","ru":"Подача заявления на государственное медицинское страхование GSS для иностранных студентов в Турции"}}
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
function uaSeoRender(string $l,string $p,string $id): array {
    $w=uaSeoWords($l);$e=uaSeoExtraWords($l);$title=$w[0];$desc=$w[1];$route='home';$body='';$extra='';
    if($p==='home'){
        $body='<p>'.uaSeoH($desc).'</p><h2>'.uaSeoH($w[4]).'</h2>'.uaSeoTopicsHtml($l).'<p>'.uaSeoH($w[14]).'</p><h2>'.uaSeoH($w[3]).'</h2>'.uaSeoGuides($l,array_slice(uaSeoPublished($l),0,8)).'<p>'.uaSeoA(uaSeoUrl($l,'guides'),$w[3]).'</p><h2>'.uaSeoH($w[20]).'</h2><p>'.uaSeoA(uaSeoApp($l,'metro'),$e[10]).' · '.uaSeoA(uaSeoApp($l,'forms'),$e[9]).' · '.uaSeoA(uaSeoApp($l,'toolkit/budget'),$e[8]).'</p>';
    }elseif($p==='guides'){
        $title=$w[3].' · '.$w[0];$route='topics';$body=uaSeoGuides($l,uaSeoPublished($l));if(!uaSeoPublished($l))$body='<p>'.uaSeoH($w[26]).'</p>';
    }elseif($p==='topic'){
        $x=uaSeoTopics($l)[$id];$title=$x['title'].' · '.$w[0];$route='topic/'.$id;$gs=uaSeoCategoryGuides($l,$id);$desc=$gs[0]['summary'];$body='<h2>'.uaSeoH($w[18]).'</h2>'.uaSeoGuides($l,$gs).'<h2>'.uaSeoH($w[8]).'</h2>'.uaSeoLinks($x['sources']).'<p>'.uaSeoH($w[14]).'</p>';
        $body.=uaSeoRelatedTopics($l,$id);
    }elseif($p==='guide'){
        $g=uaSeoPublished($l)[$id];$title=uaSeoGuideTitle($l,$g);$desc=$g['summary'];$route='article/'.$id;
        $aud=['all'=>23,'international'=>24,'local'=>25];$body='<p class="lead">'.uaSeoH($desc).'</p><p class="meta">'.uaSeoH($w[$aud[$g['audience']]??23].' · '.$w[9].': ').'<time datetime="'.uaSeoH($g['verified_at']).'">'.uaSeoH($g['verified_at']).'</time>'.uaSeoH(' · '.$w[10].': ').'<time datetime="'.uaSeoH($g['review_due_at']).'">'.uaSeoH($g['review_due_at']).'</time>'.'</p>';
        foreach(preg_split('/\R{2,}/u',$g['body']) as $paragraph)$body.='<p>'.nl2br(uaSeoH($paragraph),false).'</p>';
        $body.='<h2>'.uaSeoH($w[8]).'</h2>'.uaSeoLinks($g['sources']).'<h2>'.uaSeoH($w[18]).'</h2>'.uaSeoGuides($l,array_slice(array_values(array_filter(uaSeoCategoryGuides($l,$g['category_id']),fn($x)=>$x['slug']!==$id)),0,4));
        $body.=uaSeoRelatedTopics($l,$g['category_id']);
        if(in_array($g['category_id'],['universities','career','transport','scholarships','residence'],true))$body.='<p>'.uaSeoA(uaSeoUrl($l,'universities'),uaSeoUniversityDirectoryTitle($l)).'</p>';
        $extra=json_encode(['@context'=>'https://schema.org','@type'=>'Article','headline'=>$title,'description'=>$desc,'inLanguage'=>$l,'mainEntityOfPage'=>uaSeoUrl($l,$p,$id),'publisher'=>['@id'=>UA_SEO_BASE.'#organization'],'citation'=>array_column($g['sources'],'url')],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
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
