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
// Browser CAPTCHA is separate from Google identity and S256 proof.
$key=str_repeat('d',64);$fp=ua_native_login_fingerprint($context);
$captchaCalls=0;$budgetAllowed=true;$checkboxOk=true;$policyOk=true;
$browserPorts=[
    'now'=>static function()use(&$now){return $now;},
    'guard'=>static function(int $n)use(&$guard){return $guard;},
    'deadline'=>static function(string $h,string $p,int $n)use(&$state){return ua_native_stepup_deadline($state,$h,$p,$n);},
    'budget'=>static function(int $n)use(&$budgetAllowed){return $budgetAllowed;},
    'verify'=>static function(string $captcha)use(&$captchaCalls,&$checkboxOk){$captchaCalls++;return $checkboxOk;},
    'policy'=>static function(string $p)use(&$policyOk){return $policyOk;},
];
$stagedPorts=$ports+['stepup'=>static fn(string $r,string $h,string $f,int $d,int $n)=>ua_native_stepup_valid($r,$h,$f,$d,$n,$key)];
$h=$new();
$issue=static fn(string $h)=>ua_native_stepup_issue($h,$fp,'captcha-fixture',$key,$browserPorts);
$budgetAllowed=false;nl_assert($issue($h)===null&&$captchaCalls===0,'budget before CAPTCHA');$budgetAllowed=true;
$checkboxOk=false;nl_assert($issue($h)===null&&$captchaCalls===1,'failed CAPTCHA no approval');$checkboxOk=true;
$policyOk=false;nl_assert($issue($h)===null,'changed policy no approval');$policyOk=true;
$receipt=$issue($h);nl_assert(is_string($receipt),'verified browser approval');
nl_assert(ua_native_stepup_valid($receipt,$h,$fp,$now+300,$now,$key),'bound approval valid');
nl_assert(!ua_native_stepup_valid($receipt,$h,$fp,$now+300,$now+121,$key),'approval expires before handoff');
nl_assert(!ua_native_stepup_valid($receipt,$h,$fp,$now+300,$now-1,$key),'future approval denied');
nl_assert(!ua_native_stepup_valid($receipt,str_repeat('e',64),$fp,$now+300,$now,$key),'different handle denied');
nl_assert(!ua_native_stepup_valid($receipt,$h,str_repeat('f',64),$now+300,$now,$key),'different policy denied');
nl_assert(!ua_native_stepup_valid($receipt,$h,$fp,$now+299,$now,$key),'different deadline denied');
nl_assert(!ua_native_stepup_valid($receipt,$h,$fp,$now+300,$now,str_repeat('e',64)),'different key denied');
$runApproved=static function(string $h,string $r,string $v)use(&$events,$context,$stagedPorts){
    $events=[];return ua_native_login_flow(['action'=>'exchange','handle'=>$h,'verifier'=>$v,'code'=>'fixture','stepup_receipt'=>$r],$context,$stagedPorts);
};
$peer=10;nl_assert($runApproved($h,$receipt,$verifier)[0]===200&&in_array('verify',$events,true)&&in_array('admit',$events,true),'valid approval plus Google proof');
nl_assert($runApproved($h,$receipt,$verifier)[0]===403&&!in_array('verify',$events,true),'approval replay blocked by consumed handoff');
nl_assert($issue($h)===null,'consumed handoff cannot receive approval');
$h=$new();nl_assert($runApproved($h,$receipt,$verifier)[0]===403&&!in_array('verify',$events,true),'approval not transferable');
$h=$new();$receipt=$issue($h);$verified=null;
nl_assert($runApproved($h,$receipt,$verifier)[0]===403&&!in_array('admit',$events,true),'CAPTCHA cannot replace Google identity');$verified=$identity;
$h=$new();$receipt=$issue($h);$peer=15;
nl_assert($runApproved($h,$receipt,$verifier)[0]===429&&!in_array('verify',$events,true),'approval cannot override peer cap');
$peer=1;
$h=$new();$receipt=$issue($h);
nl_assert($runApproved($h,$receipt,str_repeat('c',43))[0]===403&&!in_array('verify',$events,true),'approval cannot replace S256 proof');
$h=$new();$receipt=$issue($h);$now+=121;
nl_assert($runApproved($h,$receipt,$verifier)[0]===403&&!in_array('verify',$events,true),'expired approval denied');
nl_assert(ua_student_native_request(json_encode(['action'=>'exchange','handle'=>$h,'verifier'=>$verifier,'code'=>'fixture','stepup_receipt'=>$receipt]))===null,'HTTP envelope remains disabled for staged receipt');
$server=['REQUEST_METHOD'=>'POST','HTTP_HOST'=>UA_STUDENT_GOOGLE_HOST,'HTTPS'=>'on','CONTENT_TYPE'=>'application/json'];
nl_assert(ua_student_native_session_dispatch('/not-a-private-root',$server,[],json_encode(['action'=>'challenge','proof'=>$proof]))===[503,['error'=>'login_disabled']],'live gate closed');
echo "Native staged orchestration fixtures passed; real issuance remains disabled\n";

