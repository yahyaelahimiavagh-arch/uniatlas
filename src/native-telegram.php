<?php
declare(strict_types=1);
// Public, reviewed guide retrieval only. Never record query text or personal widget values.
function uaNativeLocale(mixed $l): string {
    $l=is_string($l)?strtolower(explode('-',$l)[0]):'';
    return in_array($l,['fa','tr','en','ar'],true)?$l:'en';
}
function uaNativeWords(string $l): array {
    return [
        'fa'=>['جستجوی راهنماهای UniAtlas','راهنمای مرتبط و معتبر پیدا نشد.','مشاهده راهنما','منبع رسمی','آخرین بررسی','بودجه ماهانه (لیر)','اجاره','خوراک','حمل‌ونقل','سایر','مجموع','کدام موضوع برای شما مهم‌تر است؟','اقامت و مدارک','دانشگاه','کار و کارآموزی','زندگی و مسکن','برای بررسی معتبر بودن یک اطلاعیه، کدام مسیر بهتر است؟','منبع رسمی منتشرکننده','پیام بدون منبع','شایعه گروه','تبلیغ ناشناس','منبع رسمی و تاریخ اطلاعیه را بررسی کنید.','ابزار در این نسخه تلگرام در دسترس نیست.'],
        'tr'=>['UniAtlas rehber araması','Güncel, ilgili rehber bulunamadı.','Rehberi aç','Resmî kaynak','Son kontrol','Aylık bütçe (TL)','Kira','Yemek','Ulaşım','Diğer','Toplam','Sizin için en önemli konu hangisi?','İkamet ve belgeler','Üniversite','İş ve staj','Yaşam ve konut','Bir duyuruyu doğrulamak için hangisi daha güvenilir?','Yayımlayan resmî kurum','Kaynaksız mesaj','Grup söylentisi','Anonim reklam','Resmî kaynağı ve duyuru tarihini kontrol edin.','Araç bu Telegram sürümünde kullanılamıyor.'],
        'en'=>['Search UniAtlas guides','No current matching guide found.','Open guide','Official source','Last checked','Monthly budget (TRY)','Rent','Food','Transport','Other','Total','Which topic matters most to you?','Residence and documents','University','Jobs and internships','Living and housing','What is the best way to verify a notice?','Publishing official institution','Unsourced message','Group rumor','Anonymous advertisement','Check the official source and publication date.','This tool is unavailable in your Telegram version.'],
        'ar'=>['البحث في أدلة UniAtlas','لم نجد دليلاً حديثاً مطابقاً.','افتح الدليل','المصدر الرسمي','آخر مراجعة','الميزانية الشهرية (ليرة)','الإيجار','الطعام','النقل','أخرى','المجموع','ما الموضوع الأكثر أهمية لك؟','الإقامة والوثائق','الجامعة','العمل والتدريب','المعيشة والسكن','ما أفضل طريقة للتحقق من إعلان؟','الجهة الرسمية الناشرة','رسالة بلا مصدر','إشاعة في مجموعة','إعلان مجهول','تحقق من المصدر الرسمي وتاريخ النشر.','الأداة غير متاحة في إصدار تيليغرام لديك.']
    ][uaNativeLocale($l)];
}
function uaNativeEscape(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function uaNativeNormalize(string $s): string {
    $s=strtr($s,['ي'=>'ی','ى'=>'ی','ك'=>'ک','‌'=>' ','İ'=>'i','I'=>'i']);
    $s=function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower($s);
    return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',$s)??'');
}
function uaNativeSearch(string $query,string $locale,?string $day=null,bool $empty=true): array {
    if(strlen($query)>512)return [];
    $query=uaNativeNormalize($query);
    $words=array_values(array_filter(explode(' ',$query),static fn($s)=>strlen($s)>1));
    if(!$words&&!$empty)return [];
    $score=[];
    foreach(uaPublicGuides($locale,'','','all',$day) as $g){
        $title=uaNativeNormalize($g['title']);$hay=uaNativeNormalize($g['title'].' '.$g['summary'].' '.$g['slug'].' '.$g['category_id']);
        $n=0;foreach($words as $word){if(str_contains($title,$word))$n+=3;elseif(str_contains($hay,$word))$n++;}
        if($words&&$n===0)continue;
        $score[]=['rank'=>$n,'guide'=>$g];
    }
    usort($score,static fn($a,$b)=>($b['rank']<=>$a['rank'])?:strcmp($b['guide']['verified_at'],$a['guide']['verified_at'])?:strcmp($a['guide']['slug'],$b['guide']['slug']));
    return array_column(array_slice($score,0,8),'guide');
}
function uaNativeGuideText(array $g,string $locale): string {
    $w=uaNativeWords($locale);$h='uaNativeEscape';
    return '<b>'.$h($g['title'])."</b>\n\n".$h($g['body'])."\n\n".$h($w[4]).': '.$h($g['verified_at'])."\n".$h($w[3]).': '.$h($g['sources'][0]['url']);
}
function uaNativeGuideResult(array $g,string $locale,?string $url): array {
    $w=uaNativeWords($locale);
    $r=['type'=>'article','id'=>$g['slug'],'title'=>$g['title'],'description'=>$g['summary'],'input_message_content'=>['message_text'=>uaNativeGuideText($g,$locale),'parse_mode'=>'HTML','link_preview_options'=>['is_disabled'=>true]]];
    if($url!==null)$r['reply_markup']=['inline_keyboard'=>[[['text'=>$w[2],'url'=>$url]]]];
    return $r;
}
function uaNativeRich(array $g,string $locale): array {
    $w=uaNativeWords($locale);$h='uaNativeEscape';
    $html='<h2>'.$h($g['title']).'</h2><p>'.$h($g['summary']).'</p><p>'.$h($g['body']).'</p><hr><p>'.$h($w[4]).': '.$h($g['verified_at']).'</p>';
    foreach($g['sources'] as $s)$html.='<p><a href="'.$h($s['url']).'">'.$h($s['name']).'</a></p>';
    return ['html'=>$html,'is_rtl'=>in_array($locale,['fa','ar'],true)];
}
function uaNativeBudget(string $locale): string {
    $w=uaNativeWords($locale);$h='uaNativeEscape';
    $dir=in_array($locale,['fa','ar'],true)?'rtl':'ltr';
    $html='<html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{font:16px system-ui,sans-serif;padding:12px;margin:0;color:var(--tg-theme-text-color,#26364b);background:var(--tg-theme-bg-color,#fff)}h3{margin:0 0 12px} .r{display:flex;align-items:center;justify-content:space-between;margin:8px 0;gap:8px}.c{display:flex;align-items:center;gap:8px}button{font-size:20px;min-width:42px;height:38px;border:1px solid #8fa9c7;border-radius:10px;background:transparent;color:inherit}b{min-width:55px;text-align:center}footer{margin-top:14px;font-size:22px}</style></head><body dir="'.$dir.'"><h3>'.$h($w[5]).'</h3>';
    foreach(range(0,3) as $i)$html.='<div class="r"><span>'.$h($w[6+$i]).'</span><div class="c"><button type="button" data-i="'.$i.'" data-d="-500">−</button><b id="v'.$i.'">0</b><button type="button" data-i="'.$i.'" data-d="500">+</button></div></div>';
    return $html.'<footer>'.$h($w[10]).': <strong id="sum">0</strong> ₺</footer><script>const v=[0,0,0,0];document.querySelectorAll("button").forEach(b=>b.addEventListener("click",()=>{const i=Number(b.dataset.i);v[i]=Math.max(0,Math.min(100000,v[i]+Number(b.dataset.d)));document.getElementById("v"+i).textContent=String(v[i]);document.getElementById("sum").textContent=String(v.reduce((a,b)=>a+b,0));}));</script></body></html>';
}
function uaNativePoll(string $locale,bool $quiz): array {
    $w=uaNativeWords($locale);
    $p=['question'=>$w[$quiz?16:11],'options'=>array_map(static fn($s)=>['text'=>$s],array_slice($w,$quiz?17:12,4)),'is_anonymous'=>true,'type'=>$quiz?'quiz':'regular','open_period'=>86400,'shuffle_options'=>true];
    if($quiz){$p['correct_option_ids']=[0];$p['explanation']=$w[21];}else{$p['allows_multiple_answers']=true;}
    return $p;
}
// Explicit group admin invocation only. A durable reservation prevents duplicate updates.
function uaNativePollReserve(string $root,int $chat,string $day): bool {
    if(!preg_match('/^-100[0-9]{6,12}$/D',(string)$chat)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))throw new InvalidArgumentException('Invalid poll destination');
    $path=$root.'/telegram-native-polls.json';$lock=fopen($root.'/telegram-native-polls.lock','c+');if(!$lock)throw new RuntimeException('Poll lock unavailable');
    try{
        if(!flock($lock,LOCK_EX))throw new RuntimeException('Poll lock failed');
        $d=[];
        if(is_file($path)){$raw=file_get_contents($path,false,null,0,16385);if(!is_string($raw)||strlen($raw)>16384)throw new RuntimeException('Poll state invalid');$d=json_decode($raw,true,8,JSON_THROW_ON_ERROR);if(!is_array($d))throw new RuntimeException('Poll state invalid');}
        foreach($d as $id=>$date)if(!preg_match('/^-100[0-9]{6,12}$/D',(string)$id)||!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date))throw new RuntimeException('Poll state invalid');
        if(($d[$chat]??'')>=$day)return false;
        $d[$chat]=$day;$tmp=tempnam($root,'.ua-poll-');if($tmp===false)throw new RuntimeException('Poll state unavailable');
        try{$body=json_encode($d,JSON_THROW_ON_ERROR);if(!chmod($tmp,0600)||file_put_contents($tmp,$body,LOCK_EX)!==strlen($body)||!rename($tmp,$path))throw new RuntimeException('Poll state unavailable');}finally{if(is_file($tmp))@unlink($tmp);}
        return true;
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
