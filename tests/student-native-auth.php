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
$noAzp=$claims;unset($noAzp['azp']);
na_assert(ua_student_native_verified_claims($noAzp,$web,$native,$now)===null,'azp required');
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
