<?php
declare(strict_types=1);
ini_set('display_errors','0');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET');http_response_code(405);exit;}
$root=dirname(__DIR__,2).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__);
try{require_once $root.'/src/notice-snapshot-runtime.php';echo json_encode(uaSnapshotRuntimeEffective($root,uaReviewToday()),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}catch(Throwable $ex){http_response_code(503);echo '{"error":"notices_unavailable"}';}
