<?php
declare(strict_types=1);
require_once __DIR__.'/student-academic-profile.php';

// Metadata checks only: no DDL, no records returned and no attempt to repair drift.
function ua_student_rollout_constraints(PDO $db):array{
    $base=ua_student_schema_state($db);
    $required=['ua_student_identities','ua_student_sessions','ua_student_email_actions','ua_student_academic_profiles','ua_student_account_extras'];
    $q=$db->prepare("SELECT k.COLUMN_NAME,k.REFERENCED_TABLE_SCHEMA,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME=? AND k.REFERENCED_TABLE_NAME IS NOT NULL");
    $database=(string)$db->query('SELECT DATABASE()')->fetchColumn();
    $cascade=[];foreach($required as $table){$q->execute([$table]);$rows=$q->fetchAll(PDO::FETCH_NUM);$q->closeCursor();$cascade[$table]=$rows===[['account_id',$database,'ua_student_accounts','id','CASCADE']];}
    $expected=['ua_student_accounts'=>['id','email'],'ua_student_identities'=>['provider,subject','account_id,provider'],'ua_student_sessions'=>['digest'],'ua_student_email_actions'=>['digest']];
    $unique=[];$q=$db->prepare("SELECT INDEX_NAME,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND NON_UNIQUE=0 ORDER BY INDEX_NAME,SEQ_IN_INDEX");
    foreach($expected as $table=>$sets){
        $q->execute([$table]);$indices=[];
        foreach($q->fetchAll(PDO::FETCH_NUM) as $row){$indices[$row[0]][]=$row[3]===null?$row[2]:'<prefix>';}$q->closeCursor();
        $actual=array_map(fn($v)=>implode(',',$v),$indices);
        $unique[$table]=count(array_diff($sets,$actual))===0;
    }
    return ['base_present'=>count($base)===4&&count(array_filter($base,fn($v)=>$v==='present'))===4,
        'academic_present'=>ua_student_academic_state($db)==='present','extras_present'=>ua_student_toolkit_state($db)==='present',
        'cascade'=>$cascade,'unique'=>$unique];
}
function ua_student_rollout_constraints_pass(array $s):bool{
    return ($s['base_present']??false)===true&&($s['academic_present']??false)===true&&($s['extras_present']??false)===true
        &&count($s['cascade']??[])===5&&count($s['unique']??[])===4
        &&!in_array(false,$s['cascade'],true)&&!in_array(false,$s['unique'],true);
}
// Proposed retention threshold: preview only; operator must approve policy before deletion.
function ua_student_retention_preview(PDO $db):array{
    return ['proposed_expired_record_days'=>30,
        'expired_sessions_older_than_30_days'=>(int)$db->query("SELECT COUNT(*) FROM ua_student_sessions WHERE expires_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 DAY)")->fetchColumn(),
        'expired_email_actions_older_than_30_days'=>(int)$db->query("SELECT COUNT(*) FROM ua_student_email_actions WHERE expires_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 DAY)")->fetchColumn(),
        'writes'=>false];
}
function ua_student_rollout_blockers(array $report):array{
    $block=[];
    foreach(['pilot_config_valid','provider_config_valid','adaptive_config_valid','runtime_valid'] as $key)if(($report[$key]??false)!==true)$block[]=$key;
    if(!is_array($report['constraints']??null)||!ua_student_rollout_constraints_pass($report['constraints']))$block[]='database_constraints';
    if(!is_array($report['provider_budget']??null)||($report['provider_budget']['remaining']??0)<20)$block[]='local_assessment_headroom';
    if(!is_int($report['database']['account_count']??null)||$report['database']['account_count']>=10)$block[]='initial_account_headroom';
    return $block;
}
