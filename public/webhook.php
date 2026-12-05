<?php
declare(strict_types=1);
ini_set('display_errors','0');
if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { http_response_code(405); exit; }
$privateRoot=dirname(__DIR__,2).'/uniatlas_private';
if (!is_dir($privateRoot)) $privateRoot=dirname(__DIR__);
$token=getenv('TELEGRAM_BOT_TOKEN')?:'';
$secret=getenv('TELEGRAM_WEBHOOK_SECRET')?:'';
$miniAppUrl=getenv('MINI_APP_URL')?:'';
try {
    if (is_readable($privateRoot.'/telegram-config.php')) {
        $cfg=require $privateRoot.'/telegram-config.php';
        if (!is_array($cfg)) throw new RuntimeException('Invalid config');
        $token=(string)($cfg['token']??'');
        $miniAppUrl=(string)($cfg['mini_app_url']??'');
        $secret=is_readable($privateRoot.'/telegram-webhook-secret.txt') ? trim((string)file_get_contents($privateRoot.'/telegram-webhook-secret.txt')) : '';
    }
} catch (Throwable $e) { http_response_code(503); exit; }
if ($secret==='' || $token==='' || !hash_equals($secret,$_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']??'')) { http_response_code(403); exit; }
require $privateRoot.'/src/catalog.php';
$raw=file_get_contents('php://input',false,null,0,1048576);
$update=json_decode($raw,true);
if(!is_array($update)){http_response_code(400);exit;}
function telegram(string $method,array $payload): void {
    global $token;
    $c=curl_init('https://api.telegram.org/bot'.$token.'/'.$method);
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE),CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8]);
    $result=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    if($result===false || $code!==200 || !(json_decode($result,true)['ok']??false)) throw new RuntimeException('Telegram request failed');
}
function menuLabels(string $locale): array {
    $ids=['benefits','residence','transport','health','universities','museums','events','courses','career','rights','living','community','scholarships','language','help','web'];
    $labels=[
        'tr'=>['🎁 Öğrenci fırsatları','🪪 İkamet ve adres','🚇 Ulaşım','🛡️ Sağlık ve sigorta','🎓 Üniversiteler','🏛️ İstanbul keşfi','📅 Etkinlikler','📚 Ücretsiz kurslar','💼 Kariyer ve staj','⚖️ Öğrenci hakları','🏠 Yaşam ve belgeler','🤝 Topluluk','🏅 Burs ve yurt','🌐 Dil','❓ Yardım','🌐 UniAtlas uygulaması'],
        'en'=>['🎁 Student benefits','🪪 Residence & address','🚇 Transport','🛡️ Health & insurance','🎓 Universities','🏛️ Explore Istanbul','📅 Events','📚 Free courses','💼 Jobs & internships','⚖️ Student rights','🏠 Costs & documents','🤝 Community','🏅 Scholarships & housing','🌐 Language','❓ Help','🌐 Open UniAtlas app'],
        'fa'=>['🎁 فرصت‌های دانشجویی','🪪 اقامت و آدرس','🚇 حمل‌ونقل','🛡️ سلامت و بیمه','🎓 دانشگاه‌ها','🏛️ استانبول‌گردی','📅 رویدادها','📚 کلاس‌های رایگان','💼 کار و کارآموزی','⚖️ حقوق دانشجو','🏠 هزینه‌ها و فرم‌ها','🤝 جامعه دانشجویی','🏅 بورسیه و خوابگاه','🌐 زبان','❓ راهنما','🌐 ورود به اپلیکیشن UniAtlas'],
        'ar'=>['🎁 مزايا الطلاب','🪪 الإقامة والعنوان','🚇 المواصلات','🛡️ الصحة والتأمين','🎓 الجامعات','🏛️ اكتشف إسطنبول','📅 الفعاليات','📚 دورات مجانية','💼 العمل والتدريب','⚖️ حقوق الطلاب','🏠 المعيشة والوثائق','🤝 المجتمع','🏅 المنح والسكن','🌐 اللغة','❓ مساعدة','🌐 افتح تطبيق UniAtlas'],
    ];
    return array_combine($ids,$labels[lang($locale)]);
}
function menuRoute(string $text,string $preferred): ?array {
    foreach(array_unique(array_merge([lang($preferred)],LANGUAGES)) as $locale){
        $id=array_search($text,menuLabels($locale),true);
        if($id!==false)return [$locale,$id];
    }
    return null;
}
function sendMenu(int $chat,string $locale,bool $private): void {
    global $miniAppUrl;
    $labels=menuLabels($locale);
    $welcome=['tr'=>'UniAtlas — Bir konu seçin.','en'=>'UniAtlas — Choose a topic.','fa'=>'به UniAtlas خوش آمدید! موضوعی انتخاب کنید.','ar'=>'مرحباً بك في UniAtlas — اختر موضوعًا.'];
    if(!$private){
        $rows=[];foreach(array_chunk(catalog($locale),2) as $chunk){$rows[]=array_map(fn($i)=>['text'=>$labels[$i['id']]??$i['title'],'callback_data'=>'topic:'.$locale.':'.$i['id']],$chunk);}
        $rows[]=[['text'=>$labels['language'],'callback_data'=>'languages']];
        telegram('sendMessage',['chat_id'=>$chat,'text'=>$welcome[$locale],'reply_markup'=>['inline_keyboard'=>$rows]]);return;
    }
    $rows=[[['text'=>$labels['benefits'],'style'=>'success']]];
    foreach(array_chunk(['residence','transport','health','universities','museums','events','courses','career','rights','living','community','scholarships','language','help'],2) as $pair){$rows[]=array_map(fn($id)=>['text'=>$labels[$id]],$pair);}
    if(filter_var($miniAppUrl,FILTER_VALIDATE_URL)&&str_starts_with($miniAppUrl,'https://'))$rows[]=[['text'=>$labels['web'],'style'=>'primary','web_app'=>['url'=>$miniAppUrl]]];
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$welcome[$locale],'reply_markup'=>['keyboard'=>$rows,'resize_keyboard'=>true,'is_persistent'=>false,'one_time_keyboard'=>false]]);
}
function sendLanguages(int $chat): void {
    telegram('sendMessage',['chat_id'=>$chat,'text'=>'Dil / Language / زبان / اللغة','reply_markup'=>['inline_keyboard'=>[[['text'=>'Türkçe','callback_data'=>'lang:tr'],['text'=>'English','callback_data'=>'lang:en']],[['text'=>'فارسی','callback_data'=>'lang:fa'],['text'=>'العربية','callback_data'=>'lang:ar']]]]]);
}
function sendTopic(int $chat,string $locale,string $id): void {
    $notes=['tr'=>'Kaynaklar henüz doğrulanmadı.','en'=>'Source links are not yet verified.','fa'=>'به‌روز بودن منابع هنوز تأیید نشده است.','ar'=>'لم يتم التحقق من المصادر بعد.'];
    foreach(catalog($locale) as $item){if($item['id']!==$id)continue;
        $rows=[];foreach($item['sources'] as $s)$rows[]=[['text'=>$s['name'],'url'=>$s['url']]];
        $rows[]=[['text'=>['tr'=>'↩ Menü','en'=>'↩ Menu','fa'=>'↩ منوی اصلی','ar'=>'↩ القائمة'][$locale],'callback_data'=>'lang:'.$locale]];
        telegram('sendMessage',['chat_id'=>$chat,'text'=>$item['icon'].' '.$item['title']."\n\n".$notes[$locale],'reply_markup'=>['inline_keyboard'=>$rows]]);return;
    }
}
try{
    if(isset($update['message'])){
        $m=$update['message'];$text=$m['text']??'';
        if(!is_string($text)||!isset($m['chat']['id']))exit;
        $private=($m['chat']['type']??'')==='private';$chat=(int)$m['chat']['id'];
        $preferred=lang(explode('-',$m['from']['language_code']??'tr')[0]);
        if(preg_match('/^\/(start|menu)(?:@\w+)?(?:\s|$)/',$text)){sendMenu($chat,$preferred,$private);exit;}
        if(!$private)exit;
        $route=menuRoute($text,$preferred);if($route===null)exit;
        [$locale,$id]=$route;
        if($id==='language'){sendLanguages($chat);}
        elseif($id==='help'){
            $help=['tr'=>'Bir konu seçerek kaynaklara ulaşın. Dil düğmesiyle dili değiştirin. /start ana menüyü açar.','en'=>'Choose a topic for source links. Use Language to switch languages. /start opens the main menu.','fa'=>'برای دیدن منابع، یک موضوع را انتخاب کنید. با دکمه زبان، زبان را تغییر دهید. دستور /start منوی اصلی را باز می‌کند.','ar'=>'اختر موضوعًا لعرض المصادر. استخدم زر اللغة لتغييرها. /start يفتح القائمة الرئيسية.'];
            telegram('sendMessage',['chat_id'=>$chat,'text'=>$help[$locale]]);
        }elseif($id==='web'){sendMenu($chat,$locale,true);}
        else sendTopic($chat,$locale,$id);
    }elseif(isset($update['callback_query'])){
        $c=$update['callback_query'];$d=$c['data']??'';$chat=$c['message']['chat']??null;
        if(!is_array($chat)||!is_string($d)||!isset($c['id'],$chat['id']))exit;
        telegram('answerCallbackQuery',['callback_query_id'=>$c['id']]);
        $id=(int)$chat['id'];$private=($chat['type']??'')==='private';
        if($d==='languages')sendLanguages($id);
        elseif(preg_match('/^lang:(tr|en|fa|ar)$/',$d,$match))sendMenu($id,$match[1],$private);
        elseif(preg_match('/^topic:(tr|en|fa|ar):([a-z]+)$/',$d,$match))sendTopic($id,$match[1],$match[2]);
    }
}catch(Throwable $e){error_log('UniAtlas Telegram delivery failed');http_response_code(502);}
