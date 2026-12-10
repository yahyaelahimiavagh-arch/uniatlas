<?php
declare(strict_types=1);
require_once __DIR__.'/student-native-auth.php';
require_once __DIR__.'/student-auth-pilot.php';
require_once __DIR__.'/student-native-handoff.php';
require_once __DIR__.'/student-native-login.php';

// Domain-separated mobile bearer envelope. Only issue after a verified native
// admission and completed risk/step-up. Browser cookies alone cannot authorize it.
function ua_student_native_bearer(string $token,string $key):?string{
    if(ua_student_session_digest_or_null($token)===null||!preg_match('/^[a-f0-9]{64}$/D',$key))return null;
    return 'n1.'.$token.'.'.hash_hmac('sha256','ua-native-session-v1:'.$token,hex2bin($key));
}
function ua_student_native_unwrap(string $header,string $key):?string{
    if(!preg_match('/^Bearer (n1\.([a-f0-9]{64})\.[a-f0-9]{64})$/D',$header,$m))return null;
    $expected=ua_student_native_bearer($m[2],$key);
    return $expected!==null&&hash_equals($expected,$m[1])?$m[2]:null;
}
// The random native secret is NOT a valid browser credential for its row.
// Both domains share the existing session table for account-wide revocation.
function ua_student_native_digest(string $token):?string{
    return ua_student_session_digest_or_null($token)===null?null:
        hash('sha256','ua-native-session-v1:'.$token,true);
}
function ua_student_native_session_account(PDO $db,string $token):?array{
    $digest=ua_student_native_digest($token);
    if($digest===null)return null;
    $q=$db->prepare("SELECT a.id,a.email,a.display_name FROM ua_student_sessions s JOIN ua_student_accounts a ON a.id=s.account_id WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL");
    $q->execute([$digest]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
    if($row===false)return null;
    return ['id'=>bin2hex($row['id']),'email'=>$row['email'],'display_name'=>$row['display_name']];
}
function ua_student_native_session_revoke(PDO $db,string $token):void{
    $digest=ua_student_native_digest($token);
    if($digest!==null)ua_student_revoke_issuance($db,$digest);
}
// Existing-account-only issuance. Share the admission lock and account row
// lock with web issuance/revocation; never create accounts or link identities.
function ua_student_native_admit(PDO $db,array $identity,callable $recheck):?array{
    if(!ua_student_public_identity($identity)||$db->inTransaction())return null;
    $name=(string)$db->query('SELECT DATABASE()')->fetchColumn();
    if($name==='')return null;
    $lock='ua_student_admit_'.substr(hash('sha256',$name),0,32);
    $held=false;
    try{
        $q=$db->prepare('SELECT GET_LOCK(?,3)');$q->execute([$lock]);
        $held=(int)$q->fetchColumn()===1;$q->closeCursor();
        if(!$held||!$recheck())return null;
        $db->beginTransaction();
        $q=$db->prepare("SELECT a.id,a.email FROM ua_student_identities i JOIN ua_student_accounts a ON a.id=i.account_id WHERE i.provider='google' AND i.subject=? AND a.status='active' AND a.email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$identity['subject']]);$account=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if($account===false||$account['email']!==$identity['email']||!$recheck()){
            $db->rollBack();return null;
        }
        $token=ua_student_secret();
        $q=$db->prepare('INSERT INTO ua_student_sessions(digest,account_id,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY))');
        $q->execute([ua_student_native_digest($token),$account['id']]);
        if(!$recheck()){$db->rollBack();return null;}
        $db->commit();
        return ['token'=>$token,'expires_in'=>UA_STUDENT_SESSION_TTL];
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        return null;
    }finally{
        if($held){$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();}
    }
}
function ua_student_native_transport(array $server,array $cookies):bool{
    return ua_student_pilot_transport($server)&&($server['REQUEST_METHOD']??null)==='POST'
        &&!isset($server['HTTP_ORIGIN'])&&!isset($server['HTTP_COOKIE'])&&$cookies===[]
        &&strtolower(trim(explode(';',(string)($server['CONTENT_TYPE']??''),2)[0]))==='application/json';
}
function ua_student_native_request(string $raw):?array{
    if(strlen($raw)>8192)return null;
    try{$p=json_decode($raw,true,8,JSON_THROW_ON_ERROR);}catch(Throwable $e){return null;}
    if(!is_array($p)||array_is_list($p))return null;
    $action=$p['action']??null;$keys=array_keys($p);sort($keys);
    if(in_array($action,['capabilities','status','logout'],true)&&$keys===['action'])return $p;
    if($action==='challenge'&&$keys===['action','proof']&&is_string($p['proof'])&&preg_match('/^[A-Za-z0-9_-]{43}$/D',$p['proof']))return $p;
    if($action==='exchange'&&$keys===['action','code','handle','verifier']
        &&is_string($p['code'])&&ua_student_native_code_valid($p['code'])
        &&is_string($p['handle'])&&preg_match('/^[a-f0-9]{64}$/D',$p['handle'])
        &&is_string($p['verifier'])&&preg_match('/^[A-Za-z0-9_-]{43,128}$/D',$p['verifier']))return $p;
    return null;
}
// Draft dispatcher, intentionally not deployed in the manifest. No login or
// token issuance until native risk controls and physical OAuth tests are ready.
// Native pilot is deliberately narrower than public web account scope.
function ua_student_native_account_allowed(?array $account,array $pilot):bool{
    $email=$account['email']??null;
    return is_string($email)&&ua_student_email($email)===$email
        &&is_array($pilot['emails']??null)&&in_array($email,$pilot['emails'],true);
}
function ua_student_native_session_dispatch(string $root,array $server,array $cookies,string $raw):array{
    if(!ua_student_native_transport($server,$cookies))return [403,['error'=>'request_denied']];
    $p=ua_student_native_request($raw);
    if($p===null)return [400,['error'=>'invalid_request']];
    if($p['action']==='capabilities')return [200,['version'=>'1','login_enabled'=>false]];
    if(in_array($p['action'],['challenge','exchange'],true))return ua_native_login_http($root,$server,$p);
    try{
        $pilot=ua_student_pilot_load($root);
        if($pilot===null)return [503,['error'=>'unavailable']];
        $header=$server['HTTP_AUTHORIZATION']??'';
        if(!is_string($header))return [401,['error'=>'invalid_session']];
        $token=ua_student_native_unwrap($header,$pilot['rate_key']);
        if($token===null)return [401,['error'=>'invalid_session']];
        if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),'account'))return [429,['error'=>'try_later']];
        $db=ua_student_db($root);
        // Revocation remains possible when native sign-in policy is disabled.
        if($p['action']==='logout'){
            ua_student_native_session_revoke($db,$token);
            return [200,['signed_out'=>true]];
        }
        $native=ua_student_native_load($root);
        if($native===null)return [503,['error'=>'unavailable']];
        $account=ua_student_native_session_account($db,$token);
        if(!ua_student_native_account_allowed($account,$pilot))return [401,['error'=>'invalid_session']];
        if(ua_student_pilot_load($root)!==$pilot||ua_student_native_load($root)!==$native)return [503,['error'=>'unavailable']];
        return [200,['account'=>$account]];
    }catch(Throwable $e){return [503,['error'=>'unavailable']];}
}
