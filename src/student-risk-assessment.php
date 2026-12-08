<?php
declare(strict_types=1);
require_once __DIR__.'/student-google.php';

// Restricted authenticated diagnostics only; not an authentication decision.
// A risk score is not authorization and cannot create a session.
function ua_student_risk_score(array $assessment,string $expectedAction,int $now):?float{
    if($now<0||!preg_match('/^[A-Za-z0-9_]{1,64}$/D',$expectedAction))return null;
    $token=$assessment['tokenProperties']??null;
    $risk=$assessment['riskAnalysis']??null;
    if(!is_array($token)||!is_array($risk)||($token['valid']??null)!==true
        ||($token['hostname']??null)!==UA_STUDENT_GOOGLE_HOST
        ||($token['action']??null)!==$expectedAction)return null;
    $createdAt=$token['createTime']??null;
    if(!is_string($createdAt)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,9})?Z$/D',$createdAt))return null;
    $created=strtotime($createdAt);
    if($created===false||$created>$now+10||$now-$created>120)return null;
    $score=$risk['score']??null;
    if((!is_float($score)&&!is_int($score))||!is_finite((float)$score)||$score<0||$score>1)return null;
    return (float)$score;
}

const UA_STUDENT_RISK_PROBE_ACTION='student_risk_probe';
function ua_student_risk_config(string $root):?array{
    try{
        $data=ua_student_private_json($root.'/student-risk-settings.json');
        if(($data['enabled']??null)!==true||!is_string($data['site_key']??null))return null;
        $key=$data['site_key'];
        if(!preg_match('/^[A-Za-z0-9_-]{20,200}$/D',$key)||str_starts_with($key,'REPLACE_'))return null;
        $existing=ua_student_captcha_settings(ua_student_private_json($root.'/account-provider-settings.json'));
        if($key===$existing['site_key'])return null;
        return ['site_key'=>$key,'api_key'=>$existing['api_key']];
    }catch(Throwable $e){return null;}
}
const UA_STUDENT_RISK_LOGIN_ACTION='student_login';
function ua_student_risk_probe(array $cfg,string $token):?float{
    return ua_student_risk_assess($cfg,$token,UA_STUDENT_RISK_PROBE_ACTION);
}
// Caller must charge the existing provider budget before calling this transport.
function ua_student_risk_assess(array $cfg,string $token,string $expectedAction):?float{
    if(!in_array($expectedAction,[UA_STUDENT_RISK_PROBE_ACTION,UA_STUDENT_RISK_LOGIN_ACTION],true))return null;
    if(strlen($token)<1||strlen($token)>16384||preg_match('/[\x00-\x20\x7f]/',$token))return null;
    try{
        $cfg=ua_student_captcha_settings($cfg);
        if(!function_exists('curl_init'))return null;
        $url='https://recaptchaenterprise.googleapis.com/v1/projects/'.UA_STUDENT_GOOGLE_PROJECT.'/assessments';
        $body=json_encode(['event'=>['token'=>$token,'siteKey'=>$cfg['site_key'],'expectedAction'=>$expectedAction]],JSON_THROW_ON_ERROR);
        $c=curl_init($url);if($c===false)return null;
        $reply='';
        try{
            curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,
                CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','X-Goog-Api-Key: '.$cfg['api_key']],
                CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,
                CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$reply):int{if(strlen($reply)+strlen($chunk)>65536)return 0;$reply.=$chunk;return strlen($chunk);}]);
            $ok=curl_exec($c);$status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);
        }finally{curl_close($c);}
        if($ok===false||$status!==200)return null;
        $parsed=json_decode($reply,true,32,JSON_THROW_ON_ERROR);
        return is_array($parsed)?ua_student_risk_score($parsed,$expectedAction,time()):null;
    }catch(Throwable $e){return null;}
}
