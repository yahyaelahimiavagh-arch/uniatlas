<?php
declare(strict_types=1);
require_once __DIR__.'/student-sessions.php';

// A separately named, short-lived disposable account, never a primary pilot account.
function ua_student_trial_policy(array $data,array $baseEmails,int $now):?array{
    $keys=array_keys($data);sort($keys);
    if($keys!==['email','expires_at','force_stepup']||!is_string($data['email'])||ua_student_email($data['email'])!==$data['email']
        ||!str_ends_with($data['email'],'@gmail.com')||in_array($data['email'],$baseEmails,true)
        ||!is_int($data['expires_at'])||$data['expires_at']<=$now||$data['expires_at']>$now+172800||!is_bool($data['force_stepup']))return null;
    return $data;
}
function ua_student_trial_load(string $root,array $baseEmails,int $now):?array{
    try{return ua_student_trial_policy(ua_student_private_json($root.'/student-disposable-trial.json'),$baseEmails,$now);}catch(Throwable $e){return null;}
}
function ua_student_trial_attach(array $pilot,?array $trial):array{
    if($trial===null)return $pilot;
    $pilot['emails'][]=$trial['email'];$pilot['trial']=$trial;return $pilot;
}
