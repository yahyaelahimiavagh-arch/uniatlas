<?php
declare(strict_types=1);
require_once __DIR__.'/student-google.php';
require_once __DIR__.'/student-accounts.php';

// Private GIS identity primitives. No public endpoint, database writes or session issuance.
const UA_STUDENT_GOOGLE_CHALLENGE_TTL=300;
function ua_student_google_challenge(int $now):array{
    return ['nonce'=>bin2hex(random_bytes(32)), 'issued_at'=>$now];
}
function ua_student_google_consume_challenge(array &$session,string $cookieCsrf,string $postedCsrf,int $now):?string{
    $challenge=$session['ua_google_challenge']??null;
    if($cookieCsrf===''||strlen($cookieCsrf)>512||!hash_equals($cookieCsrf,$postedCsrf))return null;
    unset($session['ua_google_challenge']); // Consume before any network or credential validation.
    if(!is_array($challenge)||!is_string($challenge['nonce']??null)||!preg_match('/^[a-f0-9]{64}$/D',$challenge['nonce']))return null;
    $issued=$challenge['issued_at']??null;
    if(!is_int($issued)||$issued>$now||$issued<$now-UA_STUDENT_GOOGLE_CHALLENGE_TTL)return null;
    return $challenge['nonce'];
}
// Only call with claims returned by a successful cryptographic verification.
function ua_student_google_identity_claims(array $claims,string $clientId,string $nonce,int $now):?array{
    if(!preg_match('/^[a-f0-9]{64}$/D',$nonce)||!is_string($claims['nonce']??null)||!hash_equals($nonce,$claims['nonce']))return null;
    if(!in_array($claims['iss']??null,['accounts.google.com','https://accounts.google.com'],true)||($claims['aud']??null)!==$clientId)return null;
    if(array_key_exists('azp',$claims)&&$claims['azp']!==$clientId)return null;
    $exp=$claims['exp']??null;$iat=$claims['iat']??null;
    if(!is_int($exp)||!is_int($iat)||$exp<=$now||$iat>$now+30||$iat<$now-600||$exp<=$iat)return null;
    $sub=$claims['sub']??null;
    if(!is_string($sub)||!preg_match('/^[\x21-\x7e]{1,255}$/D',$sub))return null;
    if(($claims['email_verified']??null)!==true||!is_string($claims['email']??null))return null;
    $email=ua_student_email($claims['email']);
    if($email===null)return null;
    $hosted=$claims['hd']??null;
    $authoritative=str_ends_with($email,'@gmail.com')||(is_string($hosted)&&$hosted!==''&&str_ends_with($email,'@'.strtolower($hosted)));
    // Never use email as an identity key; no automatic linking of existing accounts.
    return ['provider'=>'google','subject'=>$sub,'email'=>$email,'email_authoritative'=>$authoritative];
}
// Only an explicit picture request uses the optional verified claim; never fetch this URL on the server.
function ua_student_google_picture($value):?string{
    if(!is_string($value)||strlen($value)>1024||!preg_match('~^https://lh[3-6]\\.googleusercontent\\.com/[A-Za-z0-9_./=+-]{1,950}$~D',$value)||str_contains($value,'..'))return null;
    return $value;
}
function ua_student_google_verify_identity(string $root,string $token,string $nonce,int $now,bool $includePicture=false):?array{
    if(strlen($token)>16384||!preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D',$token))return null;
    if(!preg_match('/^[a-f0-9]{64}$/D',$nonce))return null;
    try{
        $root=realpath($root);
        if($root===false||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/'))return null;
        $settings=ua_student_oauth_settings(ua_student_private_json($root.'/google-oauth.json'));
        $autoload=$root.'/google-auth/vendor/autoload.php';
        if(!is_file($autoload)||!is_readable($autoload))return null;
        require_once $autoload;
        $client=new \Google\Client(['client_id'=>$settings['client_id']]);
        $client->setHttpClient(new \GuzzleHttp\Client(['timeout'=>10,'connect_timeout'=>5,'verify'=>true,'allow_redirects'=>false]));
        $claims=$client->verifyIdToken($token);
        $identity=is_array($claims)?ua_student_google_identity_claims($claims,$settings['client_id'],$nonce,$now):null;
        if($identity!==null&&$includePicture)$identity['picture']=ua_student_google_picture($claims['picture']??null);
        return $identity;
    }catch(\Throwable $e){return null;} // Do not expose raw exceptions, tokens or secrets.
}
