<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-native-handoff.php';
function nh_assert(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$now=time();$policy=str_repeat('a',64);$verifier=str_repeat('b',43);
$proof=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
$state=[];$handle=ua_native_handoff_create($state,$proof,$policy,$now);
nh_assert(is_string($handle)&&isset($state[hash('sha256',$handle)])&&!isset($state[$handle]),'hashed handle');
nh_assert(ua_native_handoff_take($state,$handle,$verifier,$policy,$now),'valid');
nh_assert(!ua_native_handoff_take($state,$handle,$verifier,$policy,$now),'replay');
$handle=ua_native_handoff_create($state,$proof,$policy,$now);
nh_assert(!ua_native_handoff_take($state,$handle,str_repeat('c',43),$policy,$now)&&$state===[],'wrong proof consumed');
$handle=ua_native_handoff_create($state,$proof,$policy,$now);
nh_assert(!ua_native_handoff_take($state,$handle,$verifier,str_repeat('f',64),$now),'changed policy');
$handle=ua_native_handoff_create($state,$proof,$policy,$now);
nh_assert(!ua_native_handoff_take($state,$handle,$verifier,$policy,$now+301)&&$state===[],'expiry');
nh_assert(ua_native_handoff_state(['bad'=>[]],$now)===null,'corrupt state');
for($i=0;$i<UA_NATIVE_HANDOFF_MAX;$i++)nh_assert(is_string(ua_native_handoff_create($state,$proof,$policy,$now)),'bounded create');
nh_assert(ua_native_handoff_create($state,$proof,$policy,$now)===null,'capacity');
nh_assert(is_string(ua_native_handoff_create($state,$proof,$policy,$now+301))&&count($state)===1,'cleanup expiry');

$base=sys_get_temp_dir().'/ua-native-test-'.bin2hex(random_bytes(8));
$root=$base.'/uniatlas_private';$dir=$root.'/student-auth-runtime';
mkdir($dir,0700,true);
try{
    $handle=ua_native_handoff_transaction($root,static function(array &$s)use($proof,$policy,$now){return ua_native_handoff_create($s,$proof,$policy,$now);});
    nh_assert(is_string($handle),'persistent create');
    $consume=static function(array &$s)use($handle,$verifier,$policy,$now){return ua_native_handoff_take($s,$handle,$verifier,$policy,$now);};
    nh_assert(ua_native_handoff_transaction($root,$consume)===true,'persistent consume');
    nh_assert(ua_native_handoff_transaction($root,$consume)===false,'persistent replay');
    $lock=fopen($dir.'/native-handoff.lock','c+b');flock($lock,LOCK_EX);
    try{nh_assert(ua_native_handoff_transaction($root,$consume)===null,'lock contention');}
    finally{flock($lock,LOCK_UN);fclose($lock);}
    file_put_contents($dir.'/native-handoff.json','broken');
    nh_assert(ua_native_handoff_transaction($root,$consume)===null,'corrupt file denied');
}finally{
    foreach(glob($dir.'/*')?:[] as $file)unlink($file);
    rmdir($dir);rmdir($root);rmdir($base);
}
$identity=['provider'=>'google','subject'=>'123','email'=>'test@gmail.com','email_authoritative'=>true];
$pilot=['emails'=>['test@gmail.com']];$risk=['require_stepup'=>false];
nh_assert(ua_native_risk_decision($identity,$pilot,$risk,1)==='eligible','normal smart risk');
nh_assert(ua_native_risk_decision($identity,$pilot,$risk,10)==='step_up_required','peer pressure');
nh_assert(ua_native_risk_decision($identity,$pilot,$risk,15)==='denied','peer cap');
nh_assert(ua_native_risk_decision($identity,$pilot,['require_stepup'=>true],1)==='step_up_required','forced stepup');
nh_assert(ua_native_risk_decision($identity,$pilot+['trial'=>['force_stepup'=>true,'email'=>'test@gmail.com']],$risk,1)==='step_up_required','trial stepup');
nh_assert(ua_native_risk_decision($identity,$pilot,null,1)==='denied','missing risk');
nh_assert(ua_native_risk_decision(null,$pilot,$risk,1)==='denied','unverified identity');
nh_assert(UA_NATIVE_HANDOFF_READY===false,'release gate closed');
echo "Native handoff persistence, replay and risk fixtures passed; issuance disabled\n";

// Staged browser boundary: the app login gate stays closed.
$server=['HTTP_HOST'=>UA_STUDENT_GOOGLE_HOST,'HTTPS'=>'on','REQUEST_METHOD'=>'POST',
    'HTTP_ORIGIN'=>'https://'.UA_STUDENT_GOOGLE_HOST,'CONTENT_TYPE'=>'application/json; charset=utf-8'];
nh_assert(ua_native_stepup_browser_transport($server),'canonical browser transport');
foreach(['HTTP_ORIGIN'=>'https://evil.invalid','HTTP_HOST'=>'evil.invalid','HTTPS'=>'off',
    'REQUEST_METHOD'=>'GET','CONTENT_TYPE'=>'text/plain','HTTP_AUTHORIZATION'=>'Bearer fixture'] as $k=>$v){
    nh_assert(!ua_native_stepup_browser_transport(array_replace($server,[$k=>$v])),'reject browser transport '.$k);
}
$h=str_repeat('a',64);$fp=str_repeat('b',64);$d=$now+300;$s=['web_challenge'=>'preserve'];
nh_assert(ua_native_stepup_browser_parse(json_encode(['action'=>'challenge','handle'=>$h]))!==null,'browser challenge envelope');
$csrf=ua_native_stepup_browser_challenge($s,$h,$fp,$d,$now);
nh_assert(is_string($csrf)&&$s['native_stepup_browser']['csrf']!==$csrf,'hashed browser csrf');
$p=['action'=>'approve','handle'=>$h,'csrf'=>$csrf,'captcha'=>'fixture'];
nh_assert(ua_native_stepup_browser_parse(json_encode($p))===$p,'browser approve envelope');
nh_assert(ua_native_stepup_browser_parse(json_encode($p+['policy'=>$fp]))===null,'no client policy');
nh_assert(ua_native_stepup_browser_parse(json_encode(array_replace($p,['captcha'=>'bad token'])))===null,'reject malformed captcha');
nh_assert(ua_native_stepup_browser_take($s,$h,$fp,$csrf,$d,$now)&&$s===['web_challenge'=>'preserve'],'consume browser csrf only');
nh_assert(!ua_native_stepup_browser_take($s,$h,$fp,$csrf,$d,$now),'browser csrf replay');
foreach([['handle',str_repeat('c',64)],['policy',str_repeat('c',64)],['csrf',str_repeat('c',64)],['deadline',$d-1],['now',$now+121],['now',$now-1]] as [$k,$v]){
    $csrf=ua_native_stepup_browser_challenge($s,$h,$fp,$d,$now);
    $a=array_replace(['handle'=>$h,'policy'=>$fp,'csrf'=>$csrf,'deadline'=>$d,'now'=>$now],[$k=>$v]);
    nh_assert(!ua_native_stepup_browser_take($s,$a['handle'],$a['policy'],$a['csrf'],$a['deadline'],$a['now']),'reject browser binding '.$k);
    nh_assert(!isset($s['native_stepup_browser']),'failed browser proof consumed');
}
nh_assert(ua_native_stepup_browser_challenge($s,$h,$fp,$now+301,$now)===null,'invalid handoff deadline');
$old=ua_native_stepup_browser_challenge($s,$h,$fp,$d,$now);
$new=ua_native_stepup_browser_challenge($s,$h,$fp,$d,$now);
nh_assert($old!==$new&&!ua_native_stepup_browser_take($s,$h,$fp,$old,$d,$now),'replaced csrf denied');
echo "Staged browser transport and one-time CSRF fixtures passed\n";

// Server-side approval transport shares the original handoff lock and lifetime.
$state=[];$key=str_repeat('e',64);$handle=ua_native_handoff_create($state,$proof,$policy,$now);
$deadline=$now+300;$receipt='s1.'.$now.'.'.ua_native_stepup_mac($handle,$policy,$deadline,$now,$key);
nh_assert(ua_native_stepup_status($state,$handle,$verifier,$policy,$now,$key)===false,'pending approval status');
nh_assert(ua_native_stepup_publish($state,$handle,$policy,$receipt,$now,$key),'publish approval');
nh_assert(ua_native_stepup_status($state,$handle,$verifier,$policy,$now,$key)===true,'proof-bound approved status');
nh_assert(ua_native_stepup_status($state,$handle,str_repeat('c',43),$policy,$now,$key)===null,'status wrong verifier');
nh_assert(ua_native_stepup_status($state,$handle,$verifier,str_repeat('f',64),$now,$key)===null,'status wrong policy');
nh_assert(!ua_native_stepup_publish($state,$handle,$policy,$receipt,$now,$key),'no overwrite of valid approval');
nh_assert(ua_native_stepup_status($state,$handle,$verifier,$policy,$now+121,$key)===false,'expired approval status');
nh_assert(ua_native_login_consume($state,$handle,$verifier,$policy,$now)===['deadline'=>$deadline,'receipt'=>$receipt],'consume proof and approval together');
nh_assert(ua_native_login_consume($state,$handle,$verifier,$policy,$now)===null,'approval cannot replay');
nh_assert(!ua_native_stepup_publish($state,$handle,$policy,$receipt,$now,$key),'no approval after consume');
echo "Server-side native approval transport fixtures passed\n";
