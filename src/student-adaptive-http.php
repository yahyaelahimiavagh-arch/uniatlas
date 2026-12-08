<?php
declare(strict_types=1);
require_once __DIR__.'/student-adaptive-policy.php';
require_once __DIR__.'/student-risk-assessment.php';
require_once __DIR__.'/student-provider-budget.php';
require_once __DIR__.'/student-sessions.php';
require_once __DIR__.'/student-public-readiness.php';

// Explicit private rollout gate. Existing diagnostic settings alone never enable this.
function ua_student_adaptive_config(string $root):?array{
    try{
        $settings=ua_student_private_json($root.'/student-adaptive-settings.json');
        if($settings!==['enabled'=>true]&&$settings!==['enabled'=>true,'require_stepup'=>true])return null;
        $config=ua_student_risk_config($root);
        if($config===null)return null;
        return $config+['require_stepup'=>($settings['require_stepup']??false)===true];
    }catch(Throwable $e){return null;}
}
function ua_student_adaptive_identity_allowed(?array $identity,array $pilot):bool{
    return $identity!==null&&($identity['provider']??null)==='google'
        &&($identity['email_authoritative']??null)===true
        &&ua_student_public_identity($identity)
        &&(isset($pilot['public'])||in_array($identity['email'],$pilot['emails'],true));
}
function ua_student_adaptive_envelope(array $p):bool{
    $action=$p['action']??null;
    $fields=match($action){
        'adaptive_login'=>['action','csrf','credential','risk_token'],
        'smart_login'=>['action','csrf','credential'],
        'adaptive_stepup'=>['action','proof','captcha'],
        default=>null
    };
    if($fields===null)return false;
    $keys=array_keys($p);sort($keys);sort($fields);
    if($keys!==$fields)return false;
    foreach($p as $k=>$v){
        if(!is_string($v)||$v===''||strlen($v)>16384)return false;
        if(in_array($k,['csrf','proof'],true)&&!preg_match('/^[a-f0-9]{64}$/D',$v))return false;
        if($k==='credential'&&!preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D',$v))return false;
        if(in_array($k,['risk_token','captcha'],true)&&preg_match('/[\x00-\x20\x7f]/',$v))return false;
    }
    return true;
}
// Called only by the canonical HTTPS, exact-Origin JSON pilot dispatcher.
// The challenge session remains locked during final authorization and persistence.
function ua_student_adaptive_http(string $root,array $server,array $pilot,array $p,string $previousToken):array{
    $risk=ua_student_adaptive_config($root);
    if($risk===null)return [404,['error'=>'unavailable']];
    if(!ua_student_guard_allow($root,$server,$pilot['rate_key'],time()))return [429,['error'=>'try_later']];
    if(!ua_student_guard_open_session($root))return [503,['error'=>'unavailable']];
    $mode=$_SESSION['ua_student_login_mode']??null;
    if(!in_array($mode,['adaptive','smart'],true)||($p['action']==='smart_login'&&$mode!=='smart')||($p['action']==='adaptive_login'&&$mode!=='adaptive')||($_SESSION['ua_student_auth_policy']??null)!==hash('sha256',json_encode($pilot,JSON_THROW_ON_ERROR))){
        session_write_close();return [403,['error'=>'request_denied']];
    }
    $initial=in_array($p['action'],['adaptive_login','smart_login'],true);
    $smart=$mode==='smart';
    $stepDeadline=null;$peerPressure=false;
    if($smart&&ua_student_adaptive_failures($_SESSION,time())>=15){session_write_close();return [429,['error'=>'try_later']];}
    if($initial){
        $nonce=ua_student_guard_take_challenge($_SESSION,$server,$p['csrf'],time());
        if($nonce===null){session_write_close();return [403,['error'=>'request_denied']];}
        $identity=null;
        if($smart){
            $peerCount=ua_student_smart_peer_attempt($root,$server,$pilot['rate_key'],time());
            if($peerCount===null){session_write_close();return [503,['error'=>'unavailable']];}
            if($peerCount>=15){session_write_close();return [429,['error'=>'try_later']];}
            $peerPressure=$peerCount>=10;
        }
    }else{
        $issued=$_SESSION['ua_student_stepup']['issued_at']??null;
        $stepDeadline=is_int($issued)?$issued+UA_STUDENT_STEPUP_TTL:null;
        $identity=ua_student_stepup_take($_SESSION,$p['proof'],time());
        if(!ua_student_adaptive_identity_allowed($identity,$pilot)){
            session_write_close();return [403,['error'=>'request_denied']];
        }
    }
    $challengeSessionId=session_id();
    $generation=ua_student_adaptive_begin($_SESSION,time());
    if(!session_write_close())return [503,['error'=>'unavailable']];
    // No provider work under the PHP file lock.
    // Ordinary smart login verifies Google identity without a CAPTCHA assessment.
    if((!$smart||!$initial)&&!ua_student_provider_budget_charge($root,time()))return [429,['error'=>'try_later']];
    if($initial){
        $score=$smart?null:ua_student_risk_assess($risk,$p['risk_token'],UA_STUDENT_RISK_LOGIN_ACTION);
        $identity=($smart||$score!==null)?ua_student_google_verify_identity($root,$p['credential'],$nonce,time()):null;
        $checkboxOk=false;
    }else{
        $cfg=ua_student_google_config($root);
        $checkboxOk=ua_student_captcha_verify($cfg['captcha'],$p['captcha']);
        $score=null;
    }
    if(!ua_student_guard_open_session($root))return [503,['error'=>'unavailable']];
    if($challengeSessionId===''||!hash_equals($challengeSessionId,session_id())){session_write_close();return [403,['error'=>'request_denied']];}
    // A different challenge or logout invalidates any in-flight provider result.
    $current=ua_student_pilot_load($root);
    $currentRisk=ua_student_adaptive_config($root);
    if($current===null||$currentRisk===null||$currentRisk!==$risk
        ||$current!==$pilot
        ||($_SESSION['ua_student_login_mode']??null)!==$mode){
        session_write_close();return [403,['error'=>'request_denied']];
    }
    $verified=ua_student_adaptive_identity_allowed($identity,$current);
    if($initial){
        $trialStep=$verified&&($current['trial']['force_stepup']??false)===true&&($current['trial']['email']??null)===$identity['email'];
        $decision=$smart?ua_student_smart_finish($_SESSION,$generation,$verified,$risk['require_stepup']||$peerPressure||$trialStep,time()):ua_student_adaptive_finish($_SESSION,$generation,$score,$verified,$risk['require_stepup'],time());
        if($decision==='step_up'){
            $proof=ua_student_stepup_start($_SESSION,$identity,time());
            if(!session_write_close())return [503,['error'=>'unavailable']];
            return $proof===null?[403,['error'=>'login_denied']]:[200,['step_up_required'=>true,'proof'=>$proof]];
        }
        $authorized=$decision==='eligible';
    }else{
        $fresh=ua_student_adaptive_consume($_SESSION,$generation,time());
        $authorized=$fresh&&$verified&&$checkboxOk&&$stepDeadline!==null&&time()<=$stepDeadline;
        if($fresh&&!$authorized)ua_student_adaptive_record_failure($_SESSION,time());
    }
    if(!$authorized){session_write_close();return [403,['error'=>'login_denied']];}
    // Final session issuance is still delegated to the existing identity-safe persistence layer.
    $db=ua_student_db($root);
    $session=ua_student_auth_admit($db,$identity,$current,$previousToken,fn()=>ua_student_pilot_load($root)===$current);
    if($session===null){
        ua_student_adaptive_record_failure($_SESSION,time());session_write_close();
        return [403,['error'=>'login_denied']];
    }
    ua_student_adaptive_clear_failure($_SESSION);
    ua_student_adaptive_cancel($_SESSION);
    unset($_SESSION['ua_student_login_mode'],$_SESSION['ua_student_auth_policy']);
    ua_student_issuance_remember($_SESSION,$session['token'],$previousToken,time());
    if(!session_write_close()){
        ua_student_session_revoke($db,$session['token']);return [503,['error'=>'unavailable']];
    }
    if(!setcookie(UA_STUDENT_SESSION_COOKIE,$session['token'],ua_student_session_cookie_options(time()+$session['expires_in']))){
        ua_student_session_revoke($db,$session['token']);return [503,['error'=>'unavailable']];
    }
    return [200,['signed_in'=>true]];
}
