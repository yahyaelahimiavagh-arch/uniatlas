<?php
declare(strict_types=1);
require_once __DIR__.'/student-native-privacy.php';
require_once __DIR__.'/student-native-login.php';

// Independent gate: never enable merely because ordinary native sign-in is enabled.
const UA_NATIVE_SENSITIVE_READY=false;
const UA_NATIVE_SENSITIVE_TTL=180;

function ua_native_sensitive_binding(array $context,string $token,string $account,string $purpose):?string{
    $digest=ua_student_native_digest($token);
    if($digest===null||!preg_match('/^[a-f0-9]{32}$/D',$account)||!in_array($purpose,['avatar','delete'],true))return null;
    return hash('sha256',json_encode(['ua-native-sensitive-v1',bin2hex($digest),$account,$purpose,$context],JSON_THROW_ON_ERROR));
}
// Use the existing bounded atomic store, but a different fingerprint domain.
// Consume before any provider exchange. Never accept a login handoff here.
function ua_native_sensitive_take(array &$state,string $handle,string $verifier,string $binding,int $now):?int{
    $issued=$state[hash('sha256',$handle)]['issued_at']??null;
    if(!ua_native_handoff_take($state,$handle,$verifier,$binding,$now)||!is_int($issued)||$issued>$now||$now-$issued>UA_NATIVE_SENSITIVE_TTL)return null;
    return $issued;
}

// Only called after provider proof validation; identity and account are not
// supplied by the app. Lock account then acting session before any mutation.
function ua_native_sensitive_apply(PDO $db,string $token,array $pilot,array $identity,string $expectedAccount,string $purpose,callable $recheck):?array{
    $digest=ua_student_native_digest($token);
    if($digest===null||$db->inTransaction()||!$recheck()||!preg_match('/^[a-f0-9]{32}$/D',$expectedAccount)||
        !in_array($purpose,['avatar','delete'],true)||!ua_student_public_identity($identity)||
        !ua_student_native_account_allowed($identity,$pilot))return null;
    $picture=$purpose==='avatar'?ua_student_google_picture($identity['picture']??null):null;
    if($purpose==='avatar'&&$picture===null)return null;
    $id=hex2bin($expectedAccount);
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT a.email,i.subject FROM ua_student_accounts a JOIN ua_student_identities i ON i.account_id=a.id AND i.provider='google' WHERE a.id=? AND a.status='active' AND a.email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if(!$row||$row['email']!==$identity['email']||!hash_equals($row['subject'],$identity['subject'])||!$recheck()){$db->rollBack();return null;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$present=$q->fetchColumn();$q->closeCursor();
        if($present===false){$db->rollBack();return null;}
        if($purpose==='avatar'){
            if(ua_student_toolkit_state($db)!=='present'){$db->rollBack();return null;}
            $q=$db->prepare('INSERT INTO ua_student_account_extras(account_id,revision,payload,avatar_url) VALUES(?,?,NULL,?) ON DUPLICATE KEY UPDATE avatar_url=?');
            $q->execute([$id,random_bytes(16),$picture,$picture]);
            $result=['avatar_url'=>$picture];
        }else{
            $q=$db->prepare('DELETE FROM ua_student_accounts WHERE id=?');$q->execute([$id]);
            if($q->rowCount()!==1){$db->rollBack();return null;}
            $result=['deleted'=>true];
        }
        if(!$recheck()){$db->rollBack();return null;}
        $db->commit();return $result;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();return null;}
}

function ua_native_sensitive_http(string $root,array $server,array $p,PDO $db,string $token,array $account,array $pilot):array{
    if(!UA_NATIVE_HANDOFF_READY||!UA_NATIVE_SENSITIVE_READY)return [503,['error'=>'sensitive_disabled']];
    try{
        $purpose=$p['purpose'];
        $context=ua_native_login_context($root);
        if($context===null||$context['pilot']!==$pilot||!ua_student_native_account_allowed($account,$pilot))return [403,['error'=>'request_denied']];
        $allowed=static fn()=>UA_NATIVE_HANDOFF_READY&&UA_NATIVE_SENSITIVE_READY&&ua_native_login_context($root)===$context&&
            ($purpose!=='delete'||ua_student_delete_enabled($root,$account['email']));
        if(!$allowed())return [403,['error'=>'request_denied']];
        $binding=ua_native_sensitive_binding($context,$token,$account['id'],$purpose);
        if($binding===null)return [403,['error'=>'request_denied']];
        $now=time();
        if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],$now,'login'))return [429,['error'=>'try_later']];
        if($p['action']==='sensitive_challenge'){
            $handle=ua_native_handoff_transaction($root,static function(array &$s)use($p,$binding,$now){return ua_native_handoff_create($s,$p['proof'],$binding,$now);});
            return is_string($handle)?[200,['handle'=>$handle,'expires_in'=>UA_NATIVE_SENSITIVE_TTL]]:[503,['error'=>'unavailable']];
        }
        if($p['action']!=='sensitive_confirm')return [400,['error'=>'invalid_request']];
        $issued=ua_native_handoff_transaction($root,static function(array &$s)use($p,$binding,$now){return ua_native_sensitive_take($s,$p['handle'],$p['verifier'],$binding,$now);});
        if(!is_int($issued))return [403,['error'=>'request_denied']];
        $peer=ua_student_smart_peer_attempt($root,$server,$pilot['rate_key'],$now);
        if(!is_int($peer)||$peer<1||$peer>=15)return [429,['error'=>'try_later']];
        if(($context['risk']['require_stepup']??null)!==false||$peer>=10)return [403,['error'=>'step_up_required']];
        $identity=ua_student_native_exchange($root,$p['code'],$now,$context['native'],$context['oauth'],$issued,$purpose);
        $deadline=$issued+UA_NATIVE_SENSITIVE_TTL;
        $recheck=static fn()=>time()<=$deadline&&$allowed();
        if($identity===null||!$recheck()||$identity['email']!==$account['email']||
            ua_native_risk_decision($identity,$pilot,$context['risk'],$peer)!=='eligible')return [403,['error'=>'request_denied']];
        $result=ua_native_sensitive_apply($db,$token,$pilot,$identity,$account['id'],$purpose,$recheck);
        return $result===null?[403,['error'=>'request_denied']]:[200,$result];
    }catch(Throwable $e){return [503,['error'=>'unavailable']];}
}
