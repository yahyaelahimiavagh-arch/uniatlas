<?php
declare(strict_types=1);
// Serve only the exact reviewed reference bytes, never a user-selected path.
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');
if(!in_array($_SERVER['REQUEST_METHOD']??'', ['GET','HEAD'],true)){http_response_code(405);exit;}
$root=dirname(__DIR__,2).'/uniatlas_private';
$f=$root.'/official-map-reference.webp';
if(!is_file($f)||filesize($f)!==170072){http_response_code(404);exit;}
$bytes=file_get_contents($f);
if(!is_string($bytes)||!hash_equals('f24774c851a16377d2c9ee0dce3f877c526a3bf15a29cd69d4240ff9e9a75a37',hash('sha256',$bytes))){http_response_code(409);exit;}
header('Content-Type: image/webp');header('Content-Length: '.strlen($bytes));
header('Content-Disposition: '.(($_GET['download']??'')==='1'?'attachment':'inline').'; filename="Istanbul-official-map.webp"');
if($_SERVER['REQUEST_METHOD']==='GET')echo $bytes;
