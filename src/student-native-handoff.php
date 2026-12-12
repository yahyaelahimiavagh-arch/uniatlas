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
            ||!in_array(count($entry),[3,4],true)||!is_int($entry['issued_at']??null)
            ||$entry['issued_at']<0||$entry['issued_at']>$now
            ||!is_string($entry['proof']??null)||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$entry['proof'])
            ||!is_string($entry['policy']??null)||!preg_match('/^[a-f0-9]{64}$/D',$entry['policy']))return null;
        if(count($entry)===4&&(!is_string($entry['approval']??null)||!preg_match('/^s1\.[1-9][0-9]{0,10}\.[a-f0-9]{64}$/D',$entry['approval'])))return null;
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

// Staged browser CAPTCHA approval. This is not an identity credential.
// The receipt is bound to one native handoff, its full policy fingerprint,
// and its original deadline. The native exchange must still consume S256
// proof and verify the Google code. No HTTP endpoint or UI is enabled here.
function ua_native_stepup_deadline(array $state,string $handle,string $policy,int $now):?int{
    if(!preg_match('/^[a-f0-9]{64}$/D',$handle)||!preg_match('/^[a-f0-9]{64}$/D',$policy))return null;
    $live=ua_native_handoff_state($state,$now);
    $entry=$live[hash('sha256',$handle)]??null;
    if(!is_array($entry)||!hash_equals($entry['policy'],$policy))return null;
    return $entry['issued_at']+300;
}
function ua_native_stepup_mac(string $handle,string $policy,int $deadline,int $approved,string $key):?string{
    if(!preg_match('/^[a-f0-9]{64}$/D',$handle)||!preg_match('/^[a-f0-9]{64}$/D',$policy)
        ||!preg_match('/^[a-f0-9]{64}$/D',$key)||$deadline<300||$approved<$deadline-300||$approved>$deadline)return null;
    return hash_hmac('sha256',json_encode(['ua-native-checkbox-v1',$handle,$policy,$deadline,$approved],JSON_THROW_ON_ERROR),hex2bin($key));
}
// Isolated server ports. The browser adapter must bind canonical origin/CSRF,
// charge the existing provider budget, and use the real checkbox verifier.
// Never construct these ports from request data. Provider work occurs outside
// the handoff file lock; recheck live policy and handoff after verification.
function ua_native_stepup_issue(string $handle,string $policy,string $captcha,string $key,array $ports):?string{
    if(strlen($captcha)<1||strlen($captcha)>16384||preg_match('/[\x00-\x20\x7f]/',$captcha))return null;
    $now=$ports['now']();
    if(!$ports['guard']($now))return null;
    $deadline=$ports['deadline']($handle,$policy,$now);
    if(!is_int($deadline)||$deadline<$now||$deadline>$now+300)return null;
    if(!$ports['budget']($now)||!$ports['verify']($captcha))return null;
    $approved=$ports['now']();
    if($approved<$now||$approved>$deadline||!$ports['policy']($policy)
        ||$ports['deadline']($handle,$policy,$approved)!==$deadline)return null;
    $mac=ua_native_stepup_mac($handle,$policy,$deadline,$approved,$key);
    return $mac===null?null:'s1.'.$approved.'.'.$mac;
}
function ua_native_stepup_valid(string $receipt,string $handle,string $policy,int $deadline,int $now,string $key):bool{
    if(!preg_match('/^s1\.([1-9][0-9]{0,10})\.([a-f0-9]{64})$/D',$receipt,$m))return false;
    $approved=(int)$m[1];
    if($approved>$now||$now>$deadline||$now-$approved>120)return false;
    $mac=ua_native_stepup_mac($handle,$policy,$deadline,$approved,$key);
    return $mac!==null&&hash_equals($mac,$m[2]);
}

