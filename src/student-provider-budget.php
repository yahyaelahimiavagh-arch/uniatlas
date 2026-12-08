<?php
declare(strict_types=1);
require_once __DIR__.'/student-auth-guard.php';

// Local pilot cap, NOT a statement about Google pricing or project-wide usage.
const UA_STUDENT_PROVIDER_MONTHLY_LIMIT=100;
function ua_student_provider_budget_decision(array &$state,int $now):bool{
    if($now<0)return false;
    $month=gmdate('Y-m',$now);
    if($state===[])$state=['month'=>$month,'count'=>0];
    if(count($state)!==2||!is_string($state['month']??null)||!preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/D',$state['month'])||$state['month']>$month
        ||!is_int($state['count']??null)||$state['count']<0||$state['count']>UA_STUDENT_PROVIDER_MONTHLY_LIMIT)return false;
    if($state['month']!==$month)$state=['month'=>$month,'count'=>0];
    if($state['count']>=UA_STUDENT_PROVIDER_MONTHLY_LIMIT)return false;
    $state['count']++;
    return true;
}
function ua_student_provider_budget_charge(string $root,int $now):bool{
    $lock=null;$tmp=null;
    try{
        $dir=ua_student_guard_directory($root);
        $lockPath=$dir.'/provider-budget.lock';$path=$dir.'/provider-budget.json';
        if(is_link($lockPath)||is_link($path))return false;
        $lock=@fopen($lockPath,'c+b');
        if($lock===false||!@chmod($lockPath,0600)||!flock($lock,LOCK_EX|LOCK_NB))return false;
        clearstatcache(true,$path);
        if(is_link($path))return false;
        // Require explicit initial provisioning. Missing state never resets the allowance.
        $mode=@fileperms($path);
        if(!is_file($path)||$mode===false||($mode&0077)!==0)return false;
        $raw=@file_get_contents($path,false,null,0,1025);
        if(!is_string($raw)||$raw===''||strlen($raw)>1024)return false;
        $state=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($state)||$state===[]||!ua_student_provider_budget_decision($state,$now))return false;
        $data=json_encode($state,JSON_THROW_ON_ERROR);
        $tmp=tempnam($dir,'budget-');
        if($tmp===false||dirname($tmp)!==$dir||!chmod($tmp,0600)||file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$path))return false;
        $tmp=null;return true;
    }catch(Throwable $e){return false;}
    finally{if(is_string($tmp))@unlink($tmp);if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
}
