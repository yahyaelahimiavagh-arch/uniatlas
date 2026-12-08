<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/student-auth-pilot.php';
function ap_assert(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$key=str_repeat('a',64);$csrf=str_repeat('b',64);
$settings=['enabled'=>true,'rate_key'=>$key,'emails'=>['pilot@gmail.com']];
ap_assert(ua_student_pilot_settings($settings)!==null,'explicit pilot');
foreach([[],['enabled'=>false]+$settings,['rate_key'=>'short']+$settings,['emails'=>[]]+$settings,['emails'=>['Pilot@gmail.com']]+$settings] as $bad){
    ap_assert(ua_student_pilot_settings($bad)===null,'disabled or malformed pilot');
}
$server=['REQUEST_METHOD'=>'POST','HTTP_HOST'=>UA_STUDENT_GOOGLE_HOST,'HTTPS'=>'on','HTTP_ORIGIN'=>'https://'.UA_STUDENT_GOOGLE_HOST,'CONTENT_TYPE'=>'application/json'];
ap_assert(ua_student_pilot_transport($server),'HTTPS canonical host');
ap_assert(!ua_student_pilot_transport(['HTTPS'=>'off','HTTP_X_FORWARDED_PROTO'=>'https']+$server),'do not trust proxy headers');
ap_assert(!ua_student_pilot_transport(['HTTP_HOST'=>'other.example']+$server),'wrong host');
foreach(['challenge','status'] as $action)ap_assert(ua_student_pilot_parse(json_encode(['action'=>$action]))===['action'=>$action],'valid '.$action);
$export=['action'=>'account_export','csrf'=>$csrf];
ap_assert(ua_student_pilot_parse(json_encode($export))===$export,'export envelope');
ap_assert(ua_student_pilot_parse(json_encode(['account_id'=>'other']+$export))===null,'no client export target');
ap_assert(ua_student_pilot_parse(json_encode(['csrf'=>'invalid']+$export))===null,'invalid export csrf');
$profile=['action'=>'profile_name','csrf'=>$csrf,'display_name'=>'علی رضایی'];
ap_assert(ua_student_pilot_parse(json_encode($profile))===$profile,'valid profile envelope');
foreach([['display_name'=>[]],['display_name'=>"<script>"],['display_name'=>str_repeat('x',121)],['csrf'=>'bad'],['account_id'=>'other']] as $override)ap_assert(ua_student_pilot_parse(json_encode($override+$profile))===null,'invalid profile envelope');
$academic=['action'=>'academic_save','csrf'=>$csrf,'profile'=>['university_id'=>ua_student_academic_directory()[0]['id'],'program_name'=>'Aviation','degree_level'=>'bachelor','preferred_locale'=>'en']];
ap_assert(ua_student_pilot_parse(json_encode($academic))===$academic,'academic envelope');
ap_assert(ua_student_pilot_parse(json_encode(['action'=>'academic_get','csrf'=>$csrf]))!==null,'academic read envelope');
ap_assert(ua_student_pilot_parse(json_encode(['account_id'=>'other']+$academic))===null,'no client account ID');
ap_assert(ua_student_pilot_parse(json_encode(['profile'=>['university_id'=>'unknown']+$academic['profile']]+$academic))===null,'unknown university denied');
foreach(['sessions_list','sessions_revoke_others','sessions_revoke_all'] as $action){
    $envelope=['action'=>$action,'csrf'=>$csrf];
    ap_assert(ua_student_pilot_parse(json_encode($envelope))===$envelope,'session envelope');
    ap_assert(ua_student_pilot_parse(json_encode(['account_id'=>'other']+$envelope))===null,'no client account ID');
    ap_assert(ua_student_pilot_parse(json_encode(['csrf'=>'invalid']+$envelope))===null,'invalid session CSRF');
}
foreach(['delete_challenge','delete_confirm','avatar_challenge','avatar_confirm','avatar_clear'] as $action){
    $envelope=['action'=>$action,'csrf'=>$csrf]+(in_array($action,['delete_confirm','avatar_confirm'],true)?['credential'=>'abc.def.ghi']:[]);
    ap_assert(ua_student_pilot_parse(json_encode($envelope))===$envelope,'delete envelope');
    ap_assert(ua_student_pilot_parse(json_encode(['account_id'=>'other']+$envelope))===null,'no client delete target');
}
$tk=['action'=>'toolkit_save','csrf'=>$csrf,'revision'=>null,'snapshot'=>['check'=>[],'budget'=>[0,0,0,0,0,0,0],'saved'=>[],'dates'=>[]]];
ap_assert(ua_student_pilot_parse(json_encode($tk))===$tk,'toolkit envelope');
ap_assert(ua_student_pilot_parse(json_encode(['revision'=>'bad']+$tk))===null,'invalid revision');
ap_assert(ua_student_pilot_parse(json_encode(['account_id'=>'other']+$tk))===null,'no toolkit client account ID');
$login=['action'=>'login','csrf'=>$csrf,'credential'=>'abc.def.ghi','captcha'=>'fixture-token'];
ap_assert(ua_student_pilot_parse(json_encode($login))===$login,'valid login envelope');
$adaptive=['action'=>'adaptive_login','csrf'=>$csrf,'credential'=>'abc.def.ghi','risk_token'=>'fixture-score'];
$stepup=['action'=>'adaptive_stepup','proof'=>$csrf,'captcha'=>'fixture-checkbox'];
ap_assert(ua_student_pilot_parse(json_encode($adaptive))===$adaptive,'adaptive request envelope');
ap_assert(ua_student_pilot_parse(json_encode($stepup))===$stepup,'step-up request envelope');
foreach([['risk_token'=>''],['credential'=>'invalid'],['csrf'=>'invalid'],['score'=>0.9],['trusted'=>true],['captcha'=>'unexpected']] as $bad){
    ap_assert(ua_student_pilot_parse(json_encode($bad+$adaptive))===null,'invalid adaptive request');
}
foreach([['proof'=>'invalid'],['captcha'=>''],['credential'=>'unexpected']] as $bad){
    ap_assert(ua_student_pilot_parse(json_encode($bad+$stepup))===null,'invalid step-up request');
}
ap_assert(ua_student_pilot_parse(json_encode(['action'=>'logout']))!==null,'logout envelope');
ap_assert(ua_student_pilot_parse(json_encode(['action'=>'logout','csrf'=>$csrf]))===null,'unexpected logout field');
foreach(['','[]','{}','{"action":"other"}','{"action":"status","email":"a@example.com"}',json_encode(['csrf'=>'wrong']+$login),json_encode(['credential'=>'bad']+$login),json_encode(['captcha'=>"bad\n"]+$login),str_repeat('x',24577)] as $raw)ap_assert(ua_student_pilot_parse($raw)===null,'invalid envelope');
$parent=sys_get_temp_dir().'/ua-pilot-'.bin2hex(random_bytes(8));$root=$parent.'/uniatlas_private';$dir=$root.'/student-auth-runtime';mkdir($dir,0700,true);
try{
    chmod($dir,0700);
    ap_assert(ua_student_pilot_dispatch($root,$server,[],'{"action":"challenge"}')[0]===404,'default disabled');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],'{"action":"logout"}')===[200,['signed_out'=>true]],'guest logout independent of pilot');
    ap_assert(ua_student_pilot_dispatch($root,['HTTP_ORIGIN'=>'https://other.example']+$server,[],'{"action":"logout"}')[0]===403,'foreign logout denied');
    file_put_contents($root.'/student-auth-pilot.json',json_encode($settings));chmod($root.'/student-auth-pilot.json',0600);
    ap_assert(ua_student_pilot_load($root)!==null,'private settings accepted');
    ap_assert(ua_student_adaptive_config($root)===null,'adaptive off by default');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode(['action'=>'smart_login','csrf'=>$csrf,'credential'=>'abc.def.ghi']))[0]===404,'smart disabled before provider calls');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode($adaptive))[0]===404,'adaptive disabled before provider calls');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode($stepup))[0]===404,'step-up disabled before provider calls');
    ap_assert(ua_student_pilot_dispatch($root,['HTTP_ORIGIN'=>'https://other.example']+$server,[],json_encode($adaptive))[0]===403,'foreign adaptive origin denied');
    ap_assert(ua_student_pilot_dispatch($root,['HTTP_ORIGIN'=>'https://other.example']+$server,[],json_encode($stepup))[0]===403,'foreign step-up origin denied');

    ap_assert(ua_student_pilot_dispatch($root,['HTTP_ORIGIN'=>'https://other.example']+$server,[],'{"action":"status"}')[0]===403,'foreign origin denied');
    ap_assert(ua_student_pilot_dispatch($root,['CONTENT_TYPE'=>'text/plain']+$server,[],'{"action":"status"}')[0]===415,'non-JSON denied');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],'{"action":"status"}')===[200,['account'=>null]],'guest status without database');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],'{"action":"login"}')[0]===400,'reject invalid login before provider');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode($export))[0]===403,'guest export denied');
    ap_assert(ua_student_pilot_dispatch($root,$server,[UA_STUDENT_SESSION_COOKIE=>str_repeat('c',64)],json_encode($export))[0]===403,'wrong export CSRF denied');
    ap_assert(ua_student_pilot_dispatch($root,['HTTP_ORIGIN'=>'https://other.example']+$server,[],json_encode($export))[0]===403,'foreign export denied');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode($profile))[0]===403,'guest profile write denied');
    ap_assert(ua_student_pilot_dispatch($root,$server,[UA_STUDENT_SESSION_COOKIE=>str_repeat('c',64)],json_encode($profile))[0]===403,'wrong session CSRF denied');
    ap_assert(ua_student_pilot_dispatch($root,['HTTP_ORIGIN'=>'https://other.example']+$server,[],json_encode($profile))[0]===403,'foreign profile write denied');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode($academic))[0]===403,'guest academic write denied');
    ap_assert(ua_student_pilot_dispatch($root,$server,[UA_STUDENT_SESSION_COOKIE=>str_repeat('c',64)],json_encode($academic))[0]===403,'academic CSRF mismatch denied');
    ap_assert(ua_student_pilot_dispatch($root,['HTTP_ORIGIN'=>'https://other.example']+$server,[],json_encode($academic))[0]===403,'foreign academic request denied');
    foreach(['sessions_list','sessions_revoke_others','sessions_revoke_all'] as $action){
        $envelope=json_encode(['action'=>$action,'csrf'=>$csrf]);
        ap_assert(ua_student_pilot_dispatch($root,$server,[],$envelope)[0]===403,'guest session action denied');
        ap_assert(ua_student_pilot_dispatch($root,$server,[UA_STUDENT_SESSION_COOKIE=>str_repeat('c',64)],$envelope)[0]===403,'wrong session CSRF denied');
        ap_assert(ua_student_pilot_dispatch($root,['HTTP_ORIGIN'=>'https://other.example']+$server,[],$envelope)[0]===403,'foreign session action denied');
    }
    $trialFile=$root.'/student-disposable-trial.json';
    $trial=['email'=>'disposable@gmail.com','expires_at'=>time()+3600,'force_stepup'=>false];
    ap_assert(ua_student_trial_policy($trial,$settings['emails'],time())===$trial,'valid disposable trial');
    foreach([['email'=>'pilot@gmail.com']+$trial,['expires_at'=>time()-1]+$trial,['expires_at'=>time()+172801]+$trial,['force_stepup'=>1]+$trial,['email'=>'someone@example.org']+$trial] as $bad)ap_assert(ua_student_trial_policy($bad,$settings['emails'],time())===null,'reject unsafe trial policy');
    try{
        file_put_contents($trialFile,json_encode($trial));chmod($trialFile,0600);
        $attached=ua_student_pilot_load($root);
        ap_assert($attached['emails']===['pilot@gmail.com','disposable@gmail.com']&&$attached['trial']===$trial,'trial appended without base change');
        ap_assert(ua_student_delete_enabled($root,'disposable@gmail.com'),'disposable deletion permitted');
        ap_assert(!ua_student_delete_enabled($root,'pilot@gmail.com'),'primary pilot not deletable');
        ap_assert(!ua_student_delete_enabled($root,'other@gmail.com'),'unrelated account not deletable');
        chmod($trialFile,0644);clearstatcache(true,$trialFile);
        ap_assert(!isset(ua_student_pilot_load($root)['trial']),'unsafe trial file rejected');
        chmod($trialFile,0600);file_put_contents($trialFile,json_encode(['expires_at'=>time()-1]+$trial));
        ap_assert(!isset(ua_student_pilot_load($root)['trial'])&&!ua_student_delete_enabled($root,'disposable@gmail.com'),'expired trial denied');
    }finally{if(is_file($trialFile))unlink($trialFile);}
    ap_assert(!ua_student_delete_enabled($root,'pilot@gmail.com'),'delete disabled by default');
    ap_assert(ua_student_delete_settings(['enabled'=>true])===null,'global delete gate rejected');
    ap_assert(ua_student_delete_settings(['enabled'=>true,'test_email'=>'pilot@gmail.com'])==='pilot@gmail.com','single test email required');
    ap_assert(ua_student_delete_settings(['enabled'=>true,'test_email'=>'Pilot@gmail.com'])===null,'noncanonical test email rejected');
    $deleteGate=$root.'/student-delete-settings.json';
    try{
        file_put_contents($deleteGate,json_encode(['enabled'=>true,'test_email'=>'pilot@gmail.com']));chmod($deleteGate,0600);
        ap_assert(ua_student_delete_enabled($root,'pilot@gmail.com'),'only named deletion test enabled');
        ap_assert(!ua_student_delete_enabled($root,'other@gmail.com'),'other pilot accounts protected');
        ap_assert(!ua_student_delete_enabled($root),'no anonymous deletion permission');
        chmod($deleteGate,0644);
        ap_assert(!ua_student_delete_enabled($root,'pilot@gmail.com'),'unsafe gate permissions denied');
    }finally{if(is_file($deleteGate))unlink($deleteGate);}
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode(['action'=>'delete_challenge','csrf'=>$csrf]))[0]===403,'guest deletion denied');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode($tk))[0]===403,'guest toolkit denied');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode(['action'=>'avatar_clear','csrf'=>$csrf]))[0]===403,'guest avatar denied');
    $probe=['action'=>'risk_probe','csrf'=>$csrf,'risk_token'=>'fixture-probe'];
    ap_assert(ua_student_pilot_parse(json_encode($probe))===null,'retired diagnostic rejected');
    ap_assert(ua_student_pilot_dispatch($root,$server,[],json_encode($probe))[0]===400,'retired diagnostic cannot reach provider');
    chmod($root.'/student-auth-pilot.json',0644);
    ap_assert(ua_student_pilot_dispatch($root,$server,[],'{"action":"status"}')[0]===404,'unsafe file disabled');
}finally{if(is_file($root.'/student-auth-pilot.json'))unlink($root.'/student-auth-pilot.json');rmdir($dir);rmdir($root);rmdir($parent);}
echo "Student auth pilot envelope and fail-closed fixtures passed; live providers and browser pending\n";

