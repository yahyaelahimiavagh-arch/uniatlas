<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/src/student-auth-pilot.php';
require_once dirname(__DIR__).'/src/student-rollout-preflight.php';

// Explicit maintenance only. Active sessions, accounts, profiles, and backups are never removed here.
function ua_student_retention_prune(PDO $db):array{
    if($db->inTransaction()||!ua_student_rollout_constraints_pass(ua_student_rollout_constraints($db)))throw new RuntimeException('retention_preflight_failed');
    $db->beginTransaction();
    try{
        $sessions=$db->exec("DELETE FROM ua_student_sessions WHERE expires_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 DAY) ORDER BY expires_at LIMIT 500");
        $actions=$db->exec("DELETE FROM ua_student_email_actions WHERE expires_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 DAY) ORDER BY expires_at LIMIT 500");
        if($sessions===false||$actions===false)throw new RuntimeException('retention_failed');
        $db->commit();
        return ['expired_sessions_removed'=>$sessions,'expired_email_actions_removed'=>$actions,'batch_limit_per_table'=>500];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    ini_set('display_errors','0');$root=realpath(dirname(__DIR__));
    try{
        if(!$root||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/'))throw new RuntimeException('private_root_required');
        $args=array_slice($argv,1);
        if(!in_array($args,[['--check'],['--prune-expired']],true))throw new RuntimeException('invalid_command');
        $db=ua_student_db($root);
        $out=$args===['--check']?ua_student_retention_preview($db):ua_student_retention_prune($db);
        echo json_encode($out,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
    }catch(Throwable $e){fwrite(STDERR,"retention_unavailable\n");exit(1);}
}
