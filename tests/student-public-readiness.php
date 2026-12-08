<?php
declare(strict_types=1);
require dirname(__DIR__).'/tools/ua-public-account-readiness.php';
function pr_assert(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
$p=['enabled'=>true,'max_accounts'=>100];
pr_assert(ua_student_public_policy($p)===$p,'explicit bounded policy');
foreach([[],['enabled'=>false]+$p,['max_accounts'=>0]+$p,['max_accounts'=>101]+$p,['max_accounts'=>'100']+$p,['extra'=>true]+$p] as $bad)pr_assert(ua_student_public_policy($bad)===null,'malformed policy rejected');
$i=['provider'=>'google','subject'=>'fixture','email'=>'fixture@gmail.com','email_authoritative'=>true];
pr_assert(ua_student_public_identity($i),'verified shape');
foreach([null,['email_authoritative'=>false]+$i,['email'=>'UPPER@gmail.com']+$i,['subject'=>'']+$i,['provider'=>'other']+$i] as $bad)pr_assert(!ua_student_public_identity($bad),'invalid identity');
$now=strtotime('2026-12-08T00:00:00Z');
pr_assert(ua_student_budget_summary(['month'=>'2026-12','count'=>100],$now)['remaining']===0,'exhausted budget');
pr_assert(ua_student_budget_summary(['month'=>'2026-11','count'=>100],$now)['remaining']===100,'new UTC month');
foreach([[],['month'=>'2027-01','count'=>0],['month'=>'2026-12','count'=>101],['month'=>'2026-12','count'=>-1]] as $bad)pr_assert(ua_student_budget_summary($bad,$now)===null,'invalid budget state');
$report=ua_student_public_readiness('/nonexistent-fixture');
pr_assert($report['public_registration']==='disabled'&&$report['writes']===false&&$report['external_requests']===false&&$report['database']===null,'fail closed report');
echo "Public readiness offline fixtures passed\n";
