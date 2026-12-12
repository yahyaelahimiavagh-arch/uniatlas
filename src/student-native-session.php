<?php
declare(strict_types=1);
require_once __DIR__.'/student-native-auth.php';
require_once __DIR__.'/student-auth-pilot.php';
require_once __DIR__.'/student-native-handoff.php';
require_once __DIR__.'/student-native-login.php';
require_once __DIR__.'/student-native-privacy.php';
require_once __DIR__.'/student-native-sensitive.php';
require_once __DIR__.'/student-native-toolkit.php';
require_once __DIR__.'/student-assistant-store.php';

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
// Existing-account-only pilot entrypoint. HTTP callers remain unchanged.
function ua_student_native_admit(PDO $db,array $identity,callable $recheck):?array{
    return ua_student_native_admit_transaction($db,$identity,$recheck,null);
}
// Isolated public candidate; not connected to HTTP. Never infer native public
// rollout from web policy alone. Callers must independently authorize rollout.
function ua_student_native_public_candidate(PDO $db,array $identity,array $policy,callable $recheck):?array{
    $policy=ua_student_public_settings($policy);
    if($policy===null)return null;
    return ua_student_native_admit_transaction($db,$identity,$recheck,$policy);
}
function ua_student_native_admit_transaction(PDO $db,array $identity,callable $recheck,?array $public):?array{
    if(!ua_student_public_identity($identity)||$db->inTransaction())return null;
    if($public!==null&&ua_student_public_settings($public)===null)return null;
    $name=(string)$db->query('SELECT DATABASE()')->fetchColumn();
    if($name==='')return null;
    $lock='ua_student_admit_'.substr(hash('sha256',$name),0,32);
    $held=false;
    try{
        $q=$db->prepare('SELECT GET_LOCK(?,3)');$q->execute([$lock]);
        $held=(int)$q->fetchColumn()===1;$q->closeCursor();
        if(!$held||!$recheck())return null;
        $db->beginTransaction();
        $q=$db->prepare("SELECT a.id,a.email,a.status,a.email_verified_at FROM ua_student_identities i JOIN ua_student_accounts a ON a.id=i.account_id WHERE i.provider='google' AND i.subject=? FOR UPDATE");
        $q->execute([$identity['subject']]);$account=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if(!$recheck()){$db->rollBack();return null;}
        if($account!==false){
            if($account['status']!=='active'||$account['email_verified_at']===null||$account['email']!==$identity['email']){
                $db->rollBack();return null;
            }
            $id=$account['id'];
        }else{
            if($public===null||!$public['enrollment_open']||
                ($public['max_accounts']!==null&&(int)$db->query('SELECT COUNT(*) FROM ua_student_accounts')->fetchColumn()>=$public['max_accounts'])){
                $db->rollBack();return null;
            }
            // Stable subject only: a matching email must never link another identity.
            $q=$db->prepare('SELECT id FROM ua_student_accounts WHERE email=? FOR UPDATE');
            $q->execute([$identity['email']]);$exists=$q->fetchColumn();$q->closeCursor();
            if($exists!==false||!$recheck()){$db->rollBack();return null;}
            $id=random_bytes(16);
            $q=$db->prepare("INSERT INTO ua_student_accounts(id,email,email_verified_at,status) VALUES(?,?,UTC_TIMESTAMP(),'active')");
            $q->execute([$id,$identity['email']]);
            $q=$db->prepare("INSERT INTO ua_student_identities(provider,subject,account_id) VALUES('google',?,?)");
            $q->execute([$identity['subject'],$id]);
        }
        $token=ua_student_secret();
        $q=$db->prepare('INSERT INTO ua_student_sessions(digest,account_id,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY))');
        $q->execute([ua_student_native_digest($token),$id]);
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
// Native credential domain; group revocation also includes web sessions.
function ua_student_native_sessions_list(PDO $db,string $token,array $pilot):?array{
    $digest=ua_student_native_digest($token);
    if($digest===null)return null;
    $q=$db->prepare("SELECT a.email,s.created_at,s.expires_at,(s.digest=c.digest) AS is_current FROM ua_student_sessions c JOIN ua_student_accounts a ON a.id=c.account_id JOIN ua_student_sessions s ON s.account_id=a.id WHERE c.digest=? AND c.expires_at>UTC_TIMESTAMP() AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL ORDER BY is_current DESC,s.created_at DESC,s.digest LIMIT 101");
    $q->execute([$digest]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();
    if(!$rows||!ua_student_native_account_allowed(['email'=>$rows[0]['email']],$pilot))return null;
    $items=[];
    foreach(array_slice($rows,0,100) as $row){
        $items[]=['created_at'=>str_replace(' ','T',$row['created_at']).'Z','expires_at'=>str_replace(' ','T',$row['expires_at']).'Z','current'=>(bool)$row['is_current']];
    }
    return ['sessions'=>$items,'truncated'=>count($rows)>100];
}
function ua_student_native_revoke_group(PDO $db,string $token,array $pilot,bool $includeCurrent,callable $recheck):bool{
    $digest=ua_student_native_digest($token);
    if($digest===null||$db->inTransaction()||!$recheck())return false;
    $account=ua_student_native_session_account($db,$token);
    if(!ua_student_native_account_allowed($account,$pilot))return false;
    $id=hex2bin($account['id']);
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT email FROM ua_student_accounts WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$email=$q->fetchColumn();$q->closeCursor();
        if(!ua_student_native_account_allowed(['email'=>$email],$pilot)||!$recheck()){$db->rollBack();return false;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$present=$q->fetchColumn();$q->closeCursor();
        if($present===false){$db->rollBack();return false;}
        $q=$db->prepare($includeCurrent?'DELETE FROM ua_student_sessions WHERE account_id=?':'DELETE FROM ua_student_sessions WHERE account_id=? AND digest<>?');
        $q->execute($includeCurrent?[$id]:[$id,$digest]);
        if(!$recheck()){$db->rollBack();return false;}
        $db->commit();return true;
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        return false;
    }
}
// Account and session locks are shared with revocation. No caller-selected ID.
function ua_student_native_profile(PDO $db,string $token,array $pilot,array $request,callable $recheck):?array{
    $digest=ua_student_native_digest($token);
    $action=$request['action']??null;
    if($digest===null||$db->inTransaction()||!$recheck()||!in_array($action,['profile_name','academic_get','academic_save'],true))return null;
    $name=null;$profile=null;
    if($action==='profile_name'){
        if(!is_string($request['display_name']??null))return null;
        $name=ua_student_display_name($request['display_name']);
        if($name===null)return null;
    }
    if($action==='academic_save'){
        if(!is_array($request['profile']??null))return null;
        $profile=ua_student_academic_normalize($request['profile']);
        if($profile===null)return null;
    }
    $account=ua_student_native_session_account($db,$token);
    if(!ua_student_native_account_allowed($account,$pilot))return null;
    $id=hex2bin($account['id']);
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT email,display_name FROM ua_student_accounts WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if(!$row||!ua_student_native_account_allowed($row,$pilot)||!$recheck()){$db->rollBack();return null;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$present=$q->fetchColumn();$q->closeCursor();
        if($present===false){$db->rollBack();return null;}
        if($action==='profile_name'){
            $q=$db->prepare('UPDATE ua_student_accounts SET display_name=? WHERE id=?');
            $q->execute([$name,$id]);
            $result=['account'=>['id'=>bin2hex($id),'email'=>$row['email'],'display_name'=>$name]];
        }else{
            if($action==='academic_save'){
                $values=array_map(fn($k)=>$profile[$k],UA_ACADEMIC_FIELDS);
                if(count(array_filter($values,fn($v)=>$v!==null))===0){
                    $q=$db->prepare('DELETE FROM ua_student_academic_profiles WHERE account_id=?');$q->execute([$id]);
                }else{
                    $q=$db->prepare('INSERT INTO ua_student_academic_profiles(account_id,university_id,program_name,degree_level,preferred_locale) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE university_id=?,program_name=?,degree_level=?,preferred_locale=?');
                    $q->execute([$id,...$values,...$values]);
                }
            }
            $q=$db->prepare('SELECT university_id,program_name,degree_level,preferred_locale FROM ua_student_academic_profiles WHERE account_id=?');
            $q->execute([$id]);$stored=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
            $normalized=ua_student_academic_normalize($stored===false?array_fill_keys(UA_ACADEMIC_FIELDS,null):$stored);
            if($normalized===null){$db->rollBack();return null;}
            $result=['profile'=>$normalized,'universities'=>ua_student_academic_directory(),'degrees'=>UA_ACADEMIC_DEGREES,'locales'=>UA_ACADEMIC_LOCALES];
        }
        if(!$recheck()){$db->rollBack();return null;}
        $db->commit();return $result;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();return null;}
}
function ua_student_native_transport(array $server,array $cookies):bool{
    return ua_student_pilot_transport($server)&&($server['REQUEST_METHOD']??null)==='POST'
        &&!isset($server['HTTP_ORIGIN'])&&!isset($server['HTTP_COOKIE'])&&$cookies===[]
        &&strtolower(trim(explode(';',(string)($server['CONTENT_TYPE']??''),2)[0]))==='application/json';
}
function ua_student_native_request(string $raw):?array{
    if(strlen($raw)>32768)return null;
    try{$p=json_decode($raw,true,8,JSON_THROW_ON_ERROR);}catch(Throwable $e){return null;}
    if(!is_array($p)||array_is_list($p))return null;
    $action=$p['action']??null;$keys=array_keys($p);sort($keys);
    if(!in_array($action,['toolkit_save','assistant_save'],true)&&strlen($raw)>8192)return null;
    if($action==='assistant_get'&&$keys===['action'])return $p;
    if($action==='assistant_save'&&strlen($raw)<=24576&&$keys===['action','revision','snapshot']&&ua_assistant_revision_valid($p['revision'])&&ua_assistant_snapshot($p['snapshot'])!==null)return $p;
    if(in_array($action,['capabilities','status','logout','sessions_list','sessions_revoke_others','sessions_revoke_all','academic_get','account_export','avatar_get','avatar_remove','toolkit_get'],true)&&$keys===['action'])return $p;
    if($action==='toolkit_save'&&$keys===['action','revision','snapshot']
        &&($p['revision']===null||(is_string($p['revision'])&&preg_match('/^[a-f0-9]{32}$/D',$p['revision'])))
        &&($p['snapshot']===null||(is_array($p['snapshot'])&&ua_student_toolkit_normalize($p['snapshot'])!==null)))return $p;
    if($action==='profile_name'&&$keys===['action','display_name']&&is_string($p['display_name'])&&ua_student_display_name($p['display_name'])!==null)return $p;
    if($action==='academic_save'&&$keys===['action','profile']&&is_array($p['profile'])&&ua_student_academic_normalize($p['profile'])!==null)return $p;
    if($action==='sensitive_challenge'&&$keys===['action','proof','purpose']&&in_array($p['purpose'],['avatar','delete'],true)&&is_string($p['proof'])&&preg_match('/^[A-Za-z0-9_-]{43}$/D',$p['proof']))return $p;
    if($action==='sensitive_confirm'&&$keys===['action','code','handle','purpose','verifier']&&in_array($p['purpose'],['avatar','delete'],true)
        &&is_string($p['code'])&&ua_student_native_code_valid($p['code'])
        &&is_string($p['handle'])&&preg_match('/^[a-f0-9]{64}$/D',$p['handle'])
        &&is_string($p['verifier'])&&preg_match('/^[A-Za-z0-9_-]{43,128}$/D',$p['verifier']))return $p;
    if($action==='challenge'&&$keys===['action','proof']&&is_string($p['proof'])&&preg_match('/^[A-Za-z0-9_-]{43}$/D',$p['proof']))return $p;
    if($action==='stepup_status'&&$keys===['action','handle','verifier']
        &&is_string($p['handle'])&&preg_match('/^[a-f0-9]{64}$/D',$p['handle'])
        &&is_string($p['verifier'])&&preg_match('/^[A-Za-z0-9_-]{43,128}$/D',$p['verifier']))return $p;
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
// Project only the authenticated account's canonical email to existing
// action helpers. No wildcard, supplied account ID, or caller-supplied email.
function ua_native_session_scope(PDO $db,string $token,array $context):?array{
    $account=ua_student_native_session_account($db,$token);
    if(!ua_native_context_account_allowed($account,$context))return null;
    return ['account'=>$account,'scope'=>['emails'=>[$account['email']]]];
}
function ua_student_native_session_dispatch(string $root,array $server,array $cookies,string $raw):array{
    if(!ua_student_native_transport($server,$cookies))return [403,['error'=>'request_denied']];
    $p=ua_student_native_request($raw);
    if($p===null)return [400,['error'=>'invalid_request']];
    if($p['action']==='capabilities'){
        // Capabilities cannot advertise login until the independent release
        // gate and private context both pass. Sensitive actions remain separate.
        $ready=UA_NATIVE_HANDOFF_READY&&ua_native_login_context($root)!==null;
        return [200,['version'=>'1','login_enabled'=>$ready,'sensitive_enabled'=>false]];
    }
    if(in_array($p['action'],['challenge','exchange','stepup_status'],true))return ua_native_login_http($root,$server,$p);
    if(in_array($p['action'],['sensitive_challenge','sensitive_confirm'],true)&&(!UA_NATIVE_HANDOFF_READY||!UA_NATIVE_SENSITIVE_READY))return [503,['error'=>'sensitive_disabled']];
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
        $context=ua_native_login_context($root);
        if(!UA_NATIVE_HANDOFF_READY||$context===null||$context['pilot']!==$pilot)return [503,['error'=>'unavailable']];
        // All admitted native accounts use the same private rollout context
        // and singleton authenticated scope. Logout remains available above.
        $resolved=ua_native_session_scope($db,$token,$context);
        if($resolved===null)return [401,['error'=>'invalid_session']];
        $account=$resolved['account'];$scope=$resolved['scope'];
        $recheck=static fn()=>UA_NATIVE_HANDOFF_READY&&ua_native_login_context($root)===$context;
        if(!$recheck())return [503,['error'=>'unavailable']];
        if(in_array($p['action'],['profile_name','academic_get','academic_save'],true)){
            $result=ua_student_native_profile($db,$token,$scope,$p,$recheck);
            return $result===null?[403,['error'=>'request_denied']]:[200,$result];
        }
        if(in_array($p['action'],['sensitive_challenge','sensitive_confirm'],true))
            return ua_native_sensitive_http($root,$server,$p,$db,$token,$account,$pilot);
        if(in_array($p['action'],['assistant_get','assistant_save'],true)){
            return ua_assistant_http_result($db,$token,$scope['emails'],true,$p,$recheck);
        }
        if(in_array($p['action'],['toolkit_get','toolkit_save'],true)){
            $result=ua_student_native_toolkit($db,$token,$scope,$p,$recheck);
            if($result===null)return [403,['error'=>'request_denied']];
            if(($result['conflict']??false)===true)return [409,['error'=>'revision_conflict']];
            return [200,$result];
        }
        if($p['action']==='account_export'){
            $export=ua_student_native_export($db,$token,$scope,$recheck);
            return $export===null?[403,['error'=>'request_denied']]:[200,['export'=>$export]];
        }
        if(in_array($p['action'],['avatar_get','avatar_remove'],true)){
            $avatar=ua_student_native_avatar($db,$token,$scope,$p['action']==='avatar_remove',$recheck);
            return $avatar===null?[403,['error'=>'request_denied']]:[200,$avatar];
        }
        if($p['action']==='sessions_list'){
            $list=ua_student_native_sessions_list($db,$token,$scope);
            if($list===null)return [401,['error'=>'invalid_session']];
            return $recheck()?[200,$list]:[503,['error'=>'unavailable']];
        }
        if(in_array($p['action'],['sessions_revoke_others','sessions_revoke_all'],true)){
            $all=$p['action']==='sessions_revoke_all';
            return ua_student_native_revoke_group($db,$token,$scope,$all,$recheck)
                ?[200,['revoked'=>true,'signed_out'=>$all]]:[403,['error'=>'request_denied']];
        }
        return [200,['account'=>$account]];
    }catch(Throwable $e){return [503,['error'=>'unavailable']];}
}
