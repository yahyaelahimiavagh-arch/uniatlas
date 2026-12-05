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
function sendMenu(int $chat,string $locale,bool $private): void {
    $rows=[]; foreach(array_chunk(catalog($locale),2) as $chunk){$rows[]=array_map(fn($i)=>['text'=>$i['icon'].' '.$i['title'],'callback_data'=>'topic:'.$locale.':'.$i['id']],$chunk);}
    $rows[]=[['text'=>'🌐 Türkçe / English / فارسی / العربية','callback_data'=>'languages']];
    global $miniAppUrl;
    $url=$miniAppUrl;
    if($private && filter_var($url,FILTER_VALIDATE_URL) && str_starts_with($url,'https://'))$rows[]=[['text'=>'🌐 UniAtlas Web','web_app'=>['url'=>$url]]];
    $welcome=['tr'=>'UniAtlas — Bir konu seçin.','en'=>'UniAtlas — Choose a topic.','fa'=>'UniAtlas — موضوعی انتخاب کنید.','ar'=>'UniAtlas — اختر موضوعًا.'];
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$welcome[$locale],'reply_markup'=>['inline_keyboard'=>$rows]]);
}
try{
    if(isset($update['message'])){
        $m=$update['message'];$text=$m['text']??'';
        if(!is_string($text)||!preg_match('/^\/(start|menu)(?:@\w+)?(?:\s|$)/',$text))exit;
        $private=($m['chat']['type']??'')==='private';
        // Do not respond to ordinary messages or collect group history.
        sendMenu((int)$m['chat']['id'],lang(explode('-',$m['from']['language_code']??'tr')[0]),$private);
    }elseif(isset($update['callback_query'])){
        $c=$update['callback_query'];$d=$c['data']??'';$chat=$c['message']['chat']??null;
        if(!is_array($chat)||!is_string($d))exit;
        telegram('answerCallbackQuery',['callback_query_id'=>$c['id']]);
        $id=(int)$chat['id'];$private=($chat['type']??'')==='private';
        if($d==='languages'){
            telegram('sendMessage',['chat_id'=>$id,'text'=>'Language / Dil / زبان / اللغة','reply_markup'=>['inline_keyboard'=>[[['text'=>'Türkçe','callback_data'=>'lang:tr'],['text'=>'English','callback_data'=>'lang:en']],[['text'=>'فارسی','callback_data'=>'lang:fa'],['text'=>'العربية','callback_data'=>'lang:ar']]]]]);
        }elseif(preg_match('/^lang:(tr|en|fa|ar)$/',$d,$match))sendMenu($id,$match[1],$private);
        elseif(preg_match('/^topic:(tr|en|fa|ar):([a-z]+)$/',$d,$match)){
            $notes=['tr'=>'Kaynaklar henüz doğrulanmadı.','en'=>'Source links are not yet verified.','fa'=>'به‌روز بودن منابع هنوز تأیید نشده است.','ar'=>'لم يتم التحقق من المصادر بعد.'];
            foreach(catalog($match[1]) as $item){if($item['id']!==$match[2])continue;
                $rows=[];foreach($item['sources'] as $s)$rows[]=[['text'=>$s['name'],'url'=>$s['url']]];
                $rows[]=[['text'=>'↩ Menu','callback_data'=>'lang:'.$match[1]]];
                telegram('sendMessage',['chat_id'=>$id,'text'=>$item['icon'].' '.$item['title']."\n\n".$notes[$match[1]],'reply_markup'=>['inline_keyboard'=>$rows]]);break;}
        }
    }
}catch(Throwable $e){error_log('UniAtlas Telegram delivery failed');http_response_code(502);}
