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

$pub=$p+['enrollment_open'=>true];
pr_assert(ua_student_public_settings($pub)===$pub,'bounded public settings');
pr_assert(ua_student_public_settings(['enrollment_open'=>false]+$pub)['enrollment_open']===false,'closed enrollment setting');
pr_assert(ua_student_public_settings(['enrollment_open'=>'true']+$pub)===null,'reject string enrollment flag');
pr_assert(UA_STUDENT_PUBLIC_HTTP_READY===true,'release supports explicit private activation');
$parent=sys_get_temp_dir().'/ua-public-latch-'.bin2hex(random_bytes(8));
mkdir($parent,0700);
try{
pr_assert(ua_student_public_load($parent)===null,'missing policy stays restricted');
file_put_contents($parent.'/student-public-settings.json',json_encode($pub));chmod($parent.'/student-public-settings.json',0600);
pr_assert(ua_student_public_load($parent)===$pub,'explicit valid private settings enable public mode');
$unlimited=['enabled'=>true,'max_accounts'=>null,'enrollment_open'=>true];
file_put_contents($parent.'/student-public-settings.json',json_encode($unlimited));
pr_assert(ua_student_public_load($parent)===$unlimited,'explicit null means no fixed account cap');
file_put_contents($parent.'/student-public-settings.json',json_encode(['enabled'=>true,'enrollment_open'=>true]));
pr_assert(ua_student_public_load($parent)===null,'missing max_accounts fails closed');
}finally{unlink($parent.'/student-public-settings.json');rmdir($parent);}
$restricted=['emails'=>['pilot@gmail.com']];
$public=$restricted+['public'=>$pub];
pr_assert(ua_student_account_scope(['email'=>'fixture@gmail.com'],$restricted)===[],'nonpilot denied');
pr_assert(ua_student_account_scope(['email'=>'fixture@gmail.com'],$public)===['fixture@gmail.com'],'only own email');
pr_assert(ua_student_account_scope(null,$public)===[],'guest has no scope');
pr_assert(ua_student_adaptive_identity_allowed($i,$restricted)===false&&ua_student_adaptive_identity_allowed($i,$public)===true,'identity scope follows mode');
pr_assert(!ua_student_adaptive_identity_allowed(['email_authoritative'=>false]+$i,$public),'public identity still needs verified email');

$ready=['pilot_config_valid'=>true,'provider_config_valid'=>true,'adaptive_config_valid'=>true,'runtime_valid'=>true,
 'constraints'=>['base_present'=>true,'academic_present'=>true,'extras_present'=>true,'cascade'=>array_fill(0,5,true),'unique'=>array_fill(0,4,true)],
 'provider_budget'=>['remaining'=>20],'database'=>['account_count'=>1]];
pr_assert(ua_student_rollout_blockers($ready)===[],'local preflight passes complete local conditions');
pr_assert(in_array('local_assessment_headroom',ua_student_rollout_blockers(['provider_budget'=>['remaining'=>19]]+$ready),true),'reserve assessments');
pr_assert(ua_student_rollout_blockers(['database'=>['account_count'=>10000]]+$ready)===[],'account total does not block launch');
pr_assert(in_array('account_count_unavailable',ua_student_rollout_blockers(['database'=>null]+$ready),true),'missing database count blocks launch');
pr_assert(in_array('database_constraints',ua_student_rollout_blockers(['constraints'=>null]+$ready),true),'missing constraint evidence');
pr_assert(!$report['local_preflight_pass']&&$report['public_http_latch']===true,'failed local preflight cannot activate');

pr_assert(ua_student_public_mode($restricted)==='pilot','pilot mode');
pr_assert(ua_student_public_mode($public)==='public_open','public mode');
pr_assert(ua_student_public_mode($restricted+['public'=>['enrollment_open'=>false]+$pub])==='public_closed','closed enrollment mode');
pr_assert(ua_student_public_mode($restricted+['public'=>['enabled'=>false]+$pub])==='pilot','invalid policy not public');

require_once dirname(__DIR__).'/tools/ua-public-account-launch.php';
$approval=['backup_restore'=>'fixture restore','peer_and_concurrency'=>'fixture peers','privacy_retention'=>'fixture policy','google_production'=>'fixture brand','disposable_trial'=>'fixture trial'];
pr_assert(ua_student_launch_approval($approval),'complete operator evidence shape');
pr_assert(!ua_student_launch_approval(['backup_restore'=>'']+$approval),'empty evidence rejected');
pr_assert(!ua_student_launch_approval($approval+['extra'=>'unexpected']),'unexpected evidence rejected');