// Staged browser transport boundary. No route or provider is enabled here.
// A caller must hold the private PHP session lock for challenge/take, commit
// the consumed session before provider work, then call ua_native_stepup_issue
// with fixed server ports. Never put receipt, CSRF, or CAPTCHA in a URL.
function ua_native_stepup_browser_transport(array $server):bool{
    return ua_student_pilot_transport($server)&&ua_student_guard_same_origin($server)
        &&strtolower(trim(explode(';',(string)($server['CONTENT_TYPE']??''),2)[0]))==='application/json'
        &&!isset($server['HTTP_AUTHORIZATION']);
}
function ua_native_stepup_browser_parse(string $raw):?array{
    if(strlen($raw)>24576)return null;
    try{$p=json_decode($raw,true,4,JSON_THROW_ON_ERROR);}catch(Throwable $e){return null;}
    if(!is_array($p)||array_is_list($p))return null;
    $action=$p['action']??null;
    $expected=match($action){
        'challenge'=>['action','handle'],
        'approve'=>['action','captcha','csrf','handle'],
        default=>null
    };
    $keys=array_keys($p);sort($keys);
    if($expected===null||$keys!==$expected||!is_string($p['handle'])||!preg_match('/^[a-f0-9]{64}$/D',$p['handle']))return null;
    if($action==='approve'&&(!is_string($p['csrf'])||!preg_match('/^[a-f0-9]{64}$/D',$p['csrf'])
        ||!is_string($p['captcha'])||strlen($p['captcha'])<1||strlen($p['captcha'])>16384
        ||preg_match('/[\x00-\x20\x7f]/',$p['captcha'])))return null;
    return $p;
}
// Deadline and fingerprint must come from the current server handoff/context,
// not from the browser. A session has at most one pending browser challenge.
function ua_native_stepup_browser_challenge(array &$session,string $handle,string $policy,int $deadline,int $now):?string{
    if(!preg_match('/^[a-f0-9]{64}$/D',$handle)||!preg_match('/^[a-f0-9]{64}$/D',$policy)
        ||$now<0||$deadline<$now||$deadline-$now>300)return null;
    $csrf=bin2hex(random_bytes(32));
    $session['native_stepup_browser']=['csrf'=>hash('sha256',$csrf),'handle'=>hash('sha256',$handle),
        'policy'=>$policy,'expires'=>min($deadline,$now+120),'deadline'=>$deadline,'issued'=>$now];
    return $csrf;
}
// Consume before provider work, including incorrect proof. No web login
// challenge or browser account cookie is copied into the native flow.
function ua_native_stepup_browser_take(array &$session,string $handle,string $policy,string $csrf,int $deadline,int $now):bool{
    $c=$session['native_stepup_browser']??null;
    unset($session['native_stepup_browser']);
    if(!is_array($c)||count($c)!==6||!preg_match('/^[a-f0-9]{64}$/D',$handle)
        ||!preg_match('/^[a-f0-9]{64}$/D',$policy)||!preg_match('/^[a-f0-9]{64}$/D',$csrf)
        ||!is_int($c['issued']??null)||!is_int($c['expires']??null)||!is_int($c['deadline']??null)
        ||$c['issued']<0||$now<$c['issued']||$now>$c['expires']||$deadline!==$c['deadline']
        ||$deadline<$now||$deadline-$c['issued']>300||$c['expires']!==min($deadline,$c['issued']+120))return false;
    foreach(['csrf'=>hash('sha256',$csrf),'handle'=>hash('sha256',$handle),'policy'=>$policy] as $k=>$v){
        if(!is_string($c[$k]??null)||!hash_equals($c[$k],$v))return false;
    }
    return true;
}

// Keep the receipt server-side, inside the same locked handoff record. Browser
// never receives it; app can check status only by presenting its S256 verifier.
// Publish, status and consume must run inside ua_native_handoff_transaction.
function ua_native_stepup_publish(array &$state,string $handle,string $policy,string $receipt,int $now,string $key):bool{
    $deadline=ua_native_stepup_deadline($state,$handle,$policy,$now);
    if($deadline===null||!ua_native_stepup_valid($receipt,$handle,$policy,$deadline,$now,$key))return false;
    $id=hash('sha256',$handle);
    $previous=$state[$id]['approval']??null;
    if(is_string($previous)&&ua_native_stepup_valid($previous,$handle,$policy,$deadline,$now,$key))return false;
    $state[$id]['approval']=$receipt;
    return true;
}
function ua_native_stepup_status(array $state,string $handle,string $verifier,string $policy,int $now,string $key):?bool{
    $deadline=ua_native_stepup_deadline($state,$handle,$policy,$now);
    if($deadline===null)return null;
    $entry=$state[hash('sha256',$handle)];
    $receipt=$entry['approval']??null;
    if(!ua_student_native_take($entry,$verifier,$now))return null;
    return is_string($receipt)&&ua_native_stepup_valid($receipt,$handle,$policy,$deadline,$now,$key);
}
function ua_native_login_consume(array &$state,string $handle,string $verifier,string $policy,int $now):?array{
    $entry=$state[hash('sha256',$handle)]??null;
    if(!ua_native_handoff_take($state,$handle,$verifier,$policy,$now)||!is_array($entry))return null;
    return ['deadline'=>$entry['issued_at']+300,'receipt'=>$entry['approval']??null];
}
