<?php
declare(strict_types=1);
require_once __DIR__.'/student-google-identity.php';
require_once __DIR__.'/student-public-readiness.php';

// Private, offline-tested building blocks. No HTTP dispatch or live token issuance.
// Server authorization code must be exchanged directly with Google before these
// claims can be used. Never accept claims or a decoded JWT from the app.
function ua_student_native_policy(array $raw):?array{
    $keys=array_keys($raw);sort($keys);
    if($keys!==['authorized_clients','enabled']||$raw['enabled']!==true||
        !is_array($raw['authorized_clients'])||!array_is_list($raw['authorized_clients'])||
        count($raw['authorized_clients'])<1||count($raw['authorized_clients'])>6)return null;
    foreach($raw['authorized_clients'] as $client){
        if(!is_string($client)||!preg_match('/^[0-9]+-[A-Za-z0-9_-]+\.apps\.googleusercontent\.com$/D',$client))return null;
    }
    return ['enabled'=>true,'authorized_clients'=>array_values(array_unique($raw['authorized_clients']))];
}
function ua_student_native_load(string $root):?array{
    try{return ua_student_native_policy(ua_student_private_json($root.'/student-native-settings.json'));}
    catch(Throwable $e){return null;}
}
// Only for claims from an authenticated server-side one-time-code exchange
// followed by cryptographic verification with the existing Google library.
function ua_student_native_verified_claims(array $claims,string $webClient,array $native,int $now):?array{
    $policy=ua_student_native_policy($native);
    if($policy===null||in_array($webClient,$policy['authorized_clients'],true)||($claims['aud']??null)!==$webClient)return null;
    $azp=$claims['azp']??null;
    if(!is_string($azp)||!in_array($azp,$policy['authorized_clients'],true))return null;
    // Use shared identity validation; only the native one-time-code flow
    // replaces the browser nonce, and native authorized party is checked above.
    $synthetic=str_repeat('a',64);
    $projected=$claims;
    $projected['nonce']=$synthetic;
    $projected['azp']=$webClient;
    $identity=ua_student_google_identity_claims($projected,$webClient,$synthetic,$now);
    return ua_student_public_identity($identity)?$identity:null;
}
// Authorization-code handoff proof. Store only the S256 challenge and issue time;
// consume state before exchange, under an exclusive lock in future HTTP adapter.
function ua_student_native_challenge(string $challenge,int $now):?array{
    if($now<0||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$challenge))return null;
    return ['proof'=>$challenge,'issued_at'=>$now];
}
function ua_student_native_take(array &$state,string $verifier,int $now):bool{
    $stored=$state;$state=[];
    if(!preg_match('/^[A-Za-z0-9_-]{43,128}$/D',$verifier)||
        !is_int($stored['issued_at']??null)||$stored['issued_at']>$now||
        $stored['issued_at']<$now-300||!is_string($stored['proof']??null))return false;
    $actual=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
    return hash_equals($stored['proof'],$actual);
}

