<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if(!in_array($_SERVER['REQUEST_METHOD']??'',['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
$root=dirname(__DIR__,2).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__);
try{
    require $root.'/src/catalog.php';require __DIR__.'/guide-feed.php';require __DIR__.'/seo-content.php';
    $urls=[UA_SEO_BASE];foreach(UA_SEO_LOCALES as $l)foreach(uaSeoEntries($l) as [$p,$id])$urls[]=uaSeoUrl($l,$p,$id);
    $xml='<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach(array_unique($urls) as $u)$xml.='<url><loc>'.htmlspecialchars($u,ENT_XML1|ENT_QUOTES,'UTF-8').'</loc></url>'."\n";
    echo $xml.'</urlset>';
}catch(Throwable $e){http_response_code(503);error_log('UniAtlas sitemap unavailable');}
