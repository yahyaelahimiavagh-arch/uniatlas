<?php
declare(strict_types=1);
// One explicit owner-triggered replacement, independent of scheduled jobs.
if(PHP_SAPI!=='cli'||($argv[1]??'')!=='--replace-now') exit(2);
ini_set('display_errors','0');
const BANNER_SHA='db499873a5cca7ae48bae6d07826be9ba5eec8a79c65dc4b0725209a3ed7f7c6';
const SOURCE='https://www.ibb.istanbul/ibb/buyuksehir-belediye-meclisi/meclis-kararlari-ve-karar-ozetleri/toplu-ulasim-uecret-tarifesi-duezenlemesi-talebi-hakkinda';
function fail(string $message): never {fwrite(STDERR,$message."\n");exit(1);}
function api(string $token,string $method,array $data,bool $multipart=false): mixed {
    $c=curl_init('https://api.telegram.org/bot'.$token.'/'.$method);
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>40,
    CURLOPT_POSTFIELDS=>$multipart?$data:json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),CURLOPT_HTTPHEADER=>$multipart?[]:['Content-Type: application/json']]);
    $raw=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    $r=is_string($raw)?json_decode($raw,true):null;
    if($status!==200||!is_array($r)||($r['ok']??false)!==true) throw new RuntimeException($method.'_failed_HTTP_'.$status);
    return $r['result']??null;
}
function writeReceipt(string $path,array $state): void {
    $temp=tempnam(dirname($path),'.ua-replace-');
    if($temp===false) throw new RuntimeException('receipt_temp_failed');
    try {
        if(!chmod($temp,0600))throw new RuntimeException('receipt_permissions_failed');
        $body=json_encode($state,JSON_THROW_ON_ERROR);
        if(file_put_contents($temp,$body,LOCK_EX)!==strlen($body)||!rename($temp,$path))throw new RuntimeException('receipt_write_failed');
    } finally {if(is_file($temp))unlink($temp);}
}
try {
    $root=$argv[2]??'';$banner=$argv[3]??'';
    $oldRaw=$argv[4]??'';$topicRaw=$argv[5]??'';
    if(!preg_match('/^[1-9][0-9]{0,9}$/D',$oldRaw)||!preg_match('/^[1-9][0-9]{0,9}$/D',$topicRaw))fail('Invalid message or topic ID');
    $old=(int)$oldRaw;$topic=(int)$topicRaw;
    if(!is_file($banner)||!hash_equals(BANNER_SHA,(string)hash_file('sha256',$banner)))fail('Banner missing or hash mismatch');
    $day=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
    if($day<'2026-12-24'||$day>'2027-01-15')fail('Notice outside approved publishing period');
    require_once $root.'/src/production-routing.php';
    $route=uaProductionRead($root);
    if(($route['mode']??'')!=='production'||($route['topics']['notices']??null)!==$topic)fail('Production notices topic mismatch: no action performed');
    $chat=$route['chat_id'];
    $cfg=require $root.'/telegram-config.php';
    $token=(string)($cfg['token']??'');
    if(!preg_match('/^[0-9]+:[A-Za-z0-9_-]{20,}$/D',$token))fail('Bot configuration missing');
    $me=api($token,'getMe',[]);
    if(!is_array($me)||strcasecmp((string)($me['username']??''),'UniAtlasBot')!==0)fail('Unexpected bot');
    $destination=api($token,'getChat',['chat_id'=>'@IstanbulStudents']);
    if(!is_array($destination)||($destination['id']??null)!==$chat||($destination['type']??'')!=='supergroup')fail('Group routing mismatch');
    $caption=<<<'CAPTION'
🚇 <b>01.01.2027 · 653 TL → 200 TL</b>

🇹🇷 <b>Türkçe</b>
İstanbul'da aylık öğrenci abonmanı 200 TL olacak. 200 geçiş hakkı; kalan haklar devretmez.

🇬🇧 <b>English</b>
Istanbul’s monthly student pass will cost TRY 200. 200 travel credits; unused credits do not carry over.

🇮🇷 <b>فارسی</b>
آبونمان ماهانه دانشجویی استانبول ۲۰۰ لیر خواهد شد؛ ۲۰۰ حق عبور، بدون انتقال مانده به ماه بعد.

🇸🇦 <b>العربية</b>
سيصبح الاشتراك الشهري للطلاب في إسطنبول 200 ليرة؛ 200 حق مرور، دون ترحيل الحقوق المتبقية.

🇷🇺 <b>Русский</b>
Месячный студенческий проездной в Стамбуле будет стоить 200 лир; 200 единиц проезда, остаток не переносится.

📌 İBB · 1434
#UniAtlas #İstanbul
CAPTION;
    $keyboard=['inline_keyboard'=>[
        [['text'=>'İBB · Official source','url'=>SOURCE]],
        [['text'=>'UniAtlas','url'=>'https://uniatlas.elahimiavagh.com/']],
    ]];
    $path=$root.'/student-pass-2027-multilingual-replacement.json';
    $lock=fopen($path.'.lock','c+');
    if(!$lock||!flock($lock,LOCK_EX))fail('Replacement lock unavailable');
    try {
        if(is_file($path)){
            $state=json_decode((string)file_get_contents($path),true,16,JSON_THROW_ON_ERROR);
            if(!is_array($state)||($state['old']??null)!==$old||($state['chat']??null)!==$chat||($state['topic']??null)!==$topic)fail('Existing replacement receipt does not match requested post');
            if(($state['phase']??'')==='sending')fail('New send outcome uncertain; inspect group before retry');
            if(!is_int($state['new']??null)||$state['new']<1||$state['new']===$old)fail('Invalid replacement receipt');
        }else{
            $state=['old'=>$old,'chat'=>$chat,'topic'=>$topic,'phase'=>'sending'];
            writeReceipt($path,$state);
            $post=api($token,'sendPhoto',[
                'chat_id'=>(string)$chat,'message_thread_id'=>(string)$topic,
                'photo'=>new CURLFile($banner,'image/jpeg','UniAtlas-Student-Pass-Multilingual-2027.jpg'),
                'caption'=>$caption,'parse_mode'=>'HTML',
                'reply_markup'=>json_encode($keyboard,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)
            ],true);
            if(!is_array($post)||!is_int($post['message_id']??null)||($post['chat']['id']??null)!==$chat||$post['message_id']===$old)fail('New send outcome uncertain; old message left unchanged');
            $state['new']=$post['message_id'];$state['phase']='sent';writeReceipt($path,$state);
        }
        echo "NEW_SENT message_id=".$state['new']."\n";
        echo "https://t.me/IstanbulStudents/".$topic."/".$state['new']."\n";
        if(($state['phase']??'')==='deleted') {echo "OLD_DELETED message_id=".$old."\n";exit;}
        if(($state['phase']??'')!=='sent')fail('Invalid replacement status');
        // Delete only the owner-specified prior message, only after recording a confirmed replacement.
        $deleted=api($token,'deleteMessage',['chat_id'=>$chat,'message_id'=>$old]);
        if($deleted!==true)fail('New post sent, old deletion unconfirmed');
        $state['phase']='deleted';writeReceipt($path,$state);
        echo "OLD_DELETED message_id=".$old."\n";
    } finally {flock($lock,LOCK_UN);fclose($lock);}
} catch(Throwable $e){
    $m=$e->getMessage();
    $safe=preg_match('/^(getMe|getChat|sendPhoto|deleteMessage)_failed_HTTP_[0-9]+$/D',$m)?$m:'Replacement stopped or result uncertain';
    fail($safe.'; inspect output and group before retrying');
}
