<?php
declare(strict_types=1);
require_once __DIR__.'/student-auth-pilot.php';

// Candidate primitives only: no HTTP dispatcher invokes this admission function.
// All future issuance paths must use the same lock before enabling public enrollment.
function ua_student_public_policy(array $s):?array{
    $keys=array_keys($s);sort($keys);
    if($keys!==['enabled','max_accounts']||$s['enabled']!==true||!is_int($s['max_accounts'])||$s['max_accounts']<1||$s['max_accounts']>100)return null;
    return ['enabled'=>true,'max_accounts'=>$s['max_accounts']];
}
function ua_student_public_identity(?array $identity):bool{
    return $identity!==null&&($identity['provider']??null)==='google'&&($identity['email_authoritative']??null)===true
        &&is_string($identity['subject']??null)&&preg_match('/^[\x21-\x7e]{1,255}$/D',$identity['subject'])===1
        &&is_string($identity['email']??null)&&ua_student_email($identity['email'])===$identity['email'];
}
// Cap counts ALL account rows, including pilot and disabled accounts; existing identity can log in at capacity.
// Only pass a server-verified identity after the existing CAPTCHA and nonce checks.
// Future production integration must ensure every creation path uses this same serialized boundary.
function ua_student_public_candidate_session(PDO $db,array $identity,array $policy,string $previousToken=''):?array{
    $policy=ua_student_public_policy($policy);
    if($policy===null||!ua_student_public_identity($identity)||$db->inTransaction())return null;
    $name=(string)$db->query('SELECT DATABASE()')->fetchColumn();
    if($name==='')return null;
    $lock='ua_student_admit_'.substr(hash('sha256',$name),0,32);
    $held=false;
    try{
        $q=$db->prepare('SELECT GET_LOCK(?,3)');$q->execute([$lock]);$held=(int)$q->fetchColumn()===1;$q->closeCursor();
        if(!$held)return null;
        $q=$db->prepare("SELECT account_id FROM ua_student_identities WHERE provider='google' AND subject=?");$q->execute([$identity['subject']]);$existing=$q->fetchColumn();$q->closeCursor();
        if($existing===false&&(int)$db->query('SELECT COUNT(*) FROM ua_student_accounts')->fetchColumn()>=$policy['max_accounts'])return null;
        // Existing persistence rejects email collisions, changed email, disabled accounts and unverified identities.
        return ua_student_google_account_session($db,$identity,$previousToken);
    }finally{
        if($held){$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();}
    }
}
// Return bounded aggregate budget only, without mutating/resetting the private counter.
function ua_student_budget_summary(array $state,int $now):?array{
    if($state===[])return null;
    $copy=$state;
    // Existing decision validates month, count and clock; exhausted same-month state is valid.
    $month=gmdate('Y-m',$now);
    if($now<0||count($state)!==2||!is_string($state['month']??null)||!preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/D',$state['month'])||$state['month']>$month
        ||!is_int($state['count']??null)||$state['count']<0||$state['count']>UA_STUDENT_PROVIDER_MONTHLY_LIMIT)return null;
    $used=$state['month']===$month?$state['count']:0;
    return ['month'=>$month,'used'=>$used,'remaining'=>UA_STUDENT_PROVIDER_MONTHLY_LIMIT-$used,'local_cap'=>UA_STUDENT_PROVIDER_MONTHLY_LIMIT];
}
