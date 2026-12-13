<?php
declare(strict_types=1);
ini_set('display_errors','0');
$root=dirname(__DIR__,4).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__,3);
require $root.'/src/catalog.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);header('Allow: GET');exit;}
function param(string $key,string $default): string{return is_string($_GET[$key]??null)?$_GET[$key]:$default;}
$language=uaPublicLocale(param('lang','tr'));$audience=param('audience','all');
if(!in_array($audience,['all','local','international'],true))$audience='all';
try{$items=catalog($language,$audience,param('q',''));echo json_encode(['version'=>'1','language'=>$language,'audience'=>$audience,'offline_copy'=>1,'items'=>$items,'data_source'=>uaCatalogSource()],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
catch(Throwable $e){http_response_code(503);echo '{"error":"catalog_unavailable"}';}
