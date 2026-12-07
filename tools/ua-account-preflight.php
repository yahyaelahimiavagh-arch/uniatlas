<?php
declare(strict_types=1);
// Private read-only capability check. Never print credentials or send email.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function ua_account_capabilities():array{
    return ['php_supported'=>version_compare(PHP_VERSION,'8.3.0','>='),'pdo_mysql'=>extension_loaded('pdo_mysql'),'curl'=>function_exists('curl_init'),'openssl'=>extension_loaded('openssl'),'session'=>function_exists('session_start'),'random_bytes'=>function_exists('random_bytes'),'argon2id'=>defined('PASSWORD_ARGON2ID'),'bcrypt'=>defined('PASSWORD_BCRYPT'),'mail_function'=>function_exists('mail')];
}
function ua_account_preflight(string $root):array{
    $caps=ua_account_capabilities();
    $db='not_checked';$file=$root.'/db-config.php';
    if(is_file($file)&&!is_link($file)&&is_readable($file)){
        $db='unavailable';
        try{
            $cfg=require $file;
            if(is_array($cfg)&&is_string($cfg['database']??null)&&is_string($cfg['username']??null)&&is_string($cfg['password']??null)&&$caps['pdo_mysql']){
                $pdo=new PDO('mysql:host=localhost;dbname='.$cfg['database'].';charset=utf8mb4',$cfg['username'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
                $db=(int)$pdo->query('SELECT 1')->fetchColumn()===1?'connected_read_only':'unavailable';
            }
        }catch(Throwable $e){$db='unavailable';}
    }else{$db='private_db_settings_missing';}
    return ['php_version'=>PHP_VERSION,'capabilities'=>$caps,'database'=>$db,'smtp_delivery'=>'not_tested','google_oauth'=>'not_configured_by_this_tool','recaptcha'=>'not_configured_by_this_tool','public_auth'=>'disabled','writes'=>false];
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    ini_set('display_errors','0');
    $root=realpath(dirname(__DIR__));
    if(!$root||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/')){fwrite(STDERR,"Run from UniAtlas private tools directory\n");exit(1);}
    echo json_encode(ua_account_preflight($root),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
}
