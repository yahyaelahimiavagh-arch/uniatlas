<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Frame-Options: DENY');
if(($_SERVER['HTTPS']??'')!=='on'&&($_SERVER['HTTPS']??'')!=='1'&&(int)($_SERVER['SERVER_PORT']??0)!==443){http_response_code(403);exit('HTTPS required');}
$root=dirname(__DIR__,2).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__);
$authPath=$root.'/studio-auth.json';
require_once __DIR__.'/bot-cover.php';
require_once $root.'/src/production-routing.php';
require_once $root.'/src/notice-review.php';
function e(mixed $value): string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function go(): never{header('Location: admin.php',true,303);exit;}
function throttle(string $root): bool {
    $f=fopen($root.'/studio-rate.json','c+');if(!$f)return false;
    try{if(!flock($f,LOCK_EX))return false;$raw=stream_get_contents($f);$state=json_decode($raw?:'{}',true);$now=time();$start=(int)($state['start']??0);$count=(int)($state['count']??0);if($start>$now||$now-$start>=60){$start=$now;$count=0;}if($count>=8)return false;$s=json_encode(['start'=>$start,'count'=>$count+1]);rewind($f);if(!ftruncate($f,0)||fwrite($f,$s)!==strlen($s)||!fflush($f))return false;return true;}finally{flock($f,LOCK_UN);fclose($f);}
}

function uaManagedFactConfig(string $root): ?array {
    $path=$root.'/telegram-facts-config.php';if(!is_readable($path))return null;
    $base=require $path;
    if(!is_array($base)||($base['test_only']??null)!==true||!is_int($base['chat_id']??null)||$base['chat_id']>=0||!in_array($base['locale']??null,['tr','en','fa','ar'],true)||!in_array($base['audience']??null,['all','local','international'],true))return null;
    $thread=$base['thread_id']??null;if($thread!==null&&(!is_int($thread)||$thread<1))return null;
    $c=['chat_id'=>$base['chat_id'],'thread_id'=>$thread,'locale'=>$base['locale'],'audience'=>$base['audience'],'manual_enabled'=>($base['manual_enabled']??false)===true,'daily_enabled'=>($base['daily_enabled']??false)===true,'send_at'=>'10:00','managed'=>false];
    $file=$root.'/telegram-facts-settings.json';
    if(file_exists($file)){
        $raw=file_get_contents($file,false,null,0,8193);if(!is_string($raw)||strlen($raw)>8192)throw new RuntimeException('Invalid bot settings');
        $s=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($s)||($s['test_only']??null)!==true||($s['chat_id']??null)!==$c['chat_id']||!array_key_exists('thread_id',$s)||$s['thread_id']!==$thread||!in_array($s['locale']??null,['tr','en','fa','ar'],true)||!in_array($s['audience']??null,['all','local','international'],true)||!is_bool($s['manual_enabled']??null)||!is_bool($s['daily_enabled']??null)||!is_string($s['send_at']??null)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$s['send_at']))throw new RuntimeException('Invalid bot settings');
        foreach(['locale','audience','manual_enabled','daily_enabled','send_at'] as $k)$c[$k]=$s[$k];$c['managed']=true;
    }
    return $c;
}


function studioBotSave(string $root,array $post): void {
    $c=uaManagedFactConfig($root);if(!$c)throw new InvalidArgumentException('Verified test destination is not configured.');
    $locale=$post['bot_locale']??null;$aud=$post['bot_audience']??null;$at=$post['bot_time']??null;
    if(!in_array($locale,['tr','en','fa','ar'],true)||!in_array($aud,['all','local','international'],true)||!is_string($at)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$at)||($post['bot_confirm']??null)!=='yes')throw new InvalidArgumentException('Check the settings and confirm the test destination.');
    $s=['test_only'=>true,'chat_id'=>$c['chat_id'],'thread_id'=>$c['thread_id'],'locale'=>$locale,'audience'=>$aud,'send_at'=>$at,'manual_enabled'=>($post['bot_manual']??null)==='yes','daily_enabled'=>($post['bot_daily']??null)==='yes'];
    $raw=json_encode($s,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT)."\n";
    $tmp=tempnam($root,'ua-fact-');if($tmp===false)throw new RuntimeException('Settings storage unavailable');
    try{if(!chmod($tmp,0600)||file_put_contents($tmp,$raw,LOCK_EX)!==strlen($raw)||!rename($tmp,$root.'/telegram-facts-settings.json'))throw new RuntimeException('Settings save failed');}finally{if(is_file($tmp))@unlink($tmp);}
}
function studioBotPreview(array $c,string $day): ?array {
    $raw=file_get_contents(__DIR__.'/assets/app.js',false,null,0,8000001);if(!is_string($raw)||strlen($raw)>8000000||preg_match_all('/^const UA_SOURCE_FACTS=(.+);$/m',$raw,$m)!==1)return null;
    $data=json_decode($m[1][0],true,512,JSON_THROW_ON_ERROR);$valid=[];$seen=[];
    $date=static function($v):bool{if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))return false;[$y,$m,$d]=array_map('intval',explode('-',$v));return checkdate($m,$d,$y);};
    foreach($data as $x){if(!is_array($x)||!is_string($x['id']??null)||!preg_match('/^[a-z0-9-]{1,60}$/D',$x['id'])||isset($seen[$x['id']]))continue;
      if(!in_array($x['audience']??null,['all','local','international'],true)||($c['audience']!=='all'&&$x['audience']!=='all'&&$x['audience']!==$c['audience']))continue;
      if(!$date($x['checked']??null)||!$date($x['until']??null)||$x['checked']>$day||$x['until']<$day)continue;
      if(!is_string($x['url']??null)||!filter_var($x['url'],FILTER_VALIDATE_URL)||!preg_match('~^https://(?:[a-z0-9-]+\.)*(?:gov\.tr|edu\.tr|ibb\.istanbul|metro\.istanbul|istanbulkart\.istanbul)(?:/|$)~iD',$x['url'])||!is_string($x['source']??null)||trim($x['source'])===''||!is_string($x['translations'][$c['locale']]??null)||trim($x['translations'][$c['locale']])===''||strlen($x['translations'][$c['locale']])>2400||strlen($x['source'])>240)continue;
      $seen[$x['id']]=true;$valid[]=$x;
    }
    return $valid?$valid[(int)floor(strtotime($day.'T00:00:00Z')/86400)%count($valid)]:null;
}
function studioRenderBot(string $root): void {
    ?><section class="panel" id="telegram-bot"><h2>Telegram Bot · Test lab</h2><p>Manage daily facts without editing private files. Only the existing verified test group and topic are allowed. No production group posting.</p>
    <?php if(isset($_SESSION['bot_notice'])):?><p role="status"><?=e($_SESSION['bot_notice'])?></p><?php unset($_SESSION['bot_notice']);endif;
    try{$c=uaManagedFactConfig($root);}catch(Throwable $ex){echo '<p class="error">Invalid settings. Sending is blocked; inspect private configuration.</p></section>';return;}
    if(!$c){echo '<p class="error">Test destination not configured. Complete /uatestid and the private test configuration first.</p></section>';return;}
    $day=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
    $attempt='No recorded attempt today';$statePath=$root.'/telegram-facts-delivery.json';
    if(is_readable($statePath)){try{$f=fopen($statePath,'r');if(!$f)throw new RuntimeException();try{if(!flock($f,LOCK_SH))throw new RuntimeException();$raw=stream_get_contents($f,65537);if(!is_string($raw)||strlen($raw)>65536)throw new RuntimeException();$state=json_decode($raw?:'{}',true,512,JSON_THROW_ON_ERROR);$key=(string)$c['chat_id'].':'.($c['thread_id']??'general');$v=$state[$key]??null;if(is_array($v)&&($v['day']??null)===$day)$attempt='Attempt recorded today · '.(string)($v['fact']??'');}finally{flock($f,LOCK_UN);fclose($f);}}catch(Throwable $ex){$attempt='Delivery state unavailable';}}
    ?><div class="grid"><div class="stat"><small>Test chat</small><b><?=e($c['chat_id'])?></b></div><div class="stat"><small>Topic</small><b><?=e($c['thread_id']??'General')?></b></div><div class="stat"><small>Daily setting</small><b><?=$c['daily_enabled']?'Enabled':'Off'?></b></div></div>
    <p><b><?=e($attempt)?></b><small>An attempt is not proof of successful delivery. Check the Telegram topic. Manual and scheduled delivery share the same daily lock.</small></p>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
    <div class="grid"><label>Message language<select name="bot_locale"><?php foreach(['fa'=>'فارسی','tr'=>'Türkçe','en'=>'English','ar'=>'العربية'] as $k=>$l):?><option value="<?=e($k)?>" <?=$c['locale']===$k?'selected':''?>><?=e($l)?></option><?php endforeach;?></select></label>
    <label>Audience<select name="bot_audience"><?php foreach(['international'=>'International students','local'=>'Turkish students','all'=>'All students'] as $k=>$l):?><option value="<?=e($k)?>" <?=$c['audience']===$k?'selected':''?>><?=e($l)?></option><?php endforeach;?></select></label>
    <label>Daily time (Istanbul)<input type="time" name="bot_time" required value="<?=e($c['send_at'])?>"></label></div>
    <label><input type="checkbox" style="display:inline;width:auto;margin:4px" name="bot_manual" value="yes" <?=$c['manual_enabled']?'checked':''?>> Allow /uafact and /uaapp in test topic</label>
    <label><input type="checkbox" style="display:inline;width:auto;margin:4px" name="bot_daily" value="yes" <?=$c['daily_enabled']?'checked':''?>> Enable scheduled daily fact (requires Hostinger CLI cron)</label>
    <label><input type="checkbox" style="display:inline;width:auto;margin:4px" name="bot_confirm" value="yes" required> Confirm settings for this test destination only</label>
    <label>Confirm Studio password<input type="password" name="password" maxlength="128" autocomplete="current-password" required></label><button name="action" value="save_bot_settings">Save bot settings</button></form>
    <details open><summary>Today's fact · saved settings preview</summary><?php try{$fact=studioBotPreview($c,$day);}catch(Throwable $ex){$fact=null;}if($fact):?><p dir="auto"><b><?=e($fact['translations'][$c['locale']])?></b></p><p><?=e($fact['source'])?> · <?=e($fact['checked'])?></p><a href="<?=e($fact['url'])?>" target="_blank" rel="noopener noreferrer">Official source</a><?php else:?><p>No valid fact available.</p><?php endif;?><small>Text preview only. Use /uafactpreview in private chat for the actual photo and buttons.</small></details>
    <details><summary>Scheduler setup</summary><p>Configure a Hostinger PHP CLI cron every 5 minutes, using your actual PHP binary and absolute path:</p><pre style="white-space:pre-wrap;overflow-wrap:anywhere"><?=e('php '.__DIR__.'/webhook.php --daily-fact')?></pre><p>It checks Istanbul time and sends at most once per day; if a run is missed it may send later the same day. Saving here does not install cron. Do not use a public HTTP cron URL.</p></details>
    <p><b>Coming next:</b> student opportunities, music and Turkish learning library. Official notices are configured in the separate panel below.</p></section><?php
}


