<?php
declare(strict_types=1);
require_once __DIR__.'/student-sessions.php';
require_once __DIR__.'/student-provider-budget.php';

// Public support is available; absent or invalid private policy still defaults to restricted pilot.
const UA_STUDENT_PUBLIC_HTTP_READY=true;
function ua_student_public_policy(array $s):?array{
    $keys=array_keys($s);sort($keys);
    if($keys!==['enabled','max_accounts']||$s['enabled']!==true||($s['max_accounts']!==null&&(!is_int($s['max_accounts'])||$s['max_accounts']<1||$s['max_accounts']>100)))return null;
    return ['enabled'=>true,'max_accounts'=>$s['max_accounts']];
}
function ua_student_public_identity(?array $identity):bool{
    return $identity!==null&&($identity['provider']??null)==='google'&&($identity['email_authoritative']??null)===true
        &&is_string($identity['subject']??null)&&preg_match('/^[\x21-\x7e]{1,255}$/D',$identity['subject'])===1
        &&is_string($identity['email']??null)&&ua_student_email($identity['email'])===$identity['email'];
}
// Cap counts ALL account rows, including pilot and disabled accounts; existing identity can log in at capacity.
// Only pass a server-verified identity after the existing CAPTCHA and nonce checks.
// All HTTP issuance paths use the shared serialized boundary below.
function ua_student_public_candidate_session(PDO $db,array $identity,array $policy,string $previousToken=''):?array{
    $policy=ua_student_public_policy($policy);
    if($policy===null)return null;
    return ua_student_admit_locked($db,$identity,$previousToken,$policy['max_accounts'],true);
}
function ua_student_public_settings(array $s):?array{
    $keys=array_keys($s);sort($keys);
    if($keys!==['enabled','enrollment_open','max_accounts']||!is_bool($s['enrollment_open']))return null;
    $policy=ua_student_public_policy(['enabled'=>$s['enabled'],'max_accounts'=>$s['max_accounts']]);
    return $policy===null?null:$policy+['enrollment_open'=>$s['enrollment_open']];
}
function ua_student_public_mode(array $auth):string{
    $p=$auth['public']??null;
    if(!is_array($p)||ua_student_public_settings($p)===null)return 'pilot';
    return $p['enrollment_open']?'public_open':'public_closed';
}
function ua_student_public_load(string $root):?array{
    if(!UA_STUDENT_PUBLIC_HTTP_READY)return null;
    try{return ua_student_public_settings(ua_student_private_json($root.'/student-public-settings.json'));}catch(Throwable $e){return null;}
}
// No wildcard list: public-mode account operations get precisely the server-resolved session email.
function ua_student_account_scope(?array $account,array $auth):array{
    if($account===null||!is_string($account['email']??null)||ua_student_email($account['email'])!==$account['email'])return [];
    $public=$auth['public']??null;
    return in_array($account['email'],$auth['emails'],true)||(is_array($public)&&ua_student_public_settings($public)!==null)?[$account['email']]:[];
}
function ua_student_auth_session_scope(PDO $db,string $token,array $auth):array{
    return ua_student_account_scope(ua_student_session_account($db,$token),$auth);
}
// Serialize both old pilot and public creation paths. No cap change in restricted pilot.
// Closed enrollment permits existing linked identities only, even when pilot-listed.
function ua_student_admit_locked(PDO $db,array $identity,string $previousToken,?int $maxAccounts,bool $enrollmentOpen,?callable $recheck=null):?array{
    if(!ua_student_public_identity($identity)||$db->inTransaction())return null;
    if($maxAccounts!==null&&($maxAccounts<1||$maxAccounts>100))return null;
    $name=(string)$db->query('SELECT DATABASE()')->fetchColumn();
    if($name==='')return null;
    $lock='ua_student_admit_'.substr(hash('sha256',$name),0,32);
    $held=false;
    try{
        $q=$db->prepare('SELECT GET_LOCK(?,3)');$q->execute([$lock]);$held=(int)$q->fetchColumn()===1;$q->closeCursor();
        if(!$held||($recheck!==null&&!$recheck()))return null;
        $q=$db->prepare("SELECT account_id FROM ua_student_identities WHERE provider='google' AND subject=?");$q->execute([$identity['subject']]);$existing=$q->fetchColumn();$q->closeCursor();
        if($existing===false&&(!$enrollmentOpen||($maxAccounts!==null&&(int)$db->query('SELECT COUNT(*) FROM ua_student_accounts')->fetchColumn()>=$maxAccounts)))return null;
        return ua_student_google_account_session($db,$identity,$previousToken);
    }finally{
        if($held){$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();}
    }
}
function ua_student_auth_admit(PDO $db,array $identity,array $auth,string $previousToken,?callable $recheck=null):?array{
    if(!ua_student_public_identity($identity))return null;
    $public=$auth['public']??null;
    if($public!==null){
        if(!is_array($public)||ua_student_public_settings($public)===null)return null;
        return ua_student_admit_locked($db,$identity,$previousToken,$public['max_accounts'],$public['enrollment_open'],$recheck);
    }
    if(!in_array($identity['email'],$auth['emails'],true))return null;
    return ua_student_admit_locked($db,$identity,$previousToken,null,true,$recheck);
}
// Return bounded aggregate budget only, without mutating/resetting the private counter.
function ua_student_budget_summary(array $state,int $now):?array{
    if($state===[])return null;
    // Existing decision validates month, count and clock; exhausted same-month state is valid.
    $month=gmdate('Y-m',$now);
    if($now<0||count($state)!==2||!is_string($state['month']??null)||!preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/D',$state['month'])||$state['month']>$month
        ||!is_int($state['count']??null)||$state['count']<0||$state['count']>UA_STUDENT_PROVIDER_MONTHLY_LIMIT)return null;
    $used=$state['month']===$month?$state['count']:0;
    return ['month'=>$month,'used'=>$used,'remaining'=>UA_STUDENT_PROVIDER_MONTHLY_LIMIT-$used,'local_cap'=>UA_STUDENT_PROVIDER_MONTHLY_LIMIT];
}
