<?php
declare(strict_types=1);
ini_set('display_errors','0');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit;}
$root=dirname(__DIR__,2).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__);
try{require_once $root.'/src/notice-review.php';$day=uaReviewToday();echo json_encode(uaReviewEffective($root,__DIR__.'/assets/app.js',$day),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}catch(Throwable $ex){http_response_code(503);echo '{"error":"notices_unavailable"}';}
