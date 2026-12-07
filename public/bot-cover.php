<?php
declare(strict_types=1);
// Server-side JPEG cards: only repository content, fixed photo hosts, no public rendering endpoint.
// Telegram accepts a multipart upload; no third-party rendering service or paid API.
function uaCoverTitles(array $x,string $locale): string {
    if($locale==='ru'&&isset($x['id'])){$titles=['renew'=>'Продление вида на жительство','address'=>'Регистрация смены адреса','deposit'=>'Залог при аренде жилья','certificate'=>'Справка об обучении','mhrs'=>'Запись к врачу через MHRS','emergency'=>'Экстренный номер 112','transcript'=>'Выписка оценок','address-certificate'=>'Справка о зарегистрированном адресе','graduate-certificate'=>'Справка об окончании университета','criminal-record'=>'Справка о судимости','mobile-lines'=>'Номера, зарегистрированные на ваше имя','consumer-application'=>'Защита прав потребителей','student-work-permit'=>'Работа иностранных студентов','work-permit-residence-criteria-2026'=>'Условия разрешения на работу','employer-work-permit-application'=>'Заявление работодателя','work-exemption-portal-2026'=>'Новый портал освобождения от разрешения','student-istanbulkart-online'=>'Студенческая Istanbulkart','discounted-museum-card-international'=>'Льготная MüzeKart','post-graduation-residence'=>'ВНЖ после выпуска','foreign-tax-number'=>'Налоговый номер для иностранцев','foreign-student-gss'=>'Медицинское страхование студентов','sgk-health-entitlement'=>'Право на медицинские услуги SGK','mandatory-internship-exemption'=>'Разрешение для обязательной стажировки','kent-lokantalari'=>'Недорогие обеды в Стамбуле','imei-device-check'=>'Проверка IMEI','sgk-employment-entry'=>'Начало и прекращение работы 4A','sgk-insurance-records'=>'Записи социального страхования','emergency-assembly-areas'=>'Места сбора при чрезвычайных ситуациях','tax-debt-inquiry'=>'Налоговая задолженность','verify-barcode-document'=>'Проверка документа со штрихкодом','university-edevlet-services'=>'Услуги университетов в e-Devlet','yok-program-atlas'=>'Атлас учебных программ YÖK','family-doctor-lookup'=>'Ваш семейный врач','enabiz-personal-records'=>'Медицинские записи e-Nabız','medical-rest-report'=>'Медицинская справка','residence-personal-record'=>'Сведения о вашем ВНЖ','residence-application-document-check'=>'Проверка заявления e-İkamet','ibb-library-catalog'=>'Каталог библиотек İBB','ibb-library-membership'=>'Членство в библиотеке','igdas-gas-contract'=>'Подключение газа İGDAŞ','igdas-gas-cancellation'=>'Прекращение договора на газ','iski-water-contract'=>'Договор на водоснабжение İSKİ','iski-water-bill-dispute'=>'Оспаривание счёта за воду','iski-service-interruptions'=>'Отключения воды и ремонт','ismek-courses'=>'Бесплатные курсы İSMEK','github-education'=>'GitHub для студентов','btk-learning'=>'Бесплатные курсы BTK Akademi','ipa-library'=>'Бесплатное место для учёбы во Флорье','national-internship-portal'=>'Национальная программа стажировок','jetbrains-education'=>'Студенческие лицензии JetBrains','autodesk-education'=>'Учебный доступ Autodesk','microsoft-education-a1'=>'Бесплатный Office 365 A1','unity-student-plan'=>'Студенческий план Unity','figma-education'=>'Figma для студентов','turkiye-scholarships-eligibility'=>'Стипендии Türkiye Scholarships','ytb-eakademi'=>'Бесплатные курсы YTB E-Academy','tubitak-open-course-books'=>'Учебные материалы TÜBİTAK','iskur-career-counseling'=>'Консультация по карьере İŞKUR','iskur-training-directory'=>'Курсы и программы İŞKUR','iskur-vacancy-directory'=>'Вакансии İŞKUR','ulakbim-academic-journals'=>'Научные журналы DergiPark','tubitak-bilim-genc'=>'Научно-популярное издание Bilim Genç','eyds-2026-12'=>'Регистрация на e-YDS','prep-placement-2026'=>'Результаты распределения после подготовки','eyds-registration-2026-12'=>'Срок регистрации на e-YDS','eyds-exam-2026-12'=>'День экзамена e-YDS','war-peace-harbiye-2026-12'=>'Спектакль «Война и мир»'];if(isset($titles[$x['id']]))return $titles[$x['id']];}
    $titles=[
      'renew'=>['İkamet izni uzatma','Residence permit renewal','تمدید اجازه اقامت','تجديد تصريح الإقامة'],
      'address'=>['Adres değişikliği','Change of address','اعلام تغییر آدرس','تغيير العنوان'],
      'deposit'=>['Kira depozitosu','Rental deposit','ودیعه اجاره مسکن','ضمان إيجار المسكن'],
      'certificate'=>['Öğrenci belgesi','Student certificate','گواهی دانشجویی','شهادة الطالب'],
      'mhrs'=>['Hastane randevusu','Hospital appointments','نوبت بیمارستان','حجز موعد في المستشفى'],
      'emergency'=>['112 Acil Çağrı','Emergency number 112','شماره اضطراری ۱۱۲','رقم الطوارئ ١١٢'],
      'transcript'=>['Transkript belgesi','Academic transcript','ریزنمرات دانشگاهی','كشف الدرجات الجامعية'],
      'address-certificate'=>['İkametgâh belgesi','Registered address document','گواهی آدرس محل سکونت','وثيقة العنوان المسجل'],
      'graduate-certificate'=>['Mezuniyet belgesi','Graduation certificate','گواهی فارغ‌التحصیلی','وثيقة التخرج'],
      'criminal-record'=>['Adli sicil kaydı','Criminal record certificate','گواهی سوءپیشینه','وثيقة السجل العدلي'],
      'mobile-lines'=>['Mobil hat sorgulama','Mobile line inquiry','سیم‌کارت‌های ثبت‌شده','خطوط الهاتف المسجلة'],
      'consumer-application'=>['Tüketici hakem heyeti','Consumer arbitration','حقوق مصرف‌کننده','حقوق المستهلك'],
      'ismek-courses'=>['Ücretsiz İSMEK kursları','Free İSMEK courses','دوره‌های رایگان ایسمک','دورات إسمك المجانية'],
      'github-education'=>['GitHub Education','GitHub Education','گیت‌هاب دانشجویی','غيت هاب للطلاب'],
      'btk-learning'=>['BTK Akademi eğitimleri','BTK Academy training','آموزش رایگان فناوری','تدريب تقني مجاني'],
      'ipa-library'=>['İPA İstanbul Kitaplığı','İPA Istanbul Library','کتابخانه رایگان فلوریا','مكتبة فلوريا المجانية'],
      'national-internship-portal'=>['Ulusal Staj Programı','National Internship Program','برنامه ملی کارآموزی','برنامج التدريب الوطني'],
      'eyds-2026-12'=>['e-YDS başvuruları','e-YDS applications','ثبت‌نام آزمون زبان','التقديم لاختبار اللغة'],
      'prep-placement-2026'=>['Hazırlık yerleştirme sonuçları','Preparation placement results','نتایج جایابی دوره آمادگی','نتائج التسكين بعد التحضيري'],
      'eyds-registration-2026-12'=>['e-YDS son başvuru','e-YDS application deadline','مهلت ثبت‌نام آزمون زبان','آخر موعد لاختبار اللغة'],
      'eyds-exam-2026-12'=>['e-YDS sınav günü','e-YDS exam day','روز آزمون زبان','يوم اختبار اللغة'],
      'war-peace-harbiye-2026-12'=>['Savaş ve Barış','War and Peace','نمایش جنگ و صلح','مسرحية الحرب والسلام']
    ];
    $idx=array_search($locale,['tr','en','fa','ar'],true);$id=$x['id']??'';
    if($idx!==false&&isset($titles[$id]))return $titles[$id][$idx];
    $s=(string)($x['titles'][$locale]??$x['title']??$x['translations'][$locale]??'UniAtlas');
    $s=preg_replace('/\s+/u',' ',trim($s))??'UniAtlas';
    return preg_match('/^.{1,90}/us',$s,$m)?$m[0].($m[0]===$s?'':'…'):'UniAtlas';
}
function uaCoverMeta(array $items,string $locale,string $type): array {
    $labels=[
      'fact'=>['Pratik bilgi','Student essentials','نکته کاربردی','معلومات مفيدة'],
      'opportunity'=>['Öğrenci fırsatı','Student opportunity','فرصت دانشجویی','فرصة طلابية'],
      'notice'=>['Resmî duyuru','Official notice','اطلاعیه رسمی','إعلان رسمي'],
      'urgent'=>['ACİL DUYURU','URGENT NOTICE','اطلاعیه فوری','إعلان عاجل'],
      'important'=>['Önemli duyuru','Important notice','اطلاعیه مهم','إعلان مهم'],
      'calendar'=>['Öğrenci takvimi','Student calendar','تقویم دانشجویی','التقويم الطلابي'],
      'guide'=>['Öğrenci rehberi','Student guide','راهنمای دانشجویی','دليل الطالب']
    ];
    $topics=[
      'renew'=>['permit','تمدید کارت اقامت'],
      'address'=>['address','ثبت تغییر نشانی'],
      'deposit'=>['rent','ودیعه اجاره خانه'],
      'certificate'=>['student','دریافت گواهی دانشجویی'],
      'mhrs'=>['medical','نوبت‌گیری بیمارستان'],
      'emergency'=>['emergency','شماره اضطراری ۱۱۲'],
      'transcript'=>['grades','دریافت ریزنمرات'],
      'address-certificate'=>['address','گواهی نشانی محل سکونت'],
      'graduate-certificate'=>['graduation','گواهی فارغ‌التحصیلی'],
      'criminal-record'=>['document','دریافت گواهی سوءپیشینه'],
      'mobile-lines'=>['sim','سیم‌کارت‌های ثبت‌شده به نام شما'],
      'consumer-application'=>['consumer','ثبت شکایت مصرف‌کننده'],
      'ismek-courses'=>['learning','آموزش رایگان در استانبول'],
      'github-education'=>['code','GitHub برای دانشجویان'],
      'btk-learning'=>['code','آموزش رایگان فناوری'],
      'ipa-library'=>['library','فضای مطالعه رایگان فلوریا'],
      'national-internship-portal'=>['career','فرصت‌های کارآموزی'],
      'eyds-2026-12'=>['exam','ثبت‌نام آزمون زبان e-YDS'],
      'prep-placement-2026'=>['results','نتایج جایابی دوره آمادگی'],
      'eyds-registration-2026-12'=>['exam','مهلت ثبت‌نام آزمون زبان'],
      'eyds-exam-2026-12'=>['exam','روز آزمون زبان e-YDS'],
      'war-peace-harbiye-2026-12'=>['theatre','نمایش جنگ و صلح'],
      'student-work-permit'=>['career','اجازه کار دانشجویان خارجی'],
      'work-permit-residence-criteria-2026'=>['permit','شرایط اقامت برای اجازه کار'],
      'employer-work-permit-application'=>['career','درخواست اجازه کار توسط کارفرما'],
      'residence-renewal-window'=>['permit','زمان تمدید اقامت'],
      'work-exemption-portal-2026'=>['permit','سامانه معافیت اجازه کار'],
      'student-istanbulkart-online'=>['transport','استانبول‌کارت دانشجویی'],
      'discounted-museum-card-international'=>['museum','موزه‌کارت دانشجویان خارجی'],
      'mhrs-appointment'=>['medical','نوبت‌گیری با MHRS'],
      'emergency-112'=>['emergency','شماره اضطراری ۱۱۲'],
      'consumer-complaint-tubis'=>['consumer','ثبت شکایت مصرف‌کننده'],
      'student-certificate-edevlet'=>['student','گواهی دانشجویی از e-Devlet'],
      'ismek-free-courses-2026'=>['learning','دوره‌های رایگان ایسمک'],
      'github-education-students'=>['code','GitHub برای دانشجویان'],
      'jetbrains-education'=>['code','لایسنس دانشجویی JetBrains'],
      'autodesk-education'=>['design','دسترسی آموزشی Autodesk'],
      'post-graduation-residence'=>['permit','اقامت پس از فارغ‌التحصیلی'],
      'address-change-deadline'=>['address','مهلت اعلام تغییر نشانی'],
      'foreign-tax-number'=>['document','شماره مالیاتی اتباع خارجی'],
      'foreign-student-gss'=>['insurance','بیمه دانشجویان خارجی'],
      'sgk-health-entitlement'=>['insurance','بررسی پوشش درمانی SGK'],
      'mandatory-internship-exemption'=>['career','معافیت اجازه کارآموزی اجباری'],
      'rental-deposit-limit'=>['rent','حداکثر ودیعه اجاره'],
      'microsoft-education-a1'=>['code','Office 365 A1 دانشجویی'],
      'unity-student-plan'=>['design','طرح دانشجویی Unity'],
      'figma-education'=>['design','Figma برای دانشجویان'],
      'kent-lokantalari'=>['food','غذای اقتصادی در استانبول'],
      'turkiye-scholarships-eligibility'=>['scholarship','شرایط بورسیه ترکیه'],
      'transcript-edevlet'=>['grades','ریزنمرات از e-Devlet'],
      'registered-address-document'=>['address','گواهی نشانی محل سکونت'],
      'graduate-certificate-edevlet'=>['graduation','گواهی فارغ‌التحصیلی'],
      'criminal-record-edevlet'=>['document','دریافت گواهی سوءپیشینه'],
      'mobile-lines-edevlet'=>['sim','سیم‌کارت‌های ثبت‌شده به نام شما']
    ];
    $idx=array_search($locale,['tr','en','fa','ar'],true);if($idx===false)$idx=1;
    $ruLabels=['fact'=>'Полезно знать','opportunity'=>'Студенческие возможности','notice'=>'Официальное объявление','urgent'=>'СРОЧНО','important'=>'Важное объявление','calendar'=>'Студенческий календарь','guide'=>'Студенческий гид'];
    $x=$items[0]??[];$id=$x['id']??$x['slug']??'';
    $variant=$type==='notice'&&in_array($x['priority']??'',['urgent','important'],true)?$x['priority']:$type;
    $category=$x['category']??$x['category_id']??($type==='calendar'&&($x['kind']??'')==='event'?'museums':'universities');
    $topic=$topics[$id]??null;
    $title=$locale==='fa'&&$topic?$topic[1]:uaCoverTitles($x,$locale);
    if($id==='mobile-lines'||$id==='mobile-lines-edevlet')$title=['tr'=>'Adınıza kayıtlı hatlar','en'=>'Which SIM cards are in your name?','fa'=>'سیم‌کارت‌های ثبت‌شده به نام شما','ar'=>'ما الشرائح المسجلة باسمك؟','ru'=>'Какие номера зарегистрированы на ваше имя?'][$locale];
    $source=$x['source']??($x['sources'][0]['name']??'');
    $source=preg_replace('/\s+/u',' ',trim((string)$source))??'';
    if(preg_match('/^.{1,60}/us',$source,$m))$source=$m[0].($m[0]===$source?'':'…');
    return ['title'=>$title,'label'=>$locale==='ru'?($ruLabels[$variant]??$ruLabels['guide']):($labels[$variant]??$labels['guide'])[$idx],'more'=>'','category'=>$category,'variant'=>$variant,'locale'=>$locale,'motif'=>$topic[0]??'document','source'=>$source,'id'=>$id];
}
function uaCoverPhotoId(string $category): int {
    return ['residence'=>33497885,'career'=>5439152,'transport'=>30765105,'museums'=>13098032,'health'=>5407238,'benefits'=>34804003,'courses'=>8197511,'universities'=>13167195,'rights'=>5668882,'living'=>27505120,'scholarships'=>27638188][$category]??13167195;
}
// Load the deployment-verified, licensed font package without requiring system fonts.
function uaCoverPackFont(string $profile='latin'): ?string {
    static $paths=[];
    $profiles=['latin'=>['runtime-font.json','DejaVu Sans Bold'],'modern'=>['runtime-font-vazirmatn.json','Vazirmatn Bold'],'classic'=>['runtime-font-amiri.json','Amiri Bold']];
    if(!isset($profiles[$profile]))return null;
    if(array_key_exists($profile,$paths))return $paths[$profile];
    $paths[$profile]=null;
    [$filename,$name]=$profiles[$profile];$file=__DIR__.'/assets/cover-packs/'.$filename;
    try {
        if(!is_file($file)||filesize($file)>1100000)return null;
        $raw=file_get_contents($file);if(!is_string($raw))return null;
        $data=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(($data['version']??null)!==1||($data['name']??'')!==$name||!is_string($data['ttf']??null)||!is_string($data['sha256']??null))return null;
        $bytes=base64_decode($data['ttf'],true);
        if(!is_string($bytes)||strlen($bytes)<50000||strlen($bytes)>800000||substr($bytes,0,4)!=="\x00\x01\x00\x00"||!hash_equals($data['sha256'],hash('sha256',$bytes)))return null;
        $temp=tempnam(sys_get_temp_dir(),'ua-font-');if(!is_string($temp))return null;
        if(file_put_contents($temp,$bytes)!==strlen($bytes)){@unlink($temp);return null;}
        if(function_exists('imagettfbbox')&&@imagettfbbox(16,0,$temp,'UniAtlas')===false){@unlink($temp);return null;}
        $paths[$profile]=$temp;register_shutdown_function(static function()use($temp){@unlink($temp);});
        return $temp;
    }catch(Throwable $e){if(isset($temp)&&is_string($temp))@unlink($temp);return null;}
}
function uaCoverFont(bool $rtl,string $style='modern'): ?string {
    if($rtl)return uaCoverPackFont($style==='classic'?'classic':'modern');
    if(($bundled=uaCoverPackFont('latin'))!==null)return $bundled;
    foreach(['/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf','/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf','/usr/share/fonts/dejavu-sans-fonts/DejaVuSans-Bold.ttf','/usr/share/fonts/TTF/DejaVuSans-Bold.ttf'] as $f)if(is_readable($f))return $f;
    return null;
}
// GD/FreeType does not perform Arabic joining. Join contextual presentation forms and
// reverse the directional runs, preserving Latin words and numbers. Used only for
// short titles; the caption always retains the unmodified Unicode source.
function uaCoverVisual(string $s,bool $rtl): string {
    if(!$rtl||!preg_match('/\p{Arabic}/u',$s))return $s;
    $forms=[
      'آ'=>['ﺁ','ﺂ'],'أ'=>['ﺃ','ﺄ'],'ؤ'=>['ﺅ','ﺆ'],'إ'=>['ﺇ','ﺈ'],'ئ'=>['ﺉ','ﺊ','ﺋ','ﺌ'],
      'ا'=>['ﺍ','ﺎ'],'ب'=>['ﺏ','ﺐ','ﺑ','ﺒ'],'ة'=>['ﺓ','ﺔ'],'ت'=>['ﺕ','ﺖ','ﺗ','ﺘ'],'ث'=>['ﺙ','ﺚ','ﺛ','ﺜ'],
      'ج'=>['ﺝ','ﺞ','ﺟ','ﺠ'],'ح'=>['ﺡ','ﺢ','ﺣ','ﺤ'],'خ'=>['ﺥ','ﺦ','ﺧ','ﺨ'],'د'=>['ﺩ','ﺪ'],'ذ'=>['ﺫ','ﺬ'],
      'ر'=>['ﺭ','ﺮ'],'ز'=>['ﺯ','ﺰ'],'س'=>['ﺱ','ﺲ','ﺳ','ﺴ'],'ش'=>['ﺵ','ﺶ','ﺷ','ﺸ'],'ص'=>['ﺹ','ﺺ','ﺻ','ﺼ'],
      'ض'=>['ﺽ','ﺾ','ﺿ','ﻀ'],'ط'=>['ﻁ','ﻂ','ﻃ','ﻄ'],'ظ'=>['ﻅ','ﻆ','ﻇ','ﻈ'],'ع'=>['ﻉ','ﻊ','ﻋ','ﻌ'],
      'غ'=>['ﻍ','ﻎ','ﻏ','ﻐ'],'ف'=>['ﻑ','ﻒ','ﻓ','ﻔ'],'ق'=>['ﻕ','ﻖ','ﻗ','ﻘ'],'ك'=>['ﻙ','ﻚ','ﻛ','ﻜ'],
      'ل'=>['ﻝ','ﻞ','ﻟ','ﻠ'],'م'=>['ﻡ','ﻢ','ﻣ','ﻤ'],'ن'=>['ﻥ','ﻦ','ﻧ','ﻨ'],'ه'=>['ﻩ','ﻪ','ﻫ','ﻬ'],
      'و'=>['ﻭ','ﻮ'],'ى'=>['ﻯ','ﻰ'],'ي'=>['ﻱ','ﻲ','ﻳ','ﻴ'],'پ'=>['ﭖ','ﭗ','ﭘ','ﭙ'],
      'چ'=>['ﭺ','ﭻ','ﭼ','ﭽ'],'ژ'=>['ﮊ','ﮋ'],'ک'=>['ﮎ','ﮏ','ﮐ','ﮑ'],'گ'=>['ﮒ','ﮓ','ﮔ','ﮕ'],'ی'=>['ﯼ','ﯽ','ﯾ','ﯿ']
    ];
    $s=preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u','',$s)??$s;
    $c=preg_split('//u',$s,-1,PREG_SPLIT_NO_EMPTY);if(!$c)return $s;$out=[];
    for($i=0,$n=count($c);$i<$n;$i++){
        $ch=$c[$i];if($ch==="\u{200C}"||$ch==="\u{200D}")continue;
        if(!isset($forms[$ch])){$out[]=$ch;continue;}
        $prev=$forms[$c[$i-1]??'']??[];$next=$forms[$c[$i+1]??'']??[];
        $p=count($prev)===4;$q=count($forms[$ch])===4&&count($next)>=2;
        $out[]=$forms[$ch][$p?($q?3:1):($q?2:0)];
    }
    $out=array_reverse($out);$n=count($out);
    // Reverse contiguous left-to-right alphanumeric runs back into reading order.
    for($i=0;$i<$n;){if(!preg_match('/^[\p{Latin}\p{N}]$/u',$out[$i])){$i++;continue;}$j=$i+1;while($j<$n&&preg_match('/^[\p{Latin}\p{N}\-–.\/:]$/u',$out[$j]))$j++;array_splice($out,$i,$j-$i,array_reverse(array_slice($out,$i,$j-$i)));$i=$j;}
    return implode('',$out);
}
function uaCoverMeasure(string $text,int $size,string $font,bool $rtl): int {
    $b=imagettfbbox($size,0,$font,uaCoverVisual($text,$rtl));
    return $b===false?PHP_INT_MAX:max($b[0],$b[2],$b[4],$b[6])-min($b[0],$b[2],$b[4],$b[6]);
}
function uaCoverLines(string $text,int $size,string $font,bool $rtl,int $width): array {
    $words=preg_split('/\s+/u',trim($text),-1,PREG_SPLIT_NO_EMPTY)?:[];$lines=[];$line='';
    foreach($words as $word){$try=$line===''?$word:$line.' '.$word;if($line!==''&&uaCoverMeasure($try,$size,$font,$rtl)>$width){$lines[]=$line;$line=$word;}else $line=$try;}
    if($line!=='')$lines[]=$line;return $lines;
}
function uaCoverText($im,string $text,int $size,int $anchor,int $baseline,int $color,string $font,bool $rtl): void {
    $v=uaCoverVisual($text,$rtl);$b=imagettfbbox($size,0,$font,$v);if($b===false)return;
    $min=min($b[0],$b[2],$b[4],$b[6]);$max=max($b[0],$b[2],$b[4],$b[6]);
    imagettftext($im,$size,0,$rtl?$anchor-$max:$anchor-$min,$baseline,$color,$font,$v);
}
function uaCoverFetch(int $id): ?string {
    if(!function_exists('curl_init'))return null;$raw='';
    $url='https://images.pexels.com/photos/'.$id.'/pexels-photo-'.$id.'.jpeg?auto=compress&cs=tinysrgb&w=1200';
    $c=curl_init($url);
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>4,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$raw){if(strlen($raw)+strlen($chunk)>2500000)return 0;$raw.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    if(!$ok||$status!==200)return null;
    $size=@getimagesizefromstring($raw);if(!$size||$size[0]<100||$size[1]<100||$size[0]*$size[1]>10000000)return null;return $raw;
}
// Related original vector-like background if the stock photograph is unavailable.
function uaCoverMotif($im,string $category,int $cx,int $cy,int $color): void {
    imagesetthickness($im,9);
    if($category==='health'){imageellipse($im,$cx,$cy,255,255,$color);imageline($im,$cx-65,$cy,$cx+65,$cy,$color);imageline($im,$cx,$cy-65,$cx,$cy+65,$color);}
    elseif($category==='courses'||$category==='universities'||$category==='scholarships'){
        imagepolygon($im,[$cx-170,$cy-45,$cx,$cy-115,$cx+170,$cy-45,$cx,$cy+25],$color);imageline($im,$cx-100,$cy,$cx-100,$cy+80,$color);imageline($im,$cx-100,$cy+80,$cx+100,$cy+80,$color);imageline($im,$cx+100,$cy+80,$cx+100,$cy,$color);
    }elseif($category==='transport'){imagerectangle($im,$cx-95,$cy-110,$cx+95,$cy+90,$color);imageline($im,$cx-95,$cy,$cx+95,$cy,$color);imageellipse($im,$cx-55,$cy+55,24,24,$color);imageellipse($im,$cx+55,$cy+55,24,24,$color);}
    elseif($category==='rights'||$category==='residence'||$category==='career'){imagerectangle($im,$cx-105,$cy-130,$cx+105,$cy+130,$color);for($j=0;$j<4;$j++)imageline($im,$cx-65,$cy-65+$j*39,$cx+65,$cy-65+$j*39,$color);}
    else{imageellipse($im,$cx,$cy,250,250,$color);imageellipse($im,$cx,$cy,110,250,$color);imageline($im,$cx-125,$cy,$cx+125,$cy,$color);}
    imagesetthickness($im,1);
}
function uaCoverCapabilities(string $locale): array {
    return ['GD'=>function_exists('imagecreatetruecolor')&&function_exists('imagejpeg'), 'FreeType'=>function_exists('imagettftext')&&function_exists('imagettfbbox'), 'Font'=>uaCoverFont(in_array($locale,['fa','ar'],true))!==null, 'cURL upload'=>class_exists('CURLFile')];
}
// The original brand is rasterized from repository-owned SVG at build time.
function uaCoverBrand() {
    $file=__DIR__.'/assets/cover-packs/runtime-brand.json';
    try{
        if(!is_file($file)||filesize($file)>100000)return false;
        $raw=file_get_contents($file);if(!is_string($raw))return false;
        $j=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(($j['version']??null)!==1||!is_string($j['png']??null)||!is_string($j['sha256']??null))return false;
        $bytes=base64_decode($j['png'],true);
        if(!is_string($bytes)||!hash_equals($j['sha256'],hash('sha256',$bytes)))return false;
        $size=@getimagesizefromstring($bytes);if(!$size||$size[0]!==181||$size[1]!==63||$size[2]!==IMAGETYPE_PNG)return false;
        return @imagecreatefromstring($bytes);
    }catch(Throwable $e){return false;}
}
function uaCoverRound($im,int $x,int $y,int $w,int $h,int $r,int $c): void {
    imagefilledrectangle($im,$x+$r,$y,$x+$w-$r,$y+$h,$c);
    imagefilledrectangle($im,$x,$y+$r,$x+$w,$y+$h-$r,$c);
    foreach([[$x+$r,$y+$r],[$x+$w-$r,$y+$r],[$x+$r,$y+$h-$r],[$x+$w-$r,$y+$h-$r]] as [$a,$b])imagefilledellipse($im,$a,$b,2*$r,2*$r,$c);
}
function uaCoverPalette(array $m): array {
    $p=['fact'=>['F3F7FF','DFEAFB','224E93','4287EC'],'guide'=>['F3F7FF','E2E9FA','304D88','769BE9'],'opportunity'=>['F1FAF7','D9F0E7','185F4E','36AD86'],'notice'=>['F5F7FB','E3EAF5','1C3454','BE9449'],'important'=>['FFF8EF','FDE8CD','935322','E9A14D'],'urgent'=>['FFF2F2','FADDDD','9C2838','E16A74'],'calendar'=>['F7F4FF','E9E0FA','594397','9775DE'],'living'=>['EFFAF9','D4EFEC','17636A','269B99']];
    $v=$m['variant'];if(in_array($v,['fact','guide'],true)&&in_array($m['category'],['living','health','transport','rights','residence'],true))$v='living';
    return $p[$v]??$p['guide'];
}
function uaCoverArtwork($im,array $m,int $x,int $y,int $panel,int $ink,int $accent,int $white,int $soft): void {
    // Coordinates stay in the 430 x 430 artwork area; all vectors are local.
    $r=static function($a,$b,$w,$h,$c,$rad=14)use($im,$x,$y){uaCoverRound($im,$x+$a,$y+$b,$w,$h,$rad,$c);};
    $line=static function($a,$b,$c,$d,$color,$th=7)use($im,$x,$y){imagesetthickness($im,$th);imageline($im,$x+$a,$y+$b,$x+$c,$y+$d,$color);imagesetthickness($im,1);};
    $circle=static function($a,$b,$d,$c)use($im,$x,$y){imagefilledellipse($im,$x+$a,$y+$b,$d,$d,$c);};
    $check=static function($a,$b)use($circle,$line,$accent,$white){$circle($a,$b,78,$accent);$line($a-17,$b,$a-4,$b+13,$white);$line($a-4,$b+13,$a+20,$b-16,$white);};
    $motif=$m['motif']??'document';
    if($motif==='sim'){
        $r(60,33,180,350,$ink,28);$r(72,52,156,311,$white,20);$r(122,65,56,8,$ink,4);
        foreach([105,172,239] as $a){$r(88,$a,124,48,$soft);$circle(109,$a+24,20,$accent);$r(127,$a+17,62,8,$accent,4);}
        $r(244,130,119,164,imagecolorallocate($im,255,197,104),15);$r(267,158,73,89,imagecolorallocate($im,225,156,53),10);
        foreach([284,306,328] as $a)$line($a,159,$a,247,$ink,2);
        $check(327,319);
    }elseif(in_array($motif,['medical','emergency','exam','calendar'],true)){
        $r(65,65,294,289,$white,25);$r(65,65,294,82,$accent,22);$r(122,49,17,45,$ink,7);$r(286,49,17,45,$ink,7);
        for($i=0;$i<3;$i++)for($j=0;$j<4;$j++)$r(95+$j*61,173+$i*49,32,32,$soft,7);
        $circle(322,313,106,$accent);$line(293,313,351,313,$white,12);if(in_array($motif,['medical','emergency'],true))$line(322,284,322,342,$white,12);else $line(322,313,342,293,$white,9);
    }elseif(in_array($motif,['code','design','learning'],true)){
        $r(42,78,346,246,$ink,22);$r(59,95,312,210,$white,12);$r(25,325,380,30,$accent,12);
        $line(152,156,112,196,$accent,10);$line(112,196,152,235,$accent,10);$line(279,156,319,196,$accent,10);$line(319,196,279,235,$accent,10);$line(235,143,194,249,$ink,10);
    }elseif($motif==='transport'){
        $r(79,58,272,288,$ink,38);$r(105,93,220,113,$white,18);$r(105,226,220,44,$accent,9);$circle(130,299,36,$white);$circle(300,299,36,$white);$line(148,345,94,390,$ink,11);$line(282,345,336,390,$ink,11);
    }elseif(in_array($motif,['career','graduation','scholarship','student'],true)){
        $r(57,92,316,244,$ink,25);$r(160,57,110,67,$accent,17);$r(57,160,316,38,$accent,10);$r(194,167,42,36,$white,8);$check(335,321);
    }else{
        $r(82,40,232,335,$white,24);$r(110,80,120,20,$accent,8);foreach([141,183,225,267] as $i)$r(110,$i,165,11,$soft,5);
        $check(313,310);
    }
}
// Balanced title wrapping for the bounded, local GD renderer. Prefer no orphan words.
function uaCoverRuntimeTitle(string $title,string $font,bool $rtl,int $width): ?array {
    $words=preg_split('/\s+/u',trim($title),-1,PREG_SPLIT_NO_EMPTY)?:[];
    if(!$words||count($words)>90)return null;
    foreach([[2,42],[3,24]] as [$limit,$minimum])for($size=54;$size>=$minimum;$size-=2){
        $memo=[];$n=count($words);
        $solve=function(int $i,int $left)use(&$solve,&$memo,$n,$words,$size,$font,$rtl,$width){
            if($i===$n)return [0,[]];if(!$left)return [INF,[]];
            $key=$i.':'.$left;if(isset($memo[$key]))return $memo[$key];$best=[INF,[]];$part='';
            for($j=$i;$j<$n;$j++){
                $part.=$j===$i?$words[$j]:' '.$words[$j];$used=uaCoverMeasure($part,$size,$font,$rtl);if($used>$width)break;
                [$cost,$rest]=$solve($j+1,$left-1);if(!is_finite($cost))continue;
                $orphan=$j===$i&&$n>1&&$used<$width*.48?4:0;
                $score=$cost+(1-$used/$width)**2+$orphan+.22;if($score<$best[0])$best=[$score,array_merge([$part],$rest)];
            }return $memo[$key]=$best;
        };
        [$cost,$lines]=$solve(0,$limit);if(is_finite($cost)&&count($lines)*($size*1.65)<=280&&$cost<4)return [$size,$lines];
    }
    for($size=24;$size>=18;$size-=2){$lines=uaCoverLines($title,$size,$font,$rtl,$width);if(count($lines)<=4&&max(array_map(fn($l)=>uaCoverMeasure($l,$size,$font,$rtl),$lines)?:[0])<=$width)return [$size,$lines];}
    return null;
}
function uaCoverRender(array $meta,?callable $fetch=null): ?string {
    // Retained argument for backwards-compatible tests; the renderer never requests external images.
    if(in_array(false,uaCoverCapabilities($meta['locale']),true))return null;
    $rtl=in_array($meta['locale'],['fa','ar'],true);$style=$rtl&&($meta['font_style']??'modern')==='classic'?'classic':'modern';$font=uaCoverFont($rtl,$style);$smallFont=uaCoverFont($rtl);if($font===null||$smallFont===null)return null;
    $im=imagecreatetruecolor(1200,675);if(!$im)return null;$temp=null;$logo=false;
    try{
        $logo=uaCoverBrand();if(!$logo)return null;
        $hex=static fn($s)=>imagecolorallocate($im,hexdec(substr($s,0,2)),hexdec(substr($s,2,2)),hexdec(substr($s,4,2)));
        [$bg,$panel,$ink,$accent]=array_map($hex,uaCoverPalette($meta));$white=$hex('FFFFFF');$soft=$hex('C6D5E9');$titleColor=$hex('152D4B');
        imagefill($im,0,0,$bg);imagealphablending($im,true);imagecopy($im,$logo,47,25,0,0,181,63);
        $ix=$rtl?47:679;$ax=$rtl?1144:55;$width=610;$variant=$meta['variant'];
        if(in_array($variant,['notice','important','urgent'],true)){uaCoverRound($im,$ix,123,474,460,28,$ink);uaCoverRound($im,$ix+18,141,438,424,24,$panel);imagefilledrectangle($im,47,92,1153,98,$accent);}
        elseif($variant==='opportunity'){imagefilledellipse($im,$ix+237,350,474,474,$panel);}
        else{uaCoverRound($im,$ix,110,474,485,32,$panel);}
        uaCoverArtwork($im,$meta,$ix+22,132,$panel,$ink,$accent,$white,$soft);
        if(!in_array($variant,['fact','guide'],true)){
            $label=$meta['label'];$lw=uaCoverMeasure($label,19,$smallFont,$rtl)+32;if($lw<=$width){$lx=$rtl?$ax-$lw:$ax;uaCoverRound($im,$lx,129,$lw,47,15,$panel);uaCoverText($im,$label,19,$rtl?$ax-16:$ax+16,160,$ink,$smallFont,$rtl);}
        }
        $layout=uaCoverRuntimeTitle($meta['title'],$font,$rtl,$width);if($layout===null)return null;
        [$size,$lines]=$layout;$lh=(int)round($size*($style==='classic'?1.78:1.48));$center=in_array($variant,['fact','guide'],true)?335:365;
        $baseline=(int)round($center-(count($lines)-1)*$lh/2+$size*.42);
        foreach($lines as $line){uaCoverText($im,$line,$size,$ax,$baseline,$titleColor,$font,$rtl);$baseline+=$lh;}
        $source=$meta['source']??'';if($source!==''){
            $ss=17;while($ss>12&&uaCoverMeasure($source,$ss,$smallFont,$rtl)>$width)$ss--;
            $sl=uaCoverLines($source,$ss,$smallFont,$rtl,$width);
            if(count($sl)<=2)foreach($sl as $i=>$line)uaCoverText($im,$line,$ss,$ax,552+$i*27,$ink,$smallFont,$rtl);
        }
        imagefilledrectangle($im,50,637,1150,641,$accent);
        $temp=tempnam(sys_get_temp_dir(),'ua-cover-');if($temp===false)return null;
        if(!imagejpeg($im,$temp,89)||filesize($temp)>5000000){@unlink($temp);return null;}return $temp;
    }catch(Throwable $e){if(is_string($temp))@unlink($temp);return null;}finally{if($logo)imagedestroy($logo);imagedestroy($im);}
}
// Only collapse a curated duplicate when the exact previously reviewed text matches.
function uaFactCaptionParts(array $x,string $locale): array {
    $summary=trim($x['translations'][$locale]);$body=is_string($x['details'][$locale]??null)?trim($x['details'][$locale]):'';
    $known=[
        'fa'=>['از بخش Mobil Hat Sorgulama در e-Devlet می‌توانی سیم‌کارت‌های ثبت‌شده به نام خود را بررسی کنی.','با حساب خود وارد خدمت Mobil Hat Sorgulama در e-Devlet شو. خطوط ثبت‌شده به نامت را بررسی کن. اگر خط ناشناسی مشاهده کردی با پشتیبانی رسمی اپراتور تماس بگیر. رمز عبور یا کد پیامکی را با کسی به اشتراک نگذار.'],
        'en'=>['Use the Mobile Line Inquiry service on e-Devlet to check lines registered in your name.', "Sign in to the Mobile Line Inquiry service on e-Devlet with your own account. Review the lines registered in your name. If you see an unfamiliar line, contact the provider's official customer service. Never share passwords or SMS verification codes."],
        'tr'=>["Adına kayıtlı mobil hatları e-Devlet'teki Mobil Hat Sorgulama hizmetinden kontrol edebilirsin.","e-Devlet'teki Mobil Hat Sorgulama hizmetine kendi hesabınla giriş yap. Adına kayıtlı hatları incele. Tanımadığın bir hat görürsen operatörün resmi müşteri hizmetleriyle iletişim kur. Şifre veya SMS doğrulama kodunu kimseyle paylaşma."],
        'ar'=>['يمكنك التحقق من خطوط الهاتف المسجلة باسمك عبر خدمة الاستعلام عن الخطوط المحمولة في e-Devlet.','سجل الدخول بحسابك إلى خدمة الاستعلام عن الخطوط المحمولة في e-Devlet. راجع الخطوط المسجلة باسمك، وإذا وجدت خطاً لا تعرفه فاتصل بخدمة العملاء الرسمية للمشغل. لا تشارك كلمة المرور أو رمز التحقق.']
    ];
    if(($x['id']??'')==='mobile-lines'&&($known[$locale]??null)===[$summary,$body])return [$body,''];
    if($body!==''&&str_starts_with($body,$summary))$body=trim(substr($body,strlen($summary)));
    return [$summary,$body];
}
function uaCoverCaptionFits(string $html): bool {
    $plain=html_entity_decode(strip_tags($html),ENT_QUOTES|ENT_HTML5,'UTF-8');
    // UTF-16 code units; supplementary-plane characters count twice.
    $n=preg_match_all('/./us',$plain,$m);$extra=preg_match_all('/[\x{10000}-\x{10FFFF}]/u',$plain,$a);
    return $n!==false&&$extra!==false&&$n+$extra<=1024;
}
// Hash the exact current title, type and category. A changed title never reuses a stale image.
// The prebuilt cover depicts the leading item; the full digest/count remains in its caption.
function uaCoverKey(array $meta): string {
    return hash('sha256',json_encode(['editorial-044',$meta['title'],$meta['label'],$meta['category'],$meta['variant'],$meta['locale'],$meta['motif'],$meta['source'],$meta['id']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
}
// Packed JPEGs are immutable repository assets. Load a bounded pack only for the requested title.
function uaCoverBundled(array $meta): ?string {
    $dir=__DIR__.'/assets/cover-packs';
    try{
        $raw=@file_get_contents($dir.'/index.json',false,null,0,131073);
        if(!is_string($raw)||strlen($raw)>131072)return null;
        $index=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        $key=uaCoverKey($meta);$entry=$index['items'][$key]??null;
        if(($index['version']??null)!==1||!is_array($entry)||!preg_match('/^pack-[0-9]{3}\.json$/D',$entry['pack']??'')||!preg_match('/^[a-f0-9]{64}$/D',$entry['sha256']??''))return null;
        $raw=@file_get_contents($dir.'/'.$entry['pack'],false,null,0,1600001);
        if(!is_string($raw)||strlen($raw)>1600000)return null;
        $pack=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        $encoded=$pack[$key]??null;
        if(!is_string($encoded)||strlen($encoded)>200000)return null;
        $jpeg=base64_decode($encoded,true);
        if(!is_string($jpeg)||strlen($jpeg)<1000||!hash_equals($entry['sha256'],hash('sha256',$jpeg)))return null;
        $size=@getimagesizefromstring($jpeg);
        if(!$size||$size[0]!==1200||$size[1]!==675||$size[2]!==IMAGETYPE_JPEG)return null;
        return $jpeg;
    }catch(Throwable $e){return null;}
}
// Private, bounded settings; old installations retain their existing cover priority.
function uaCoverStudioDefaults(): array {
    return ['version'=>1,'font_style'=>'modern','modes'=>array_fill_keys(['fact','guide','opportunity','notice','calendar'],'bundled')];
}
function uaCoverStudioValidate(array $input): array {
    $s=uaCoverStudioDefaults();
    if(($input['version']??null)!==1||!in_array($input['font_style']??null,['modern','classic'],true)||!is_array($input['modes']??null))throw new InvalidArgumentException('Invalid cover settings');
    $s['font_style']=$input['font_style'];
    foreach($s['modes'] as $k=>$v){
        $mode=$input['modes'][$k]??null;if(!in_array($mode,['bundled','dynamic'],true))throw new InvalidArgumentException('Invalid cover mode');
        $s['modes'][$k]=$mode;
    }
    return $s;
}
function uaCoverStudioRead(string $root): array {
    try{
        $raw=@file_get_contents($root.'/cover-studio.json',false,null,0,4097);
        if(!is_string($raw)||strlen($raw)>4096)return uaCoverStudioDefaults();
        $s=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        return is_array($s)?uaCoverStudioValidate($s):uaCoverStudioDefaults();
    }catch(Throwable $e){return uaCoverStudioDefaults();}
}
function uaCoverStudioSave(string $root,array $s): void {
    $s=uaCoverStudioValidate($s);$body=json_encode($s,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT);
    $tmp=tempnam($root,'.ua-cover-');if($tmp===false)throw new RuntimeException('Settings unavailable');
    try{if(!chmod($tmp,0600)||file_put_contents($tmp,$body,LOCK_EX)!==strlen($body)||!rename($tmp,$root.'/cover-studio.json'))throw new RuntimeException('Settings save failed');}
    finally{if(is_file($tmp))@unlink($tmp);}
}
function uaCoverStudioPlan(array $settings,string $type): array {
    return ($settings['modes'][$type]??'bundled')==='dynamic'?['dynamic','bundled']:['bundled','dynamic'];
}
// Examples are clearly labelled as design previews, never treated as verified news.
function uaCoverStudioSample(string $type,string $locale,string $style): array {
    $titles=[
      'fact'=>['fa'=>'سیم‌کارت‌های ثبت‌شده به نام شما','ar'=>'الخطوط المسجلة باسمك','tr'=>'Adınıza kayıtlı mobil hatlar','en'=>'Mobile lines in your name'],
      'guide'=>['fa'=>'راهنمای کارت دانشجویی استانبول','ar'=>'دليل بطاقة الطالب في إسطنبول','tr'=>'Öğrenci İstanbulkart rehberi','en'=>'Student Istanbulkart guide'],
      'opportunity'=>['fa'=>'فرصت‌های آموزشی دانشجویان','ar'=>'فرص التعليم للطلاب','tr'=>'Öğrenciler için eğitim fırsatları','en'=>'Student learning opportunities'],
      'notice'=>['fa'=>'نمونه طراحی اطلاعیه رسمی','ar'=>'نموذج تصميم إعلان رسمي','tr'=>'Resmî duyuru tasarım örneği','en'=>'Official notice design sample'],
      'calendar'=>['fa'=>'تقویم و برنامه دانشجویی','ar'=>'التقويم والبرنامج الطلابي','tr'=>'Öğrenci takvimi ve programı','en'=>'Student calendar and schedule']
    ];
    if(!isset($titles[$type][$locale])||!in_array($style,['modern','classic'],true))throw new InvalidArgumentException('Invalid preview');
    $m=uaCoverMeta([['id'=>'studio-sample','category'=>'universities','title'=>$titles[$type][$locale],'source'=>'UniAtlas · Preview']],$locale,$type);
    $m['title']=$titles[$type][$locale];$m['motif']=['fact'=>'sim','guide'=>'transport','opportunity'=>'learning','notice'=>'document','calendar'=>'calendar'][$type];$m['category']=$type==='fact'?'rights':($type==='guide'?'transport':'universities');$m['font_style']=$style;
    return $m;
}
function uaCoverSend(array $p,array $items,string $locale,string $type,callable $send,?callable $render=null): void {
    if(!$items||!uaCoverCaptionFits($p['text'])){$send('sendMessage',$p);return;}
    $meta=uaCoverMeta($items,$locale,$type);
    $bytes=null;$path=null;$upload=null;
    $settings=uaCoverStudioDefaults();
    if($render===null&&isset($GLOBALS['privateRoot'])&&is_string($GLOBALS['privateRoot']))$settings=uaCoverStudioRead($GLOBALS['privateRoot']);
    $meta['font_style']=$settings['font_style'];
    try{
        // Explicit renderer injection remains isolated for tests; production falls back safely.
        $plan=$render!==null?['dynamic']:uaCoverStudioPlan($settings,$type);
        foreach($plan as $mode){
            if($mode==='bundled'){$bytes=uaCoverBundled($meta);if($bytes!==null)break;}
            else{$path=($render??'uaCoverRender')($meta);if(is_string($path)&&is_file($path))break;$path=null;}
        }
        if($bytes!==null&&class_exists('CURLStringFile')){
            $upload=new CURLStringFile($bytes,'uniatlas-cover.jpg','image/jpeg');
        }elseif($bytes!==null&&class_exists('CURLFile')){
            $path=tempnam(sys_get_temp_dir(),'ua-cover-');
            if(is_string($path)&&file_put_contents($path,$bytes)===strlen($bytes))$upload=new CURLFile($path,'image/jpeg','uniatlas-cover.jpg');
        }elseif(is_string($path)&&is_file($path)&&class_exists('CURLFile')){
            $upload=new CURLFile($path,'image/jpeg','uniatlas-cover.jpg');
        }
        if($upload===null){
            error_log('UniAtlas cover unavailable; text fallback');
            $send('sendMessage',$p);return;
        }
        $media=$p;$media['photo']=$upload;$media['caption']=$media['text'];unset($media['text'],$media['link_preview_options']);
        try{$send('sendPhoto',$media);return;}catch(RuntimeException $e){if($e->getCode()!==400)throw $e;}
        error_log('UniAtlas cover upload rejected; text fallback');
        $send('sendMessage',$p);
    }finally{if(is_string($path)&&is_file($path))@unlink($path);}
}
