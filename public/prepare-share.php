<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function fail(int $status): never {http_response_code($status);echo '{"error":"share_unavailable"}';exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')fail(405);
$root=dirname(__DIR__,2).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__);
try{
    require $root.'/src/native-telegram.php';require $root.'/src/native-extras.php';require __DIR__.'/guide-feed.php';
    $raw=file_get_contents('php://input',false,null,0,20001);if(!is_string($raw)||strlen($raw)>20000)fail(400);
    $q=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
    if(!is_array($q)||!is_string($q['initData']??null)||!is_string($q['slug']??null)||!preg_match('/^[a-z0-9-]{1,49}$/D',$q['slug'])||!in_array($q['locale']??null,['fa','tr','en','ar','ru'],true))fail(400);
    $token=getenv('TELEGRAM_BOT_TOKEN')?:'';$url=getenv('MINI_APP_URL')?:'';
    if(is_readable($root.'/telegram-config.php')){$c=require $root.'/telegram-config.php';$token=(string)($c['token']??'');$url=(string)($c['mini_app_url']??'');}
    if(!preg_match('/^[0-9]+:[A-Za-z0-9_-]+$/D',$token)||!str_starts_with($url,'https://')||!filter_var($url,FILTER_VALIDATE_URL))fail(503);
    $id=uaExtraInitUser($q['initData'],$token,time());if($id===null)fail(403);
    $g=uaPublicGuides($q['locale'],'',$q['slug'])[0]??null;if(!$g)fail(404);
    if(!uaExtraShareRate($root,$id,$token,time()))fail(429);
    $link=explode('?',explode('#',$url,2)[0],2)[0].'?'.http_build_query(['ua_route'=>'article/'.$g['slug'],'lang'=>$q['locale']],'','&',PHP_QUERY_RFC3986);
    $body=['user_id'=>$id,'result'=>uaNativeGuideResult($g,$q['locale'],$link),'allow_user_chats'=>true,'allow_bot_chats'=>true,'allow_group_chats'=>true,'allow_channel_chats'=>true];
    $ch=curl_init('https://api.telegram.org/bot'.$token.'/savePreparedInlineMessage');
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8]);
    $out=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);$result=is_string($out)?json_decode($out,true):null;
    $mid=$result['result']['id']??null;
    if($code!==200||empty($result['ok'])||!is_string($mid)||strlen($mid)>256||$mid==='')fail(502);
    uaExtraMetric($root,'share',(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d'));
    echo json_encode(['id'=>$mid],JSON_THROW_ON_ERROR);
}catch(Throwable $e){fail(503);}