function uaNoticeSettings(string $root): ?array {
    $fact=uaManagedFactConfig($root);if(!$fact)return null;
    $file=$root.'/telegram-notices-settings.json';
    if(!file_exists($file))return ['chat_id'=>$fact['chat_id'],'thread_id'=>$fact['thread_id'],'locale'=>$fact['locale'],'audience'=>$fact['audience'],'send_at'=>'10:15','manual_enabled'=>false,'daily_enabled'=>false];
    $raw=file_get_contents($file,false,null,0,8193);if(!is_string($raw)||strlen($raw)>8192)throw new RuntimeException('Invalid notice settings');
    $s=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($s)||($s['test_only']??null)!==true||($s['chat_id']??null)!==$fact['chat_id']||!is_int($s['thread_id']??null)||$s['thread_id']<1||!in_array($s['locale']??null,['tr','en','fa','ar'],true)||!in_array($s['audience']??null,['all','local','international'],true)||!is_string($s['send_at']??null)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$s['send_at'])||!is_bool($s['manual_enabled']??null)||!is_bool($s['daily_enabled']??null))throw new RuntimeException('Invalid notice settings');
    return $s;
}
function uaNoticeDate($s): bool {
    if(!is_string($s)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s))return false;
    [$y,$m,$d]=array_map('intval',explode('-',$s));return checkdate($m,$d,$y);
}
function uaNoticeItems(string $locale,string $audience,string $day): array {
    $raw=file_get_contents(__DIR__.'/assets/app.js',false,null,0,8000001);
    if(!is_string($raw)||strlen($raw)>8000000||preg_match_all('/^const UA_OFFICIAL_NOTICES=(.+);$/m',$raw,$m)!==1)throw new RuntimeException('Notice feed unavailable');
    $d=uaReviewEffective($GLOBALS['root'],__DIR__.'/assets/app.js',$day);
    if(!is_array($d)||!uaNoticeDate($d['checked']??null)||!is_array($d['items']??null)||!uaNoticeDate($day))throw new RuntimeException('Invalid notice feed');
    if($d['checked']>$day||strtotime($day.'T00:00:00Z')-strtotime($d['checked'].'T00:00:00Z')>172800)return [];
    $items=[];$seen=[];
    foreach($d['items'] as $x){
        if(!is_array($x)||!is_string($x['id']??null)||!preg_match('/^[a-z0-9-]{1,100}$/D',$x['id'])||!uaNoticeDate($x['published']??null)||!uaNoticeDate($x['until']??null)||$x['published']>$d['checked']||$x['until']<$day||$x['until']<$x['published'])continue;
        if(!in_array($x['audience']??null,['all','local','international'],true)||($audience!=='all'&&$x['audience']!=='all'&&$x['audience']!==$audience))continue;
        if(!is_string($x['url']??null)||!filter_var($x['url'],FILTER_VALIDATE_URL)||!preg_match('~^https://(?:[a-z0-9-]+\.)*(?:gov\.tr|edu\.tr|ibb\.istanbul|metro\.istanbul|istanbulkart\.istanbul)(?:/|$)~iD',$x['url'])||!is_string($x['source']??null)||trim($x['source'])===''||strlen($x['source'])>240||!is_string($x['translations'][$locale]??null)||trim($x['translations'][$locale])===''||strlen($x['translations'][$locale])>1800)continue;
        $urlKey=hash('sha256',strtolower(rtrim(explode('#',$x['url'],2)[0],'/')));
        $key=hash('sha256',$x['id']);if(isset($seen[$key])||isset($seen[$urlKey]))continue;$seen[$key]=true;$seen[$urlKey]=true;
        $x['checked']=$d['checked'];$x['key']=$key;$x['url_key']=$urlKey;$items[]=$x;
    }
    usort($items,static fn($a,$b)=>strcmp($b['published'],$a['published'])?:strcmp($a['id'],$b['id']));return array_slice($items,0,8);
}



