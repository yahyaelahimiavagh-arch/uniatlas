<?php
declare(strict_types=1);
require_once __DIR__.'/student-google-identity.php';

// Offline policy foundation. Neither helper authenticates a browser or calls a provider.
const UA_STUDENT_STEPUP_TTL=120;
function ua_student_adaptive_decision(?float $score,bool $identityVerified,bool $elevatedRisk):string{
    if(!$identityVerified||$score===null||!is_finite($score)||$score<0||$score>1)return 'deny';
    // Conservative initial pilot threshold; requires live calibration before use.
    return $elevatedRisk||$score<0.7?'step_up':'eligible';
}
// Only call with a verified identity after an authorized decision to require step-up.
// Caller must hold an exclusive server-side PHP session lock.
function ua_student_stepup_start(array &$session,array $identity,int $now):?string{
    unset($session['ua_student_stepup']);
    if($now<0||($identity['provider']??null)!=='google'||($identity['email_authoritative']??null)!==true
        ||!is_string($identity['subject']??null)||!preg_match('/^[\x21-\x7e]{1,255}$/D',$identity['subject'])
        ||!is_string($identity['email']??null)||ua_student_email($identity['email'])!==$identity['email'])return null;
    $proof=bin2hex(random_bytes(32));
    $session['ua_student_stepup']=['digest'=>hash('sha256',$proof),'issued_at'=>$now,
        'identity'=>['provider'=>'google','subject'=>$identity['subject'],'email'=>$identity['email'],'email_authoritative'=>true]];
    return $proof;
}
// Consume before any additional network operation. Returned identity is NOT a login;
// the caller must still verify the additional CAPTCHA and current allowlist.
function ua_student_stepup_take(array &$session,string $proof,int $now):?array{
    $pending=$session['ua_student_stepup']??null;
    if(!is_array($pending)||!preg_match('/^[a-f0-9]{64}$/D',$proof)||!is_string($pending['digest']??null)
        ||!hash_equals($pending['digest'],hash('sha256',$proof)))return null;
    unset($session['ua_student_stepup']);
    $issued=$pending['issued_at']??null;
    if(!is_int($issued)||$issued>$now||$issued<$now-UA_STUDENT_STEPUP_TTL||!is_array($pending['identity']??null))return null;
    return $pending['identity'];
}
function ua_student_stepup_cancel(array &$session):void{
    unset($session['ua_student_stepup']);
}

// Track recent unsuccessful attempts in the server-owned challenge session.
// The independent transport-peer/global login guard remains mandatory.
// Session signals are supplementary, not proof that a browser is trustworthy.
const UA_STUDENT_FAILURE_WINDOW=900;
const UA_STUDENT_ADAPTIVE_ATTEMPT_TTL=300;
function ua_student_adaptive_failures(array $session,int $now):int{
    $state=$session['ua_student_recent_failures']??null;
    if(!is_array($state)||!is_int($state['since']??null)||!is_int($state['count']??null)
        ||$state['since']<0||$state['since']>$now||$state['count']<1||$state['count']>20)return 0;
    return $now-$state['since']<UA_STUDENT_FAILURE_WINDOW?$state['count']:0;
}
function ua_student_adaptive_record_failure(array &$session,int $now):void{
    if($now<0)return;
    $count=ua_student_adaptive_failures($session,$now);
    $session['ua_student_recent_failures']=['since'=>$count===0?$now:$session['ua_student_recent_failures']['since'],'count'=>min(20,$count+1)];
}
function ua_student_adaptive_clear_failure(array &$session):void{
    unset($session['ua_student_recent_failures']);
}
// An opaque server-side generation binds provider work to a single attempt.
// Call with the challenge session locked; persist before doing provider I/O.
function ua_student_adaptive_begin(array &$session,int $now):string{
    ua_student_stepup_cancel($session);
    $generation=bin2hex(random_bytes(32));
    $session['ua_student_adaptive_attempt']=['digest'=>hash('sha256',$generation),'issued_at'=>$now];
    return $generation;
}
function ua_student_adaptive_consume(array &$session,string $generation,int $now):bool{
    $state=$session['ua_student_adaptive_attempt']??null;
    if(!is_array($state)||!preg_match('/^[a-f0-9]{64}$/D',$generation)||!is_string($state['digest']??null)
        ||!hash_equals($state['digest'],hash('sha256',$generation)))return false;
    unset($session['ua_student_adaptive_attempt']);
    $issued=$state['issued_at']??null;
    return is_int($issued)&&$issued>=0&&$issued<=$now&&$now-$issued<=UA_STUDENT_ADAPTIVE_ATTEMPT_TTL;
}
function ua_student_adaptive_cancel(array &$session):void{
    unset($session['ua_student_adaptive_attempt']);
    ua_student_stepup_cancel($session);
}
// These results are internal policy data only. They do not issue sessions.
// The adapter must independently verify provider results and the current allowlist.
function ua_student_adaptive_finish(array &$session,string $generation,?float $score,bool $verified,bool $otherRisk,int $now):string{
    if(!ua_student_adaptive_consume($session,$generation,$now))return 'deny';
    $decision=ua_student_adaptive_decision($score,$verified,$otherRisk||ua_student_adaptive_failures($session,$now)>=2);
    if($decision==='deny')ua_student_adaptive_record_failure($session,$now);
    // Clear failures only after a fully verified login has actually succeeded.
    return $decision;
}


// Smart mode: verified Google identity is sufficient for normal login.
// Session failures are supplementary; independent server peer/global rate guards always apply.
// Ten recent failures require additional verification; fifteen deny until the failure window expires.
function ua_student_smart_finish(array &$session,string $generation,bool $verified,bool $forced,int $now):string{
    if(!ua_student_adaptive_consume($session,$generation,$now))return 'deny';
    if(!$verified){ua_student_adaptive_record_failure($session,$now);return 'deny';}
    $failures=ua_student_adaptive_failures($session,$now);
    if($failures>=15)return 'deny';
    return $forced||$failures>=10?'step_up':'eligible';
}
