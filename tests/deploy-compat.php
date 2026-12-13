<?php
declare(strict_types=1);
// Mirror the installed private CLI deployer's path and payload constraints.
$root=dirname(__DIR__);
$m=json_decode(file_get_contents($root.'/deploy/manifest.json'),true,512,JSON_THROW_ON_ERROR);
$files=$m['files']??null;
if(($m['version']??null)!==1||!is_array($files)||count($files)<1||count($files)>150)throw new RuntimeException('invalid manifest');
$total=0;
foreach($files as $p=>$hash){
    if(!preg_match('~^(public|src|data|migrations|tools)/[A-Za-z0-9_-]+(?:[./][A-Za-z0-9_-]+)*$~D',$p))throw new RuntimeException('invalid path '.$p);
    foreach(explode('/',$p) as $part)if($part==='.'||$part==='..'||preg_match('~(?:^|[-_.])(secret|password|credential|config|backup|dump|token)(?:[-_.]|$)~i',$part))throw new RuntimeException('forbidden path '.$p);
    $allowed=str_starts_with($p,'public/')?['php','html','css','js','json','svg','png','jpg','jpeg','webp','woff','woff2','ico','txt']:['php','json','sql','txt'];
    if($p!=='public/assets/bosphorus-hero.mp4'&&!in_array(strtolower(pathinfo($p,PATHINFO_EXTENSION)),$allowed,true))throw new RuntimeException('unsupported extension '.$p);
    $size=filesize($root.'/'.$p);
    if($size===false||$size>2097152)throw new RuntimeException('file too large '.$p);
    $total+=$size;
    if($total>20971520)throw new RuntimeException('release too large');
}
echo 'Hostinger deployment compatibility: '.count($files).' files, '.$total." bytes\n";
