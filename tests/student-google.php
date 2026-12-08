<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-google.php';
require dirname(__DIR__).'/src/student-risk-assessment.php';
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
    sg_assert(ua_student_risk_config($root)===null,'diagnostic disabled by default');
    file_put_contents($root.'/account-provider-settings.json',json_encode($captcha));chmod($root.'/account-provider-settings.json',0600);
    $riskFile=$root.'/student-risk-settings.json';
    file_put_contents($riskFile,json_encode(['enabled'=>true,'site_key'=>str_repeat('r',40)]));chmod($riskFile,0600);
    sg_assert(ua_student_risk_config($root)===['site_key'=>str_repeat('r',40),'api_key'=>$captcha['api_key']],'separate key shares existing API configuration');
    file_put_contents($riskFile,json_encode(['enabled'=>true,'site_key'=>$captcha['site_key']]));
    sg_assert(ua_student_risk_config($root)===null,'checkbox key cannot be reused');
    sg_assert(ua_student_risk_probe($captcha,'')===null,'empty probe rejected without network');
}finally{foreach(glob($root.'/*') as $file)unlink($file);rmdir($root);}
echo "Google provider and offline risk fixtures passed; live tests pending\n";
