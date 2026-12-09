<?php
declare(strict_types=1);
require_once __DIR__.'/ai-connect.php';
require_once __DIR__.'/feedback-plus.php';
// Public, reviewed guide retrieval only. Never record query text or personal widget values.
function uaNativeLocale(mixed $l): string {
    $l=is_string($l)?strtolower(explode('-',$l)[0]):'';
    return in_array($l,['fa','tr','en','ar','ru'],true)?$l:'en';
}
function uaNativeWords(string $l): array {
    return [
        'fa'=>['جستجوی راهنماهای UniAtlas','راهنمای مرتبط و معتبر پیدا نشد.','مشاهده راهنما','منبع رسمی','آخرین بررسی','بودجه ماهانه (لیر)','اجاره','خوراک','حمل‌ونقل','سایر','مجموع','کدام موضوع برای شما مهم‌تر است؟','اقامت و مدارک','دانشگاه','کار و کارآموزی','زندگی و مسکن','برای بررسی معتبر بودن یک اطلاعیه، کدام مسیر بهتر است؟','منبع رسمی منتشرکننده','پیام بدون منبع','شایعه گروه','تبلیغ ناشناس','منبع رسمی و تاریخ اطلاعیه را بررسی کنید.','ابزار در این نسخه تلگرام در دسترس نیست.'],
        'tr'=>['UniAtlas rehber araması','Güncel, ilgili rehber bulunamadı.','Rehberi aç','Resmî kaynak','Son kontrol','Aylık bütçe (TL)','Kira','Yemek','Ulaşım','Diğer','Toplam','Sizin için en önemli konu hangisi?','İkamet ve belgeler','Üniversite','İş ve staj','Yaşam ve konut','Bir duyuruyu doğrulamak için hangisi daha güvenilir?','Yayımlayan resmî kurum','Kaynaksız mesaj','Grup söylentisi','Anonim reklam','Resmî kaynağı ve duyuru tarihini kontrol edin.','Araç bu Telegram sürümünde kullanılamıyor.'],
        'ru'=>['Поиск руководств UniAtlas','Актуальных подходящих руководств не найдено.','Открыть руководство','Официальный источник','Последняя проверка','Ежемесячный бюджет (TRY)','Аренда','Питание','Транспорт','Прочее','Итого','Какая тема для вас важнее всего?','ВНЖ и документы','Университет','Работа и стажировки','Жизнь и жильё','Как лучше проверить объявление?','Официальное учреждение, опубликовавшее объявление','Сообщение без источника','Слухи в группе','Анонимная реклама','Проверьте официальный источник и дату публикации.','Этот инструмент недоступен в вашей версии Telegram.'],
        'en'=>['Search UniAtlas guides','No current matching guide found.','Open guide','Official source','Last checked','Monthly budget (TRY)','Rent','Food','Transport','Other','Total','Which topic matters most to you?','Residence and documents','University','Jobs and internships','Living and housing','What is the best way to verify a notice?','Publishing official institution','Unsourced message','Group rumor','Anonymous advertisement','Check the official source and publication date.','This tool is unavailable in your Telegram version.'],
        'ar'=>['البحث في أدلة UniAtlas','لم نجد دليلاً حديثاً مطابقاً.','افتح الدليل','المصدر الرسمي','آخر مراجعة','الميزانية الشهرية (ليرة)','الإيجار','الطعام','النقل','أخرى','المجموع','ما الموضوع الأكثر أهمية لك؟','الإقامة والوثائق','الجامعة','العمل والتدريب','المعيشة والسكن','ما أفضل طريقة للتحقق من إعلان؟','الجهة الرسمية الناشرة','رسالة بلا مصدر','إشاعة في مجموعة','إعلان مجهول','تحقق من المصدر الرسمي وتاريخ النشر.','الأداة غير متاحة في إصدار تيليغرام لديك.']
    ][uaNativeLocale($l)];
}
function uaNativeEscape(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function uaNativeNormalize(string $s): string {
    $s=strtr($s,['ي'=>'ی','ى'=>'ی','ك'=>'ک','‌'=>' ','İ'=>'i','I'=>'i']);
    $s=function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower(strtr($s, array_combine(preg_split('//u','АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ',-1,PREG_SPLIT_NO_EMPTY),preg_split('//u','абвгдеёжзийклмнопрстуфхцчшщъыьэюя',-1,PREG_SPLIT_NO_EMPTY))));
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
    $rows=$url!==null?[[['text'=>$w[2],'url'=>$url]]]:[];
    uaAiAppend($rows,$locale,$g['title'],$g['sources'][0]['url']??'',$g['verified_at']??'',$g['slug']);
    uaFbPlusArticleRow($rows,$locale,$g['slug']);
    if($rows)$r['reply_markup']=['inline_keyboard'=>$rows];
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

/** Only a bounded classification is exposed; never include raw API replies, tokens or request data. */
final class UaNativeApiError extends RuntimeException {
    public string $reason;
    public function __construct(int $code,string $reason){parent::__construct('Telegram request failed',$code);$this->reason=$reason;}
}
function uaNativeApiReason(mixed $description): string {
    if(!is_string($description))return 'NO_API_DESCRIPTION';
    $d=strtoupper(substr($description,0,1024));
    foreach(['INPUT_MEDIA_WIDGET_HTML_INVALID','INPUT_MEDIA_WIDGET_TOO_LARGE','WIDGET_NOT_ALLOWED','WIDGETS_NOT_AVAILABLE','BOT_METHOD_INVALID','METHOD_NOT_FOUND','MESSAGE_NOT_MODIFIED','CHAT_NOT_FOUND','BOT_BLOCKED','PEER_ID_INVALID'] as $key)if(str_contains($d,$key))return $key;
    if(str_contains($d,'MESSAGE IS NOT MODIFIED'))return 'MESSAGE_NOT_MODIFIED';
    if(str_contains($d,'METHOD NOT FOUND')||str_contains($d,'UNKNOWN METHOD'))return 'METHOD_NOT_FOUND';
    if(str_contains($d,'WIDGET')&&(str_contains($d,'NOT ALLOWED')||str_contains($d,'NOT SUPPORTED')||str_contains($d,'UNAVAILABLE')||str_contains($d,'DISABLED')))return 'WIDGET_RESTRICTED';
    if(str_contains($d,'WIDGET')&&str_contains($d,'INVALID'))return 'WIDGET_INVALID';
    if(str_contains($d,'WIDGET')&&str_contains($d,'TOO LARGE'))return 'WIDGET_TOO_LARGE';
    return 'OTHER_API_ERROR';
}
/** State is carried in the bot's private chat message buttons, not a server-side file. */
function uaNativeBudgetKeyboard(string $locale,array $values,?string $url=null): array {
    $locale=uaNativeLocale($locale);$w=uaNativeWords($locale);
    if(count($values)!==4)throw new InvalidArgumentException('Invalid budget');
    foreach($values as $v)if(!is_int($v)||$v<0||$v>200)throw new InvalidArgumentException('Invalid budget value');
    $state=implode(':',$values);$rows=[];$lines=['<b>'.uaNativeEscape($w[5]).'</b>'];
    foreach($values as $i=>$v){
        $lines[]=uaNativeEscape($w[6+$i]).': '.number_format($v*500,0,'.',',').' ₺';
        $rows[]=[['text'=>'−500','callback_data'=>"uab:$locale:$state:$i:m"],['text'=>$w[6+$i].' · '.number_format($v*500),'callback_data'=>"uab:$locale:$state:$i:n"],['text'=>'+500','callback_data'=>"uab:$locale:$state:$i:p"]];
    }
    $lines[]="\n<b>".uaNativeEscape($w[10]).': '.number_format(array_sum($values)*500,0,'.',',').' ₺</b>';
    $notes=['fa'=>'ماشین‌حساب دکمه‌ای؛ ارقام در همین پیام خصوصی تلگرام قرار دارند، نه دیتابیس UniAtlas.','tr'=>'Düğmeli hesaplayıcı; tutarlar UniAtlas veritabanında değil, bu özel Telegram mesajındadır.','en'=>'Button calculator; amounts are in this private Telegram message, not the UniAtlas database.','ru'=>'Калькулятор с кнопками; суммы находятся в этом личном сообщении Telegram, а не в базе данных UniAtlas.','ar'=>'حاسبة بالأزرار؛ المبالغ في رسالة تيليغرام الخاصة هذه وليست في قاعدة بيانات UniAtlas.'];
    $lines[]="\n".uaNativeEscape($notes[$locale]);
    $rows[]=[['text'=>['fa'=>'شروع دوباره','tr'=>'Sıfırla','en'=>'Reset','ru'=>'Сбросить','ar'=>'إعادة ضبط'][$locale],'callback_data'=>"uab:$locale:$state:0:r"]];
    if($url!==null)$rows[]=[['text'=>'UniAtlas ↗','web_app'=>['url'=>$url]]];
    return ['text'=>implode("\n",$lines),'parse_mode'=>'HTML','reply_markup'=>['inline_keyboard'=>$rows]];
}
function uaNativeBudgetCallback(string $data): ?array {
    if(!preg_match('/^uab:(fa|tr|en|ar|ru):([0-9]{1,3}):([0-9]{1,3}):([0-9]{1,3}):([0-9]{1,3}):([0-3]):([mpnr])$/D',$data,$m))return null;
    $v=array_map('intval',array_slice($m,2,4));foreach($v as $x)if($x>200)return null;
    $i=(int)$m[6];$op=$m[7];if($op==='r')$v=[0,0,0,0];elseif($op!=='n')$v[$i]=max(0,min(200,$v[$i]+($op==='p'?1:-1)));
    return [$m[1],$v];
}
