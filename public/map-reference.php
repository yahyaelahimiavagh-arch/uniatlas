<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; sandbox");
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','HEAD'],true)){http_response_code(405);exit;}
$root=dirname(__DIR__,2).'/uniatlas_private';
try{
    require $root.'/src/map-media.php';
    [$info,$bytes]=uaMapRead($root);
}catch(Throwable $e){http_response_code(404);exit;}
// Only this request variant can activate coordinates. Never serve a different image here.
if(in_array($_GET['v']??'',['061','062'],true)){http_response_code(409);exit;}
if(($_GET['pinned']??'')==='1'&&!$info['pinned']){http_response_code(409);exit;}
header('Content-Type: '.$info['mime']);
header('Content-Length: '.strlen($bytes));
header('Content-Disposition: '.(($_GET['download']??'')==='1'?'attachment':'inline').'; filename="Istanbul-official-map.'.$info['ext'].'"');
if($method==='GET')echo $bytes;