// Browser orchestration with isolated session/provider fixtures, no network.
$browserNow=1700000000;$browserDeadline=$browserNow+300;
$browserHandle=str_repeat('a',64);$browserKey=str_repeat('b',64);
$browserContext=['pilot'=>['rate_key'=>$browserKey],'native'=>[],'risk'=>[],'oauth'=>[]];
$browserFp=ua_native_login_fingerprint($browserContext);
$browserPublished=null;$browserSession=[];$browserEvents=[];$browserAllowed=true;$browserBudget=true;$browserVerified=true;$browserReplace=false;$browserPolicy=true;
$browserFlowPorts=[
    'now'=>static fn()=>$browserNow,
    'guard'=>static function(int $n)use(&$browserEvents,&$browserAllowed){$browserEvents[]='guard';return $browserAllowed;},
    'deadline'=>static fn(string $h,string $f,int $n)=>$h===$browserHandle&&$f===$browserFp&&$n<=$browserDeadline?$browserDeadline:null,
    'policy'=>static function(string $f)use(&$browserPolicy,$browserFp){return $browserPolicy&&$f===$browserFp;},
    'publish'=>static function(string $h,string $fp,string $r,int $at)use(&$browserPublished,&$browserEvents){$browserEvents[]='publish';$browserPublished=$r;return true;},
    'budget'=>static function(int $n)use(&$browserBudget,&$browserEvents){$browserEvents[]='budget';return $browserBudget;},
    'verify'=>static function(string $token)use(&$browserVerified,&$browserEvents,&$browserReplace,&$browserSession){
        $browserEvents[]='verify';if($browserReplace)unset($browserSession['native_stepup_generation']);return $browserVerified;
    },
    'session'=>static function(callable $mutate)use(&$browserSession,&$browserEvents){$browserEvents[]='session';return $mutate($browserSession);},
];
$browserChallenge=static fn()=>ua_native_stepup_browser_flow(['action'=>'challenge','handle'=>$browserHandle],$browserContext,'site-fixture',$browserFlowPorts);
$browserApprove=static fn(string $csrf)=>ua_native_stepup_browser_flow(['action'=>'approve','handle'=>$browserHandle,'csrf'=>$csrf,'captcha'=>'fixture'],$browserContext,'site-fixture',$browserFlowPorts);
$browserAllowed=false;nl_assert($browserChallenge()[0]===429&&$browserEvents===['guard'],'guard before session');
$browserAllowed=true;$browserEvents=[];
[$status,$body]=$browserChallenge();nl_assert($status===200&&isset($body['csrf'])&&$body['site_key']==='site-fixture','browser challenge response');
$browserEvents=[];$csrf=$body['csrf'];[$status,$body]=$browserApprove($csrf);
nl_assert($status===200&&$body===['approved'=>true]&&is_string($browserPublished)&&ua_native_stepup_valid($browserPublished,$browserHandle,$browserFp,$browserDeadline,$browserNow,$browserKey),'browser receipt verified');
nl_assert($browserEvents===['guard','session','budget','verify','session','publish'],'one charge; consume before provider; finalize and publish after');
nl_assert($browserApprove($csrf)[0]===403,'browser approval replay');
$csrf=$browserChallenge()[1]['csrf'];$browserBudget=false;$browserEvents=[];
nl_assert($browserApprove($csrf)[0]===403&&!in_array('verify',$browserEvents,true),'browser budget before provider');$browserBudget=true;
$csrf=$browserChallenge()[1]['csrf'];$browserVerified=false;
nl_assert($browserApprove($csrf)[0]===403,'failed checkbox denied');$browserVerified=true;
$csrf=$browserChallenge()[1]['csrf'];$browserReplace=true;
nl_assert($browserApprove($csrf)[0]===403,'superseded in-flight receipt denied');$browserReplace=false;
$browserPolicy=false;nl_assert($browserChallenge()[0]===403,'changed policy denies challenge');$browserPolicy=true;
nl_assert(ua_native_stepup_browser_http('',[],'{}')===[503,['error'=>'login_disabled']],'browser HTTP release gate remains closed');
echo "Staged browser approval orchestration fixtures passed\n";

// End-to-end server-side receipt path does not accept a receipt from the app.
$now=1760001000;$peer=10;$h=$new();
$fp=ua_native_login_fingerprint($context);
$r='s1.'.$now.'.'.ua_native_stepup_mac($h,$fp,$now+300,$now,$key);
nl_assert(ua_native_stepup_publish($state,$h,$fp,$r,$now,$key),'server publishes bound approval');
$serverPorts=array_replace($stagedPorts,['consume'=>static function(string $h,string $v,string $f,int $n)use(&$state){return ua_native_login_consume($state,$h,$v,$f,$n);}]);
$serverRequest=['action'=>'exchange','handle'=>$h,'verifier'=>$verifier,'code'=>'fixture'];
nl_assert(ua_native_login_flow($serverRequest,$context,$serverPorts)[0]===200,'server receipt plus app proof and Google code');
nl_assert(ua_native_login_flow($serverRequest,$context,$serverPorts)[0]===403,'server receipt consumed once');
echo "Staged server-side approval exchange fixtures passed\n";

