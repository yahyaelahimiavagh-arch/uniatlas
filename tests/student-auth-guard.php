<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-auth-guard.php';
function ag_assert(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$now=1760000000;$a=str_repeat('a',64);$b=str_repeat('b',64);
$state=[];
for($i=0;$i<5;$i++)ag_assert(ua_student_guard_decision($state,$a,$now),'peer allowance');
ag_assert(!ua_student_guard_decision($state,$a,$now),'peer capped');
ag_assert(ua_student_guard_decision($state,$b,$now),'independent peer');
ag_assert(ua_student_guard_decision($state,$a,$now+60),'minute reset');
$state=[];
for($i=0;$i<60;$i++)ag_assert(ua_student_guard_decision($state,hash('sha256',(string)$i),$now),'global allowance');
ag_assert(!ua_student_guard_decision($state,$a,$now),'global minute cap');
$state=[];$start=intdiv($now,86400)*86400;
for($i=0;$i<200;$i++)ag_assert(ua_student_guard_decision($state,hash('sha256',(string)$i),$start+60*intdiv($i,50)),'daily allowance');
ag_assert(!ua_student_guard_decision($state,$a,$start+300),'global daily cap');
ag_assert(ua_student_guard_decision($state,$a,$start+86400),'daily reset');
$accountState=[];
for($i=0;$i<30;$i++)ag_assert(ua_student_guard_decision($accountState,$a,$now,'account'),'ordinary account request allowance');
ag_assert(!ua_student_guard_decision($accountState,$a,$now,'account'),'ordinary account per-minute cap');
ag_assert(ua_student_guard_decision($accountState,$a,$now+60,'account'),'ordinary account minute reset');
$bad=['minute'=>0];ag_assert(!ua_student_guard_decision($bad,$a,$now),'malformed state denied');
ag_assert(ua_student_guard_peer(['REMOTE_ADDR'=>'192.0.2.1','HTTP_X_FORWARDED_FOR'=>'192.0.2.2'])==='c0000201','ignore forwarded headers');
ag_assert(ua_student_guard_peer(['REMOTE_ADDR'=>'::ffff:192.0.2.1'])==='c0000201','mapped IPv4 normalization');
ag_assert(ua_student_guard_peer(['REMOTE_ADDR'=>'2001:db8:1:2::1'])===ua_student_guard_peer(['REMOTE_ADDR'=>'2001:db8:1:2::2']),'IPv6 prefix');
ag_assert(ua_student_guard_peer(['HTTP_X_FORWARDED_FOR'=>'192.0.2.1'])===null,'missing peer rejected');
$server=['REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://'.UA_STUDENT_GOOGLE_HOST];
$s=[];$c=ua_student_guard_new_challenge($s,$now);
ag_assert(ua_student_guard_take_challenge($s,['REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://other.example'],$c['csrf'],$now)===null,'foreign origin');
ag_assert(ua_student_guard_take_challenge($s,$server,str_repeat('0',64),$now)===null,'wrong CSRF');
ag_assert(ua_student_guard_take_challenge($s,$server,$c['csrf'],$now)===$c['nonce'],'valid challenge');
ag_assert(ua_student_guard_take_challenge($s,$server,$c['csrf'],$now)===null,'replay');
$c=ua_student_guard_new_challenge($s,$now);
ag_assert(ua_student_guard_take_challenge($s,$server,$c['csrf'],$now+301)===null,'expired');
$parent=sys_get_temp_dir().'/ua-guard-'.bin2hex(random_bytes(8));$root=$parent.'/uniatlas_private';$dir=$root.'/student-auth-runtime';
mkdir($dir,0700,true);
try{
    chmod($dir,0700);$peer=['REMOTE_ADDR'=>'192.0.2.9'];$key=str_repeat('k',32);
    for($i=0;$i<5;$i++)ag_assert(ua_student_guard_allow($root,$peer,$key,$now),'persistent allowance');
    ag_assert(!ua_student_guard_allow($root,$peer,$key,$now),'persistent cap');
    $raw=file_get_contents($dir.'/rate.json');
    ag_assert(!str_contains($raw,'192.0.2.9')&&!str_contains($raw,$key),'no raw peer or key');
    $lock=fopen($dir.'/rate.lock','c+b');flock($lock,LOCK_EX);
    try{ag_assert(!ua_student_guard_allow($root,$peer,$key,$now+60),'busy lock fails closed');}finally{flock($lock,LOCK_UN);fclose($lock);}
    ag_assert(ua_student_guard_allow($root,$peer,$key,$now+60),'persistent minute reset');
    file_put_contents($dir.'/rate.json','broken');
    ag_assert(!ua_student_guard_allow($root,$peer,$key,$now+120),'corrupt file fails closed');
    chmod($dir,0755);
    ag_assert(!ua_student_guard_allow($root,$peer,$key,$now+120),'unsafe directory denied');
}finally{chmod($dir,0700);foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);rmdir($root);rmdir($parent);}
echo "Student auth guard fixtures passed; web session acceptance pending\n";
