<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/ua-public-account-readiness.php';

// Private operator control. Deploying this code alone does not open enrollment.
// The explicit approval record is operator evidence, not a replacement for actually completing the checks.
function ua_student_launch_approval(array $record):bool{
    $expected=['backup_restore','peer_and_concurrency','privacy_retention','google_production','disposable_trial'];
    $keys=array_keys($record);sort($keys);sort($expected);
    if($keys!==$expected)return false;
    foreach($record as $value)if(!is_string($value)||trim($value)===''||strlen($value)>500)return false;
    return true;
}
function ua_student_launch_command(string $root,array $args):array{
    ua_student_guard_directory($root);
    $path=$root.'/student-public-settings.json';
    if(is_link($path))throw new RuntimeException('unsafe_policy');
    $existing=file_exists($path)?ua_student_public_settings(ua_student_private_json($path)):null;
    if(file_exists($path)&&$existing===null)throw new RuntimeException('invalid_policy');
    if($args===['--status'])return ['release_ready'=>UA_STUDENT_PUBLIC_HTTP_READY,'configured'=>$existing!==null,
        'mode'=>ua_student_public_mode($existing===null||!UA_STUDENT_PUBLIC_HTTP_READY?[]:['public'=>$existing]),
        'max_accounts'=>$existing['max_accounts']??null,'writes_account_data'=>false];
    if(!UA_STUDENT_PUBLIC_HTTP_READY)throw new RuntimeException('release_latch_closed');
    $command=$args[0]??'';
    if(!in_array($command,['--open','--pause'],true))throw new RuntimeException('invalid_command');
    if(($command==='--pause'&&($args!==['--pause']||$existing===null))||($command==='--open'&&!in_array($args,[['--open'],['--open','--confirm-reviewed-launch']],true)))throw new RuntimeException('invalid_command');
    $db=ua_student_db($root);
    // Use the existing admission lock to prevent concurrent operator updates.
    $name=(string)$db->query('SELECT DATABASE()')->fetchColumn();
    if($name==='')throw new RuntimeException('database_unavailable');
    $lock='ua_student_admit_'.substr(hash('sha256',$name),0,32);
    $q=$db->prepare('SELECT GET_LOCK(?,3)');$q->execute([$lock]);$held=(int)$q->fetchColumn()===1;$q->closeCursor();
    if(!$held)throw new RuntimeException('admission_busy');
    $tmp=null;$umask=umask(0077);
    try{
        clearstatcache(true,$path);
        if(is_link($path))throw new RuntimeException('unsafe_policy');
        $existing=file_exists($path)?ua_student_public_settings(ua_student_private_json($path)):null;
        if(file_exists($path)&&$existing===null)throw new RuntimeException('invalid_policy');
        if($command==='--open'){
            if($args!==['--open','--confirm-reviewed-launch']){
                if(!ua_student_launch_approval(ua_student_private_json($root.'/student-launch-approval.json')))throw new RuntimeException('approval_missing');
            }
            // Explicit operator confirmation refers to the documented 73.0 evidence and remaining limitations.
            // It does not assert that hosting-log retention, proxy behavior or a load test were verified.
            if(file_exists($root.'/student-disposable-trial.json')||is_link($root.'/student-disposable-trial.json'))throw new RuntimeException('close_trial_first');
            $report=ua_student_public_readiness($root);
            if(!$report['local_preflight_pass'])throw new RuntimeException('local_preflight_failed');
            $next=['enabled'=>true,'max_accounts'=>null,'enrollment_open'=>true];
        }else{
            if($existing===null)throw new RuntimeException('invalid_policy');
            $next=$existing;$next['enrollment_open']=false;
        }
        $raw=json_encode($next,JSON_THROW_ON_ERROR);
        $tmp=tempnam($root,'public-policy-');
        if($tmp===false||dirname($tmp)!==$root||!chmod($tmp,0600)||file_put_contents($tmp,$raw)!==strlen($raw)||!rename($tmp,$path))throw new RuntimeException('policy_write_failed');
        $tmp=null;
        return ['mode'=>ua_student_public_mode(['public'=>$next]),'max_accounts'=>$next['max_accounts'],'writes_account_data'=>false];
    }finally{
        if(is_string($tmp))@unlink($tmp);umask($umask);
        $q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();
    }
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    ini_set('display_errors','0');$root=realpath(dirname(__DIR__));
    try{
        if(!$root||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/'))throw new RuntimeException('private_root_required');
        echo json_encode(ua_student_launch_command($root,array_slice($argv,1)),JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
    }catch(Throwable $e){
        $safe=['unsafe_policy','invalid_policy','release_latch_closed','invalid_command','database_unavailable','admission_busy','approval_missing','close_trial_first','local_preflight_failed','policy_write_failed','private_root_required'];
        fwrite(STDERR,(in_array($e->getMessage(),$safe,true)?$e->getMessage():'launch_unavailable').PHP_EOL);exit(1);
    }
}
