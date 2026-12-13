<?php
declare(strict_types=1);
require_once __DIR__.'/student-native-handoff.php';

// Staged existing-account pilot. Never enable from request input or remotely
// configurable UI. The HTTP release gate remains false pending device review.
function ua_native_login_context(string $root):?array{
    try{
        $pilot=ua_student_pilot_load($root);
        $native=ua_student_native_load($root);
        $risk=ua_student_adaptive_config($root);
        if($pilot===null||$native===null||$risk===null)return null;
        $oauth=ua_student_oauth_settings(ua_student_private_json($root.'/google-oauth.json'));
        if(in_array($oauth['client_id'],$native['authorized_clients'],true))return null;
        $base=['pilot'=>$pilot,'native'=>$native,'risk'=>$risk,'oauth'=>$oauth];
        // Missing explicit native rollout preserves the allowlisted pilot.
        // An existing malformed/unreadable rollout fails closed.
        $path=$root.'/student-native-public-settings.json';
        clearstatcache(true,$path);
        if(!file_exists($path)&&!is_link($path))return $base;
        return ua_native_context_rollout($base,ua_student_private_json($path));
    }catch(Throwable $e){return null;}
}
// Staged server-only rollout projection. A separate explicit native approval
// is mandatory; web public enrollment alone must never expand native access.
// Used by the private context loader; the independent release gate stays false.
function ua_native_public_context(array $context,array $rollout):?array{
    if($rollout!==['enabled'=>true]||array_key_exists('native_public',$context))return null;
    $web=$context['pilot']['public']??null;
    if(!is_array($web)||($policy=ua_student_public_settings($web))===null)return null;
    return $context+['native_public'=>$policy];
}
// Explicit disabled mode is equivalent to the allowlisted pilot; all other
// malformed settings fail closed. No client input participates.
function ua_native_context_rollout(array $base,array $settings):?array{
    if(array_key_exists('native_public',$base))return null;
    if($settings===['enabled'=>false])return $base;
    return ua_native_public_context($base,$settings);
}
function ua_native_context_public_policy(array $context):?array{
    $policy=$context['native_public']??null;
    $web=$context['pilot']['public']??null;
    if(!is_array($policy)||!is_array($web))return null;
    $normalized=ua_student_public_settings($web);
    return $normalized!==null&&$policy===$normalized?$normalized:null;
}
// A valid public context may authorize an already server-resolved account,
// including when enrollment is closed. Pilot remains strictly allowlisted.
function ua_native_context_account_allowed(?array $account,array $context):bool{
    $email=$account['email']??null;
    if(!is_string($email)||ua_student_email($email)!==$email)return false;
    if(array_key_exists('native_public',$context))return ua_native_context_public_policy($context)!==null;
    return is_array($context['pilot']['emails']??null)&&in_array($email,$context['pilot']['emails'],true);
}
// Called after provider/risk verification; the context is server-derived.
function ua_native_context_admit(PDO $db,array $identity,array $context,callable $recheck):?array{
    if(!ua_student_public_identity($identity)||!ua_native_context_account_allowed($identity,$context)||!$recheck())return null;
    if(array_key_exists('native_public',$context)){
        $public=ua_native_context_public_policy($context);
        return $public===null?null:ua_student_native_public_candidate($db,$identity,$public,$recheck);
    }
    return ua_student_native_admit($db,$identity,$recheck);
}
function ua_native_login_fingerprint(array $context):string{
    // Only the digest is written to the private handoff file.
    return hash('sha256',json_encode($context,JSON_THROW_ON_ERROR));
}
function ua_native_login_final_decision(?array $identity,array $context,?array $current,?int $peerCount,int $deadline,int $now):string{
    if($current!==$context||$deadline<$now||!ua_student_public_identity($identity))return 'denied';
    // Public scope requires a separate, validated server-only context.
    if(!ua_native_context_account_allowed($identity,$context))return 'denied';
    return ua_native_risk_decision($identity,$context['pilot'],$context['risk'],$peerCount);
}
// Isolated orchestration: testable ports allow CI to verify ordering without
// contacting Google or writing to a production database. Production ports
// are fixed closures below, never supplied by the request.
function ua_native_login_flow(array $p,array $context,array $ports):array{
    $now=$ports['now']();
    $fingerprint=ua_native_login_fingerprint($context);
    if(!$ports['guard']($now))return [429,['error'=>'try_later']];
    if($p['action']==='challenge'){
        $handle=$ports['create']($p['proof'],$fingerprint,$now);
        if(!is_string($handle))return [503,['error'=>'unavailable']];
        return [200,['handle'=>$handle,'expires_in'=>300]];
    }
    if($p['action']==='stepup_status'){
        // A status read cannot consume a handoff or issue a session.
        if(!isset($ports['status']))return [503,['error'=>'unavailable']];
        $approved=$ports['status']($p['handle'],$p['verifier'],$fingerprint,$now);
        $current=$ports['context']();
        if(!is_bool($approved)||$current!==$context)return [403,['error'=>'request_denied']];
        return [200,['approved'=>$approved]];
    }
    if($p['action']!=='exchange')return [400,['error'=>'invalid_request']];
    $consumed=$ports['consume']($p['handle'],$p['verifier'],$fingerprint,$now);
    $deadline=is_array($consumed)?($consumed['deadline']??null):$consumed;
    if(!is_int($deadline)||$deadline<$now)return [403,['error'=>'login_denied']];
    $peer=$ports['peer']($now);
    if(!is_int($peer)||$peer<1||$peer>=15)return [429,['error'=>'try_later']];
    // Staged approval validator is supplied only by trusted server wiring.
    // The HTTP parser never accepts client receipts. Fixed server ports use only the consumed record.
    $receipt=is_array($consumed)?($consumed['receipt']??null):($p['stepup_receipt']??null);
    $hasReceipt=$receipt!==null||array_key_exists('stepup_receipt',$p);
    $approved=static fn(int $at):bool=>is_string($receipt)&&isset($ports['stepup'])
        &&$ports['stepup']($receipt,$p['handle'],$fingerprint,$deadline,$at)===true;
    if($hasReceipt&&!$approved($now))
        return [403,['error'=>'step_up_required']];
    if((($context['risk']['require_stepup']??null)!==false||$peer>=10)&&!$approved($now))
        return [403,['error'=>'step_up_required']];
    $identity=$ports['verify']($p['code'],$now);
    $current=$ports['context']();
    $verifiedAt=$ports['now']();
    $decision=ua_native_login_final_decision($identity,$context,$current,$peer,$deadline,$verifiedAt);
    if($decision==='denied')return [403,['error'=>'login_denied']];
    // Revalidate receipt after the provider call, including identity-specific
    // forced step-up. Approval cannot override a denial or the peer cap.
    if(($decision==='step_up_required'||$hasReceipt)&&!$approved($verifiedAt))
        return [403,['error'=>'step_up_required']];
    // Final persistence must not outlive the verified receipt. Pass the
    // tighter deadline through the transaction recheck, not just the initial check.
    $admitDeadline=$deadline;
    if($hasReceipt){
        if(!is_string($receipt)||!preg_match('/^s1\.([1-9][0-9]{0,10})\.[a-f0-9]{64}$/D',$receipt,$m))
            return [403,['error'=>'step_up_required']];
        $admitDeadline=min($deadline,(int)$m[1]+120);
    }
    $issued=$ports['admit']($identity,$context,$admitDeadline);
    if(!is_array($issued))return [403,['error'=>'login_denied']];
    return [200,$issued];
}
function ua_native_login_http(string $root,array $server,array $p):array{
    if(!UA_NATIVE_HANDOFF_READY)return [503,['error'=>'login_disabled']];
    try{
        $context=ua_native_login_context($root);
        if($context===null)return [503,['error'=>'unavailable']];
        // A previously issued bearer is not accepted during a login handoff.
        if(isset($server['HTTP_AUTHORIZATION']))return [403,['error'=>'request_denied']];
        $key=$context['pilot']['rate_key'];
        $ports=[
            'now'=>static fn()=>time(),
            'guard'=>static fn(int $now)=>ua_student_guard_allow($root,$server,$key,$now),
            'create'=>static fn(string $proof,string $fingerprint,int $now)=>
                ua_native_handoff_transaction($root,static function(array &$s)use($proof,$fingerprint,$now){
                    return ua_native_handoff_create($s,$proof,$fingerprint,$now);
                }),
            'consume'=>static fn(string $handle,string $verifier,string $fingerprint,int $now)=>
                ua_native_handoff_transaction($root,static function(array &$s)use($handle,$verifier,$fingerprint,$now){
                    return ua_native_login_consume($s,$handle,$verifier,$fingerprint,$now);
                }),
            'status'=>static fn(string $h,string $verifier,string $fp,int $now)=>
                ua_native_handoff_transaction($root,static fn(array &$s)=>ua_native_stepup_status($s,$h,$verifier,$fp,time(),$key)),
            'stepup'=>static fn(string $receipt,string $h,string $fp,int $deadline,int $now)=>
                ua_native_stepup_valid($receipt,$h,$fp,$deadline,$now,$key),
            'peer'=>static fn(int $now)=>ua_student_smart_peer_attempt($root,$server,$key,$now),
            'verify'=>static fn(string $code,int $now)=>ua_student_native_exchange($root,$code,$now,$context['native'],$context['oauth']),
            'context'=>static fn()=>ua_native_login_context($root),
            'admit'=>static function(array $identity,array $expected,int $deadline)use($root,$key){
                $recheck=static fn()=>UA_NATIVE_HANDOFF_READY&&time()<=$deadline&&ua_native_login_context($root)===$expected;
                if(!$recheck())return null;
                $db=ua_student_db($root);
                // Context is server-derived and rechecked before persistence.
                $session=ua_native_context_admit($db,$identity,$expected,$recheck);
                if($session===null)return null;
                try{
                    $bearer=ua_student_native_bearer($session['token'],$key);
                    if($bearer===null||!$recheck()) {
                        ua_student_native_session_revoke($db,$session['token']);return null;
                    }
                    return ['bearer'=>$bearer,'expires_in'=>$session['expires_in']];
                }catch(Throwable $e){
                    ua_student_native_session_revoke($db,$session['token']);return null;
                }
            },
        ];
        return ua_native_login_flow($p,$context,$ports);
    }catch(Throwable $e){return [503,['error'=>'unavailable']];}
}

