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
