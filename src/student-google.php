<?php
declare(strict_types=1);
// Private provider helpers only. Never expose configuration via HTTP or log secrets.
const UA_STUDENT_GOOGLE_PROJECT='uniatlas-517022';
const UA_STUDENT_GOOGLE_HOST='uniatlas.elahimiavagh.com';
function ua_student_private_json(string $path):array{
    clearstatcache(true,$path);
    if(is_link($path)||!is_file($path)||!is_readable($path))throw new RuntimeException('settings_missing');
    $mode=fileperms($path);
    if($mode===false||($mode&0077)!==0)throw new RuntimeException('settings_permissions');
    $raw=file_get_contents($path,false,null,0,16385);
    if(!is_string($raw)||strlen($raw)>16384)throw new RuntimeException('settings_invalid');
    try{$data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(Throwable $e){throw new RuntimeException('settings_invalid');}
    if(!is_array($data))throw new RuntimeException('settings_invalid');
    return $data;
}
function ua_student_oauth_settings(array $data):array{
    $w=$data['web']??null;
    if(!is_array($w)||($w['project_id']??null)!==UA_STUDENT_GOOGLE_PROJECT
        ||!is_string($w['client_id']??null)||!preg_match('/^[0-9]+-[a-zA-Z0-9_-]+\.apps\.googleusercontent\.com$/D',$w['client_id'])
        ||!is_string($w['client_secret']??null)||!preg_match('/^[A-Za-z0-9_-]{16,256}$/D',$w['client_secret']))throw new RuntimeException('oauth_settings_invalid');
    if(isset($w['javascript_origins'])&&(!is_array($w['javascript_origins'])||!in_array('https://'.UA_STUDENT_GOOGLE_HOST,$w['javascript_origins'],true)))throw new RuntimeException('oauth_origin_invalid');
    // Do not trust OAuth endpoint URLs from imported JSON. Future flow uses fixed Google endpoints.
    return ['client_id'=>$w['client_id'],'client_secret'=>$w['client_secret']];
}
function ua_student_captcha_settings(array $data):array{
    foreach(['site_key','api_key'] as $k){if(!is_string($data[$k]??null)||!preg_match('/^[A-Za-z0-9_-]{20,200}$/D',$data[$k])||str_starts_with($data[$k],'REPLACE_'))throw new RuntimeException('captcha_settings_invalid');}
    return ['site_key'=>$data['site_key'],'api_key'=>$data['api_key']];
}
function ua_student_google_config(string $root):array{
    return ['oauth'=>ua_student_oauth_settings(ua_student_private_json($root.'/google-oauth.json')),
        'captcha'=>ua_student_captcha_settings(ua_student_private_json($root.'/account-provider-settings.json'))];
}
function ua_student_captcha_decision(array $assessment,int $now):bool{
    $p=$assessment['tokenProperties']??null;$risk=$assessment['riskAnalysis']??null;
    if(!is_array($p)||!is_array($risk)||($p['valid']??null)!==true||($p['hostname']??null)!==UA_STUDENT_GOOGLE_HOST)return false;
    $time=$p['createTime']??null;
    if(!is_string($time)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,9})?Z$/D',$time))return false;
    $created=strtotime($time);
    if($created===false||$created>$now+10||$now-$created>120)return false;
    $score=$risk['score']??null;
    // Initial conservative pilot policy, tune using real metrics; not proof of identity.
    return (is_int($score)||is_float($score))&&$score>=0.5&&$score<=1.0;
}
function ua_student_captcha_verify(array $settings,string $responseToken):bool{
    if(strlen($responseToken)<1||strlen($responseToken)>16384||preg_match('/[\x00-\x20\x7f]/',$responseToken))return false;
    try{
        $cfg=ua_student_captcha_settings($settings);
        if(!function_exists('curl_init'))return false;
        $url='https://recaptchaenterprise.googleapis.com/v1/projects/'.UA_STUDENT_GOOGLE_PROJECT.'/assessments';
        // Explicitly rendered checkbox keys do not support action names.
        $body=json_encode(['event'=>['token'=>$responseToken,'siteKey'=>$cfg['site_key']]],JSON_THROW_ON_ERROR);
        $c=curl_init($url);if($c===false)return false;
        $reply='';
        try{
            curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,
                CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','X-Goog-Api-Key: '.$cfg['api_key']],
                CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,
                CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$reply):int{if(strlen($reply)+strlen($chunk)>65536)return 0;$reply.=$chunk;return strlen($chunk);}]);
            $ok=curl_exec($c);$status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);
        }finally{curl_close($c);}
        if($ok===false||$status!==200)return false;
        $parsed=json_decode($reply,true,32,JSON_THROW_ON_ERROR);
        return is_array($parsed)&&ua_student_captcha_decision($parsed,time());
    }catch(Throwable $e){return false;}
}
