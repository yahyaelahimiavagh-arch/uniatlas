<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-google.php';
require dirname(__DIR__).'/src/student-risk-assessment.php';
require dirname(__DIR__).'/src/student-adaptive-policy.php';
require dirname(__DIR__).'/src/student-adaptive-http.php';
function sg_assert(bool $ok,string $name):void{if(!$ok)throw new RuntimeException($name);}
function sg_reject(callable $fn):void{$bad=false;try{$fn();}catch(RuntimeException $e){$bad=true;}sg_assert($bad,'invalid settings rejected');}
$oauth=['web'=>['project_id'=>UA_STUDENT_GOOGLE_PROJECT,'client_id'=>'12345-fixture.apps.googleusercontent.com','client_secret'=>str_repeat('s',24),'javascript_origins'=>['https://'.UA_STUDENT_GOOGLE_HOST]]];
sg_assert(ua_student_oauth_settings($oauth)['client_id']===$oauth['web']['client_id'],'OAuth fixture');
$wrong=$oauth;$wrong['web']['project_id']='other';sg_reject(fn()=>ua_student_oauth_settings($wrong));
$wrong=$oauth;$wrong['web']['javascript_origins']=['https://example.com'];sg_reject(fn()=>ua_student_oauth_settings($wrong));
$captcha=['site_key'=>str_repeat('s',40),'api_key'=>str_repeat('a',39)];
sg_assert(ua_student_captcha_settings($captcha)===$captcha,'captcha fixture');
sg_reject(fn()=>ua_student_captcha_settings(['site_key'=>'REPLACE_SITE_KEY_HERE','api_key'=>str_repeat('a',39)]));
$now=1760000000;
$good=['tokenProperties'=>['valid'=>true,'hostname'=>UA_STUDENT_GOOGLE_HOST,'createTime'=>gmdate('Y-m-d\TH:i:s\Z',$now-10)],'riskAnalysis'=>['score'=>0.9]];
sg_assert(ua_student_captcha_decision($good,$now),'valid assessment');
foreach([['valid',false],['valid','true'],['hostname','example.com'],['createTime',gmdate('Y-m-d\TH:i:s\Z',$now-121)],['createTime',gmdate('Y-m-d\TH:i:s\Z',$now+11)]] as [$k,$v]){$bad=$good;$bad['tokenProperties'][$k]=$v;sg_assert(!ua_student_captcha_decision($bad,$now),'invalid token property');}
foreach([0.1,1.1,'0.9',null] as $score){$bad=$good;$bad['riskAnalysis']['score']=$score;sg_assert(!ua_student_captcha_decision($bad,$now),'invalid score');}
sg_assert(!ua_student_captcha_decision([],$now),'missing fields');
sg_assert(!ua_student_captcha_verify($captcha,''),'empty response denied before network');
$tmp=tempnam(sys_get_temp_dir(),'ua-provider-');
try{file_put_contents($tmp,json_encode($oauth));chmod($tmp,0600);sg_assert(ua_student_private_json($tmp)===$oauth,'private file');chmod($tmp,0644);sg_reject(fn()=>ua_student_private_json($tmp));}finally{unlink($tmp);}
$scoreAssessment=$good;
$scoreAssessment['tokenProperties']['action']='student_login';
sg_assert(ua_student_risk_score($scoreAssessment,'student_login',$now)===0.9,'valid action-bound risk score');
foreach([0.1,0.3,0.7,0.9] as $score){
    $fixture=$scoreAssessment;$fixture['riskAnalysis']['score']=$score;
    sg_assert(ua_student_risk_score($fixture,'student_login',$now)===$score,'valid score preserved without granting authentication');
}
foreach([['action','different_action'],['valid',false],['hostname','example.org'],['createTime',gmdate('Y-m-d\TH:i:s\Z',$now-121)]] as [$k,$v]){
    $fixture=$scoreAssessment;$fixture['tokenProperties'][$k]=$v;
    sg_assert(ua_student_risk_score($fixture,'student_login',$now)===null,'invalid risk token rejected');
}
foreach([-0.1,1.1,'0.9',NAN,INF,null] as $score){
    $fixture=$scoreAssessment;$fixture['riskAnalysis']['score']=$score;
    sg_assert(ua_student_risk_score($fixture,'student_login',$now)===null,'invalid score rejected');
}
sg_assert(ua_student_risk_score([],'student_login',$now)===null,'missing assessment rejected');
$root=sys_get_temp_dir().'/ua-risk-fixture-'.bin2hex(random_bytes(8));mkdir($root,0700);
try{
    sg_assert(ua_student_risk_config($root)===null,'score key absent by default');
    file_put_contents($root.'/account-provider-settings.json',json_encode($captcha));chmod($root.'/account-provider-settings.json',0600);
    $riskFile=$root.'/student-risk-settings.json';
    file_put_contents($riskFile,json_encode(['enabled'=>true,'site_key'=>str_repeat('r',40)]));chmod($riskFile,0600);
    sg_assert(ua_student_risk_config($root)===['site_key'=>str_repeat('r',40),'api_key'=>$captcha['api_key']],'separate key shares existing API configuration');
    $adaptiveFile=$root.'/student-adaptive-settings.json';
    sg_assert(ua_student_adaptive_config($root)===null,'score key alone does not activate adaptive login');
    file_put_contents($adaptiveFile,json_encode(['enabled'=>true,'require_stepup'=>true]));chmod($adaptiveFile,0600);
    sg_assert(ua_student_adaptive_config($root)['require_stepup']===true,'explicit stronger-only acceptance mode');
    file_put_contents($adaptiveFile,json_encode(['enabled'=>true,'require_stepup'=>false]));
    sg_assert(ua_student_adaptive_config($root)===null,'unexpected gate shape rejected');
    file_put_contents($adaptiveFile,json_encode(['enabled'=>true]));
    sg_assert(ua_student_adaptive_config($root)['require_stepup']===false,'normal adaptive configuration');
    file_put_contents($riskFile,json_encode(['enabled'=>true,'site_key'=>$captcha['site_key']]));
    sg_assert(ua_student_risk_config($root)===null,'checkbox key cannot be reused');
    sg_assert(ua_student_risk_assess($captcha,'',UA_STUDENT_RISK_LOGIN_ACTION)===null,'empty login score token rejected without network');
}finally{foreach(glob($root.'/*') as $file)unlink($file);rmdir($root);}
foreach([[0.9,true,false,'eligible'],[0.7,true,false,'eligible'],[0.3,true,false,'step_up'],[0.9,true,true,'step_up'],[0.9,false,false,'deny'],[null,true,false,'deny'],[NAN,true,false,'deny']] as [$score,$verified,$elevated,$expected]){
    sg_assert(ua_student_adaptive_decision($score,$verified,$elevated)===$expected,'adaptive policy fixture');
}
$identity=['provider'=>'google','subject'=>'fixture-subject','email'=>'fixture@gmail.com','email_authoritative'=>true];
$session=[];$now=1760000000;
$proof=ua_student_stepup_start($session,$identity,$now);
sg_assert(is_string($proof)&&strlen($proof)===64,'step-up proof created');
sg_assert(!str_contains(json_encode($session),$proof),'only digest stored');
$other=[];sg_assert(ua_student_stepup_take($other,$proof,$now)===null,'different session rejected');
sg_assert(ua_student_stepup_take($session,str_repeat('0',64),$now)===null,'wrong proof rejected');
sg_assert(ua_student_stepup_take($session,$proof,$now)===$identity,'same transaction identity');
sg_assert(ua_student_stepup_take($session,$proof,$now)===null,'replay rejected');
$proof=ua_student_stepup_start($session,$identity,$now);
sg_assert(ua_student_stepup_take($session,$proof,$now+121)===null,'expired proof denied');
$proof=ua_student_stepup_start($session,$identity,$now);
ua_student_stepup_cancel($session);
sg_assert(ua_student_stepup_take($session,$proof,$now)===null,'cancelled proof denied');
$invalid=$identity;$invalid['email_authoritative']=false;
sg_assert(ua_student_stepup_start($session,$invalid,$now)===null,'unverified email denied');
$s=[];
$old=ua_student_adaptive_begin($s,$now);
$new=ua_student_adaptive_begin($s,$now);
sg_assert(ua_student_adaptive_finish($s,$old,0.9,true,false,$now)==='deny','superseded provider response denied');
sg_assert(ua_student_adaptive_finish($s,$new,0.9,true,false,$now)==='eligible','current generation evaluated');
sg_assert(ua_student_adaptive_finish($s,$new,0.9,true,false,$now)==='deny','attempt cannot be evaluated twice');
$g=ua_student_adaptive_begin($s,$now);
sg_assert(ua_student_adaptive_finish($s,$g,0.9,true,false,$now+301)==='deny','stale generation denied');
$g=ua_student_adaptive_begin($s,$now);
ua_student_adaptive_cancel($s);
sg_assert(ua_student_adaptive_finish($s,$g,0.9,true,false,$now)==='deny','cancelled generation denied');
for($i=0;$i<2;$i++){
    $g=ua_student_adaptive_begin($s,$now+$i);
    sg_assert(ua_student_adaptive_finish($s,$g,null,false,false,$now+$i)==='deny','failed verification denied');
}
sg_assert(ua_student_adaptive_failures($s,$now+2)===2,'recent failures recorded');
$g=ua_student_adaptive_begin($s,$now+2);
sg_assert(ua_student_adaptive_finish($s,$g,0.9,true,false,$now+2)==='step_up','recent failures require step-up despite valid score');
sg_assert(ua_student_adaptive_failures($s,$now+3)===2,'policy result alone does not clear failures');
sg_assert(ua_student_adaptive_failures($s,$now+900)===0,'failure window expires');
ua_student_adaptive_clear_failure($s);
sg_assert(ua_student_adaptive_failures($s,$now+3)===0,'successful login adapter can clear failure state');
sg_assert(ua_student_risk_assess($captcha,'fixture','arbitrary_action')===null,'unexpected assessment action denied');
echo "Google provider, risk and adaptive transaction fixtures passed; live tests pending\n";
