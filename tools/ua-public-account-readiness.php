<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/src/student-auth-pilot.php';
require_once dirname(__DIR__).'/src/student-public-readiness.php';
require_once dirname(__DIR__).'/src/student-rollout-preflight.php';
function ua_student_public_readiness(string $root):array{
    $out=['public_registration'=>'disabled','writes'=>false,'external_requests'=>false,'pilot_config_valid'=>false,'provider_config_valid'=>false,'adaptive_config_valid'=>false,'runtime_valid'=>false,'provider_budget'=>null,'database'=>null,'external_gates'=>['google_brand_and_publishing_status'=>'operator_check','provider_quota_and_billing'=>'operator_check','trusted_peer_and_load'=>'operator_check','backup_restore'=>'operator_check','privacy_retention_deletion'=>'operator_check','real_concurrent_login'=>'operator_check']];
    try{$dir=ua_student_guard_directory($root);$out['runtime_valid']=true;
        $out['provider_budget']=ua_student_budget_summary(ua_student_private_json($dir.'/provider-budget.json'),time());
    }catch(Throwable $e){}
    try{$out['pilot_config_valid']=ua_student_pilot_load($root)!==null;}catch(Throwable $e){}
    try{ua_student_google_config($root);$out['provider_config_valid']=true;}catch(Throwable $e){}
    try{$out['adaptive_config_valid']=ua_student_adaptive_config($root)!==null;}catch(Throwable $e){}
    try{
        $db=ua_student_db($root);
        $out['database']=['base_schema'=>ua_student_schema_state($db),'academic_schema'=>ua_student_academic_state($db),'extras_schema'=>ua_student_toolkit_state($db),
        'account_count'=>(int)$db->query('SELECT COUNT(*) FROM ua_student_accounts')->fetchColumn(),
        'active_session_count'=>(int)$db->query('SELECT COUNT(*) FROM ua_student_sessions WHERE expires_at>UTC_TIMESTAMP()')->fetchColumn(),
        'expired_session_count'=>(int)$db->query('SELECT COUNT(*) FROM ua_student_sessions WHERE expires_at<=UTC_TIMESTAMP()')->fetchColumn()];
    }catch(Throwable $e){$out['database']=null;}
    $out['constraints']=null;$out['retention_preview']=null;
    try{$db=ua_student_db($root);$out['constraints']=ua_student_rollout_constraints($db);
        if(ua_student_rollout_constraints_pass($out['constraints']))$out['retention_preview']=ua_student_retention_preview($db);
    }catch(Throwable $e){}
    $out['local_blockers']=ua_student_rollout_blockers($out);
    $out['local_preflight_pass']=$out['local_blockers']===[];
    $out['initial_proposed_account_cap']=null;
    $out['public_http_latch']=UA_STUDENT_PUBLIC_HTTP_READY;
    $public=ua_student_public_load($root);
    if($public!==null){$out['public_registration']=$public['enrollment_open']?'open':'closed';$out['configured_account_cap']=$public['max_accounts'];}
    return $out;
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    ini_set('display_errors','0');
    $root=realpath(dirname(__DIR__));
    if(!$root||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/')||array_slice($argv,1)!==['--check']){fwrite(STDERR,"Use private tools directory and --check\n");exit(1);}
    echo json_encode(ua_student_public_readiness($root),JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
}
