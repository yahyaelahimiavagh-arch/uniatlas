<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$root=dirname(__DIR__,2).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__);
require $root.'/src/catalog.php';require __DIR__.'/guide-feed.php';require __DIR__.'/seo-content.php';
function uaSeoError(int $code,string $l='tr'): never {
    http_response_code($code);header('Content-Type: text/html; charset=utf-8');header('X-Robots-Tag: noindex');
    $w=uaSeoWords($l);echo '<!doctype html><html lang="'.uaSeoH($l).'"><head><meta charset="utf-8"><title>'.uaSeoH($w[15]).'</title><link rel="stylesheet" href="assets/atlas.css?v=5c14a1ca46d2"></head><body><h1>'.uaSeoH($w[15]).'</h1>'.uaSeoA(UA_SEO_BASE,$w[2]).'</body></html>';exit;
}
if(!in_array($_SERVER['REQUEST_METHOD']??'',['GET','HEAD'],true)){header('Allow: GET, HEAD');uaSeoError(405);}
$l=$_GET['lang']??'tr';$p=$_GET['page']??'home';$id=$_GET['id']??'';
if(!is_string($l)||!in_array($l,UA_SEO_LOCALES,true)||!is_string($p)||!is_string($id)||($id!==''&&!preg_match('/^[a-z0-9-]{1,100}$/D',$id)))uaSeoError(404);
try{
    if(!uaSeoAvailable($l,$p,$id))uaSeoError(404,$l);
    [$title,$desc,$body,$route,$extra]=uaSeoRender($l,$p,$id);$w=uaSeoWords($l);$canonical=uaSeoUrl($l,$p,$id);
    $crumbs=uaSeoBreadcrumbs($l,$p,$id,$title);$crumbJson=count($crumbs)>1?uaSeoBreadcrumbJson($crumbs):'';$alternates=uaSeoAlternates($p,$id);
    $dir=in_array($l,['fa','ar'],true)?'rtl':'ltr';
    $schema=json_encode(['@context'=>'https://schema.org','@graph'=>[['@type'=>'Person','@id'=>'https://elahimiavagh.com/#person','name'=>'Yahya Elahi Miavagh','url'=>'https://elahimiavagh.com/'],['@type'=>'Organization','@id'=>UA_SEO_BASE.'#organization','name'=>'UniAtlas','url'=>UA_SEO_BASE,'logo'=>['@type'=>'ImageObject','url'=>UA_SEO_BASE.'assets/uniatlas-brand-mark.svg','width'=>512,'height'=>512],'founder'=>['@id'=>'https://elahimiavagh.com/#person']],['@type'=>'WebSite','@id'=>UA_SEO_BASE.'#website','name'=>'UniAtlas İstanbul','alternateName'=>'UniAtlas','url'=>UA_SEO_BASE,'publisher'=>['@id'=>UA_SEO_BASE.'#organization'],'inLanguage'=>UA_SEO_LOCALES],uaSeoPageEntity($l,$p,$id,$title,$desc)]],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
    header('Content-Type: text/html; charset=utf-8');
}catch(Throwable $e){error_log('UniAtlas SEO content unavailable');uaSeoError(503,$l);}
ob_start();
?><!doctype html>
<html lang="<?=uaSeoH($l)?>" dir="<?=$dir?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=uaSeoH($title)?> | UniAtlas</title><meta name="description" content="<?=uaSeoH($desc)?>"><link rel="canonical" href="<?=uaSeoH($canonical)?>">
<?php foreach($alternates as $v=>$u): ?><link rel="alternate" hreflang="<?=$v?>" href="<?=uaSeoH($u)?>"><?php endforeach; ?>
<meta property="og:type" content="<?=$p==='guide'?'article':'website'?>"><meta property="og:title" content="<?=uaSeoH($title)?> | UniAtlas"><meta property="og:description" content="<?=uaSeoH($desc)?>"><meta property="og:url" content="<?=uaSeoH($canonical)?>"><meta property="og:site_name" content="UniAtlas İstanbul"><link rel="icon" type="image/png" sizes="96x96" href="/favicon.php"><meta name="twitter:card" content="summary"><meta name="twitter:title" content="<?=uaSeoH($title)?> | UniAtlas"><meta name="twitter:description" content="<?=uaSeoH($desc)?>"><?php if($crumbJson!==''): ?><script type="application/ld+json"><?=$crumbJson?></script><?php endif; ?><script type="application/ld+json"><?=$schema?></script><?php if($extra!==''): ?><script type="application/ld+json"><?=$extra?></script><?php endif; ?>
<style>*{box-sizing:border-box}body{margin:0;background:#f4f6f9;color:#182638;font:16px/1.65 system-ui,sans-serif}main,header,footer{max-width:980px;margin:auto;padding:20px}header{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px}nav{display:flex;flex-wrap:wrap;gap:12px}a{color:#174f9b;overflow-wrap:anywhere}a:focus-visible{outline:3px solid #174f9b;outline-offset:3px}.brand{font-size:24px;font-weight:800;text-decoration:none}.hero,article{background:white;border:1px solid #dce4ef;border-radius:16px;padding:20px}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:12px}h1,h2,h3{line-height:1.3}h1{font-size:clamp(24px,4vw,38px);margin-top:0}h3{font-size:18px;margin:0}p{overflow-wrap:anywhere}.meta,footer{color:#526276;font-size:14px}.primary{display:inline-block;background:#1e5da8;color:white;padding:10px 16px;border-radius:10px;text-decoration:none}.hero nav{margin:12px 0}.language{font-size:14px}li{margin-block:5px}.breadcrumbs ol{display:flex;flex-wrap:wrap;align-items:baseline;gap:8px;list-style:none;padding:0;margin:0 0 14px;font-size:14px}.breadcrumbs li+li::before{content:'›';margin-inline-end:8px;color:#526276}.breadcrumbs [aria-current]{font-weight:600}</style>
<link rel="stylesheet" href="assets/atlas.css?v=5c14a1ca46d2"></head><body><header><a class="brand" href="<?=uaSeoH(uaSeoUrl($l))?>">UniAtlas</a><nav aria-label="<?=uaSeoH($w[19])?>"><?php foreach($alternates as $v=>$u): if($v==='x-default')continue; ?><a lang="<?=$v?>" hreflang="<?=$v?>" href="<?=uaSeoH($u)?>"<?=$v===$l?' aria-current="page"':''?>><?=uaSeoH(uaSeoWords($v)[19])?></a><?php endforeach; ?></nav></header>
<main><?php if(count($crumbs)>1): ?><nav class="breadcrumbs" aria-label="<?=uaSeoH(uaSeoExtraWords($l)[0])?>"><ol><?php foreach($crumbs as $i=>$c): ?><li><?php if($i===count($crumbs)-1): ?><span aria-current="page"><?=uaSeoH($c['name'])?></span><?php else: ?><?=uaSeoA($c['url'],$c['name'])?><?php endif; ?></li><?php endforeach; ?></ol></nav><?php endif; ?><section class="hero"><nav><?=uaSeoA(uaSeoUrl($l),$w[2])?> <?=uaSeoA(uaSeoUrl($l,'guides'),$w[3])?> <?=uaSeoA(uaSeoUrl($l,'universities'),$w[5])?> <?=uaSeoA(uaSeoUrl($l,'telegram'),$w[6])?> <?=uaSeoA(uaSeoUrl($l,'tools'),uaSeoToolWords($l)['hub'][0])?></nav><h1><?=uaSeoH($title)?></h1><?php if(!in_array($p,['tools','about'],true)): ?><a class="primary" href="<?=uaSeoH($p==='tool'?uaSeoToolTarget($l,$id):uaSeoApp($l,$route))?>"><?=uaSeoH($p==='tool'?uaSeoToolWords($l)['open']:($p==='form'?uaSeoFormWords($l)[2]:($p==='line'?uaSeoTransitWords($l)[11]:$w[7])))?></a><?php endif; ?><div><?=$body?></div></section></main>
<footer><p><?=uaSeoH($w[13])?></p><nav><?=uaSeoA('https://t.me/IstanbulStudents',$w[11])?> <?=uaSeoA('https://t.me/UniAtlasBot?start='.$l,$w[12])?> <?=uaSeoA(UA_SEO_BASE.'privacy.html',$w[28])?> <?=uaSeoA(uaSeoUrl($l,'about'),uaSeoAboutWords($l)[10])?></nav><p>© UniAtlas · <?=uaSeoH(uaSeoAboutWords($l)[8])?>: <a href="https://elahimiavagh.com/">Yahya Elahi Miavagh</a></p></footer></body></html>
<?php
// Revalidate the complete current public response, including the publication gate.
$html=ob_get_clean();
$etag='"'.hash('sha256',$html).'"';
header('Cache-Control: public, no-cache, must-revalidate');
header('ETag: '.$etag);
$provided=$_SERVER['HTTP_IF_NONE_MATCH']??'';
foreach(explode(',',$provided) as $candidate){
    $candidate=trim($candidate);
    if($candidate==='*'||$candidate===$etag||$candidate==='W/'.$etag){http_response_code(304);exit;}
}
if(($_SERVER['REQUEST_METHOD']??'')!=='HEAD')echo $html;
