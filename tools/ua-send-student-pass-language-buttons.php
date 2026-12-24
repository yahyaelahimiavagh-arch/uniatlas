<?php
declare(strict_types=1);
// Owner-triggered one-time publication. Never called by cron or the public web app.
if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--send-now') { exit(2); }
ini_set('display_errors', '0');
const UA_POST_ID = 'ibb-student-abonman-2027';
const UA_SOURCE = 'https://www.ibb.istanbul/ibb/buyuksehir-belediye-meclisi/meclis-kararlari-ve-karar-ozetleri/toplu-ulasim-uecret-tarifesi-duezenlemesi-talebi-hakkinda';
const UA_BANNER_SHA = '17ebbc821ca2fde1afc272039ff02bbdcff1ea5d0a3c76304e6ea8c8085c3240';
function failPost(string $msg): never { fwrite(STDERR, $msg."\n"); exit(1); }
function botCall(string $token, string $method, array $body, bool $multipart=false): array {
    $c=curl_init('https://api.telegram.org/bot'.$token.'/'.$method);
    curl_setopt_array($c,[
        CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>$multipart?$body:json_encode($body, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER=>$multipart?[]:['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>8, CURLOPT_TIMEOUT=>40,
    ]);
    $raw=curl_exec($c); $code=(int)curl_getinfo($c,CURLINFO_HTTP_CODE); curl_close($c);
    $out=is_string($raw)?json_decode($raw,true):null;
    if ($code!==200 || !is_array($out) || ($out['ok']??false)!==true || !is_array($out['result']??null)) {
        throw new RuntimeException($method.'_failed_HTTP_'.$code);
    }
    return $out['result'];
}
try {
    $root=$argv[2]??'';
    $banner=$argv[3]??'';
    if (!is_file($banner) || !hash_equals(UA_BANNER_SHA,(string)hash_file('sha256',$banner))) failPost('Banner missing or hash mismatch');
    $day=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
    if ($day<'2026-12-24' || $day>'2027-01-15') failPost('Notice outside approved publishing period');
    require_once $root.'/src/production-routing.php';
    $routing=uaProductionRead($root);
    if (($routing['mode']??'')!=='production') failPost('Production routing is not active; no message sent');
    $chat=$routing['chat_id']; $thread=$routing['topics']['notices'];
    if ($thread!==5538) failPost('Unexpected notices topic; no message sent');
    $config=require $root.'/telegram-config.php';
    $token=(string)($config['token']??'');
    if (!preg_match('/^[0-9]+:[A-Za-z0-9_-]{20,}$/D',$token)) failPost('Bot configuration missing');
    $me=botCall($token,'getMe',[]);
    if (strcasecmp((string)($me['username']??''),'UniAtlasBot')!==0) failPost('Unexpected bot account; no message sent');
    $dest=botCall($token,'getChat',['chat_id'=>'@IstanbulStudents']);
    if (($dest['id']??null)!==$chat || ($dest['type']??'')!=='supergroup') failPost('Configured destination does not match Istanbul Students');
    $captions=[
        'fa'=>"🚇 <b>خبر مهم برای دانشجویان استانبول!</b>\n\nاز ۱ ژانویه ۲۰۲۷، آبونمان ماهانه حمل‌ونقل دانشجویی به جای ۶۵۳ لیر، <b>۲۰۰ لیر</b> خواهد بود.\n\n▪️ ۲۰۰ حق عبور در هر شارژ\n▪️ حدود ۶۹٪ کاهش هزینه\n▪️ حق‌های استفاده‌نشده به ماه بعد منتقل نمی‌شوند.\n\n📌 مصوبه رسمی İBB، شماره ۱۴۳۴\n\n#UniAtlas #İstanbul",
        'tr'=>"🚇 <b>İstanbul’daki öğrenciler için önemli haber!</b>\n\n1 Ocak 2027’den itibaren aylık öğrenci abonmanı 653 TL yerine <b>200 TL</b> olacak.\n\n▪️ 200 geçiş hakkı\n▪️ Yaklaşık %69 indirim\n▪️ Kullanılmayan haklar sonraki aya devretmez.\n\n📌 İBB Meclisi, karar no. 1434\n\n#UniAtlas #İstanbul",
        'en'=>"🚇 <b>Great news for students in Istanbul!</b>\n\nFrom 1 January 2027, the monthly student transit pass will cost <b>TRY 200</b> instead of TRY 653.\n\n▪️ 200 travel credits per top-up\n▪️ About 69% lower cost\n▪️ Unused credits do not carry over.\n\n📌 İBB Municipal Council, decision 1434\n\n#UniAtlas #Istanbul",
        'ar'=>"🚇 <b>خبر مهم لطلاب إسطنبول!</b>\n\nاعتبارًا من 1 يناير 2027، سيصبح الاشتراك الشهري للطلاب <b>200 ليرة تركية</b> بدلًا من 653.\n\n▪️ 200 حق مرور لكل شحنة\n▪️ انخفاض التكلفة بنحو 69٪\n▪️ لا تُرحّل الحقوق غير المستخدمة إلى الشهر التالي.\n\n📌 قرار بلدية إسطنبول الكبرى رقم 1434\n\n#UniAtlas #İstanbul",
    ];
    $locale='fa';
    $buttons=[
        'fa'=>['منبع رسمی İBB','ورود به UniAtlas'],
        'tr'=>['Resmî İBB kaynağı','UniAtlas’ı aç'],
        'en'=>['Official İBB decision','Open UniAtlas'],
        'ar'=>['المصدر الرسمي','افتح UniAtlas'],
    ][$locale];
    $langKey=substr(hash('sha256',UA_POST_ID.'|localized-cover-v1'),0,12);
    $langRow=[];
    foreach(['tr','en','fa','ru','ar'] as $l) $langRow[]=['text'=>($l==='fa'?'✓ ':'').strtoupper($l),'callback_data'=>'ual:n:'.$l.':'.$langKey];
    $mini=($me['has_main_web_app']??false)===true?'https://t.me/UniAtlasBot?startapp=ua_home':'https://uniatlas.elahimiavagh.com/?ua_route=home&lang=fa';
    $keyboard=['inline_keyboard'=>[
        [['text'=>'✓ مشاهده منبع رسمی','url'=>UA_SOURCE,'style'=>'success']],
        [['text'=>'✨ ورود به UniAtlas','url'=>$mini,'style'=>'primary']],
        [['text'=>'📚 راهنماهای بیشتر','url'=>'https://uniatlas.elahimiavagh.com/?ua_route=topics&lang=fa']],
        $langRow,
    ]];
    // Share the existing notice delivery lock and reserve ONLY this item, leaving day/schedule untouched.
    $path=$root.'/telegram-notices-delivery.json';
    $f=fopen($path,'c+'); if (!$f) failPost('Notice delivery state unavailable');
    try {
        if (!flock($f,LOCK_EX)) throw new RuntimeException('Notice lock unavailable');
        rewind($f); $raw=stream_get_contents($f,262145);
        if (!is_string($raw)||strlen($raw)>262144) throw new RuntimeException('Notice state invalid');
        $state=$raw===''?[]:json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        $key=(string)$chat.':production';
        $entry=$state[$key]??['day'=>'','attempts'=>[]];
        if (!is_array($state)||!is_array($entry)||!is_string($entry['day']??null)||!is_array($entry['attempts']??null)) throw new RuntimeException('Notice state invalid');
        $idKey=hash('sha256',UA_POST_ID);
        $urlKey=hash('sha256',strtolower(rtrim(UA_SOURCE,'/')));
        // The owner manually removed the previous public post; a new separate receipt
        // permits exactly one replacement without resetting any ordinary delivery attempts.
        $receipt=$root.'/student-pass-2027-language-button-post.json';
        if (is_file($receipt)) {
            echo "ALREADY_ATTEMPTED: no duplicate sent\n";
        } else {
            $rf=@fopen($receipt,'x');
            if (!$rf) throw new RuntimeException('Replacement already reserved');
            $reservation=json_encode(['status'=>'reserved','chat_id'=>$chat,'thread_id'=>$thread,'day'=>$day],JSON_THROW_ON_ERROR);
            if (fwrite($rf,$reservation)!==strlen($reservation)||!fflush($rf)) {fclose($rf);throw new RuntimeException('Replacement state write failed');}
            if (function_exists('fsync')&&!fsync($rf)){fclose($rf);throw new RuntimeException('Replacement state sync failed');}
            fclose($rf);
            $entry['attempts'][$idKey]??=$day; $entry['attempts'][$urlKey]??=$day;
            $state[$key]=$entry;
            $json=json_encode($state,JSON_THROW_ON_ERROR);
            if (strlen($json)>262144) throw new RuntimeException('Notice state too large');
            rewind($f); if (!ftruncate($f,0)||fwrite($f,$json)!==strlen($json)||!fflush($f)) throw new RuntimeException('Notice state write failed');
            if (function_exists('fsync')&&!fsync($f)) throw new RuntimeException('Notice state sync failed');
            // Reserve before the network call. On uncertain delivery never retry automatically.
            $post=botCall($token,'sendPhoto',[
                'chat_id'=>(string)$chat, 'message_thread_id'=>(string)$thread,
                'photo'=>new CURLFile($banner,'image/jpeg','UniAtlas-Student-Pass-2027.jpg'),
                'caption'=>$captions[$locale], 'parse_mode'=>'HTML',
                'reply_markup'=>json_encode($keyboard,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
            ],true);
            if (!is_int($post['message_id']??null)||($post['chat']['id']??null)!==$chat) throw new RuntimeException('Unconfirmed send result; do not retry automatically');
            $confirmed=json_encode(['status'=>'sent','chat_id'=>$chat,'thread_id'=>$thread,'message_id'=>$post['message_id'],'day'=>$day],JSON_THROW_ON_ERROR);
            if(file_put_contents($receipt,$confirmed,LOCK_EX)!==strlen($confirmed))throw new RuntimeException('Post sent but receipt update failed');
            echo "SENT message_id=".$post['message_id']."\n";
            echo "https://t.me/IstanbulStudents/".$thread."/".$post['message_id']."\n";
        }
    } finally { flock($f,LOCK_UN); fclose($f); }
} catch (Throwable $e) {
    // Never print exceptions that could include credentials or private paths.
    $msg=$e->getMessage();
    $safe=preg_match('/^(getMe|getChat|sendPhoto)_failed_HTTP_[0-9]+$/D',$msg)?$msg:'Publication stopped or delivery uncertain';
    failPost($safe.'; check before retrying');
}
