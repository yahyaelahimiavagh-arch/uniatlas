<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-native-session.php';
function nl_assert(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$identity=['provider'=>'google','subject'=>'123','email'=>'test@gmail.com','email_authoritative'=>true];
$context=['pilot'=>['emails'=>['test@gmail.com'],'public'=>['enabled'=>true,'enrollment_open'=>true,'max_accounts'=>null]],
    'native'=>['enabled'=>true,'authorized_clients'=>['123-native.apps.googleusercontent.com']],
    'risk'=>['require_stepup'=>false],'oauth'=>['client_id'=>'123-web.apps.googleusercontent.com']];
$now=1760000000;$events=[];$state=[];$peer=1;$current=$context;$verified=$identity;$guard=true;
$verifier=str_repeat('b',43);
$proof=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
$ports=[
    'now'=>static function()use(&$now){return $now;},
    'guard'=>static function(int $n)use(&$events,&$guard){$events[]='guard';return $guard;},
    'create'=>static function(string $p,string $f,int $n)use(&$events,&$state){$events[]='create';return ua_native_handoff_create($state,$p,$f,$n);},
    'consume'=>static function(string $h,string $v,string $f,int $n)use(&$events,&$state){
        $events[]='consume';$issued=$state[hash('sha256',$h)]['issued_at']??null;
        return ua_native_handoff_take($state,$h,$v,$f,$n)&&is_int($issued)?$issued+300:false;
    },
    'peer'=>static function(int $n)use(&$events,&$peer){$events[]='peer';return $peer;},
    'verify'=>static function(string $code,int $n)use(&$events,&$verified){$events[]='verify';return $verified;},
    'context'=>static function()use(&$events,&$current){$events[]='context';return $current;},
    'admit'=>static function(array $i,array $c,int $deadline)use(&$events){$events[]='admit';return ['bearer'=>'fixture','expires_in'=>604800];},
];
$new=static function()use(&$events,$context,$proof,$ports){
    $events=[];[$status,$body]=ua_native_login_flow(['action'=>'challenge','proof'=>$proof],$context,$ports);
    nl_assert($status===200&&$events===['guard','create'],'challenge order');
    return $body['handle'];
};
$exchange=static function(string $handle,string $v)use(&$events,$context,$ports){
    $events=[];return ua_native_login_flow(['action'=>'exchange','handle'=>$handle,'verifier'=>$v,'code'=>'fixture'],$context,$ports);
};
$h=$new();nl_assert($exchange($h,$verifier)[0]===200&&$events===['guard','consume','peer','verify','context','admit'],'eligible order');
nl_assert($exchange($h,$verifier)[0]===403&&$events===['guard','consume'],'no provider on replay');
$h=$new();nl_assert($exchange($h,str_repeat('c',43))[0]===403&&$events===['guard','consume'],'no provider on wrong proof');
$h=$new();$peer=10;nl_assert($exchange($h,$verifier)===[403,['error'=>'step_up_required']]&&$events===['guard','consume','peer'],'no provider on required step-up');$peer=1;
$h=$new();$current=null;nl_assert($exchange($h,$verifier)[0]===403&&!in_array('admit',$events,true),'no issuance on changed policy');$current=$context;
$h=$new();$verified=array_replace($identity,['email'=>'other@gmail.com']);nl_assert($exchange($h,$verifier)[0]===403&&!in_array('admit',$events,true),'public enrollment not native pilot');$verified=$identity;
$h=$new();$now+=301;nl_assert($exchange($h,$verifier)[0]===403&&$events===['guard','consume'],'expired challenge');
$h=$new();$guard=false;nl_assert($exchange($h,$verifier)[0]===429&&$events===['guard'],'guard before provider');$guard=true;
nl_assert(ua_native_login_final_decision($identity,$context,$context,1,$now-1,$now)==='denied','deadline after provider');
// Server-only public candidate: no HTTP loader or gate activation.
$outside=array_replace($identity,['email'=>'other@gmail.com','subject'=>'other-subject']);
$publicContext=ua_native_public_context($context,['enabled'=>true]);
nl_assert(is_array($publicContext),'explicit native rollout projection');
nl_assert(ua_native_public_context($context,[])===null,'no implicit native rollout');
nl_assert(ua_native_public_context($context,['enabled'=>false])===null,'disabled native rollout');
nl_assert(ua_native_public_context($context,['enabled'=>true,'unexpected'=>true])===null,'unknown rollout fields denied');
$withoutWeb=$context;unset($withoutWeb['pilot']['public']);
nl_assert(ua_native_public_context($withoutWeb,['enabled'=>true])===null,'web policy required');
nl_assert(!ua_native_context_account_allowed($outside,$context),'web public alone does not grant native scope');
nl_assert(ua_native_context_account_allowed($outside,$publicContext),'explicit public scope');
nl_assert(ua_native_login_final_decision($outside,$publicContext,$publicContext,1,$now+300,$now)==='eligible','public verified identity eligible for admission');
nl_assert(ua_native_login_final_decision($outside,$publicContext,$publicContext,10,$now+300,$now)==='step_up_required','public stepup retained');
nl_assert(ua_native_login_final_decision($outside,$publicContext,$publicContext,15,$now+300,$now)==='denied','public peer cap retained');
nl_assert(ua_native_login_final_decision(array_replace($outside,['email_authoritative'=>false]),$publicContext,$publicContext,1,$now+300,$now)==='denied','unverified identity denied');
nl_assert(ua_native_login_final_decision($outside,$publicContext,$context,1,$now+300,$now)==='denied','rollout changed mid-flow');
nl_assert(ua_native_login_fingerprint($publicContext)!==ua_native_login_fingerprint($context),'public handoff policy bound');
$closedContext=$context;$closedContext['pilot']['public']['enrollment_open']=false;
$closedContext=ua_native_public_context($closedContext,['enabled'=>true]);
nl_assert(ua_native_context_account_allowed($outside,$closedContext),'closed enrollment permits existing session scope');
nl_assert(ua_native_login_final_decision($outside,$publicContext,$closedContext,1,$now+300,$now)==='denied','enrollment closure invalidates in-flight proof');
$invalidContext=$publicContext;$invalidContext['native_public']['max_accounts']=1;
nl_assert(!ua_native_context_account_allowed($identity,$invalidContext),'inconsistent policy fails closed even for pilot');
$invalidContext=$publicContext;$invalidContext['native_public']=null;
nl_assert(!ua_native_context_account_allowed($identity,$invalidContext),'malformed policy fails closed');
$trialContext=$publicContext;$trialContext['pilot']['trial']=['force_stepup'=>true,'email'=>$outside['email']];
nl_assert(ua_native_login_final_decision($outside,$trialContext,$trialContext,1,$now+300,$now)==='step_up_required','trial stepup retained');
$server=['REQUEST_METHOD'=>'POST','HTTP_HOST'=>UA_STUDENT_GOOGLE_HOST,'HTTPS'=>'on','CONTENT_TYPE'=>'application/json'];
nl_assert(ua_student_native_session_dispatch('/not-a-private-root',$server,[],json_encode(['action'=>'challenge','proof'=>$proof]))===[503,['error'=>'login_disabled']],'live gate closed');
echo "Native staged orchestration fixtures passed; real issuance remains disabled\n";
