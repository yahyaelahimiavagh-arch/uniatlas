<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/student-sessions.php';
function ss_assert(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
ss_assert(ua_student_session_cookie_options(123)===['expires'=>123,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax'],'secure host-only cookie');
ss_assert(ua_student_session_digest_or_null('invalid')===null,'invalid token');
ss_assert(strlen(ua_student_session_digest_or_null(ua_student_secret()))===32,'digest');
// Never connect to production. This fixed database must be empty and disposable.
if(array_slice($argv,1)!==['--ci-mysql']){echo "Session offline fixtures passed\n";exit;}
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=ua_student_ci_fixture;charset=utf8mb4','ua_fixture','ci-fixture-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec("SET time_zone = '+00:00'");
ss_assert((int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()")->fetchColumn()===0,'disposable database required');
foreach(ua_student_schema() as $spec)$db->exec($spec['sql']);
$identity=['provider'=>'google','subject'=>'fixture-1','email'=>'fixture@gmail.com','email_authoritative'=>true];
$a=ua_student_google_account_session($db,$identity);
ss_assert(is_array($a)&&$a['expires_in']===604800,'session created');
$user=ua_student_session_account($db,$a['token']);
ss_assert($user!==null&&$user['email']===$identity['email'],'session lookup');
$stored=$db->query('SELECT digest FROM ua_student_sessions')->fetchColumn();
ss_assert($stored===ua_student_digest($a['token'])&&$stored!==$a['token'],'only hash stored');
$b=ua_student_google_account_session($db,$identity,$a['token']);
ss_assert(is_array($b)&&$b['token']!==$a['token']&&ua_student_session_account($db,$a['token'])===null,'rotation');
ss_assert(ua_student_session_account($db,$b['token'])['id']===$user['id'],'stable identity');
$collision=$identity;$collision['subject']='fixture-2';
ss_assert(ua_student_google_account_session($db,$collision)===null,'no automatic linking');
$changed=$identity;$changed['email']='other@gmail.com';
ss_assert(ua_student_google_account_session($db,$changed)===null,'no silent email change');
$external=['provider'=>'google','subject'=>'fixture-3','email'=>'test@example.org','email_authoritative'=>false];
ss_assert(ua_student_google_account_session($db,$external)===null,'external email requires separate proof');
$db->exec("UPDATE ua_student_accounts SET status='disabled'");
ss_assert(ua_student_session_account($db,$b['token'])===null&&ua_student_google_account_session($db,$identity)===null,'disabled account blocked');
$db->exec("UPDATE ua_student_accounts SET status='active'");
$db->exec("UPDATE ua_student_sessions SET expires_at=UTC_TIMESTAMP()");
ss_assert(ua_student_session_account($db,$b['token'])===null,'expired session');
$c=ua_student_google_account_session($db,$identity);
ss_assert(is_array($c),'fresh session');
ua_student_session_revoke($db,$c['token']);ua_student_session_revoke($db,$c['token']);
ss_assert(ua_student_session_account($db,$c['token'])===null,'idempotent logout');
ss_assert((int)$db->query('SELECT COUNT(*) FROM ua_student_accounts')->fetchColumn()===1,'no duplicate accounts');
echo "Disposable MySQL student account/session integration passed\n";
