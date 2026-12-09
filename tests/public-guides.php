<?php
declare(strict_types=1);
require __DIR__.'/../public/guide-feed.php';
function check($ok,string $name):void{if(!$ok)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
$day='2026-12-06';
foreach(['tr','en','fa','ar','ru'] as $locale){
    $rows=uaPublicGuides($locale,'','','all',$day);
    check(count($rows)===25,'all guides '.$locale);
    foreach($rows as $x){
        check(strlen('pub:g:'.$locale.':'.$x['slug'])<=64,'callback bounds '.$x['slug']);
        check(strlen($x['body'])<3200&&count($x['sources'])>0,'readable body and sources');
        check(count(uaPublicGuides($locale,'',$x['slug'],'all',$day))===1,'individual guide');
    }
}
check(!uaPublicGuides('fa','','','all','2027-01-06'),'expired guidance hidden');
check(count(uaPublicGuides('fa','','','local',$day))<25,'audience filter');
check(!uaPublicGuides('fa','','unknown','all',$day),'invalid audience');

foreach(['tr','en','fa','ar','ru'] as $locale){
    $rows=uaPublicGuides($locale,'','','all','2026-12-10');check(count($rows)===60,'60 launch guides '.$locale);
    foreach($rows as $x){check(strlen('pub:g:'.$locale.':'.$x['slug'])<=64,'launch callback bounds');check(count($x['sources'])>0&&strlen($x['body'])<3200,'launch article complete');}
}

// Alpha.69: explicit work permit requirement in every localized summary.
$permitWords=['tr'=>'çalışma izni','en'=>'work permit','fa'=>'اجازه کار','ar'=>'تصريح عمل','ru'=>'разрешения на работу'];
foreach($permitWords as $locale=>$term){$rows=uaPublicGuides($locale,'','student-work-permit','all','2026-12-07');check(count($rows)===1&&strpos($rows[0]['summary'],$term)!==false,'work permit summary '.$locale);check(in_array('https://mevzuat.adalet.gov.tr/mevzuat/104422',array_column($rows[0]['sources'],'url'),true),'primary legal source '.$locale);}

// Alpha.69 batch 2: changed GSS rule and distinct graduation deadlines.
$gssWords=['tr'=>'her eğitim öğretim yılı','en'=>'each academic year','fa'=>'هر سال تحصیلی','ar'=>'كل عام دراسي','ru'=>'каждого учебного года'];
$gradWords=['tr'=>'10 gün','en'=>'10 days','fa'=>'۱۰ روز','ar'=>'10 أيام','ru'=>'10 дней'];
foreach($gssWords as $locale=>$term){$rows=uaPublicGuides($locale,'','foreign-student-gss','all','2026-12-07');check(count($rows)===1&&strpos($rows[0]['summary'],$term)!==false,'GSS annual window '.$locale);check(in_array('https://www.resmigazete.gov.tr/eskiler/2025/01/20250115-1.htm',array_column($rows[0]['sources'],'url'),true),'GSS enacted source '.$locale);$rows=uaPublicGuides($locale,'','post-graduation-residence','all','2026-12-07');check(count($rows)===1&&strpos($rows[0]['summary'],$gradWords[$locale])!==false,'graduation transition '.$locale);}

// Alpha.69 batch 3: transport exceptions and museum limits remain visible.
foreach(['tr','en','fa','ar','ru'] as $locale){$rows=uaPublicGuides($locale,'','student-istanbulkart-online','all','2026-12-07');check(count($rows)===1&&strpos($rows[0]['body'],$locale==='fa'?'۹۷':'97')!==false,'temporary YOK exception '.$locale);$rows=uaPublicGuides($locale,'','discounted-museum-card-international','all','2026-12-07');$terms=['tr'=>'iki giriş','en'=>'two visits','fa'=>'دو بار','ar'=>'زيارتان','ru'=>'два посещения'];check(count($rows)===1&&strpos($rows[0]['summary'],$terms[$locale])!==false,'museum visit limit '.$locale);}

// Dec 10 official public document service review; do not backdate new revisions.
foreach(['tr','en','fa','ar','ru'] as $l){
    foreach(['student-certificate-edevlet','transcript-edevlet','graduate-certificate-edevlet','verify-barcode-document'] as $id){
        $rows=uaPublicGuides($l,'',$id,'all','2026-12-10');
        check(count($rows)===1&&$rows[0]['verified_at']==='2026-12-10','document review '.$l.' '.$id);
        check(!uaPublicGuides($l,'',$id,'all','2026-12-09'),'no backdated revised document '.$id);
    }
    $rows=uaPublicGuides($l,'','graduate-certificate-edevlet','all','2026-12-10');
    check(in_array('https://www.turkiye.gov.tr/iletisim?hizli=CozumMerkeziV2&nodeId=153',array_column($rows[0]['sources'],'url'),true),'official graduation help '.$l);
}

foreach(['tr','en','fa','ar','ru'] as $l){
 foreach(['github-education-students','jetbrains-education','autodesk-education','microsoft-education-a1'] as $id){
 $rows=uaPublicGuides($l,'',$id,'all','2026-12-10');check(count($rows)===1&&$rows[0]['verified_at']==='2026-12-10'&&strlen($rows[0]['body'])<3200,'education benefit review '.$l.' '.$id);
 check(!uaPublicGuides($l,'',$id,'all','2026-12-09'),'no backdating '.$id);
 }
}
