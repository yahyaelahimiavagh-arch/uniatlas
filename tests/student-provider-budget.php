<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-provider-budget.php';
function pb_assert(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$now=strtotime('2026-12-08T00:00:00Z');$next=strtotime('2027-01-01T00:00:00Z');
$s=[];
for($i=0;$i<100;$i++)pb_assert(ua_student_provider_budget_decision($s,$now),'monthly allowance');
pb_assert(!ua_student_provider_budget_decision($s,$now),'cap');
pb_assert(ua_student_provider_budget_decision($s,$next)&&$s['count']===1,'UTC month rollover');
pb_assert(!ua_student_provider_budget_decision($s,$now),'clock rollback');
$bad=['month'=>'2026-12','count'=>-1];pb_assert(!ua_student_provider_budget_decision($bad,$now),'invalid state');
$parent=sys_get_temp_dir().'/ua-budget-'.bin2hex(random_bytes(8));$root=$parent.'/uniatlas_private';$dir=$root.'/student-auth-runtime';mkdir($dir,0700,true);chmod($dir,0700);
try{
    pb_assert(!ua_student_provider_budget_charge($root,$now),'missing state denied');
    $file=$dir.'/provider-budget.json';
    file_put_contents($file,json_encode(['month'=>'2026-12','count'=>99]));chmod($file,0600);
    pb_assert(ua_student_provider_budget_charge($root,$now),'last allowance');
    pb_assert(!ua_student_provider_budget_charge($root,$now),'persistent cap');
    pb_assert(ua_student_provider_budget_charge($root,$next),'persistent rollover');
    file_put_contents($file,'broken');pb_assert(!ua_student_provider_budget_charge($root,$next),'corrupt state denied');
    file_put_contents($file,'{}');pb_assert(!ua_student_provider_budget_charge($root,$next),'empty state denied');
}finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);rmdir($root);rmdir($parent);}
echo "Student provider budget fixtures passed; external project quota not tested\n";