// Browser adapter, staged only. No public route calls this function.
// Guard before session creation; persist one-time CSRF consumption before
// provider work. Session generations reject superseded in-flight approvals.
function ua_native_stepup_browser_flow(array $p,array $context,string $siteKey,array $ports):array{
    $now=$ports['now']();$fp=ua_native_login_fingerprint($context);$h=$p['handle'];
    if(!$ports['guard']($now))return [429,['error'=>'try_later']];
    $deadline=$ports['deadline']($h,$fp,$now);
    if(!is_int($deadline)||$deadline<$now||$deadline-$now>300||!$ports['policy']($fp))
        return [403,['error'=>'request_denied']];
    if($p['action']==='challenge'){
        $csrf=$ports['session'](static function(array &$s)use($h,$fp,$deadline,$now){
            unset($s['native_stepup_generation']);
            return ua_native_stepup_browser_challenge($s,$h,$fp,$deadline,$now);
        });
        if(!is_string($csrf))return [503,['error'=>'unavailable']];
        if(!$ports['policy']($fp)||$ports['deadline']($h,$fp,$ports['now']())!==$deadline)
            return [403,['error'=>'request_denied']];
        return [200,['csrf'=>$csrf,'site_key'=>$siteKey]];
    }
    if($p['action']!=='approve')return [400,['error'=>'invalid_request']];
    $generation=$ports['session'](static function(array &$s)use($p,$h,$fp,$deadline,$now){
        unset($s['native_stepup_generation']);
        if(!ua_native_stepup_browser_take($s,$h,$fp,$p['csrf'],$deadline,$now))return false;
        return $s['native_stepup_generation']=bin2hex(random_bytes(32));
    });
    if(!is_string($generation))return [$generation===false?403:503,['error'=>$generation===false?'request_denied':'unavailable']];
    // The outer shared guard has already charged this request. Never use this
    // precharged port set outside this single browser approval operation.
    $issuePorts=array_replace($ports,[
        'guard'=>static fn(int $at):bool=>true,
        'deadline'=>static fn(string $handle,string $policy,int $at)=>
            $ports['deadline']($handle,$policy,$at)===$deadline?$deadline:null,
    ]);
    $receipt=null;
    try{
        $receipt=ua_native_stepup_issue($h,$fp,$p['captcha'],$context['pilot']['rate_key'],$issuePorts);
    }finally{
        $fresh=$ports['session'](static function(array &$s)use($generation){
            if(!is_string($s['native_stepup_generation']??null)||!hash_equals($generation,$s['native_stepup_generation']))return false;
            unset($s['native_stepup_generation']);return true;
        });
    }
    $at=$ports['now']();
    if($fresh!==true||!is_string($receipt)||!$ports['policy']($fp)
        ||$ports['deadline']($h,$fp,$at)!==$deadline
        ||!ua_native_stepup_valid($receipt,$h,$fp,$deadline,$at,$context['pilot']['rate_key']))
        return [403,['error'=>'step_up_denied']];
    // Publish inside the handoff transaction; only a status boolean leaves
    // the browser adapter. No receipt-bearing redirect or response.
    if(!isset($ports['publish'])||$ports['publish']($h,$fp,$receipt,$at)!==true)
        return [403,['error'=>'step_up_denied']];
    return [200,['approved'=>true]];
}
function ua_native_stepup_browser_http(string $root,array $server,string $raw):array{
    if(!UA_NATIVE_HANDOFF_READY)return [503,['error'=>'login_disabled']];
    if(!ua_native_stepup_browser_transport($server))return [403,['error'=>'request_denied']];
    $p=ua_native_stepup_browser_parse($raw);
    if($p===null)return [400,['error'=>'invalid_request']];
    try{
        $context=ua_native_login_context($root);
        if($context===null)return [503,['error'=>'unavailable']];
        $captcha=ua_student_google_config($root)['captcha'];
        $key=$context['pilot']['rate_key'];$sessionId=null;
        $ports=[
            'now'=>static fn()=>time(),
            'guard'=>static fn(int $now)=>ua_student_guard_allow($root,$server,$key,$now),
            'deadline'=>static fn(string $h,string $fp,int $now)=>
                ua_native_handoff_transaction($root,static fn(array &$s)=>ua_native_stepup_deadline($s,$h,$fp,$now)),
            'policy'=>static function(string $fp)use($root,$context,$captcha):bool{
                return ua_native_login_context($root)===$context
                    &&hash_equals(ua_native_login_fingerprint($context),$fp)
                    &&ua_student_google_config($root)['captcha']===$captcha;
            },
            'publish'=>static fn(string $h,string $fp,string $receipt,int $at)=>
                ua_native_handoff_transaction($root,static fn(array &$s)=>ua_native_stepup_publish($s,$h,$fp,$receipt,time(),$key)),
            'budget'=>static fn(int $now)=>ua_student_provider_budget_charge($root,$now),
            'verify'=>static fn(string $token)=>ua_student_captcha_verify($captcha,$token),
            'session'=>static function(callable $mutate)use($root,&$sessionId):mixed{
                if(!ua_student_guard_open_session($root))return null;
                try{
                    $id=session_id();
                    if($id===''||($sessionId!==null&&!hash_equals($sessionId,$id)))return null;
                    $sessionId=$id;$result=$mutate($_SESSION);
                    return session_write_close()?$result:null;
                }finally{if(session_status()===PHP_SESSION_ACTIVE)session_abort();}
            },
        ];
        return ua_native_stepup_browser_flow($p,$context,$captcha['site_key'],$ports);
    }catch(Throwable $e){return [503,['error'=>'unavailable']];}
}
