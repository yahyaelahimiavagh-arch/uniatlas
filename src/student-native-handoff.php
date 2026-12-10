<?php
declare(strict_types=1);
require_once __DIR__.'/student-native-auth.php';
require_once __DIR__.'/student-auth-pilot.php';

const UA_NATIVE_HANDOFF_MAX=200;
const UA_NATIVE_HANDOFF_READY=false; // Explicit release gate; no live issuance yet.

function ua_native_policy_digest(array $pilot,array $native,array $risk):string{
    return hash('sha256',json_encode([$pilot,$native,$risk],JSON_THROW_ON_ERROR));
}
function ua_native_handoff_state(array $state,int $now):?array{
    if($now<0||count($state)>UA_NATIVE_HANDOFF_MAX)return null;
    $live=[];
    foreach($state as $id=>$entry){
        if(!is_string($id)||!preg_match('/^[a-f0-9]{64}$/D',$id)||!is_array($entry)
            ||count($entry)!==3||!is_int($entry['issued_at']??null)
            ||$entry['issued_at']<0||$entry['issued_at']>$now
            ||!is_string($entry['proof']??null)||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$entry['proof'])
            ||!is_string($entry['policy']??null)||!preg_match('/^[a-f0-9]{64}$/D',$entry['policy']))return null;
        if($entry['issued_at']>=$now-300)$live[$id]=$entry;
    }
    return $live;
}
// Store only a digest of the handle, S256 proof, timestamp and policy hash.
function ua_native_handoff_create(array &$state,string $proof,string $policy,int $now):?string{
    $live=ua_native_handoff_state($state,$now);
    $entry=ua_student_native_challenge($proof,$now);
    if($live===null||$entry===null||count($live)>=UA_NATIVE_HANDOFF_MAX
        ||!preg_match('/^[a-f0-9]{64}$/D',$policy))return null;
    $handle=bin2hex(random_bytes(32));
    $id=hash('sha256',$handle);
    if(isset($live[$id]))return null;
    $live[$id]=$entry+['policy'=>$policy];
    $state=$live;
    return $handle;
}
function ua_native_handoff_take(array &$state,string $handle,string $verifier,string $policy,int $now):bool{
    $live=ua_native_handoff_state($state,$now);
    if($live===null||!preg_match('/^[a-f0-9]{64}$/D',$handle))return false;
    $id=hash('sha256',$handle);
    $entry=$live[$id]??[];
    unset($live[$id]);
    $state=$live;
    // Consume even if the proof or policy fails; never allow retries with the same handle.
    return isset($entry['policy'])&&hash_equals($entry['policy'],$policy)
        &&ua_student_native_take($entry,$verifier,$now);
}
// Caller receives a result only after the file change is committed under an exclusive lock.
// No provider work under the lock. Malformed state, lock contention and write failure fail closed.
function ua_native_handoff_transaction(string $root,callable $mutate):mixed{
    $lock=null;$tmp=null;
    try{
        $dir=ua_student_guard_directory($root);
        $path=$dir.'/native-handoff.json';$lockPath=$dir.'/native-handoff.lock';
        if(is_link($path)||is_link($lockPath))return null;
        $lock=fopen($lockPath,'c+b');
        if($lock===false||!chmod($lockPath,0600)||!flock($lock,LOCK_EX|LOCK_NB))return null;
        clearstatcache(true,$path);
        if(is_link($path))return null;
        $state=[];
        if(file_exists($path)){
            $mode=fileperms($path);
            if(!is_file($path)||$mode===false||($mode&0077)!==0)return null;
            $raw=file_get_contents($path,false,null,0,131073);
            if(!is_string($raw)||strlen($raw)>131072)return null;
            $state=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
            if(!is_array($state))return null;
        }
        if(ua_native_handoff_state($state,time())===null)return null;
        $result=$mutate($state);
        $data=json_encode($state,JSON_THROW_ON_ERROR);
        $tmp=tempnam($dir,'native-handoff-');
        if($tmp===false||dirname($tmp)!==$dir||!chmod($tmp,0600)
            ||file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$path))return null;
        $tmp=null;
        return $result;
    }catch(Throwable $e){return null;}
    finally{if(is_string($tmp))@unlink($tmp);if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
}
// Preserve existing smart-login step-up requirements. Native CAPTCHA is not
// implemented: a required step-up denies native issuance rather than bypassing it.
function ua_native_risk_decision(?array $identity,array $pilot,?array $risk,?int $peerCount):string{
    if($risk===null||$peerCount===null||$peerCount<1||$peerCount>=15
        ||!ua_student_adaptive_identity_allowed($identity,$pilot))return 'denied';
    $trialStep=($pilot['trial']['force_stepup']??false)===true
        &&($pilot['trial']['email']??null)===$identity['email'];
    if(($risk['require_stepup']??null)!==false||$peerCount>=10||$trialStep)return 'step_up_required';
    return 'eligible';
}
