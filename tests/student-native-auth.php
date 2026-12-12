<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-native-auth.php';
function na_assert(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$now=1760000000;
$web='123-web.apps.googleusercontent.com';
$app='123-android.apps.googleusercontent.com';
$native=['enabled'=>true,'authorized_clients'=>[$app]];
na_assert(ua_student_native_policy([])===null,'disabled by default');
na_assert(ua_student_native_policy(['enabled'=>false,'authorized_clients'=>[$app]])===null,'off');
na_assert(ua_student_native_policy(['enabled'=>true,'authorized_clients'=>['bad']])===null,'invalid client');
na_assert(ua_student_native_load('/not-a-private-root')===null,'missing config');
$claims=['iss'=>'https://accounts.google.com','aud'=>$web,'azp'=>$app,'sub'=>'123456789',
    'email'=>'Test@gmail.com','email_verified'=>true,'iat'=>$now-10,'exp'=>$now+3500];
na_assert(ua_student_native_verified_claims($claims,$web,$native,$now)===
    ['provider'=>'google','subject'=>'123456789','email'=>'test@gmail.com','email_authoritative'=>true],'same subject projection');
foreach(['aud'=>$app,'azp'=>$web,'iss'=>'bad','email_verified'=>false,'exp'=>$now,'iat'=>$now-601,'sub'=>'','email'=>'test@example.org'] as $key=>$value){
    $bad=$claims;$bad[$key]=$value;
    na_assert(ua_student_native_verified_claims($bad,$web,$native,$now)===null,'reject '.$key);
}
na_assert(ua_student_native_verified_claims($claims,$web,['enabled'=>true,'authorized_clients'=>[$app,$web]],$now)===null,'web ID not native presenter');
na_assert(ua_student_native_verified_claims($claims,$web,$native,$claims['exp'])===null,'expiry at verification');
$noAzp=$claims;unset($noAzp['azp']);
na_assert(ua_student_native_verified_claims($noAzp,$web,$native,$now)===null,'azp required');
$fresh=array_replace($claims,['auth_time'=>$now-20,'picture'=>'https://lh3.googleusercontent.com/a-/fixture=s96-c']);
na_assert(ua_student_native_sensitive_claims($claims,$web,$native,$now,$now-30,'delete')===null,'fresh token not fresh authentication');
na_assert(ua_student_native_sensitive_claims($fresh,$web,$native,$now,$now-10,'delete')===null,'authentication before challenge');
na_assert(ua_student_native_sensitive_claims($fresh,$web,$native,$now,$now-181,'delete')===null,'sensitive deadline');
na_assert(ua_student_native_sensitive_claims($fresh,$web,$native,$now,$now-30,'delete')===ua_student_native_verified_claims($claims,$web,$native,$now),'delete no picture');
na_assert(ua_student_native_sensitive_claims($fresh,$web,$native,$now,$now-30,'avatar')['picture']===$fresh['picture'],'verified picture');
na_assert(ua_student_native_sensitive_claims(array_replace($fresh,['picture'=>'https://other.example/a']),$web,$native,$now,$now-30,'avatar')===null,'untrusted picture');
$verifier=str_repeat('a',43);
$proof=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
$state=ua_student_native_challenge($proof,$now);
na_assert(is_array($state)&&ua_student_native_take($state,$verifier,$now),'valid proof');
na_assert(!ua_student_native_take($state,$verifier,$now),'replay rejected');
$state=ua_student_native_challenge($proof,$now);
na_assert(!ua_student_native_take($state,str_repeat('b',43),$now)&&$state===[],'wrong proof consumed');
$state=ua_student_native_challenge($proof,$now);
na_assert(!ua_student_native_take($state,$verifier,$now+301),'expired proof');
echo "Native identity and handoff proof fixtures passed; no live authentication enabled\n";

$settings=['web'=>['project_id'=>UA_STUDENT_GOOGLE_PROJECT,'client_id'=>$web,
    'client_secret'=>str_repeat('s',32)]];
$form=ua_student_native_token_form($settings,'4/fixture-code');
na_assert($form!==null&&$form['grant_type']==='authorization_code'&&$form['redirect_uri']==='','fixed exchange fields');
na_assert(ua_student_native_token_form($settings,"code\nnext")===null,'invalid code');
na_assert(ua_student_native_token_form($settings,str_repeat('x',4097))===null,'oversized code');
na_assert(ua_student_native_token_form([], 'code')===null,'invalid settings');
$reply=json_encode(['id_token'=>'abc.def.ghi','access_token'=>'discard','refresh_token'=>'discard']);
na_assert(ua_student_native_token_reply(200,$reply)==='abc.def.ghi','only ID token returned');
na_assert(ua_student_native_token_reply(400,$reply)===null,'error response');
na_assert(ua_student_native_token_reply(200,'{"id_token":"bad"}')===null,'invalid JWT');
na_assert(ua_student_native_token_reply(200,str_repeat('x',65537))===null,'oversized reply');
na_assert(ua_student_native_exchange('/not-a-private-root','4/fixture-code',$now)===null,'no private config no exchange');
echo "Native exchange request and response fixtures passed; live code exchange pending\n";
