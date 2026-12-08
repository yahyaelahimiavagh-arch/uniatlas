<?php
declare(strict_types=1);
// CI-only router, outside public/. No provider calls or account/session issuance.
if(PHP_SAPI!=='cli-server'||getenv('UA_ADAPTIVE_HTTP_FIXTURE')!=='1'){http_response_code(404);exit;}
require dirname(__DIR__).'/src/student-auth-guard.php';
require dirname(__DIR__).'/src/student-adaptive-policy.php';
$root=(string)getenv('UA_ADAPTIVE_HTTP_ROOT');
if(!is_file($root.'/fixture-only')||!ua_student_guard_open_session($root)){http_response_code(503);exit;}
header('Content-Type: application/json');
header('Cache-Control: no-store');
$action=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
$now=time();
$result=false;
if($action==='/begin'){
    $_SESSION['fixture_generation']=ua_student_adaptive_begin($_SESSION,$now);
    $result=true;
}elseif($action==='/reopen'){
    $generation=$_SESSION['fixture_generation']??'';
    $id=session_id();
    if(!session_write_close()||!ua_student_guard_open_session($root)){http_response_code(503);exit;}
    $result=$id!==''&&hash_equals($id,session_id())&&is_string($generation)&&ua_student_adaptive_consume($_SESSION,$generation,time());
}elseif($action==='/hold-reopen'){
    // Simulated provider delay with a private fixture-only barrier.
    $generation=$_SESSION['fixture_generation']??'';
    $id=session_id();
    if(!session_write_close()){http_response_code(503);exit;}
    if(file_put_contents($root.'/fixture-ready','ready')!==5){http_response_code(503);exit;}
    $deadline=microtime(true)+4;
    while(!is_file($root.'/fixture-release')&&microtime(true)<$deadline){clearstatcache();usleep(20000);}
    if(!is_file($root.'/fixture-release')||!ua_student_guard_open_session($root)){http_response_code(503);exit;}
    $result=$id!==''&&hash_equals($id,session_id())&&is_string($generation)&&ua_student_adaptive_consume($_SESSION,$generation,time());
}elseif($action==='/cancel'){
    ua_student_adaptive_cancel($_SESSION);$result=true;
}elseif($action==='/finish'){
    $generation=$_SESSION['fixture_generation']??'';
    $result=is_string($generation)&&ua_student_adaptive_consume($_SESSION,$generation,$now);
}
if(!session_write_close()){http_response_code(503);exit;}
echo json_encode(['fixture_ok'=>$result],JSON_THROW_ON_ERROR);
