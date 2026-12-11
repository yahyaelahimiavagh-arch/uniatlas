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
        return ['pilot'=>$pilot,'native'=>$native,'risk'=>$risk,'oauth'=>$oauth];
    }catch(Throwable $e){return null;}
}
// Staged server-only rollout projection. A separate explicit native approval
// is mandatory; web public enrollment alone must never expand native access.
// Not loaded by HTTP until a later reviewed activation change.
function ua_native_public_context(array $context,array $rollout):?array{
    if($rollout!==['enabled'=>true]||array_key_exists('native_public',$context))return null;
    $web=$context['pilot']['public']??null;
    if(!is_array($web)||($policy=ua_student_public_settings($web))===null)return null;
    return $context+['native_public'=>$policy];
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
    if($p['action']!=='exchange')return [400,['error'=>'invalid_request']];
    $deadline=$ports['consume']($p['handle'],$p['verifier'],$fingerprint,$now);
    if(!is_int($deadline)||$deadline<$now)return [403,['error'=>'login_denied']];
    $peer=$ports['peer']($now);
    if(!is_int($peer)||$peer<1||$peer>=15)return [429,['error'=>'try_later']];
    // Staged approval validator is supplied only by trusted server wiring.
    // Current HTTP parser and ports do not accept step-up receipts.
    $receipt=$p['stepup_receipt']??null;
    $approved=static fn(int $at):bool=>is_string($receipt)&&isset($ports['stepup'])
        &&$ports['stepup']($receipt,$p['handle'],$fingerprint,$deadline,$at)===true;
    if(array_key_exists('stepup_receipt',$p)&&!$approved($now))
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
    if(($decision==='step_up_required'||array_key_exists('stepup_receipt',$p))&&!$approved($verifiedAt))
        return [403,['error'=>'step_up_required']];
    $issued=$ports['admit']($identity,$context,$deadline);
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
                    $issued=$s[hash('sha256',$handle)]['issued_at']??null;
                    if(!ua_native_handoff_take($s,$handle,$verifier,$fingerprint,$now)||!is_int($issued))return false;
                    return $issued+300;
                }),
            'peer'=>static fn(int $now)=>ua_student_smart_peer_attempt($root,$server,$key,$now),
            'verify'=>static fn(string $code,int $now)=>ua_student_native_exchange($root,$code,$now,$context['native'],$context['oauth']),
            'context'=>static fn()=>ua_native_login_context($root),
            'admit'=>static function(array $identity,array $expected,int $deadline)use($root,$key){
                $recheck=static fn()=>UA_NATIVE_HANDOFF_READY&&time()<=$deadline&&ua_native_login_context($root)===$expected;
                if(!$recheck())return null;
                $db=ua_student_db($root);
                // The HTTP context loader still returns pilot-only context.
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