// Private authorization-code exchange. This helper has no HTTP entrypoint.
// The future dispatcher must consume the handoff proof and enforce the
// existing risk policy BEFORE allowing a session to be issued.
function ua_student_native_code_valid(string $code):bool{
    return strlen($code)>=1&&strlen($code)<=4096&&preg_match('/^[\x21-\x7e]+$/D',$code)===1;
}
function ua_student_native_token_form(array $settings,string $code):?array{
    if(!ua_student_native_code_valid($code))return null;
    try{$cfg=ua_student_oauth_settings($settings);}catch(Throwable $e){return null;}
    // Native server auth code exchange; no client-supplied endpoint or redirect.
    return ['code'=>$code,'client_id'=>$cfg['client_id'],'client_secret'=>$cfg['client_secret'],
        'grant_type'=>'authorization_code','redirect_uri'=>''];
}
function ua_student_native_token_reply(int $status,string $raw):?string{
    if($status!==200||strlen($raw)>65536)return null;
    try{$data=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}catch(Throwable $e){return null;}
    $token=is_array($data)?($data['id_token']??null):null;
    if(!is_string($token)||strlen($token)>16384||
        !preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D',$token))return null;
    // Do not return or persist provider access/refresh tokens.
    return $token;
}
// Fresh authentication is stronger than a freshly issued ID token. A provider
// that does not deliver a signed auth_time for this flow stays unsupported.
function ua_student_native_sensitive_claims(array $claims,string $webClient,array $native,int $now,int $issued,string $purpose):?array{
    if(!in_array($purpose,['avatar','delete'],true)||$issued>$now||$now-$issued>180)return null;
    $auth=$claims['auth_time']??null;
    if(!is_int($auth)||$auth<$issued||$auth>$now||$auth>($claims['iat']??-1))return null;
    $identity=ua_student_native_verified_claims($claims,$webClient,$native,$now);
    if($identity===null)return null;
    if($purpose==='avatar'){
        $picture=ua_student_google_picture($claims['picture']??null);
        if($picture===null)return null;
        $identity['picture']=$picture;
    }
    return $identity;
}
function ua_student_native_exchange(string $root,string $code,int $now,?array $expectedNative=null,?array $expectedOauth=null,?int $sensitiveIssued=null,?string $purpose=null):?array{
    try{
        $root=realpath($root);
        if($root===false||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/'))return null;
        $native=ua_student_native_load($root);
        if($native===null||!function_exists('curl_init'))return null;
        $raw=ua_student_private_json($root.'/google-oauth.json');
        $oauth=ua_student_oauth_settings($raw);
        if(($expectedNative!==null&&$native!==$expectedNative)||($expectedOauth!==null&&$oauth!==$expectedOauth)||in_array($oauth['client_id'],$native['authorized_clients'],true))return null;
        $form=ua_student_native_token_form($raw,$code);
        if($form===null)return null;
        $autoload=$root.'/google-auth/vendor/autoload.php';
        if(!is_file($autoload)||!is_readable($autoload))return null;
        require_once $autoload;
        $curl=curl_init('https://oauth2.googleapis.com/token');
        if($curl===false)return null;
        $reply='';
        try{
            curl_setopt_array($curl,[CURLOPT_POST=>true,
                CURLOPT_POSTFIELDS=>http_build_query($form,'','&',PHP_QUERY_RFC3986),
                CURLOPT_HTTPHEADER=>['Content-Type: application/x-www-form-urlencoded','Accept: application/json'],
                CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
                CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,
                CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$reply):int{
                    if(strlen($reply)+strlen($chunk)>65536)return 0;
                    $reply.=$chunk;return strlen($chunk);
                }]);
            $ok=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
        }finally{curl_close($curl);}
        if($ok===false)return null;
        $token=ua_student_native_token_reply($status,$reply);
        if($token===null)return null;
        $client=new \Google\Client(['client_id'=>$form['client_id']]);
        $client->setHttpClient(new \GuzzleHttp\Client(['timeout'=>10,'connect_timeout'=>5,
            'verify'=>true,'allow_redirects'=>false]));
        $claims=$client->verifyIdToken($token);
        $verifiedAt=time();
        if(!is_array($claims)||$verifiedAt<$now||$verifiedAt>$now+60||ua_student_native_load($root)!==$native||ua_student_oauth_settings(ua_student_private_json($root.'/google-oauth.json'))!==$oauth)return null;
        if($purpose!==null||$sensitiveIssued!==null){
            if($purpose===null||$sensitiveIssued===null)return null;
            return ua_student_native_sensitive_claims($claims,$form['client_id'],$native,$verifiedAt,$sensitiveIssued,$purpose);
        }
        return ua_student_native_verified_claims($claims,$form['client_id'],$native,$verifiedAt);
    }catch(Throwable $e){return null;}
}
