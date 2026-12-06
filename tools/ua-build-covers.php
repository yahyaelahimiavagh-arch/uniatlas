<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);
require $root.'/public/bot-cover.php';
require $root.'/public/guide-feed.php';
function uaBuildCoverSet(string $root): array {
    $set=[];
    $add=static function(array $x,string $type)use(&$set){
        foreach(['tr','en','fa','ar'] as $l){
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
$set=uaBuildCoverSet($root);
$dir=$root.'/public/assets/covers';
$mp=$root.'/deploy/manifest.json';$manifest=json_decode(file_get_contents($mp),true,512,JSON_THROW_ON_ERROR);
if(($argv[1]??'')==='--check'){
    foreach($set as $key=>$meta){
        $rel='public/assets/covers/'.$key.'.jpg';$p=$root.'/'.$rel;
        if(!is_file($p)||filesize($p)<1000||filesize($p)>5000000)throw new RuntimeException('Missing cover: '.$key);
        $size=getimagesize($p);if(!$size||$size[0]!==1200||$size[1]!==675||$size[2]!==IMAGETYPE_JPEG)throw new RuntimeException('Invalid JPEG: '.$key);
        if(($manifest['files'][$rel]??'')!==hash_file('sha256',$p))throw new RuntimeException('Missing or invalid manifest hash: '.$key);
    }
    echo "Bundled JPEG check passed: ".count($set)." covers\n";exit;
}
if(($argv[1]??'')!=='--write')throw new RuntimeException('Use --write or --check');
if(!is_dir($dir)&&!mkdir($dir,0755,true))throw new RuntimeException('Cannot create cover directory');
$photos=[];
$fetch=static function(int $id)use(&$photos){if(!array_key_exists($id,$photos))$photos[$id]=uaCoverFetch($id);return $photos[$id];};
foreach($set as $key=>$meta){
    $rel='public/assets/covers/'.$key.'.jpg';$p=$root.'/'.$rel;
    $tmp=uaCoverRender($meta,$fetch);
    if(!is_string($tmp)||!is_file($tmp))throw new RuntimeException('Cover generation failed: '.$key);
    if(!rename($tmp,$p)){@unlink($tmp);throw new RuntimeException('Cover move failed');}
    chmod($p,0644);$manifest['files'][$rel]=hash_file('sha256',$p);
}
foreach(array_keys($manifest['files']) as $rel){
    if(preg_match('~^public/assets/covers/([a-f0-9]{64})\.jpg$~D',$rel,$m)&&!isset($set[$m[1]])){unset($manifest['files'][$rel]);if(is_file($root.'/'.$rel))unlink($root.'/'.$rel);}
}
foreach(['public/bot-cover.php','public/webhook.php','public/version.json'] as $rel)$manifest['files'][$rel]=hash_file('sha256',$root.'/'.$rel);
file_put_contents($mp,json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");
echo "Generated ".count($set)." ready-to-upload JPEGs; ".count(array_filter($photos,'is_string'))." of ".count($photos)." topic photo sources fetched.\n";
