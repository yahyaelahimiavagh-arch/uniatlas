<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-native-session.php';
function ns_assert(bool $value,string $label):void{if(!$value)throw new RuntimeException($label);}
$key=str_repeat('1',64);$token=str_repeat('2',64);
$bearer=ua_student_native_bearer($token,$key);
ns_assert(is_string($bearer)&&ua_student_native_unwrap('Bearer '.$bearer,$key)===$token,'native envelope');
ns_assert(ua_student_native_unwrap('Bearer '.$token,$key)===null,'raw browser token rejected');
ns_assert(ua_student_native_unwrap('Bearer '.$bearer,str_repeat('3',64))===null,'wrong key');
ns_assert(ua_student_native_unwrap('Bearer '.substr($bearer,0,-1).'z',$key)===null,'tampered envelope');
ns_assert(ua_student_native_bearer('bad',$key)===null,'bad token');
ns_assert(strlen(ua_student_native_digest($token))===32,'native digest length');
ns_assert(ua_student_native_digest($token)!==ua_student_session_digest_or_null($token),'distinct digest domain');
ns_assert(ua_student_native_digest($token)===hash('sha256','ua-native-session-v1:'.$token,true),'exact domain digest contract');
ns_assert(ua_student_session_digest_or_null($token)===hash('sha256',$token,true),'browser digest unchanged');
ns_assert(ua_student_native_digest('invalid')===null,'invalid native secret');
$pilot=['emails'=>['pilot@gmail.com'],'public'=>['enabled'=>true,'enrollment_open'=>true,'max_accounts'=>null]];
ns_assert(ua_student_native_account_allowed(['email'=>'pilot@gmail.com'],$pilot),'allowlisted native session');
ns_assert(!ua_student_native_account_allowed(['email'=>'other@gmail.com'],$pilot),'public web account not native pilot');
ns_assert(!ua_student_native_account_allowed(['email'=>'pilot@gmail.com'],array_replace($pilot,['emails'=>['other@gmail.com']])),'removed pilot account denied');
ns_assert(!ua_student_native_account_allowed(null,$pilot),'missing account denied');
ns_assert(!ua_student_native_account_allowed(['email'=>'PILOT@gmail.com'],$pilot),'noncanonical email denied');
foreach(['sessions_list','sessions_revoke_others','sessions_revoke_all'] as $action){
    ns_assert(ua_student_native_request(json_encode(['action'=>$action]))===['action'=>$action],'session management action');
    ns_assert(ua_student_native_request(json_encode(['action'=>$action,'account_id'=>'other']))===null,'no caller-selected account');
}
ns_assert(ua_student_native_request('{"action":"profile_name","display_name":"Test"}')!==null,'native display name');
ns_assert(ua_student_native_request('{"action":"profile_name","display_name":"<b>"}')===null,'invalid name');
ns_assert(ua_student_native_request('{"action":"academic_get","account_id":"other"}')===null,'no target account');
ns_assert(ua_student_native_request('{"action":"academic_save","profile":{"university_id":null,"program_name":null,"degree_level":"admin","preferred_locale":null}}')===null,'invalid degree');
foreach(['account_export','avatar_get','avatar_remove'] as $action){
    ns_assert(ua_student_native_request(json_encode(['action'=>$action]))===['action'=>$action],'native privacy action');
    ns_assert(ua_student_native_request(json_encode(['action'=>$action,'account_id'=>'other']))===null,'no target account');
}
ns_assert(ua_student_native_request('{"action":"avatar_remove","avatar_url":"https://example.org"}')===null,'no arbitrary avatar');
ns_assert(ua_student_native_request('{"action":"delete_account"}')===null,'no unverified deletion');
$tk=['check'=>[0],'budget'=>array_fill(0,7,0),'saved'=>[],'dates'=>[]];
ns_assert(ua_student_native_request('{"action":"toolkit_get"}')===['action'=>'toolkit_get'],'toolkit read');
ns_assert(ua_student_native_request(json_encode(['action'=>'toolkit_save','revision'=>null,'snapshot'=>$tk]))!==null,'toolkit first copy');
ns_assert(ua_student_native_request(json_encode(['action'=>'toolkit_save','revision'=>'bad','snapshot'=>$tk]))===null,'invalid revision');
ns_assert(ua_student_native_request(json_encode(['action'=>'toolkit_save','revision'=>null,'snapshot'=>$tk,'account_id'=>'other']))===null,'no client account selection');
$large=$tk;for($i=0;$i<80;$i++)$large['saved'][]=['path'=>'article/fixture-'.$i,'title'=>str_repeat('x',130)];
$largeRaw=json_encode(['action'=>'toolkit_save','revision'=>null,'snapshot'=>$large]);
ns_assert(strlen($largeRaw)>8192&&ua_student_native_request($largeRaw)!==null,'valid larger toolkit body');
ns_assert(ua_student_native_request(str_repeat(' ',9000).'{"action":"status"}')===null,'other actions retain bound');
ns_assert(ua_student_native_request(str_repeat(' ',32769))===null,'hard request bound');
$server=['REQUEST_METHOD'=>'POST','HTTP_HOST'=>UA_STUDENT_GOOGLE_HOST,'HTTPS'=>'on','CONTENT_TYPE'=>'application/json'];
ns_assert(ua_student_native_transport($server,[]),'native transport');
foreach(['HTTP_ORIGIN'=>'https://'.UA_STUDENT_GOOGLE_HOST,'HTTP_COOKIE'=>'x=y','HTTPS'=>'off','HTTP_HOST'=>'evil.example','REQUEST_METHOD'=>'GET','CONTENT_TYPE'=>'text/plain'] as $k=>$v){
    $bad=$server;$bad[$k]=$v;ns_assert(!ua_student_native_transport($bad,[]),'reject '.$k);
}
ns_assert(!ua_student_native_transport($server,['x'=>'y']),'no cookies');
foreach(['{"action":"login"}','{"action":"status","email":"someone@example.org"}','{"action":"status","token":"abc"}','[]','{}'] as $body)
    ns_assert(ua_student_native_request($body)===null,'reject request');
