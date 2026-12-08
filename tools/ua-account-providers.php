<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/src/student-google.php';
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    ini_set('display_errors','0');
    $root=realpath(dirname(__DIR__));
    if(!$root||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/')){echo "Private tools directory required\n";exit(1);}
    if(array_slice($argv,1)!==['--check']){echo "Use --check (offline, read-only)\n";exit(1);}
    $ok=true;
    foreach(['Google OAuth'=>['google-oauth.json','ua_student_oauth_settings'],'reCAPTCHA'=>['account-provider-settings.json','ua_student_captcha_settings']] as $label=>[$file,$validator]){
        try{$validator(ua_student_private_json($root.'/'.$file));echo "$label: settings valid\n";}
        catch(Throwable $e){$reason=$e->getMessage();if(!in_array($reason,['settings_missing','settings_permissions','settings_invalid','oauth_settings_invalid','oauth_origin_invalid','captcha_settings_invalid'],true))$reason='settings_invalid';echo "$label: $reason\n";$ok=false;}
    }
    echo "Live Google test: pending\nPublic authentication: disabled\n";
    exit($ok?0:2);
}