// Proof-bound native status cannot disclose an approval receipt or issue a session.
$peer=1;$h=$new();$fp=ua_native_login_fingerprint($context);
$statusPorts=$serverPorts+['status'=>static function(string $h,string $v,string $f,int $n)use(&$state,&$events,$key){
    $events[]='status';return ua_native_stepup_status($state,$h,$v,$f,$n,$key);
}];
$statusRequest=['action'=>'stepup_status','handle'=>$h,'verifier'=>$verifier];
nl_assert(ua_student_native_request(json_encode($statusRequest))===$statusRequest,'status envelope accepted');
foreach(['receipt'=>'s1.fixture','code'=>'fixture','email'=>'test@gmail.com'] as $k=>$v)
    nl_assert(ua_student_native_request(json_encode($statusRequest+[$k=>$v]))===null,'status rejects extra '.$k);
nl_assert(ua_student_native_request(json_encode(array_replace($statusRequest,['verifier'=>'bad'])))===null,'status invalid proof format');
$events=[];nl_assert(ua_native_login_flow($statusRequest,$context,$statusPorts)===[200,['approved'=>false]],'status pending');
nl_assert($events===['guard','status','context'],'status never calls provider or admission');
$r='s1.'.$now.'.'.ua_native_stepup_mac($h,$fp,$now+300,$now,$key);
nl_assert(ua_native_stepup_publish($state,$h,$fp,$r,$now,$key),'publish for status');
nl_assert(ua_native_login_flow(array_replace($statusRequest,['verifier'=>str_repeat('c',43)]),$context,$statusPorts)[0]===403,'status wrong proof');
nl_assert(ua_native_login_flow($statusRequest,$context,$statusPorts)===[200,['approved'=>true]],'status returns boolean only');
$current=null;nl_assert(ua_native_login_flow($statusRequest,$context,$statusPorts)[0]===403,'status changed context');$current=$context;
$guard=false;$events=[];nl_assert(ua_native_login_flow($statusRequest,$context,$statusPorts)[0]===429&&$events===['guard'],'status rate limit');$guard=true;
nl_assert(ua_native_login_consume($state,$h,$verifier,$fp,$now)!==null,'status does not consume original proof');
nl_assert(ua_native_login_flow($statusRequest,$context,$statusPorts)[0]===403,'consumed handoff status denied');
nl_assert(ua_student_native_session_dispatch('/not-a-private-root',$server,[],json_encode($statusRequest))===[503,['error'=>'login_disabled']],'status route remains gated');
echo "Staged proof-bound native status contract passed\n";

// Private rollout selection must not be implicit in the public web policy.
nl_assert(ua_native_context_rollout($context,['enabled'=>false])===$context,'explicit native pilot mode');
nl_assert(ua_native_context_rollout($context,['enabled'=>true])===$publicContext,'explicit native public mode');
nl_assert(ua_native_context_rollout($context,['enabled'=>'true'])===null,'invalid rollout fails closed');
nl_assert(ua_native_context_rollout($withoutWeb,['enabled'=>true])===null,'public needs web policy');
nl_assert(ua_native_context_rollout($publicContext,['enabled'=>false])===null,'reject already projected base');
// Admission must recheck the earliest of the receipt and handoff deadlines.
$peer=10;$h=$new();$fp=ua_native_login_fingerprint($context);
$receipt='s1.'.$now.'.'.ua_native_stepup_mac($h,$fp,$now+300,$now,$key);
nl_assert(ua_native_stepup_publish($state,$h,$fp,$receipt,$now,$key),'publish for deadline check');
$seenDeadline=null;
$deadlinePorts=array_replace($serverPorts,['admit'=>static function(array $i,array $c,int $d)use(&$seenDeadline){$seenDeadline=$d;return ['bearer'=>'fixture','expires_in'=>604800];}]);
nl_assert(ua_native_login_flow(['action'=>'exchange','handle'=>$h,'verifier'=>$verifier,'code'=>'fixture'],$context,$deadlinePorts)[0]===200,'approved exchange with bounded admission');
nl_assert($seenDeadline===$now+120,'admission cannot outlive approval');
nl_assert(ua_student_native_session_dispatch('/not-a-private-root',$server,[],json_encode(['action'=>'capabilities']))===[200,['version'=>'1','login_enabled'=>false,'sensitive_enabled'=>false]],'release capabilities remain closed');
echo "Private rollout and bounded admission fixtures passed\n";