$smartEnvelope=['action'=>'smart_login','csrf'=>$csrf,'credential'=>'abc.def.ghi'];
ap_assert(ua_student_pilot_parse(json_encode($smartEnvelope))===$smartEnvelope,'smart envelope no CAPTCHA');
ap_assert(ua_student_pilot_parse(json_encode($smartEnvelope+['captcha'=>'x']))===null,'smart rejects client-selected CAPTCHA');
ap_assert(ua_student_pilot_parse(json_encode(['credential'=>'invalid']+$smartEnvelope))===null,'smart rejects malformed credential');
$ss=[];$now=1760000000;
for($n=1;$n<=10;$n++){ap_assert(ua_student_smart_finish($ss,ua_student_adaptive_begin($ss,$now),false,false,$now)==='deny','invalid identity always denied');}
ap_assert(ua_student_smart_finish($ss,ua_student_adaptive_begin($ss,$now),true,false,$now)==='step_up','ten failures require step-up');
for($n=11;$n<=15;$n++)ua_student_adaptive_record_failure($ss,$now);
ap_assert(ua_student_smart_finish($ss,ua_student_adaptive_begin($ss,$now),true,false,$now)==='deny','fifteen failures deny');
ap_assert(ua_student_smart_finish($ss,ua_student_adaptive_begin($ss,$now+901),true,false,$now+901)==='eligible','window expires');
ap_assert(ua_student_smart_finish($ss,ua_student_adaptive_begin($ss,$now+901),true,true,$now+901)==='step_up','forced step-up');
ap_assert(ua_student_smart_finish($ss,str_repeat('a',64),true,false,$now+901)==='deny','generation replay denied');
$peers=['window'=>100,'peers'=>[]];$peerKey=str_repeat('b',64);
for($n=1;$n<=15;$n++)ap_assert(ua_student_smart_peer_decision($peers,$peerKey,100)===$n,'peer attempt counter');
ap_assert(ua_student_smart_peer_decision($peers,$peerKey,100)===15,'peer cap');
ap_assert(ua_student_smart_peer_decision($peers,$peerKey,101)===1,'peer window resets');
ap_assert(ua_student_smart_peer_decision($peers,$peerKey,100)===null,'future state denied');
