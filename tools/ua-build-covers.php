<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);
require $root.'/public/bot-cover.php';
require $root.'/public/guide-feed.php';
function uaBuildCoverSet(string $root,bool $checkRussian=false): array {
    $set=[];
    $add=static function(array $x,string $type)use(&$set,$checkRussian){
        foreach($checkRussian?['tr','en','fa','ar','ru']:['tr','en','fa','ar'] as $l){
            if($l==='ru'&&($type==='guide'?($x['translation_review_ru']??''):($x['ru_review']??''))!=='approved')continue;
            if($type==='guide'){$v=$x;$v['title']=$x['translations'][$l]['title'];}else $v=$x;
            $meta=uaCoverMeta([$v],$l,$type);$meta['more']='';$set[uaCoverKey($meta)]=$meta;
        }
    };
    foreach(['fact'=>'student-facts.json','opportunity'=>'student-opportunities.json','notice'=>'official-notices.json','calendar'=>'student-calendar.json'] as $type=>$file){
        $data=json_decode(file_get_contents($root.'/data/'.$file),true,512,JSON_THROW_ON_ERROR);
        if($type==='notice')$data=$data['items'];
        foreach($data as $x)$add($x,$type);
    }
    foreach(uaPublicGuideBundle() as $x)$add($x,'guide');
    ksort($set);return $set;
}
// Russian covers use the existing Cyrillic-capable runtime renderer; keep packed assets within the host budget.
$set=uaBuildCoverSet($root,($argv[1]??'')==='--check');
$dir=$root.'/public/assets/covers';
$packed=$root.'/public/assets/cover-packs';
$mp=$root.'/deploy/manifest.json';
$manifest=json_decode(file_get_contents($mp),true,512,JSON_THROW_ON_ERROR);
function uaCheckDeployLimits(string $root,array $manifest,string $mp): void {
    $total=0;$files=$manifest['files']??[];
    if(count($files)<1||count($files)>150||filesize($mp)>65536)throw new RuntimeException('Host deployment manifest exceeds original installer limits');
    foreach($files as $rel=>$hash){
        $p=$root.'/'.$rel;
        if(!is_file($p)||filesize($p)>2097152||!hash_equals($hash,hash_file('sha256',$p)))throw new RuntimeException('Host deployment file invalid: '.$rel);
        $total+=filesize($p);
    }
    if($total>20971520)throw new RuntimeException('Host deployment exceeds 20 MiB');
    echo 'Host installer budget OK: '.count($files).' files; '.$total.' bytes; manifest '.filesize($mp)." bytes\n";
}
if(($argv[1]??'')==='--check'){
    $index=json_decode(file_get_contents($packed.'/index.json'),true,512,JSON_THROW_ON_ERROR);
    if(($index['version']??null)!==1||!is_array($index['items']??null))throw new RuntimeException('Invalid packed cover index');
    // Content updates no longer require rebuilding every immutable editorial JPEG.
    // A new key must render successfully with the same runtime renderer deployed to the host.
    // Existing indexed active covers must still validate; corrupted packs are not silently accepted.
    $dynamic=0;
    foreach($set as $key=>$meta){
        if(array_key_exists($key,$index['items'])){
            if(uaCoverBundled($meta)===null)throw new RuntimeException('Cannot load packed JPEG: '.$key);
            continue;
        }
        $path=uaCoverRender($meta);
        if(!is_string($path)||!is_file($path))throw new RuntimeException('Cannot generate missing active cover: '.$key);
        try{$size=getimagesize($path);if(!$size||$size[0]!==1200||$size[1]!==675||$size[2]!==IMAGETYPE_JPEG)throw new RuntimeException('Invalid dynamic JPEG: '.$key);}finally{unlink($path);}
        $dynamic++;
    }
    echo "New or changed content with verified dynamic JPEG: ".$dynamic."\n";
    uaCheckDeployLimits($root,$manifest,$mp);
    echo "Active cover check passed: ".count($set)." covers (packed or generated)\n";exit;
}
if(($argv[1]??'')!=='--write')throw new RuntimeException('Use --write or --check');
if(!is_dir($dir)&&!mkdir($dir,0755,true))throw new RuntimeException('Cannot create cover directory');
if(!is_dir($packed)&&!mkdir($packed,0755,true))throw new RuntimeException('Cannot create pack directory');
$python=getenv('UA_COVER_PYTHON')?:'/usr/bin/python3';
$proc=proc_open([$python,$root.'/tools/ua-editorial-covers.py',$dir],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$root);
if(!is_resource($proc))throw new RuntimeException('Cannot start editorial renderer');
$input=json_encode($set,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
fwrite($pipes[0],$input);fclose($pipes[0]);
if(proc_close($proc)!==0)throw new RuntimeException('Editorial rendering failed');
foreach(array_keys($manifest['files']) as $rel){
    if(str_starts_with($rel,'public/assets/covers/')||str_starts_with($rel,'public/assets/cover-packs/'))unset($manifest['files'][$rel]);
}
foreach(glob($packed.'/pack-*.json')?:[] as $old)unlink($old);
$index=['version'=>1,'items'=>[]];$pack=[];$packBytes=2;$n=0;
$flush=static function()use(&$pack,&$packBytes,&$n,&$manifest,$root){
    if(!$pack)return;
    $rel='public/assets/cover-packs/'.sprintf('pack-%03d.json',$n);
    $body=json_encode($pack,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    if(strlen($body)>1500000)throw new RuntimeException('Pack too large');
    if(file_put_contents($root.'/'.$rel,$body)!==strlen($body))throw new RuntimeException('Pack write failed');
    $manifest['files'][$rel]=hash('sha256',$body);
    $n++;$pack=[];$packBytes=2;
};
foreach($set as $key=>$meta){
    $p=$dir.'/'.$key.'.jpg';
    if(!is_file($p))throw new RuntimeException('Missing editorial JPEG: '.$key);
    $im=imagecreatefromjpeg($p);if(!$im)throw new RuntimeException('Invalid source JPEG');
    $jpeg=null;
    try{
        // Keep the exact 1200x675 layout and typography. Reduce only encoding quality.
        foreach([88,84,80,76,72,68,64,60,56,52,48,44,40,36,32,28] as $q){
            ob_start();imagejpeg($im,null,$q);$candidate=ob_get_clean();
            if(is_string($candidate)&&strlen($candidate)<=52000){$jpeg=$candidate;break;}
        }
    }finally{imagedestroy($im);}
    if($jpeg===null)throw new RuntimeException('Image cannot fit package budget: '.$key);
    $encoded=base64_encode($jpeg);$entryBytes=strlen($encoded)+strlen($key)+8;
    if($packBytes+$entryBytes>1450000)$flush();
    $pack[$key]=$encoded;$packBytes+=$entryBytes;
    $index['items'][$key]=['pack'=>sprintf('pack-%03d.json',$n),'sha256'=>hash('sha256',$jpeg)];
}
$flush();
$rel='public/assets/cover-packs/index.json';$body=json_encode($index,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
file_put_contents($root.'/'.$rel,$body);$manifest['files'][$rel]=hash('sha256',$body);
foreach(['public/bot-cover.php','public/webhook.php','public/version.json'] as $rel)$manifest['files'][$rel]=hash_file('sha256',$root.'/'.$rel);
$fontRel='public/assets/cover-packs/runtime-font.json';if(is_file($root.'/'.$fontRel))$manifest['files'][$fontRel]=hash_file('sha256',$root.'/'.$fontRel);
$brandRel='public/assets/cover-packs/runtime-brand.json';if(is_file($root.'/'.$brandRel))$manifest['files'][$brandRel]=hash_file('sha256',$root.'/'.$brandRel);
foreach(['vazirmatn','amiri'] as $profile){$rel='public/assets/cover-packs/runtime-font-'.$profile.'.json';if(is_file($root.'/'.$rel))$manifest['files'][$rel]=hash_file('sha256',$root.'/'.$rel);}
file_put_contents($mp,json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");
uaCheckDeployLimits($root,$manifest,$mp);
echo 'Packed '.count($set).' JPEGs into '.$n." bounded JSON files.\n";