function studioRenderNoticeReview(string $root): void {
    ?><section class="panel" id="notice-review"><h2>Önemli Duyurular · Onay</h2>
    <?php if(isset($_SESSION['notice_review_feedback'])):?><p role="status"><?=e($_SESSION['notice_review_feedback'])?></p><?php unset($_SESSION['notice_review_feedback']);endif;?>
    <p>Resmî kaynaklardan hazırlanan duyurular. Onaylanan duyurular ortak canlı akışta yayımlanır.</p>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><button name="action" value="notice_review_refresh">Yenile</button></form>
    <?php try{$s=uaReviewRead($root);$today=uaReviewToday();$published=uaReviewPublished(__DIR__.'/assets/app.js',$root);$fresh=uaReviewFresh($s['checked'],$today);$version=uaReviewVersion($s);}catch(Throwable $ex){echo '<p class="error">Notice queue unavailable.</p></section>';return;}
    $pending=0;$approved=0;foreach($s['rows'] as $row){$x=$row['item'];if(!$fresh||!(uaReviewFresh($row['checked']??$s['checked'],$today)&&uaReviewValid($x,$row['checked']??$s['checked'],$today)))continue;if($row['approved']===true)$approved++;elseif(!uaReviewDuplicate($x,$published))$pending++;}
    ?><p><?=e($pending)?> Bekliyor · <?=e($approved)?> Onaylandı</p>
    <?php if(!$fresh&&$s['rows']):?><p class="error">Stale queue. Import a freshly reviewed batch.</p><?php endif;?>
    <?php if(!$s['rows']):?><p>Henüz onay bekleyen duyuru yok. Yenile düğmesi hazırlanmış yeni duyuruları kontrol eder.</p><?php endif;?>
    <?php foreach($s['rows'] as $row):$x=$row['item'];$eligible=$fresh&&(uaReviewFresh($row['checked']??$s['checked'],$today)&&uaReviewValid($x,$row['checked']??$s['checked'],$today))&&!uaReviewDuplicate($x,$published);?>
    <article style="border-top:1px solid #ccd5df;padding:12px 0"><p dir="auto"><b><?=e($x['translations']['tr'])?></b><br><?=e($x['source'])?> · <?=e($x['published'])?> · <?=e($x['until'])?> · <a href="<?=e($x['url'])?>" target="_blank" rel="noopener noreferrer">Resmî kaynak</a></p>
    <details><summary>Translations</summary><?php foreach(['en','fa','ar','ru'] as $l):?><p dir="auto"><?=e($l)?>: <?=e($x['translations'][$l])?></p><?php endforeach;?></details>
    <?php if($row['approved']===true&&uaReviewDuplicate($x,$published)):?><p>Yayımlandı</p><?php elseif(!$eligible):?><p>Atlandı: eski, süresi dolmuş veya yayımlanmış.</p><?php elseif($row['approved']===true):?><p>Onaylandı · yayın bekliyor</p><?php else:?>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="notice_version" value="<?=e($version)?>"><input type="hidden" name="notice_id" value="<?=e($x['id'])?>"><button name="action" value="notice_review_one">Onayla</button></form>
    <?php endif;?></article><?php endforeach;?>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="notice_version" value="<?=e($version)?>"><button name="action" value="notice_review_all" <?=($pending||$approved)?'':'disabled'?>>Tümünü Onayla</button></form>
    
    </section><?php
}

