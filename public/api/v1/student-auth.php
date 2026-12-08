<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
header('X-Frame-Options: DENY');
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){
    header('Allow: POST');http_response_code(405);echo '{"error":"method_not_allowed"}';exit;
}
$root=realpath(dirname(__DIR__,4).'/uniatlas_private');
if($root===false||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/')||!is_file($root.'/src/student-auth-pilot.php')){
    http_response_code(404);echo '{"error":"unavailable"}';exit;
}
try{
    require_once $root.'/src/student-auth-pilot.php';
    $raw=file_get_contents('php://input',false,null,0,24577);
    if(!is_string($raw)){http_response_code(400);echo '{"error":"invalid_request"}';exit;}
    [$status,$body]=ua_student_pilot_dispatch($root,$_SERVER,$_COOKIE,$raw);
    http_response_code($status);
    // Do not serialize credentials, provider settings or session secrets.
    echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(503);echo '{"error":"unavailable"}';}
