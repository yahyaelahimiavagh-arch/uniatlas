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
    $esc=static fn(string $s): string=>htmlspecialchars($s,ENT_XML1|ENT_QUOTES,'UTF-8');
    $urls=[UA_SEO_BASE=>[]];
    foreach(UA_SEO_LOCALES as $l)foreach(uaSeoEntries($l) as [$p,$id])$urls[uaSeoUrl($l,$p,$id)]=uaSeoAlternates($p,$id);
    $xml='<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
    foreach($urls as $u=>$alternates){
        $xml.='<url><loc>'.$esc($u).'</loc>';
        foreach($alternates as $v=>$target){
            if(!isset($urls[$target]))throw new RuntimeException('unlisted_alternate');
            $xml.='<xhtml:link rel="alternate" hreflang="'.$esc($v).'" href="'.$esc($target).'"/>';
        }
        // Only include owned assets visibly embedded on these exact canonical pages.
        if(str_ends_with($u,'&page=about'))$xml.='<image:image><image:loc>'.$esc(UA_SEO_BASE.'assets/uniatlas-brand-mark.svg').'</image:loc></image:image>';
        // Source review dates are not page modification dates. Omit unverifiable lastmod.
        $xml.='</url>'."\n";
    }
    $xml.='</urlset>';
    // Recompute the current publication set before conditional responses, including expiry.
    $etag='W/"'.hash('sha256',$xml).'"';
    header('Cache-Control: public, no-cache, must-revalidate');
    header('ETag: '.$etag);
    $provided=$_SERVER['HTTP_IF_NONE_MATCH']??'';
    foreach(explode(',',$provided) as $candidate){
        $candidate=trim($candidate);
        if($candidate==='*'||$candidate===$etag||$candidate===substr($etag,2)){
            http_response_code(304);exit;
        }
    }
    if($_SERVER['REQUEST_METHOD']==='GET')echo $xml;
}catch(Throwable $e){http_response_code(503);error_log('UniAtlas sitemap unavailable');}
