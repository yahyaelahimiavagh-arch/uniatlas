<?php
declare(strict_types=1);
require __DIR__.'/../../../src/catalog.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); header('Allow: GET'); exit; }
function param(string $key, string $default): string { return is_string($_GET[$key]??null) ? $_GET[$key] : $default; }
$language=lang(param('lang','tr'));
$audience=param('audience','all');
if(!in_array($audience,['all','local','international'],true)) $audience='all';
echo json_encode(['version'=>'1','language'=>$language,'audience'=>$audience,'items'=>catalog($language,$audience,param('q',''))],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