ns_assert(ua_student_native_session_dispatch('/not-a-private-root',$server,[],'{"action":"capabilities"}')===[200,['version'=>'1','login_enabled'=>false,'sensitive_enabled'=>false]],'closed login gate');
ns_assert(ua_student_native_session_dispatch('/not-a-private-root',$server,[],'{"action":"status"}')[0]===503,'no private policy');
$purposeContext=['fixture'=>true];$accountId=str_repeat('a',32);
$binding=ua_native_sensitive_binding($purposeContext,$token,$accountId,'delete');
$otherPurpose=ua_native_sensitive_binding($purposeContext,$token,$accountId,'avatar');
$otherToken=ua_native_sensitive_binding($purposeContext,str_repeat('3',64),$accountId,'delete');
$otherAccount=ua_native_sensitive_binding($purposeContext,$token,str_repeat('b',32),'delete');
ns_assert(count(array_unique([$binding,$otherPurpose,$otherToken,$otherAccount]))===4,'purpose session account bound');
$now=time();$verifier=str_repeat('a',43);
$proof=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
foreach([$otherPurpose,$otherToken,$otherAccount,hash('sha256','login')] as $wrong){
    $s=[];$h=ua_native_handoff_create($s,$proof,$binding,$now);
    ns_assert(ua_native_sensitive_take($s,$h,$verifier,$wrong,$now)===null&&$s===[],'wrong binding consumed');
}
$s=[];$h=ua_native_handoff_create($s,$proof,$binding,$now);
ns_assert(ua_native_sensitive_take($s,$h,$verifier,$binding,$now+181)===null,'sensitive expiry');
$s=[];$h=ua_native_handoff_create($s,$proof,$binding,$now);
ns_assert(ua_native_sensitive_take($s,$h,$verifier,$binding,$now)===$now,'valid sensitive handoff');
ns_assert(ua_native_sensitive_take($s,$h,$verifier,$binding,$now)===null,'sensitive replay');
ns_assert(ua_student_native_session_dispatch('/not-a-private-root',$server,[],json_encode(['action'=>'sensitive_challenge','purpose'=>'delete','proof'=>$proof]))===[503,['error'=>'sensitive_disabled']],'sensitive gate closed');
ns_assert(ua_student_native_request(json_encode(['action'=>'sensitive_challenge','purpose'=>'delete','proof'=>$proof,'account_id'=>$accountId]))===null,'caller account forbidden');
echo "Native bearer transport fixtures passed; no native login issuance or live API enabled\n";
