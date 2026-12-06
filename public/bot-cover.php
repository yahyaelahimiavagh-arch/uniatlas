<?php
declare(strict_types=1);
// Server-side JPEG cards: only repository content, fixed photo hosts, no public rendering endpoint.
// Telegram accepts a multipart upload; no third-party rendering service or paid API.
function uaCoverTitles(array $x,string $locale): string {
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
    $s=(string)($x['title']??$x['translations'][$locale]??'UniAtlas');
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
    $x=$items[0]??[];$id=$x['id']??$x['slug']??'';
    $variant=$type==='notice'&&in_array($x['priority']??'',['urgent','important'],true)?$x['priority']:$type;
    $category=$x['category']??$x['category_id']??($type==='calendar'&&($x['kind']??'')==='event'?'museums':'universities');
    $topic=$topics[$id]??null;
    $title=$locale==='fa'&&$topic?$topic[1]:uaCoverTitles($x,$locale);
    if($id==='mobile-lines'||$id==='mobile-lines-edevlet')$title=['tr'=>'Adınıza kayıtlı hatlar','en'=>'Which SIM cards are in your name?','fa'=>'سیم‌کارت‌های ثبت‌شده به نام شما','ar'=>'ما الشرائح المسجلة باسمك؟'][$locale];
    $source=$x['source']??($x['sources'][0]['name']??'');
    $source=preg_replace('/\s+/u',' ',trim((string)$source))??'';
    if(preg_match('/^.{1,60}/us',$source,$m))$source=$m[0].($m[0]===$source?'':'…');
    return ['title'=>$title,'label'=>($labels[$variant]??$labels['guide'])[$idx],'more'=>'','category'=>$category,'variant'=>$variant,'locale'=>$locale,'motif'=>$topic[0]??'document','source'=>$source,'id'=>$id];
}
function uaCoverPhotoId(string $category): int {
    return ['residence'=>33497885,'career'=>5439152,'transport'=>30765105,'museums'=>13098032,'health'=>5407238,'benefits'=>34804003,'courses'=>8197511,'universities'=>13167195,'rights'=>5668882,'living'=>27505120,'scholarships'=>27638188][$category]??13167195;
}
// Load the deployment-verified, licensed font package without requiring system fonts.
function uaCoverPackFont(): ?string {
    static $attempted=false,$path=null;
    if($attempted)return $path;
    $attempted=true;
    $file=__DIR__.'/assets/cover-packs/runtime-font.json';
    try {
        if(!is_file($file)||filesize($file)>1100000)return null;
        $raw=file_get_contents($file);if(!is_string($raw))return null;
        $data=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(($data['version']??null)!==1||($data['name']??'')!=='DejaVu Sans Bold'||!is_string($data['ttf']??null)||!is_string($data['sha256']??null))return null;
        $bytes=base64_decode($data['ttf'],true);
        if(!is_string($bytes)||strlen($bytes)<100000||strlen($bytes)>800000||substr($bytes,0,4)!=="\x00\x01\x00\x00"||!hash_equals($data['sha256'],hash('sha256',$bytes)))return null;
        $temp=tempnam(sys_get_temp_dir(),'ua-font-');if(!is_string($temp))return null;
        if(file_put_contents($temp,$bytes)!==strlen($bytes)){@unlink($temp);return null;}
        if(function_exists('imagettfbbox')&&@imagettfbbox(16,0,$temp,'UniAtlas')===false){@unlink($temp);return null;}
        $path=$temp;register_shutdown_function(static function()use($temp){@unlink($temp);});
        return $path;
    }catch(Throwable $e){if(isset($temp)&&is_string($temp))@unlink($temp);return null;}
}
function uaCoverFont(bool $rtl): ?string {
    if(($bundled=uaCoverPackFont())!==null)return $bundled;
    $candidates=$rtl?[
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/dejavu-sans-fonts/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf'
    ]:[
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/dejavu-sans-fonts/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf'
    ];
    foreach($candidates as $f)if(is_readable($f))return $f;
    return null;
}
// GD/FreeType does not perform Arabic joining. Join contextual presentation forms and
// reverse the directional runs, preserving Latin words and numbers. Used only for
// short titles; the caption always retains the unmodified Unicode source.
function uaCoverVisual(string $s,bool $rtl): string {
    if(!$rtl)return $s;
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
function uaCoverRender(array $meta,?callable $fetch=null): ?string {
    if(!function_exists('imagecreatetruecolor')||!function_exists('imagettftext')||!function_exists('imagettfbbox')||!class_exists('CURLFile'))return null;
    $rtl=in_array($meta['locale'],['fa','ar'],true);$font=uaCoverFont($rtl);if($font===null)return null;
    $w=1200;$h=675;$im=imagecreatetruecolor($w,$h);if(!$im)return null;$temp=null;
    try{
        $navy=imagecolorallocate($im,9,20,45);imagefill($im,0,0,$navy);
        $photo=($fetch??'uaCoverFetch')(uaCoverPhotoId($meta['category']));
        $bg=is_string($photo)?@imagecreatefromstring($photo):false;
        if($bg){
            $sw=imagesx($bg);$sh=imagesy($bg);$ratio=max($w/$sw,$h/$sh);$cw=(int)round($w/$ratio);$ch=(int)round($h/$ratio);
            imagecopyresampled($im,$bg,0,0,(int)(($sw-$cw)/2),(int)(($sh-$ch)/2),$w,$h,$cw,$ch);imagedestroy($bg);
        }else{
            for($x=0;$x<$w;$x+=8){$t=$x/$w;$col=imagecolorallocate($im,(int)(14+22*$t),(int)(28+44*$t),(int)(61+62*$t));imagefilledrectangle($im,$x,0,$x+7,$h,$col);}
            for($i=0;$i<6;$i++)imageellipse($im,$rtl?265:935,335,340+$i*52,340+$i*52,imagecolorallocatealpha($im,121,193,255,101));
            uaCoverMotif($im,$meta['category'],$rtl?265:935,335,imagecolorallocatealpha($im,204,232,255,25));
        }
        imagealphablending($im,true);
        for($x=0;$x<$w;$x+=6){$t=($rtl?$x:($w-$x))/$w;$alpha=(int)(100-93*min(1,$t*1.4));$c=imagecolorallocatealpha($im,8,18,39,$alpha);imagefilledrectangle($im,$x,0,$x+5,$h,$c);}
        $white=imagecolorallocate($im,255,255,255);$soft=imagecolorallocate($im,211,227,248);
        $rgb=['fact'=>[80,220,235],'opportunity'=>[106,235,162],'notice'=>[255,210,100],'urgent'=>[255,120,120],'important'=>[255,210,100],'calendar'=>[178,174,255],'guide'=>[80,220,235]][$meta['variant']]??[80,220,235];
        $accent=imagecolorallocate($im,...$rgb);
        $anchor=$rtl?1128:72;$textWidth=730;
        // Brand remains LTR in every locale.
        imagettftext($im,22,0,72,62,$white,$font,'UNIATLAS');
        imagefilledrectangle($im,72,76,124,81,$accent);
        uaCoverText($im,$meta['label'],24,$anchor,148,$accent,$font,$rtl);
        $size=56;$lines=[];
        for(;$size>=28;$size-=3){$lines=uaCoverLines($meta['title'],$size,$font,$rtl,$textWidth);if(count($lines)<=4&&count($lines)*(int)round($size*1.8)<=330&&max(array_map(fn($l)=>uaCoverMeasure($l,$size,$font,$rtl),$lines)?:[0])<=$textWidth)break;}
        if(count($lines)>4){$lines=array_slice($lines,0,4);$lines[3].='…';}
        $size=max(28,$size);$lineHeight=(int)round($size*1.8);$y=235;
        foreach($lines as $line){uaCoverText($im,$line,$size,$anchor,$y,$white,$font,$rtl);$y+=$lineHeight;}
        if($meta['more']!=='')uaCoverText($im,$meta['more'],20,$anchor,min(550,$y+15),$soft,$font,$rtl);
        imagefilledrectangle($im,72,598,1128,601,$accent);
        imagettftext($im,16,0,72,638,$soft,$font,'ISTANBUL  /  STUDENT GUIDE');
        $temp=tempnam(sys_get_temp_dir(),'ua-cover-');if($temp===false)return null;
        if(!imagejpeg($im,$temp,88)||filesize($temp)>5000000){@unlink($temp);return null;}
        return $temp;
    }catch(Throwable $e){if(is_string($temp))@unlink($temp);return null;}finally{imagedestroy($im);}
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
function uaCoverSend(array $p,array $items,string $locale,string $type,callable $send,?callable $render=null): void {
    if(!$items||!uaCoverCaptionFits($p['text'])){$send('sendMessage',$p);return;}
    $meta=uaCoverMeta($items,$locale,$type);
    $bytes=$render===null?uaCoverBundled($meta):null;$path=null;$upload=null;
    try{
        if($bytes!==null&&class_exists('CURLStringFile')){
            $upload=new CURLStringFile($bytes,'uniatlas-cover.jpg','image/jpeg');
        }elseif($bytes!==null&&class_exists('CURLFile')){
            $path=tempnam(sys_get_temp_dir(),'ua-cover-');
            if(is_string($path)&&file_put_contents($path,$bytes)===strlen($bytes))$upload=new CURLFile($path,'image/jpeg','uniatlas-cover.jpg');
        }elseif($bytes===null){
            $path=($render??'uaCoverRender')($meta);
            if(is_string($path)&&is_file($path)&&class_exists('CURLFile'))$upload=new CURLFile($path,'image/jpeg','uniatlas-cover.jpg');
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
