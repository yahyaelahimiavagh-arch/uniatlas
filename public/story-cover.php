<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');
if(!in_array($_SERVER['REQUEST_METHOD']??'',['GET','HEAD'],true)){http_response_code(405);exit;}
require __DIR__.'/guide-feed.php';require __DIR__.'/bot-cover.php';
$slug=$_GET['slug']??null;$locale=$_GET['lang']??null;
if(!is_string($slug)||!preg_match('/^[a-z0-9-]{1,49}$/D',$slug)||!in_array($locale,['fa','tr','en','ar','ru'],true)){http_response_code(400);exit;}
$g=uaPublicGuides($locale,'',$slug)[0]??null;
if(!$g){http_response_code(404);exit;}
$meta=uaCoverMeta([$g],$locale,'guide');$jpeg=uaCoverBundled($meta);
if($jpeg===null&&$locale==='ru'){$path=uaCoverRender($meta);if(is_string($path)&&is_file($path)){try{$raw=file_get_contents($path);if(is_string($raw))$jpeg=$raw;}finally{@unlink($path);}}}
if($jpeg===null){http_response_code(404);exit;}
header('Content-Type: image/jpeg');header('Content-Length: '.strlen($jpeg));if($_SERVER['REQUEST_METHOD']!=='HEAD')echo $jpeg;
