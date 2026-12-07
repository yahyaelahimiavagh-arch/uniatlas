<?php
declare(strict_types=1);
require __DIR__.'/../src/native-telegram.php';require __DIR__.'/../src/native-extras.php';
function expect($v,$label){if(!$v)throw new RuntimeException($label);echo "PASS $label\n";}
$root=sys_get_temp_dir().'/ua-extra-'.bin2hex(random_bytes(8));mkdir($root,0700);
try{
    $now=new DateTimeImmutable('2026-12-07 09:00:00',new DateTimeZone('Europe/Istanbul'));
    expect(uaExtraRemind($root,123,'2026-12-08','fa',$now)==='saved','opt in reminder');
    expect(uaExtraRemind($root,123,'2026-12-08','fa',$now)==='exists','no duplicate reminder');
    expect(uaExtraRemind($root,123,'2026-12-07','fa',$now)==='invalid_date','future only');
    expect(uaExtraReminderTake($root,$now)===null,'not due');
    expect(uaExtraReminderTake($root,$now->modify('+1 day'))===[123,'2026-12-08','fa'],'due once');
    expect(uaExtraReminderTake($root,$now->modify('+1 day'))===null,'no duplicate send');
    uaExtraRemind($root,123,'2026-12-09','en',$now);uaExtraReminders($root,123,true);
    expect(uaExtraReminders($root,123)===[],'cancel all');
    expect(uaExtraLocale($root,123,'en')==='en','language fallback');
    expect(uaExtraLocale($root,123,'en','ru')==='ru'&&uaExtraLocale($root,123,'en')==='ru','private Russian language preference');
    expect(uaExtraLocaleSet($root,123,'ru')&&uaExtraLocale($root,123,'en')==='ru','explicit Russian write persists');
    expect(!uaExtraLocaleSet($root,123,'invalid'),'invalid locale rejected');
    expect(!uaExtraLocaleSet($root.'/missing',123,'ru'),'unavailable state never reports saved');
    expect(uaExtraLocaleReset($root,123)&&uaExtraLocale($root,123,'en')==='en','language preference deleted');
    expect(uaExtraRemind($root,123,'2026-12-08','ru',$now)==='saved','Russian reminder');
    expect(uaExtraReminderTake($root,$now->modify('+1 day'))===[123,'2026-12-08','ru'],'Russian reminder delivery');
    $calls=0;$create=function($name)use(&$calls){$calls++;return ['message_thread_id'=>42];};
    expect(uaExtraTopic($root,123,'study',$create)===42&&uaExtraTopic($root,123,'study',$create)===42&&$calls===1,'idempotent topic');
    uaExtraMetric($root,'start','2026-12-07');uaExtraMetric($root,'start','2026-12-07');
    expect(uaExtraMetrics($root,'2026-12-07')===['start'=>2],'aggregate count');
    $token='123:abc';$ts=1796634000;$fields=['auth_date'=>(string)$ts,'user'=>'{"id":123}'];ksort($fields);
    $check="auth_date=$ts\nuser=".$fields['user'];$fields['hash']=hash_hmac('sha256',$check,hash_hmac('sha256',$token,'WebAppData',true));
    $raw=http_build_query($fields);
    expect(uaExtraInitUser($raw,$token,$ts)===123,'signed init data');
    expect(uaExtraInitUser($raw,$token,$ts+3601)===null,'stale signature');
    expect(uaExtraInitUser($raw.'&user=%7B%7D',$token,$ts)===null,'duplicate field rejected');
    expect(uaExtraInitUser(str_replace('123','124',$raw),$token,$ts)===null,'tamper rejected');
    expect(uaExtraShareRate($root,123,$token,$ts)&&!uaExtraShareRate($root,123,$token,$ts+1),'rate limit');
}finally{foreach(glob($root.'/*')?:[] as $p)unlink($p);rmdir($root);}
