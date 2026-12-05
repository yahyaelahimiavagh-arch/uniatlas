<?php
declare(strict_types=1);
// CLI only. Place outside public_html; remove after setup.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ini_set('display_errors','0');
umask(0077);
$root=dirname(__DIR__);
$resultPath=$root.'/ua-telegram-setup-result.json';
$lock=fopen($root.'/ua-telegram-setup.lock','c');
if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) exit;
if (is_file($resultPath) && (json_decode((string)file_get_contents($resultPath),true)['webhook_registered']??false)===true) exit;
$status=['checked_at'=>gmdate('c'),'bot_authenticated'=>false,'webhook_registered'=>false];
function requestBot(string $token,string $method,array $params=[]): array {
    $c=curl_init('https://api.telegram.org/bot'.$token.'/'.$method);
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode((object)$params,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    $raw=curl_exec($c); $code=curl_getinfo($c,CURLINFO_HTTP_CODE); curl_close($c);
    $r=is_string($raw)?json_decode($raw,true):null;
    if ($code!==200 || !is_array($r) || ($r['ok']??false)!==true) throw new RuntimeException($method.'_failed_http_'.(int)$code);
    return $r;
}
try {
    if (!is_readable($root.'/telegram-config.php')) throw new RuntimeException('config_missing');
    $cfg=require $root.'/telegram-config.php';
    $token=(string)($cfg['token']??'');
    if (!preg_match('/^[0-9]+:[A-Za-z0-9_-]{20,}$/D',$token)) throw new RuntimeException('token_missing_or_invalid_format');
    $me=requestBot($token,'getMe');
    $status['bot_authenticated']=true;
    $status['bot_username']=$me['result']['username']??null;
    $url='https://uniatlas.elahimiavagh.com/webhook.php';
    $before=requestBot($token,'getWebhookInfo');
    $existing=$before['result']['url']??'';
    if ($existing!=='' && $existing!==$url) throw new RuntimeException('different_webhook_exists');
    $secretPath=$root.'/telegram-webhook-secret.txt';
    if (!is_file($secretPath)) {
        if (file_put_contents($secretPath,bin2hex(random_bytes(32)),LOCK_EX)!==64) throw new RuntimeException('secret_write_failed');
        @chmod($secretPath,0600);
    }
    $secret=trim((string)file_get_contents($secretPath));
    if (!preg_match('/^[a-f0-9]{64}$/D',$secret)) throw new RuntimeException('secret_invalid');
    requestBot($token,'setWebhook',['url'=>$url,'secret_token'=>$secret,'allowed_updates'=>['message','callback_query'],'max_connections'=>5,'drop_pending_updates'=>false]);
    $info=requestBot($token,'getWebhookInfo');
    $status['webhook_registered']=($info['result']['url']??'')===$url;
    $status['pending_updates']=(int)($info['result']['pending_update_count']??0);
    $status['status']=$status['webhook_registered']?'ok':'url_mismatch';
} catch (Throwable $e) {
    $message=$e instanceof RuntimeException ? $e->getMessage() : '';
    // Only controlled diagnostic identifiers, no credentials or remote error body.
    $status['status']=preg_match('/^(config_missing|token_missing_or_invalid_format|different_webhook_exists|secret_write_failed|secret_invalid|(getMe|getWebhookInfo|setWebhook)_failed_http_[0-9]+)$/D',$message)?$message:'setup_error';
}
file_put_contents($resultPath,json_encode($status,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n",LOCK_EX);
@chmod($resultPath,0600);
