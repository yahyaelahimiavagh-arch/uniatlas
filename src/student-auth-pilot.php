<?php
declare(strict_types=1);
require_once __DIR__.'/student-auth-guard.php';
require_once __DIR__.'/student-sessions.php';
require_once __DIR__.'/student-provider-budget.php';
require_once __DIR__.'/student-academic-profile.php';
require_once __DIR__.'/student-risk-assessment.php';
require_once __DIR__.'/student-adaptive-http.php';
require_once __DIR__.'/student-public-readiness.php';
require_once __DIR__.'/student-account-export.php';
require_once __DIR__.'/student-disposable-trial.php';

// Disabled by default. Separate, private allowlist configuration is required.
// Never expose allowlisted addresses, the HMAC key or provider secrets.
function ua_student_pilot_settings(array $s):?array{
    if(($s['enabled']??null)!==true||!is_string($s['rate_key']??null)||!preg_match('/^[a-f0-9]{64}$/D',$s['rate_key'])
        ||!is_array($s['emails']??null)||count($s['emails'])<1||count($s['emails'])>10)return null;
    foreach($s['emails'] as $email)if(!is_string($email)||ua_student_email($email)!==$email)return null;
    return ['rate_key'=>$s['rate_key'],'emails'=>array_values(array_unique($s['emails']))];
}
function ua_student_pilot_load(string $root):?array{
    try{
        ua_student_guard_directory($root);
        $pilot=ua_student_pilot_settings(ua_student_private_json($root.'/student-auth-pilot.json'));
        if($pilot===null)return null;
        $pilot=ua_student_trial_attach($pilot,ua_student_trial_load($root,$pilot['emails'],time()));
        $public=ua_student_public_load($root);
        return $public===null?$pilot:$pilot+['public'=>$public];
    }catch(Throwable $e){return null;}
}
// Destructive feature remains separately disabled until a disposable-account trial.
function ua_student_delete_settings(array $settings):?string{
    $keys=array_keys($settings);sort($keys);
    if($keys!==['enabled','test_email']||($settings['enabled']??null)!==true||!is_string($settings['test_email']??null)||ua_student_email($settings['test_email'])!==$settings['test_email'])return null;
    return $settings['test_email'];
}
function ua_student_delete_enabled(string $root,?string $email=null):bool{
    if($email===null)return false;
    if(ua_student_public_load($root)!==null)return true;
    try{
        $base=ua_student_pilot_settings(ua_student_private_json($root.'/student-auth-pilot.json'));
        if($base!==null){
            $trial=ua_student_trial_load($root,$base['emails'],time());
            if($trial!==null&&hash_equals($trial['email'],$email))return true;
        }
    }catch(Throwable $e){}
    try{$allowed=ua_student_delete_settings(ua_student_private_json($root.'/student-delete-settings.json'));return $allowed!==null&&hash_equals($allowed,$email);}catch(Throwable $e){return false;}
}
function ua_student_pilot_transport(array $server):bool{
    return ($server['HTTP_HOST']??null)===UA_STUDENT_GOOGLE_HOST
        &&in_array($server['HTTPS']??null,['on','1'],true);
}
require_once __DIR__.'/student-assistant-store.php';
function ua_student_pilot_parse(string $raw):?array{
    if(strlen($raw)>24576)return null;
    try{$p=json_decode($raw,true,8,JSON_THROW_ON_ERROR);}catch(Throwable $e){return null;}
    if(!is_array($p)||array_is_list($p))return null;
    $action=$p['action']??null;
    if(in_array($action,['assistant_get','assistant_save'],true)){
        $fields=$action==='assistant_get'?['action','csrf']:['action','csrf','revision','snapshot'];
        $keys=array_keys($p);sort($keys);sort($fields);
        if($keys!==$fields||!is_string($p['csrf'])||!preg_match('/^[a-f0-9]{64}$/D',$p['csrf']))return null;
        if($action==='assistant_save'&&(!ua_assistant_revision_valid($p['revision'])||ua_assistant_snapshot($p['snapshot'])===null))return null;
        return $p;
    }
    if(in_array($action,['adaptive_login','smart_login','adaptive_stepup'],true))return ua_student_adaptive_envelope($p)?$p:null;
    if(!in_array($action,['challenge','login','logout','status','profile_name','academic_get','academic_save','account_export','sessions_list','sessions_revoke_others','sessions_revoke_all','delete_challenge','delete_confirm','toolkit_get','toolkit_save','avatar_challenge','avatar_confirm','avatar_clear'],true))return null;
    $fields=match($action){'login'=>['action','csrf','credential','captcha'],'profile_name'=>['action','csrf','display_name'],'academic_get'=>['action','csrf'],'academic_save'=>['action','csrf','profile'],'account_export','sessions_list','sessions_revoke_others','sessions_revoke_all','delete_challenge'=>['action','csrf'],'delete_confirm'=>['action','csrf','credential'],'toolkit_get'=>['action','csrf'],'toolkit_save'=>['action','csrf','revision','snapshot'],'avatar_challenge','avatar_clear'=>['action','csrf'],'avatar_confirm'=>['action','csrf','credential'],default=>['action']};
    $keys=array_keys($p);sort($keys);sort($fields);if($keys!==$fields)return null;
    if(in_array($action,['login','profile_name','academic_get','academic_save','account_export','sessions_list','sessions_revoke_others','sessions_revoke_all','delete_challenge','delete_confirm','toolkit_get','toolkit_save','avatar_challenge','avatar_confirm','avatar_clear'],true)){
        if(!is_string($p['csrf'])||!preg_match('/^[a-f0-9]{64}$/D',$p['csrf']))return null;
    }
    if($action==='login'){
        foreach(['credential','captcha'] as $k)if(!is_string($p[$k])||strlen($p[$k])<1||strlen($p[$k])>16384)return null;
        if(!preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D',$p['credential'])||preg_match('/[\x00-\x20\x7f]/',$p['captcha']))return null;
    }
    if(in_array($action,['delete_confirm','avatar_confirm'],true)&&(!is_string($p['credential'])||strlen($p['credential'])>16384||!preg_match('/^[A-Za-z0-9_-]+\\.[A-Za-z0-9_-]+\\.[A-Za-z0-9_-]+$/D',$p['credential'])))return null;
    if($action==='toolkit_save'&&(($p['revision']!==null&&(!is_string($p['revision'])||!preg_match('/^[a-f0-9]{32}$/D',$p['revision'])))||($p['snapshot']!==null&&(!is_array($p['snapshot'])||ua_student_toolkit_normalize($p['snapshot'])===null))))return null;
    if($action==='profile_name'&&(!is_string($p['display_name'])||ua_student_display_name($p['display_name'])===null))return null;
    if($action==='academic_save'&&(!is_array($p['profile'])||ua_student_academic_normalize($p['profile'])===null))return null;
    return $p;
}
// Existing login limits and shared provider budget apply to both login modes.
function ua_student_pilot_dispatch(string $root,array $server,array $cookies,string $raw):array{
    if(!ua_student_pilot_transport($server)||!ua_student_guard_same_origin($server))return [403,['error'=>'request_denied']];
    if(strtolower(trim(explode(';',(string)($server['CONTENT_TYPE']??''),2)[0]))!=='application/json')return [415,['error'=>'json_required']];
    $p=ua_student_pilot_parse($raw);
    $token=is_string($cookies[UA_STUDENT_SESSION_COOKIE]??null)?$cookies[UA_STUDENT_SESSION_COOKIE]:'';
    // Logout is protected by exact Origin, HTTPS and JSON-only POST (no CORS).
    // It remains available when login is disabled or its budget is exhausted.
    if(($p['action']??null)==='logout'){
        try{
            if(isset($cookies['UAStudentChallenge'])&&is_string($cookies['UAStudentChallenge'])){
                if(!ua_student_guard_open_session($root))return [503,['error'=>'unavailable']];
                ua_student_adaptive_cancel($_SESSION);
                unset($_SESSION['ua_google_challenge'],$_SESSION['ua_student_login_mode'],$_SESSION['ua_delete_challenge'],$_SESSION['ua_avatar_challenge'],$_SESSION['ua_student_auth_policy']);
                $receipt=ua_student_issuance_take($_SESSION,$token,time());
                if($receipt!==null)ua_student_revoke_issuance(ua_student_db($root),$receipt);
                if(ua_student_session_digest_or_null($token)!==null)ua_student_session_revoke(ua_student_db($root),$token);
                if(!session_write_close())return [503,['error'=>'unavailable']];
            }elseif(ua_student_session_digest_or_null($token)!==null)ua_student_session_revoke(ua_student_db($root),$token);
            if(!setcookie(UA_STUDENT_SESSION_COOKIE,'',ua_student_session_cookie_options(time()-3600)))return [503,['error'=>'unavailable']];
            return [200,['signed_out'=>true]];
        }catch(Throwable $e){if(session_status()===PHP_SESSION_ACTIVE)session_abort();return [503,['error'=>'unavailable']];}
    }
    $pilot=ua_student_pilot_load($root);
    if($pilot===null)return [404,['error'=>'unavailable']];
    if($p===null)return [400,['error'=>'invalid_request']];
    try{
        if($p['action']==='status'){
            $mode=ua_student_public_mode($pilot);
            $modeData=$mode==='pilot'?[]:['account_mode'=>$mode];
            if(ua_student_session_digest_or_null($token)===null)return [200,['account'=>null]+$modeData];
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),'account'))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            $account=ua_student_session_account($db,$token);
            $scope=ua_student_account_scope($account,$pilot);
            if($scope===[])$account=null;
            if($account===null)return [200,['account'=>null]+$modeData];
            $body=['account'=>$account,'profile_csrf'=>ua_student_profile_csrf($token),'delete_enabled'=>ua_student_delete_enabled($root,$account['email'])]+$modeData;
            // Optional read-only overview, never block a valid account on missing academic data.
            try{
                if(ua_student_academic_state($db)==='present'){
                    $profile=ua_student_academic_read($db,$token,ua_student_auth_session_scope($db,$token,$pilot));
                    if($profile!==null){
                        $university=null;
                        foreach(ua_student_academic_directory() as $entry){
                            if($entry['id']===$profile['university_id']){$university=$entry;break;}
                        }
                        $body['academic_overview']=['profile'=>$profile,'university'=>$university];
                    }
                }
            }catch(Throwable $e){/* optional overview remains unavailable */}
            try{
                if(ua_student_toolkit_state($db)==='present'){
                    $body['avatar_available']=true;
                    $body['toolkit_available']=true;
                    $body['avatar_url']=ua_student_avatar_read($db,$token,ua_student_auth_session_scope($db,$token,$pilot));
                }
            }catch(Throwable $e){unset($body['avatar_available'],$body['avatar_url'],$body['toolkit_available']);}
            if(UA_ASSISTANT_HTTP_READY){try{if(ua_assistant_schema_state($db)==='present')$body['assistant_available']=true;}catch(Throwable $e){/* Fail closed. */}}
            return [200,$body];
        }
        if(in_array($p['action'],['avatar_challenge','avatar_confirm','avatar_clear'],true)){
            $expected=ua_student_profile_csrf($token);
            if($expected===null||!hash_equals($expected,$p['csrf']))return [403,['error'=>'request_denied']];
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),$p['action']==='avatar_clear'?'account':'login'))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            $a=ua_student_session_account($db,$token);
            if($a===null||ua_student_account_scope($a,$pilot)===[])return [403,['error'=>'request_denied']];
            if(ua_student_toolkit_state($db)!=='present')return [503,['error'=>'unavailable']];
            if($p['action']==='avatar_clear'){
                if(!ua_student_avatar_change($db,$token,ua_student_auth_session_scope($db,$token,$pilot),null))return [403,['error'=>'request_denied']];
                return [200,['avatar_url'=>null]];
            }
            if(!ua_student_guard_open_session($root))return [503,['error'=>'unavailable']];
            if($p['action']==='avatar_challenge'){
                $nonce=ua_student_delete_challenge($_SESSION,$token,$a['id'],time(),'avatar');
                if(!session_write_close()||$nonce===null)return [503,['error'=>'unavailable']];
                $cfg=ua_student_google_config($root);
                return [200,['nonce'=>$nonce,'client_id'=>$cfg['oauth']['client_id']]];
            }
            $challenge=ua_student_delete_take($_SESSION,$token,time(),'avatar');
            if(!session_write_close())return [503,['error'=>'unavailable']];
            if($challenge===null||$challenge['account']!==$a['id'])return [403,['error'=>'request_denied']];
            $identity=ua_student_google_verify_identity($root,$p['credential'],$challenge['nonce'],time(),true);
            $current=ua_student_pilot_load($root);
            if($identity===null||$current===null||time()>$challenge['issued']+180)return [403,['error'=>'request_denied']];
            if(!ua_student_avatar_change($db,$token,ua_student_auth_session_scope($db,$token,$current),$identity,$challenge['account']))return [403,['error'=>'request_denied']];
            return [200,['avatar_url'=>$identity['picture']]];
        }
        if(in_array($p['action'],['assistant_get','assistant_save'],true)){
            $expected=ua_student_profile_csrf($token);
            if($expected===null||!hash_equals($expected,$p['csrf']))return [403,['error'=>'request_denied']];
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),'account'))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            $scope=ua_student_auth_session_scope($db,$token,$pilot);
            if($scope===[])return [403,['error'=>'request_denied']];
            $request=$p;unset($request['csrf']);
            return ua_assistant_http_result($db,$token,$scope,false,$request,static fn()=>ua_student_pilot_load($root)===$pilot);
        }
        if(in_array($p['action'],['toolkit_get','toolkit_save'],true)){
            $expected=ua_student_profile_csrf($token);
            if($expected===null||!hash_equals($expected,$p['csrf']))return [403,['error'=>'request_denied']];
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),'account'))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            $a=ua_student_session_account($db,$token);
            if($a===null||ua_student_account_scope($a,$pilot)===[])return [403,['error'=>'request_denied']];
            if(ua_student_toolkit_state($db)!=='present')return [503,['error'=>'unavailable']];
            $result=$p['action']==='toolkit_get'?ua_student_toolkit_read($db,$token,ua_student_auth_session_scope($db,$token,$pilot)):ua_student_toolkit_write($db,$token,ua_student_auth_session_scope($db,$token,$pilot),$p['revision'],$p['snapshot']);
            if($result===null)return [403,['error'=>'request_denied']];
            if(($result['conflict']??false)===true)return [409,['error'=>'revision_conflict']];
            return [200,$result];
        }
        if(in_array($p['action'],['delete_challenge','delete_confirm'],true)){
            $expected=ua_student_profile_csrf($token);
            if($expected===null||!hash_equals($expected,$p['csrf']))return [403,['error'=>'request_denied']];
            // Provider verification is limited by the existing login guard.
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time()))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            $account=ua_student_session_account($db,$token);
            if($account===null||ua_student_account_scope($account,$pilot)===[])return [403,['error'=>'request_denied']];
            if(!ua_student_delete_enabled($root,$account['email']))return [404,['error'=>'unavailable']];
            if(!ua_student_guard_open_session($root))return [503,['error'=>'unavailable']];
            if($p['action']==='delete_challenge'){
                $nonce=ua_student_delete_challenge($_SESSION,$token,$account['id'],time());
                if(!session_write_close()||$nonce===null)return [503,['error'=>'unavailable']];
                $cfg=ua_student_google_config($root);
                return [200,['nonce'=>$nonce,'client_id'=>$cfg['oauth']['client_id']]];
            }
            $challenge=ua_student_delete_take($_SESSION,$token,time());
            if(!session_write_close())return [503,['error'=>'unavailable']];
            if($challenge===null||$challenge['account']!==$account['id'])return [403,['error'=>'request_denied']];
            $identity=ua_student_google_verify_identity($root,$p['credential'],$challenge['nonce'],time());
            $current=ua_student_pilot_load($root);
            if($identity===null||$current===null||!ua_student_delete_enabled($root,$account['email'])||time()>$challenge['issued']+180)return [403,['error'=>'request_denied']];
            if(!ua_student_delete_verified($db,$token,ua_student_auth_session_scope($db,$token,$current),$identity,$challenge['account']))return [403,['error'=>'request_denied']];
            setcookie(UA_STUDENT_SESSION_COOKIE,'',ua_student_session_cookie_options(time()-3600));
            return [200,['deleted'=>true]];
        }
        if($p['action']==='account_export'){
            $expected=ua_student_profile_csrf($token);
            if($expected===null||!hash_equals($expected,$p['csrf']))return [403,['error'=>'request_denied']];
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),'account'))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            $result=ua_student_account_export($db,$token,ua_student_auth_session_scope($db,$token,$pilot));
            if($result===null)return [403,['error'=>'request_denied']];
            $current=ua_student_pilot_load($root);
            if($current===null||$current!==$pilot)return [403,['error'=>'request_denied']];
            return [200,['export'=>$result]];
        }
        if(in_array($p['action'],['sessions_list','sessions_revoke_others','sessions_revoke_all'],true)){
            $expected=ua_student_profile_csrf($token);
            if($expected===null||!hash_equals($expected,$p['csrf']))return [403,['error'=>'request_denied']];
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),'account'))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            if($p['action']==='sessions_list'){
                $list=ua_student_sessions_list($db,$token,ua_student_auth_session_scope($db,$token,$pilot));
                return $list===null?[403,['error'=>'request_denied']]:[200,$list];
            }
            $all=$p['action']==='sessions_revoke_all';
            if(!ua_student_sessions_revoke_group($db,$token,ua_student_auth_session_scope($db,$token,$pilot),$all))return [403,['error'=>'request_denied']];
            if($all)setcookie(UA_STUDENT_SESSION_COOKIE,'',ua_student_session_cookie_options(time()-3600));
            return [200,['revoked'=>true,'signed_out'=>$all]];
        }
        if($p['action']==='profile_name'){
            $expected=ua_student_profile_csrf($token);
            if($expected===null||!hash_equals($expected,$p['csrf']))return [403,['error'=>'request_denied']];
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),'account'))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            $account=ua_student_profile_name_update($db,$token,ua_student_auth_session_scope($db,$token,$pilot),$p['display_name']);
            if($account===null)return [403,['error'=>'request_denied']];
            return [200,['account'=>$account]];
        }
        if(in_array($p['action'],['academic_get','academic_save'],true)){
            $expected=ua_student_profile_csrf($token);
            if($expected===null||!hash_equals($expected,$p['csrf']))return [403,['error'=>'request_denied']];
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time(),'account'))return [429,['error'=>'try_later']];
            $db=ua_student_db($root);
            $account=ua_student_session_account($db,$token);
            if($account===null||ua_student_account_scope($account,$pilot)===[])return [403,['error'=>'request_denied']];
            // No automatic migration; missing/mismatched schema affects only academic actions.
            if(ua_student_academic_state($db)!=='present')return [503,['error'=>'unavailable']];
            $profile=$p['action']==='academic_get'?ua_student_academic_read($db,$token,ua_student_auth_session_scope($db,$token,$pilot)):ua_student_academic_write($db,$token,ua_student_auth_session_scope($db,$token,$pilot),$p['profile']);
            if($profile===null)return [403,['error'=>'request_denied']];
            return [200,$p['action']==='academic_get'?['profile'=>$profile,'universities'=>ua_student_academic_directory()]:['profile'=>$profile]];
        }
        if(in_array($p['action'],['adaptive_login','smart_login','adaptive_stepup'],true)){
            return ua_student_adaptive_http($root,$server,$pilot,$p,$token);
        }
        if($p['action']==='challenge'){
            // Charge before creating a disk-backed PHP session to bound anonymous storage.
            if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time()))return [429,['error'=>'try_later']];
            $cfg=ua_student_google_config($root);
            if(!ua_student_guard_open_session($root))return [503,['error'=>'unavailable']];
            $risk=ua_student_adaptive_config($root);
            if($risk===null&&(isset($pilot['public'])||file_exists($root.'/student-adaptive-settings.json')||is_link($root.'/student-adaptive-settings.json'))){
                session_write_close();return [503,['error'=>'unavailable']];
            }
            ua_student_adaptive_cancel($_SESSION);
            unset($_SESSION['ua_delete_challenge'],$_SESSION['ua_avatar_challenge']);
            $_SESSION['ua_student_login_mode']=$risk===null?'checkbox':'smart';
            $_SESSION['ua_student_auth_policy']=hash('sha256',json_encode($pilot,JSON_THROW_ON_ERROR));
            $c=ua_student_guard_new_challenge($_SESSION,time());
            if(!session_write_close())return [503,['error'=>'unavailable']];
            $body=['nonce'=>$c['nonce'],'csrf'=>$c['csrf'],'client_id'=>$cfg['oauth']['client_id'],'site_key'=>$cfg['captcha']['site_key']];
            if($risk!==null){$body['login_mode']='smart';}
            $mode=ua_student_public_mode($pilot);if($mode!=='pilot')$body['account_mode']=$mode;
            return [200,$body];
        }
        if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time()))return [429,['error'=>'try_later']];
        if(!ua_student_guard_open_session($root))return [503,['error'=>'unavailable']];
        if(isset($pilot['public'])||($_SESSION['ua_student_auth_policy']??null)!==hash('sha256',json_encode($pilot,JSON_THROW_ON_ERROR))||($_SESSION['ua_student_login_mode']??'checkbox')!=='checkbox'
            ||file_exists($root.'/student-adaptive-settings.json')||is_link($root.'/student-adaptive-settings.json')){
            session_write_close();return [403,['error'=>'request_denied']];
        }
        $nonce=ua_student_guard_take_challenge($_SESSION,$server,$p['csrf'],time());
        if($nonce===null){session_write_close();return [403,['error'=>'request_denied']];}
        $challengeSessionId=session_id();
        $generation=ua_student_adaptive_begin($_SESSION,time());
        if(!session_write_close())return [503,['error'=>'unavailable']];
        $cfg=ua_student_google_config($root);
        if(!ua_student_provider_budget_charge($root,time()))return [429,['error'=>'try_later']];
        if(!ua_student_captcha_verify($cfg['captcha'],$p['captcha']))return [403,['error'=>'login_denied']];
        $identity=ua_student_google_verify_identity($root,$p['credential'],$nonce,time());
        if(!ua_student_guard_open_session($root))return [503,['error'=>'unavailable']];
        $current=ua_student_pilot_load($root);
        if($challengeSessionId===''||!hash_equals($challengeSessionId,session_id())
            ||$current===null||$current!==$pilot
            ||($_SESSION['ua_student_login_mode']??null)!=='checkbox'
            ||file_exists($root.'/student-adaptive-settings.json')||is_link($root.'/student-adaptive-settings.json')
            ||!ua_student_adaptive_consume($_SESSION,$generation,time())
            ||!ua_student_adaptive_identity_allowed($identity,$current)){
            session_write_close();return [403,['error'=>'login_denied']];
        }
        $db=ua_student_db($root);
        $session=ua_student_auth_admit($db,$identity,$current,$token,fn()=>ua_student_pilot_load($root)===$current);
        if($session===null){session_write_close();return [403,['error'=>'login_denied']];}
        ua_student_adaptive_cancel($_SESSION);
        unset($_SESSION['ua_student_login_mode'],$_SESSION['ua_student_auth_policy']);
        ua_student_issuance_remember($_SESSION,$session['token'],$token,time());
        if(!session_write_close()){
            ua_student_session_revoke($db,$session['token']);return [503,['error'=>'unavailable']];
        }
        if(!setcookie(UA_STUDENT_SESSION_COOKIE,$session['token'],ua_student_session_cookie_options(time()+$session['expires_in']))){
            ua_student_session_revoke($db,$session['token']);return [503,['error'=>'unavailable']];
        }
        return [200,['signed_in'=>true]];
    }catch(Throwable $e){
        if(session_status()===PHP_SESSION_ACTIVE)session_abort();
        return [503,['error'=>'unavailable']];
    }
}