function studioSaveNotices(string $root,array $post): void {
    $f=uaManagedFactConfig($root);if(!$f)throw new InvalidArgumentException('Test group not configured.');
    $thread=filter_var($post['notice_thread']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    $locale=$post['notice_locale']??null;$aud=$post['notice_audience']??null;$at=$post['notice_time']??null;
    if($thread===false||!in_array($locale,['fa','tr','en','ar'],true)||!in_array($aud,['all','local','international'],true)||!is_string($at)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$at)||($post['notice_confirm']??null)!=='yes')throw new InvalidArgumentException('Enter a valid test topic ID and confirm the destination.');
    $s=['test_only'=>true,'chat_id'=>$f['chat_id'],'thread_id'=>$thread,'locale'=>$locale,'audience'=>$aud,'send_at'=>$at,'manual_enabled'=>($post['notice_manual']??null)==='yes','daily_enabled'=>($post['notice_daily']??null)==='yes'];
    $json=json_encode($s,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT)."\n";$tmp=tempnam($root,'ua-notice-');if($tmp===false)throw new RuntimeException('Settings storage unavailable');
    try{if(!chmod($tmp,0600)||file_put_contents($tmp,$json,LOCK_EX)!==strlen($json)||!rename($tmp,$root.'/telegram-notices-settings.json'))throw new RuntimeException('Notice settings save failed');}finally{if(is_file($tmp))@unlink($tmp);}
}
function studioRenderNotices(string $root): void {
    ?><section class="panel" id="telegram-notices"><h2>📢 Official notices · Test lab</h2><p>Uses the same official notice feed as the red home slider. The facts topic can also receive notices. No new cron required. Only the existing test group is allowed. No post is sent when settings are saved.</p>
    <?php if(isset($_SESSION['notice_feedback'])):?><p role="status"><?=e($_SESSION['notice_feedback'])?></p><?php unset($_SESSION['notice_feedback']);endif;
    try{$c=uaNoticeSettings($root);}catch(Throwable $ex){echo '<p class="error">Invalid notice settings. Save corrected settings to recover.</p>';$c=null;try{$f=uaManagedFactConfig($root);if($f)$c=['chat_id'=>$f['chat_id'],'thread_id'=>$f['thread_id'],'locale'=>$f['locale'],'audience'=>$f['audience'],'send_at'=>'10:15','manual_enabled'=>false,'daily_enabled'=>false];}catch(Throwable $ignored){}}
    if(!$c){echo '<p>Configure the fact test group first.</p></section>';return;}
    ?><p>Test chat: <b><?=e($c['chat_id'])?></b> · Topic: <b><?=e($c['thread_id']??'Not configured')?></b></p>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
    <label>Notice topic ID (same as facts is allowed; use /uatestid to verify)<input name="notice_thread" type="number" min="1" max="2147483647" required value="<?=e($c['thread_id']??'')?>"></label>
    <div class="grid"><label>Language<select name="notice_locale"><?php foreach(['fa'=>'فارسی','tr'=>'Türkçe','en'=>'English','ar'=>'العربية'] as $k=>$v):?><option value="<?=e($k)?>" <?=$k===$c['locale']?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label>
    <label>Audience<select name="notice_audience"><?php foreach(['international'=>'International students','local'=>'Turkish students','all'=>'All students'] as $k=>$v):?><option value="<?=e($k)?>" <?=$k===$c['audience']?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label>
    <label>Time (Istanbul)<input type="time" name="notice_time" required value="<?=e($c['send_at'])?>"></label></div>
    <label><input style="width:auto;display:inline" type="checkbox" name="notice_manual" value="yes" <?=$c['manual_enabled']?'checked':''?>> Allow /uanotice in this topic</label>
    <label><input style="width:auto;display:inline" type="checkbox" name="notice_daily" value="yes" <?=$c['daily_enabled']?'checked':''?>> Enable scheduled notices</label>
    <label><input style="width:auto;display:inline" type="checkbox" name="notice_confirm" value="yes" required> Confirm the exact test topic ID</label>
    <label>Confirm Studio password<input type="password" name="password" maxlength="128" required autocomplete="current-password"></label><button name="action" value="save_notice_settings">Save notice settings</button></form>
    <details open><summary>Current eligible notice preview (not delivery status)</summary><?php try{$items=uaNoticeItems($c['locale'],$c['audience'],(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d'));}catch(Throwable $ex){$items=[];}if(!$items):?><p>No fresh, valid notice available.</p><?php endif;foreach($items as $x):?><p dir="auto"><b><?=e($x['translations'][$c['locale']])?></b><br><?=e($x['source'])?> · <?=e($x['published'])?> · <a href="<?=e($x['url'])?>" target="_blank" rel="noopener noreferrer">Official source</a></p><?php endforeach;?></details>
    <p>Private preview: /uanoticepreview fa. Manual test: /uanotice in the configured topic. The current cron checks daily after the selected time; at most two fresh, unseen notices in one digest per day. A feed checked more than two days ago is skipped. Attempt records prevent repeat sends; inspect Telegram for delivery confirmation.</p></section><?php
}

$auth=is_readable($authPath)?json_decode((string)file_get_contents($authPath),true):null;
if(!is_array($auth)||!is_string($auth['hash']??null)){http_response_code(503);exit('Studio is not initialized.');}
$sessionDir=$root.'/studio-sessions';if(!is_dir($sessionDir)&&!@mkdir($sessionDir,0700)&&!is_dir($sessionDir)){http_response_code(503);exit;}
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_save_path($sessionDir);session_name('UniAtlasStudio');
session_set_cookie_params(['lifetime'=>0,'path'=>'/admin.php','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
if(!session_start()){http_response_code(503);exit;}
$now=time();$fingerprint=hash('sha256',$auth['hash']);
if(isset($_SESSION['owner'])&&(!hash_equals($fingerprint,(string)$_SESSION['owner'])||$now-(int)($_SESSION['seen']??0)>1800||$now-(int)($_SESSION['since']??0)>28800)){$_SESSION=[];session_regenerate_id(true);}
$_SESSION['csrf']??=bin2hex(random_bytes(32));$error='';
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);exit('Invalid request');}
    $action=$_POST['action']??'';
    if($action==='logout'){$_SESSION=[];session_destroy();setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/admin.php','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);go();}
    if($action==='save_production_routing'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;$p=$_POST['password']??null;
        if(!throttle($root)||!is_string($p)||strlen($p)>128||!password_verify($p,$auth['hash']))$_SESSION['production_feedback']='Password confirmation failed or temporarily limited.';
        else{try{
            if(($_POST['production_confirm']??null)!=='yes')throw new InvalidArgumentException('Confirm the exact group and topic IDs');
            $mode=$_POST['production_mode']??null;$c=['version'=>1,'mode'=>$mode];
            if($mode!=='test'){
                $c['chat_id']=filter_var($_POST['production_chat']??null,FILTER_VALIDATE_INT);
                $c['locale']=$_POST['production_locale']??null;$c['audience']=$_POST['production_audience']??null;
                foreach(['study','living','housing','social','notices'] as $k)$c['topics'][$k]=filter_var($_POST['production_topics'][$k]??null,FILTER_VALIDATE_INT);
                $legacy=uaManagedFactConfig($root);
                if($legacy&&$legacy['chat_id']===$c['chat_id'])throw new InvalidArgumentException('Main group must differ from the configured test group');
            }
            uaProductionSave($root,$c);$_SESSION['production_feedback']='Settings saved. No immediate Telegram message was sent. The scheduler will use the selected mode.';
        }catch(InvalidArgumentException $ex){$_SESSION['production_feedback']=$ex->getMessage();}catch(Throwable $ex){$_SESSION['production_feedback']='Save failed or scheduler busy. Try again.';}}
        header('Location: admin.php#production-routing',true,303);exit;
    }
    if($action==='save_cover_settings'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;$p=$_POST['password']??null;
        if(!throttle($root)||!is_string($p)||strlen($p)>128||!password_verify($p,$auth['hash']))$_SESSION['cover_feedback']='Password confirmation failed or temporarily limited.';
        else{try{uaCoverStudioSave($root,['version'=>1,'font_style'=>$_POST['cover_font']??null,'modes'=>$_POST['cover_modes']??null]);$_SESSION['cover_feedback']='Cover settings saved. No Telegram message was sent.';}catch(Throwable $ex){$_SESSION['cover_feedback']='Cover settings rejected or could not be saved.';}}
        header('Location: admin.php#cover-studio',true,303);exit;
    }
    if(in_array($action,['notice_review_refresh','notice_review_import','notice_review_one','notice_review_all','notice_review_export'],true)){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        try{
            $today=uaReviewToday();$published=uaReviewPublished(__DIR__.'/assets/app.js',$root);
            if($action==='notice_review_refresh'){
                $n=uaReviewRefresh($root,__DIR__.'/assets/app.js',$today);$_SESSION['notice_review_feedback']='Yeni: '.$n['added'].'; atlanan: '.$n['skipped'].'.';$_SESSION['notice_refresh_at']=time();
            }elseif($action==='notice_review_import'){
                $f=$_FILES['notice_batch']??null;
                if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))throw new InvalidArgumentException('Choose a reviewed JSON file.');
                $raw=file_get_contents($f['tmp_name'],false,null,0,1048577);
                if(!is_string($raw)||strlen($raw)>1048576)throw new InvalidArgumentException('File too large.');
                $b=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($b))throw new InvalidArgumentException('Invalid notice bundle.');
                $n=uaReviewImport($root,$b,$published,$today);$_SESSION['notice_review_feedback']='Imported: '.$n['added'].'; skipped: '.$n['skipped'].'.';
            }elseif($action==='notice_review_export'){
                $b=uaReviewExport(uaReviewRead($root),$published,$today);
                header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="approved-notice-candidates.json"');
                echo json_encode($b,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT)."\n";exit;
            }else{
                $id=$action==='notice_review_one'?($_POST['notice_id']??null):null;
                if($action==='notice_review_one'&&(!is_string($id)||!preg_match('/^[a-z0-9-]{1,100}$/D',$id)))throw new InvalidArgumentException('Invalid notice.');
                $v=$_POST['notice_version']??null;if(!is_string($v)||!preg_match('/^[a-f0-9]{64}$/D',$v))throw new InvalidArgumentException('Refresh the review list.');
                $n=uaReviewApprove($root,$id,$v,$published,$today);
                try{$pub=uaReviewPublish($root,__DIR__.'/assets/app.js',$today);$_SESSION['notice_review_feedback']='Onaylanan: '.$n['approved'].'; yayımlanan: '.$pub['published'].'. Telegram mevcut gönderim saatinde kontrol eder.';}catch(Throwable $ex){$_SESSION['notice_review_feedback']='Onay kaydedildi; yayın başarısız. Tümünü Onayla ile tekrar deneyin.';error_log('UniAtlas notice publication failed');}
            }
        }catch(InvalidArgumentException $ex){$_SESSION['notice_review_feedback']=$ex->getMessage();}
        catch(Throwable $ex){$_SESSION['notice_review_feedback']='Notice review operation failed.';error_log('UniAtlas notice review failed');}
        header('Location: admin.php#notice-review',true,303);exit;
    }
    if($action==='save_notice_settings'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;$p=$_POST['password']??null;
        if(!throttle($root)||!is_string($p)||strlen($p)>128||!password_verify($p,$auth['hash']))$_SESSION['notice_feedback']='Password confirmation failed or temporarily limited.';
        else{try{studioSaveNotices($root,$_POST);$_SESSION['notice_feedback']='Test notice settings saved. No Telegram message sent.';}catch(InvalidArgumentException $ex){$_SESSION['notice_feedback']=$ex->getMessage();}catch(Throwable $ex){$_SESSION['notice_feedback']='Notice settings save failed.';error_log('UniAtlas notice settings save failed');}}
        header('Location: admin.php#telegram-notices',true,303);exit;
    }
    if($action==='save_bot_settings'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;$p=$_POST['password']??null;
        if(!throttle($root)||!is_string($p)||strlen($p)>128||!password_verify($p,$auth['hash'])){$_SESSION['bot_notice']='Password confirmation failed or temporarily limited.';}
        else{try{studioBotSave($root,$_POST);$_SESSION['bot_notice']='Test bot settings saved. No Telegram message sent.';}catch(InvalidArgumentException $ex){$_SESSION['bot_notice']=$ex->getMessage();}catch(Throwable $ex){$_SESSION['bot_notice']='Settings save failed. Inspect private configuration.';error_log('UniAtlas bot settings save failed');}}
        header('Location: admin.php#telegram-bot',true,303);exit;
    }
    if($action==='upload_map_reference'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        try{
            require_once $root.'/src/map-media.php';
            $u=$_FILES['map_reference']??null;
            if(!is_array($u)||($u['error']??null)!==UPLOAD_ERR_OK||!is_string($u['tmp_name']??null)||!is_uploaded_file($u['tmp_name']))throw new RuntimeException();
            $bytes=file_get_contents($u['tmp_name'],false,null,0,UA_MAP_MAX+1);
            if(!is_string($bytes))throw new RuntimeException();
            $info=uaMapInspect($bytes);
            $tmp=tempnam($root,'ua-map-');if($tmp===false)throw new RuntimeException();
            try{if(file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes))throw new RuntimeException();if(!chmod($tmp,0600))throw new RuntimeException();if(!rename($tmp,$root.'/official-map-upload.bin'))throw new RuntimeException();}finally{if(is_file($tmp))@unlink($tmp);}
            $_SESSION['map_notice']='Original image installed without recompression: '.$info['width'].' × '.$info['height'].' · '.strtoupper($info['ext']).'. '.($info['pinned']?'Mapped station hotspots enabled; visual audit pending.':'View-only until station coordinates are verified for this image.');
        }catch(Throwable $ex){$_SESSION['map_notice']='Upload rejected. Use a real JPG, PNG or WebP image up to 15 MiB (hosting upload limits may be lower). Previous map preserved.';}
        header('Location: admin.php#map-reference',true,303);exit;
    }
    if($action==='import_student_guides'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;$p=$_POST['password']??null;
        if(!throttle($root)||!is_string($p)||strlen($p)>128||!password_verify($p,$auth['hash'])){$_SESSION['studio_notice']='Password confirmation failed or temporarily limited.';header('Location: admin.php#content-import',true,303);exit;}
        try{require $root.'/src/catalog.php';require $root.'/src/studio-content-import.php';$r=studioImportStudentGuides(uaDatabase());$_SESSION['studio_notice']='Review drafts created: '.$r['created'].'; existing articles preserved: '.$r['skipped'];}catch(Throwable $e){$_SESSION['studio_notice']='Import failed; no publication confirmed.';error_log('UniAtlas guide import failed');}
        header('Location: admin.php#review',true,303);exit;
    }
    if($action==='import_goc_bundle'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        try{
            require $root.'/src/catalog.php';require $root.'/src/studio-content-import.php';
            $result=studioImportGoc(uaDatabase());
            $_SESSION['studio_notice']='Göç Randevu import complete. Official directory link available; article remains private unless previously published. Existing articles are preserved.';
            header('Location: admin.php?review='.$result['id'].'#review',true,303);exit;
        }catch(Throwable $ex){$_SESSION['studio_notice']='Content import failed. No changes confirmed.';error_log('UniAtlas content import failed');}
        header('Location: admin.php#content-import',true,303);exit;
    }
    if(in_array($action,['publish_review','publish_review_all','archive_article'],true)){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        $p=$_POST['password']??null;
        if(!throttle($root)||!is_string($p)||strlen($p)>128||!password_verify($p,$auth['hash'])){$_SESSION['studio_notice']='Password confirmation failed or temporarily limited.';header('Location: admin.php#review',true,303);exit;}
        try{
            require $root.'/src/catalog.php';require $root.'/src/studio-review.php';
            if($action==='publish_review_all'){
                $r=studioPublishAll(uaDatabase(),$_POST);
                $_SESSION['studio_notice']='Published: '.$r['published'].'; skipped: '.count($r['skipped']).'; unprocessed: '.$r['remaining'].'.';
                if($r['skipped'])$_SESSION['studio_notice'].=' '.implode(' | ',$r['skipped']);
                if($r['interrupted'])$_SESSION['studio_notice'].=' Batch interrupted; previously published articles remain published.';
            }else{
                $id=$action==='publish_review'?studioPublish(uaDatabase(),$_POST):studioArchive(uaDatabase(),$_POST);
                $_SESSION['studio_notice']=$action==='publish_review'?'Verified revision published in public API.':'Article archived. History retained.';
            }
        }catch(InvalidArgumentException $ex){$_SESSION['studio_notice']=$ex->getMessage();}
        catch(Throwable $ex){$_SESSION['studio_notice']='Operation failed. No publication confirmed.';error_log('UniAtlas Studio review operation failed');}
        header('Location: admin.php#review',true,303);exit;
    }
    if(in_array($action,['save_draft','submit_review'],true)){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        try{
            require $root.'/src/catalog.php';require $root.'/src/studio-editor.php';
            $id=studioSaveDraft(uaDatabase(),$_POST,$action==='submit_review');
            $_SESSION['studio_notice']=$action==='submit_review'?'Saved for review. Not published.':'Draft saved. Not published.';
            header('Location: admin.php?article='.$id.'#editor',true,303);exit;
        }catch(InvalidArgumentException $ex){$_SESSION['studio_notice']=$ex->getMessage();}
        catch(Throwable $ex){$_SESSION['studio_notice']='Save failed. Check the slug is unique and database is available.';error_log('UniAtlas Studio draft save failed');}
        $id=filter_var($_POST['article_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        header('Location: admin.php?article='.(int)$id.'#editor',true,303);exit;
    }
    if($action!=='login'){http_response_code(400);exit;}
    $p=$_POST['password']??null;
    if(!throttle($root)){$error='Too many attempts. Try again later.';http_response_code(429);}
    elseif(is_string($p)&&strlen($p)<=128&&password_verify($p,$auth['hash'])){session_regenerate_id(true);$_SESSION=['owner'=>$fingerprint,'seen'=>$now,'since'=>$now,'csrf'=>bin2hex(random_bytes(32))];@unlink($root.'/studio-first-login.txt');go();}
    else{$error='Invalid password.';http_response_code(401);}
}elseif(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit;}
$logged=isset($_SESSION['owner']);
if($logged&&($_SERVER['REQUEST_METHOD']??'')==='GET'&&!isset($_GET['cover_image'])&&time()-(int)($_SESSION['notice_refresh_at']??0)>=900){$_SESSION['notice_refresh_at']=time();try{uaReviewRefresh($root,__DIR__.'/assets/app.js',uaReviewToday());}catch(Throwable $ex){error_log('UniAtlas prepared notice refresh unavailable');}}
$stats=[];$categories=[];$dbError=false;
if(array_key_exists('cover_image',$_GET)){
    if(!$logged){http_response_code(403);exit('Sign in required');}
    $type=$_GET['cover_image'];$locale=$_GET['lang']??'fa';$style=$_GET['style']??'modern';
    if(!is_string($type)||!is_string($locale)||!is_string($style)||!in_array($type,['fact','guide','opportunity','notice','calendar'],true)||!in_array($locale,['fa','ar','tr','en'],true)||!in_array($style,['modern','classic'],true)){http_response_code(400);exit;}
    $_SESSION['seen']=$now;session_write_close();
    $path=uaCoverRender(uaCoverStudioSample($type,$locale,$style));
    if($path===null){http_response_code(503);exit('Preview unavailable');}
    try{header('Content-Type: image/jpeg');header('Content-Length: '.filesize($path));readfile($path);}finally{@unlink($path);}
    exit;
}
function studioRenderProduction(string $root): void {
    try{$c=uaProductionRead($root);}catch(Throwable $ex){$c=['mode'=>'paused'];}
    $labels=['study'=>'🎓 دانشگاه و تحصیل','living'=>'زندگی در استانبول','housing'=>'🏠 خونه و همخونه','social'=>'☕ چت آزاد و دورهمی','notices'=>'📢 اطلاعیه‌های رسمی'];
    ?><section class="panel" id="production-routing"><h2>UniAtlas · Public launch / انتشار گروه اصلی</h2>
    <p>Use /uatestid as a human administrator in each topic. Enter the same main-group Chat ID and five distinct Topic IDs. Saving never sends a message directly. Production replaces automatic test-group delivery; existing manual test commands remain test-only.</p>
    <?php if(isset($_SESSION['production_feedback'])):?><p role="status"><?=e($_SESSION['production_feedback'])?></p><?php unset($_SESSION['production_feedback']);endif;?>
    <p>Current mode: <b><?=e($c['mode'])?></b></p>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
    <label>Publication mode<select name="production_mode"><option value="test" <?=$c['mode']==='test'?'selected':''?>>Test group (existing configuration)</option><option value="paused" <?=$c['mode']==='paused'?'selected':''?>>Paused · save routes without posting</option><option value="production" <?=$c['mode']==='production'?'selected':''?>>Production · enable scheduled posting</option></select></label>
    <label>Main group Chat ID<input name="production_chat" inputmode="numeric" value="<?=e($c['chat_id']??'')?>"></label>
    <div class="grid"><?php foreach($labels as $k=>$v):?><label><?=e($v)?> · Topic ID<input type="number" min="1" max="2147483647" name="production_topics[<?=e($k)?>]" value="<?=e($c['topics'][$k]??'')?>"></label><?php endforeach;?></div>
    <div class="grid"><label>Language<select name="production_locale"><?php foreach(['fa'=>'فارسی','tr'=>'Türkçe','en'=>'English','ar'=>'العربية'] as $k=>$v):?><option value="<?=e($k)?>" <?=($c['locale']??'fa')===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label>
    <label>Audience<select name="production_audience"><?php foreach(['all'=>'All students','international'=>'International students','local'=>'Turkish students'] as $k=>$v):?><option value="<?=e($k)?>" <?=($c['audience']??'all')===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label></div>
    <p>10:00 daily tip → matching topic; 10:15 eligible official notices → notices; 10:30 opportunity → study. Approved urgent notices may run earlier. If a scheduled time has already passed, the next cron may publish today. Pause to stop all scheduled publication; use Test to restore the previous test configuration.</p>
    <label><input type="checkbox" name="production_confirm" value="yes" required style="width:auto"> I confirm these destinations and the selected publication mode.</label>
    <label>Confirm Studio password<input type="password" name="password" maxlength="128" autocomplete="current-password" required></label>
    <button name="action" value="save_production_routing">Save publication settings</button></form></section><?php
}
function studioRenderCovers(string $root): void {
    $s=uaCoverStudioRead($root);$types=['fact'=>'Student essentials','guide'=>'Guides','opportunity'=>'Opportunities','notice'=>'Official notices','calendar'=>'Calendar'];
    $locale=$_GET['preview_lang']??'fa';if(!is_string($locale)||!in_array($locale,['fa','ar','tr','en'],true))$locale='fa';
    $style=$_GET['preview_style']??$s['font_style'];if(!is_string($style)||!in_array($style,['modern','classic'],true))$style='modern';
    $type=$_GET['preview_type']??'fact';if(!is_string($type)||!isset($types[$type]))$type='fact';
    ?><section class="panel" id="cover-studio"><h2>Cover Studio</h2><p>Preview the real local renderer before changing the live cover preference. Design samples are not official notices and are never posted.</p>
    <?php if(isset($_SESSION['cover_feedback'])):?><p role="status"><?=e($_SESSION['cover_feedback'])?></p><?php unset($_SESSION['cover_feedback']);endif;?>
    <form method="get" action="admin.php#cover-studio"><div class="grid">
    <label>Content type<select name="preview_type"><?php foreach($types as $k=>$title):?><option value="<?=e($k)?>" <?=$k===$type?'selected':''?>><?=e($title)?></option><?php endforeach;?></select></label>
    <label>Language<select name="preview_lang"><?php foreach(['fa'=>'فارسی','ar'=>'العربية','tr'=>'Türkçe','en'=>'English'] as $k=>$title):?><option value="<?=e($k)?>" <?=$k===$locale?'selected':''?>><?=e($title)?></option><?php endforeach;?></select></label>
    <label>Typography<select name="preview_style"><option value="modern" <?=$style==='modern'?'selected':''?>>Vazirmatn · Modern</option><option value="classic" <?=$style==='classic'?'selected':''?>>Amiri · Classical</option></select></label></div><button type="submit">Refresh preview</button></form>
    <figure style="margin:16px 0"><img src="<?=e('admin.php?cover_image='.$type.'&lang='.$locale.'&style='.$style)?>" alt="Local cover design preview" width="1200" height="675" style="width:100%;height:auto;border:1px solid #d4dce6;border-radius:14px"><figcaption><small>Design preview · 1200 × 675 · no Telegram delivery</small></figcaption></figure>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
    <label>Dynamic Persian / Arabic typography<select name="cover_font"><option value="modern" <?=$s['font_style']==='modern'?'selected':''?>>Vazirmatn (recommended)</option><option value="classic" <?=$s['font_style']==='classic'?'selected':''?>>Amiri</option></select></label>
    <div class="grid"><?php foreach($types as $k=>$title):?><label><?=e($title)?><select name="cover_modes[<?=e($k)?>]"><option value="bundled" <?=$s['modes'][$k]==='bundled'?'selected':''?>>Bundled first</option><option value="dynamic" <?=$s['modes'][$k]==='dynamic'?'selected':''?>>Dynamic first</option></select></label><?php endforeach;?></div>
    <p><small>Bundled covers are unchanged. Dynamic first uses your selected typography and falls back to the bundled cover if generation fails. Changes affect future messages only.</small></p>
    <label>Confirm Studio password<input type="password" name="password" maxlength="128" autocomplete="current-password" required></label><button name="action" value="save_cover_settings">Save cover preferences</button></form></section><?php
}
if($logged){$_SESSION['seen']=$now;try{require $root.'/src/catalog.php';$db=uaDatabase();foreach(['categories','category_translations','sources','articles'] as $t)$stats[$t]=(int)$db->query('SELECT COUNT(*) FROM ua_'.$t)->fetchColumn();$stats['published']=(int)$db->query("SELECT COUNT(*) FROM ua_articles WHERE status='published'")->fetchColumn();$categories=uaDatabaseCatalog($db);}catch(Throwable $ex){$dbError=true;$stats=[];$categories=[];}}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>UniAtlas Studio</title><style>
*{box-sizing:border-box}body{margin:0;background:#f1f5f4;color:#153b40;font:15px system-ui,sans-serif}main{max-width:1060px;margin:auto;padding:24px}header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:25px}.brand{display:flex;align-items:center;gap:12px}.mark{background:#17635f;color:white;border-radius:14px;padding:13px;font-weight:800;font-size:23px}small{display:block;color:#526e70}h1{font-size:30px;line-height:1.2}h2{font-size:20px}.hero{border-radius:22px;background:linear-gradient(130deg,#103f4a,#24847b);color:white;padding:24px}.hero p{color:#d3eeeb}.panel,.stat,details{background:white;border:1px solid #dce7e4;border-radius:16px;padding:20px;margin:12px 0}.login{max-width:440px;margin:45px auto}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:12px}.stat strong{display:block;font-size:32px;margin-top:8px}button,input{font:inherit;border-radius:10px;padding:12px;border:1px solid #bfd3cf}input{display:block;width:100%;margin:10px 0 16px}button{background:#17635f;color:white;border:0;cursor:pointer}button:focus-visible,summary:focus-visible{outline:3px solid #d29b36;outline-offset:3px}.error{color:#a12222}summary{cursor:pointer;font-weight:700}.source{overflow-wrap:anywhere;color:#526e70;font-size:13px}dl{display:grid;grid-template-columns:50px 1fr;gap:8px}dd{margin:0}footer{margin-top:24px;color:#526e70}a{color:inherit}@media(max-width:480px){main{padding:15px}.hero{padding:18px}h1{font-size:25px}.stat{padding:14px}}
textarea,select{display:block;width:100%;font:inherit;color:inherit;background:white;border:1px solid #bfd3cf;border-radius:10px;padding:12px;margin:8px 0 16px}textarea{resize:vertical}.draft-list{display:grid;gap:8px;margin:12px 0}.draft-list a{padding:10px;border:1px solid #dce7e4;border-radius:10px;overflow-wrap:anywhere}.editor-actions{display:flex;gap:10px;flex-wrap:wrap}.editor-actions button:last-child{background:#234f80}.panel label{display:block;margin-top:10px}/* Yolname-inspired Studio palette and compact editorial layout */
:root{--ua-ink:#1d1b17;--ua-muted:#625e56;--ua-line:#e8d8b6;--ua-metal:linear-gradient(135deg,#ffe8a4,#e1b250 46%,#c18a2a)}
body{background:radial-gradient(ellipse at 100% 15%,#ffe2a033,transparent 45%),linear-gradient(145deg,#fefdfb,#faf9f6,#f5f5f3);color:var(--ua-ink);min-height:100vh}main{padding:20px clamp(16px,4vw,32px);max-width:1060px}header{margin-bottom:16px}.mark{background:var(--ua-metal);color:#221b10;border:1px solid var(--ua-line);border-radius:18px;padding:12px}.brand{gap:10px}small,footer,.source{color:var(--ua-muted)}.hero{background:radial-gradient(ellipse at 100% 0%,#9b743745,transparent 60%),linear-gradient(135deg,#1c1b19,#292620);border:1px solid #665234;border-radius:27px;padding:22px;color:#f7f5f0}.hero p{color:#e9dfcb}.hero small{color:#ffe2a0!important}.panel,.stat,details{background:linear-gradient(145deg,#ffffffeb,#fff3da55);border:1px solid var(--ua-line);border-radius:25px;box-shadow:0 7px 22px #1d160d0c}.grid{gap:10px;grid-template-columns:repeat(auto-fit,minmax(128px,1fr));margin:14px 0}.stat{margin:0;padding:16px;min-width:0}.stat strong{font-size:30px;line-height:1.1}.panel{padding:20px;margin:14px 0}details{padding:16px;margin:10px 0}h1{font-weight:900;letter-spacing:-.6px}h2{font-weight:850;letter-spacing:-.3px}button{background:var(--ua-metal);color:#221b10;font-weight:750;min-height:44px;border-radius:17px}input,select,textarea{border:1px solid var(--ua-line);border-radius:18px;color:var(--ua-ink);background:#fff}input:focus,select:focus,textarea:focus{outline:2px solid #c7932d;outline-offset:1px}.editor-actions button:last-child{background:#292620;color:#fff3da}.draft-list a{border-color:var(--ua-line);border-radius:16px;text-decoration:none;background:#fff}.studio-nav{display:flex;flex-wrap:wrap;gap:7px;margin:14px 0}.studio-nav a{padding:10px 13px;min-height:44px;display:flex;align-items:center;border:1px solid var(--ua-line);border-radius:17px;text-decoration:none;font-weight:700;font-size:13px;background:#ffffffb0;color:#785315}.studio-nav a:focus-visible{outline:2px solid #c7932d}.login{max-width:440px;margin:45px auto}.login button{width:100%}.error{color:#a12222}@media(max-width:480px){main{padding:16px}.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hero{padding:20px}.panel{padding:16px}.stat{padding:14px}h1{font-size:27px}}

/* Blue Studio, matches public app without WebGL or JS. */
:root{--ua-ink:#102844;--ua-muted:#45617b;--ua-line:#c3d9f2;--ua-metal:linear-gradient(145deg,#d8f3ff,#87c8ff 48%,#4595f0)}
body{background:radial-gradient(ellipse at 0% 0%,#8bc9ff38,transparent 42%),radial-gradient(ellipse at 100% 38%,#5e9dff1c,transparent 45%),linear-gradient(160deg,#f8fcff,#eaf4ff,#f3f8ff);color:var(--ua-ink)}
.mark{color:#0b3767;border-color:#ffffffb0;box-shadow:inset 0 1px 2px #fff,0 7px 17px #1e64af25}
.hero{background:radial-gradient(ellipse at 100% 0%,#5aa9ff6b,transparent 65%),linear-gradient(135deg,#0b2346,#154c83);border-color:#8bc9ff80;box-shadow:inset 0 1px 1px #ffffff70,0 12px 26px #204c8425}.hero p{color:#e5f4ff}.hero small{color:#bce9ff!important}
.panel,.stat,details{background:linear-gradient(145deg,#ffffffed,#e4f1ffb0);border-color:var(--ua-line);box-shadow:inset 0 1px 0 #ffffff90,0 12px 32px #204c8417}
button{color:#0b315d;background:var(--ua-metal);border:1px solid #d6eeff;box-shadow:inset 0 1px 1px #fff9,0 4px 12px #236db824;transition:transform .2s,box-shadow .2s}.editor-actions button:last-child{background:#174c84;color:white}.editor-actions button[style*="background"]{color:white}.studio-nav a{color:#145ec8;background:#f8fcffcc;box-shadow:inset 0 1px 0 #fff;transition:transform .2s,background .2s}
input:focus,select:focus,textarea:focus,.studio-nav a:focus-visible,button:focus-visible,summary:focus-visible{outline:2px solid #1769df;outline-offset:2px}button:active,.studio-nav a:active{transform:scale(.97)}@media(hover:hover){button:hover,.studio-nav a:hover{box-shadow:0 6px 18px #236db833}}@media(prefers-reduced-motion:reduce){button,.studio-nav a{transition:none}button:active,.studio-nav a:active{transform:none}}
/* Matte blue Studio */ :root{--ua-ink:#17283c;--ua-muted:#536579;--ua-line:#d4dce6;--ua-metal:#dbe8f8}body{background:#f4f6f9}.mark{background:#2462ad;color:white;box-shadow:none;border:0}.hero{background:#214b80;border:0;box-shadow:none}.panel,.stat,details{background:#fff;box-shadow:0 3px 12px #203b5810}.studio-nav a,button{background:#dbe8f8;color:#214b80;box-shadow:none;border:1px solid #d4dce6}.editor-actions button:last-child{background:#214b80;color:white}input,select,textarea{border-radius:13px}.studio-nav a:hover,button:hover{box-shadow:none}
/* Studio settings navigation: CSS-only, keeps existing hash links and form redirects. */
.studio-menu{display:grid;gap:8px;margin:0 0 14px}.studio-menu a{display:flex;align-items:center;gap:12px;min-height:62px;padding:12px 14px;background:#fff;border:1px solid var(--ua-line);border-radius:16px;text-decoration:none;color:var(--ua-ink);box-shadow:0 2px 8px #203b580a}.studio-menu a:focus-visible,.studio-back:focus-visible{outline:2px solid #1769df;outline-offset:2px}.studio-menu .menu-icon{display:grid;place-items:center;width:36px;height:36px;border-radius:11px;background:#eaf2fc;flex:none;color:#214b80;font-weight:800;font-size:18px}.studio-menu .menu-label{flex:1;min-width:0}.studio-menu .menu-label b{display:block;font-size:15px}.studio-menu .menu-label small{font-size:12px;font-weight:400;margin-top:3px;line-height:1.35}.studio-menu .menu-arrow{font-size:24px;color:#61758b}.studio-page{min-width:0;scroll-margin-top:12px}.studio-page [id]{scroll-margin-top:16px}.studio-page-title{margin:4px 0 12px;font-size:22px}.studio-back{display:inline-flex;align-items:center;gap:6px;color:#214b80;font-weight:700;text-decoration:none;padding:8px 0}.studio-page .panel:first-of-type{margin-top:8px}.studio-layout{margin-top:16px}.studio-menu-title{margin:4px 0 10px}.studio-overview .hero{margin-bottom:12px}.studio-page{display:block}
@supports selector(:has(*)){
 .studio-page{display:none}
 .studio-layout:not(:has(.studio-page:target,.studio-page :target)) .studio-page.is-default,.studio-page:target,.studio-page:has(:target){display:block}
 .studio-layout:has(.studio-page:target,.studio-page :target) .studio-page.is-default:not(:target):not(:has(:target)){display:none}
 .studio-layout:not(:has(.studio-page:target,.studio-page :target)) .studio-menu a[data-page="overview"],.studio-layout:has(#notice-review:target,#studio-notices:target) .studio-menu a[data-page="notices"],.studio-layout:has(#telegram-bot:target,#telegram-notices:target,#production-routing:target,#studio-telegram:target) .studio-menu a[data-page="telegram"],.studio-layout:has(#editor:target,#studio-articles:target) .studio-menu a[data-page="articles"],.studio-layout:has(#review:target,#studio-reviews:target) .studio-menu a[data-page="reviews"],.studio-layout:has(#content-import:target,#studio-import:target) .studio-menu a[data-page="import"],.studio-layout:has(#studio-sources:target,#studio-source-page:target) .studio-menu a[data-page="sources"],.studio-layout:has(#map-reference:target,#studio-map:target) .studio-menu a[data-page="map"],.studio-layout:has(#cover-studio:target,#studio-covers:target) .studio-menu a[data-page="covers"]{border-color:#8aafd9;background:#eaf2fc}
 @media(min-width:800px){.studio-layout{display:grid;grid-template-columns:280px minmax(0,1fr);align-items:start;gap:22px}.studio-menu-wrap{position:sticky;top:12px}.studio-pages{min-width:0}}
 @media(max-width:799px){.studio-layout:has(.studio-page:target:not(#studio-overview),.studio-page:not(#studio-overview) :target) .studio-menu-wrap{display:none}}
}
</style></head><body><main><header><div class="brand"><span class="mark">U✦</span><div><b>UniAtlas Studio</b><small>Content management · Istanbul</small></div></div><?php if($logged):?><form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><button name="action" value="logout">Sign out</button></form><?php endif;?></header>
<?php if(!$logged):?><section class="panel login"><h1>Welcome to Studio</h1><p>Private administrator access.</p><?php if($error):?><p class="error" role="alert"><?=e($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><label for="password">Access password</label><input id="password" name="password" type="password" autocomplete="current-password" required maxlength="128"><button name="action" value="login">Sign in</button></form></section>
<?php else:?>
<div class="studio-layout">
<aside class="studio-menu-wrap"><h2 class="studio-menu-title">Control panel</h2><nav class="studio-menu" aria-label="Studio navigation">
<?php foreach([
['overview','studio-overview','⌂','Overview','Dashboard and content totals'],
['notices','studio-notices','!','Notice approval','Refresh, review and approve notices'],
['telegram','studio-telegram','➤','Telegram settings','Bot, scheduled notices and public launch'],
['articles','studio-articles','≡','Articles','Create and edit guides'],
['reviews','studio-reviews','✓','Review & publication','Verify and publish articles'],
['sources','studio-source-page','◎','Sources','Official sources by category'],
['import','studio-import','↓','Content import','Import curated drafts'],
['map','studio-map','◇','Map settings','Official metro map reference'],
['covers','studio-covers','▧','Cover Studio','Telegram cover designs']
] as [$key,$target,$glyph,$label,$description]):?>
<a href="admin.php#<?=e($target)?>" data-page="<?=e($key)?>"><span class="menu-icon" aria-hidden="true"><?=e($glyph)?></span><span class="menu-label"><b><?=e($label)?></b><small><?=e($description)?></small></span><span class="menu-arrow" aria-hidden="true">›</span></a>
<?php endforeach;?></nav></aside>
<div class="studio-pages">
<?php if(isset($_SESSION['studio_notice'])):?><p class="panel" role="status"><?=e($_SESSION['studio_notice'])?></p><?php unset($_SESSION['studio_notice']);endif;?>
<div class="studio-page studio-overview<?=!isset($_GET['article'])&&!isset($_GET['review'])?' is-default':''?>" id="studio-overview">
<section class="hero"><small style="color:#b8e8de">UNIATLAS STUDIO</small><h1>Knowledge base overview</h1><p>Manage your website and Telegram from the control panel.</p></section>
<?php if($dbError):?><p class="panel error">Database unavailable. No fallback data is shown.</p><?php else:?><section class="grid"><?php foreach(['categories'=>'Categories','category_translations'=>'Translations','sources'=>'Sources','articles'=>'Articles','published'=>'Published status'] as $k=>$title):?><div class="stat"><small><?=e($title)?></small><strong><?=e($stats[$k])?></strong></div><?php endforeach;?></section><?php endif;?>
</div>
<div class="studio-page" id="studio-notices"><a class="studio-back" href="admin.php">‹ Control panel</a><?php studioRenderNoticeReview($root);?></div>
<div class="studio-page" id="studio-telegram"><a class="studio-back" href="admin.php">‹ Control panel</a><h2 class="studio-page-title">Telegram settings</h2><?php studioRenderProduction($root);studioRenderBot($root);studioRenderNotices($root);?></div>
<div class="studio-page" id="studio-covers"><a class="studio-back" href="admin.php">‹ Control panel</a><?php studioRenderCovers($root);?></div>
<div class="studio-page" id="studio-map"><a class="studio-back" href="admin.php">‹ Control panel</a><section class="panel" id="map-reference"><h2>Official map reference</h2><p>Upload the original high-resolution JPG, PNG or WebP (up to 15 MiB). The original bytes are preserved. A new image is view-only until its station coordinates are verified; the approved 5315 × 3366 July 2026 JPEG enables the current manually mapped station points.</p><?php if(isset($_SESSION['map_notice'])):?><p role="status"><?=e($_SESSION['map_notice'])?></p><?php unset($_SESSION['map_notice']);endif;?><p>Status: <?php try{require_once $root.'/src/map-media.php';[$mapInfo,$mapBytes]=uaMapRead($root);unset($mapBytes);echo e(strtoupper($mapInfo['ext']).' · '.$mapInfo['width'].' × '.$mapInfo['height'].' · '.($mapInfo['pinned']?'Mapped hotspots enabled (audit pending)':'View-only; coordinates pending'));}catch(Throwable $ex){echo 'Reference not installed';}?></p><form method="post" enctype="multipart/form-data" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="file" name="map_reference" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required><button name="action" value="upload_map_reference">Install original map</button></form><small>PHP upload limit: <?=e(ini_get('upload_max_filesize'))?> · request limit: <?=e(ini_get('post_max_size'))?></small></section></div>
<div class="studio-page" id="studio-import"><a class="studio-back" href="admin.php">‹ Control panel</a><?php if($dbError):?><p class="panel error">Database unavailable.</p><?php else:?><section class="panel" id="content-import"><h2>Curated content import</h2><p>Göç Randevu · Official directory link + four-language address and appointments guide. Existing articles are not overwritten. The article enters review; no public article or group message is published automatically.</p><form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><button name="action" value="import_goc_bundle">Import Göç Randevu</button></form><h3>Student guides · 28 drafts</h3><p>Four-language drafts only; existing slugs are preserved. Check every source and translation before publication.</p><form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><label>Confirm Studio password<input type="password" name="password" required maxlength="128" autocomplete="current-password"></label><button name="action" value="import_student_guides">Import 28 guides into review</button></form></section><?php endif;?></div>
<div class="studio-page<?=isset($_GET['article'])?' is-default':''?>" id="studio-articles"><a class="studio-back" href="admin.php">‹ Control panel</a><?php if($dbError):?><p class="panel error">Database unavailable.</p><?php else:?><?php try{require $root.'/src/studio-editor.php';studioRenderEditor($db,$categories);}catch(Throwable $ex){echo '<p class="panel error">Editor unavailable.</p>';}?><?php endif;?></div>
<div class="studio-page<?=isset($_GET['review'])&&!isset($_GET['article'])?' is-default':''?>" id="studio-reviews"><a class="studio-back" href="admin.php">‹ Control panel</a><?php if($dbError):?><p class="panel error">Database unavailable.</p><?php else:?><?php try{require $root.'/src/studio-review.php';studioRenderReview($db);}catch(Throwable $ex){echo '<p class="panel error">Review workspace unavailable.</p>';}?><?php endif;?></div>
<div class="studio-page" id="studio-source-page"><a class="studio-back" href="admin.php">‹ Control panel</a><h2 id="studio-sources">Enabled categories & sources</h2><?php if($dbError):?><p class="panel error">Database unavailable.</p><?php else:?><?php foreach($categories as $c):?><details><summary><?=e($c['icon'].' '.$c['title']['en'])?> · <?=count($c['sources'])?> sources</summary><p><?=e($c['id'].' · '.$c['audience'].' · '.$c['review_status'])?></p><dl><?php foreach(LANGUAGES as $l):?><dt><?=e(strtoupper($l))?></dt><dd dir="auto"><?=e($c['title'][$l])?></dd><?php endforeach;?></dl><?php foreach($c['sources'] as $s):?><p><?=e($s['name'])?><br><span class="source"><?=e($s['url'])?></span></p><?php endforeach;?></details><?php endforeach;?><?php endif;?></div></div></div><footer>Manual verification and publication workspace. Scheduled facts require explicit test configuration and CLI cron.</footer><?php endif;?></main></body></html>
