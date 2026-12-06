<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
umask(0077);ini_set('display_errors','0');
$root=dirname(__DIR__);$auth=$root.'/studio-auth.json';$initial=$root.'/studio-first-login.txt';
$lock=fopen($root.'/studio-init.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))exit(1);
if(is_file($auth)){echo "already_initialized\n";exit;}
if(is_file($initial)){echo "initial_file_exists\n";exit(1);}
try{
    $password=bin2hex(random_bytes(24));
    $data=json_encode(['hash'=>password_hash($password,PASSWORD_DEFAULT)],JSON_THROW_ON_ERROR);
    if(file_put_contents($initial,$password."\n",LOCK_EX)!==49)throw new RuntimeException();
    if(file_put_contents($auth,$data,LOCK_EX)!==strlen($data)){@unlink($auth);throw new RuntimeException();}
    chmod($initial,0600);chmod($auth,0600);echo "initialized\n";
}catch(Throwable $e){@unlink($initial);echo "initialization_failed\n";exit(1);}
