<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-google-identity.php';
function gi_assert(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$now=1760000000;$client='123-fixture.apps.googleusercontent.com';
$c=ua_student_google_challenge($now);$nonce=$c['nonce'];$s=['ua_google_challenge'=>$c];
gi_assert(ua_student_google_consume_challenge($s,'csrf','wrong',$now)===null,'CSRF mismatch');
gi_assert(ua_student_google_consume_challenge($s,'csrf','csrf',$now)===$nonce,'valid challenge');
gi_assert(ua_student_google_consume_challenge($s,'csrf','csrf',$now)===null,'replay denied');
$s=['ua_google_challenge'=>$c];gi_assert(ua_student_google_consume_challenge($s,'csrf','csrf',$now+301)===null,'expired challenge');
$claims=['iss'=>'https://accounts.google.com','aud'=>$client,'sub'=>'123456789','email'=>'Test@gmail.com','email_verified'=>true,'nonce'=>$nonce,'iat'=>$now-10,'exp'=>$now+3500];
$good=ua_student_google_identity_claims($claims,$client,$nonce,$now);
gi_assert($good===['provider'=>'google','subject'=>'123456789','email'=>'test@gmail.com','email_authoritative'=>true],'identity projection');
foreach(['iss'=>'bad','aud'=>'bad','azp'=>'bad','sub'=>'','nonce'=>str_repeat('0',64),'iat'=>$now-601,'exp'=>$now,'email_verified'=>false,'email'=>'invalid'] as $key=>$value){
    $bad=$claims;$bad[$key]=$value;
    gi_assert(ua_student_google_identity_claims($bad,$client,$nonce,$now)===null,'deny '.$key);
}
$third=$claims;$third['email']='test@example.org';
gi_assert(ua_student_google_identity_claims($third,$client,$nonce,$now)['email_authoritative']===false,'third-party email not authoritative');
$third['hd']='example.org';gi_assert(ua_student_google_identity_claims($third,$client,$nonce,$now)['email_authoritative']===true,'matching Workspace domain');
gi_assert(ua_student_google_verify_identity('/not-a-private-root','invalid',$nonce,$now)===null,'reject malformed credential offline');
echo "Google identity fixtures passed; cryptographic and live integration tests pending\n";
