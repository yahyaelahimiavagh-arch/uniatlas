<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-accounts.php';
function ua_test_student(bool $ok,string $m):void{if(!$ok)throw new RuntimeException($m);}
ua_test_student(ua_student_email(' Student@Example.COM ') === 'student@example.com','email canonicalization');
foreach(['','bad','a@b','x@y.com'."\n".'z','<a>@example.org'] as $bad)ua_test_student(ua_student_email($bad)===null,'invalid email');
ua_test_student(!ua_student_password_valid('short'),'short password');
ua_test_student(!ua_student_password_valid(str_repeat('a',1025)),'bounded password');
ua_test_student(!ua_student_password_valid(str_repeat('a',20)."\0"),'NUL rejected');
ua_test_student(ua_student_password_valid(str_repeat('آ',15)),'Unicode password');
if(defined('PASSWORD_ARGON2ID')){
    $pw='fixture-only passphrase 1234';$hash=ua_student_password_hash($pw);
    ua_test_student($hash!==$pw&&password_verify($pw,$hash)&&!password_verify('wrong',$hash),'password hash and verification');
    ua_test_student(password_get_info($hash)['algoName']==='argon2id','argon2id');
}else{echo "Argon2id unavailable on CI; live host supports it; hash fixture skipped\n";}
$a=ua_student_secret();$b=ua_student_secret();
ua_test_student($a!==$b&&strlen($a)===64&&strlen(ua_student_digest($a))===32,'random secret and hash');
$rejected=false;try{ua_student_digest('invalid');}catch(InvalidArgumentException $e){$rejected=true;}
ua_test_student($rejected,'invalid secret rejected');
$schema=ua_student_schema();
ua_test_student(array_keys($schema)===['ua_student_accounts','ua_student_identities','ua_student_sessions','ua_student_email_actions'],'isolated schema');
foreach($schema as $name=>$spec)ua_test_student(str_starts_with($spec['sql'],'CREATE TABLE IF NOT EXISTS '.$name.' (')&&str_contains($spec['sql'],'ENGINE=InnoDB'),'create-only');
ua_test_student(str_contains($schema['ua_student_accounts']['sql'],'UNIQUE KEY uq_ua_student_email (email)'),'unique email');
ua_test_student(str_contains($schema['ua_student_identities']['sql'],'PRIMARY KEY (provider,subject)'),'stable provider identity');
echo "Student account foundation: local fixtures passed; live database integration pending\n";
