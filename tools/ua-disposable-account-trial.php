<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/src/student-auth-pilot.php';

// Operator only. Never delete accounts or expose credentials; use the browser's verified deletion flow.
function ua_student_trial_command(string $root,array $args,int $now):array{
    ua_student_guard_directory($root);
    $base=ua_student_pilot_settings(ua_student_private_json($root.'/student-auth-pilot.json'));
    if($base===null||ua_student_adaptive_config($root)===null||UA_STUDENT_PUBLIC_HTTP_READY)throw new RuntimeException('trial_unavailable');
    $path=$root.'/student-disposable-trial.json';$lockPath=$root.'/student-disposable-trial.lock';
    if(is_link($path)||is_link($lockPath))throw new RuntimeException('unsafe_trial_path');
    $oldUmask=umask(0077);$lock=null;$tmp=null;
    try{
        $lock=fopen($lockPath,'c+b');
        if(!$lock||!chmod($lockPath,0600)||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('trial_busy');
        clearstatcache(true,$path);
        if(is_link($path))throw new RuntimeException('unsafe_trial_path');
        $existing=file_exists($path)?ua_student_private_json($path):null;
        if($existing!==null){
            $expiry=$existing['expires_at']??null;
            if(!is_int($expiry)||$expiry<1||ua_student_trial_policy($existing,$base['emails'],min($now,$expiry-1))===null)throw new RuntimeException('invalid_existing_trial');
        }
        $db=ua_student_db($root);
        $count=static function(string $email)use($db):int{
            $q=$db->prepare('SELECT COUNT(*) FROM ua_student_accounts WHERE email=?');$q->execute([$email]);return (int)$q->fetchColumn();
        };
        $cmd=$args[0]??'';
        if($args===['--status'])return ['configured'=>$existing!==null,'active'=>$existing!==null&&$existing['expires_at']>$now,'force_stepup'=>$existing['force_stepup']??false,'trial_account_count'=>$existing===null?0:$count($existing['email']),'writes_account_data'=>false];
        if($cmd==='--start'&&count($args)===2&&$existing===null){
            $next=['email'=>$args[1],'expires_at'=>$now+172800,'force_stepup'=>false];
            if(ua_student_trial_policy($next,$base['emails'],$now)===null||$count($next['email'])!==0)throw new RuntimeException('fresh_disposable_gmail_required');
        }elseif($existing!==null&&$args===['--require-stepup']&&$existing['expires_at']>$now){
            $next=$existing;$next['force_stepup']=true;
        }elseif($existing!==null&&$args===['--renew']){
            $next=$existing;$next['expires_at']=$now+172800;
        }elseif($existing!==null&&$args===['--close']){
            if($count($existing['email'])!==0)throw new RuntimeException('delete_disposable_account_in_browser_first');
            if(!unlink($path))throw new RuntimeException('close_failed');
            return ['configured'=>false,'active'=>false,'trial_account_count'=>0,'writes_account_data'=>false];
        }else throw new RuntimeException('invalid_command_or_trial_state');
        $data=json_encode($next,JSON_THROW_ON_ERROR);
        $tmp=tempnam($root,'trial-');
        if($tmp===false||dirname($tmp)!==$root||!chmod($tmp,0600)||file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$path))throw new RuntimeException('trial_write_failed');
        $tmp=null;
        return ['configured'=>true,'active'=>true,'force_stepup'=>$next['force_stepup'],'trial_account_count'=>$count($next['email']),'expires_utc'=>gmdate('c',$next['expires_at']),'writes_account_data'=>false];
    }finally{
        if(is_string($tmp))@unlink($tmp);
        if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}
        umask($oldUmask);
    }
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    ini_set('display_errors','0');
    $root=realpath(dirname(__DIR__));
    try{
        if(!$root||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/'))throw new RuntimeException('private_root_required');
        echo json_encode(ua_student_trial_command($root,array_slice($argv,1),time()),JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
    }catch(Throwable $e){
        $safe=['trial_unavailable','unsafe_trial_path','trial_busy','invalid_existing_trial','fresh_disposable_gmail_required','delete_disposable_account_in_browser_first','close_failed','invalid_command_or_trial_state','trial_write_failed','private_root_required'];
        fwrite(STDERR,(in_array($e->getMessage(),$safe,true)?$e->getMessage():'trial_unavailable').PHP_EOL);exit(1);
    }
}
