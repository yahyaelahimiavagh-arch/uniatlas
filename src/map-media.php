<?php
declare(strict_types=1);
const UA_MAP_MAX=15728640;
const UA_MAP_PIN='f24774c851a16377d2c9ee0dce3f877c526a3bf15a29cd69d4240ff9e9a75a37';
function uaMapInspect(string $bytes): array {
    if(strlen($bytes)<16||strlen($bytes)>UA_MAP_MAX)throw new RuntimeException('Invalid size');
    $i=@getimagesizefromstring($bytes);
    $formats=[IMAGETYPE_JPEG=>['image/jpeg','jpg'],IMAGETYPE_PNG=>['image/png','png'],IMAGETYPE_WEBP=>['image/webp','webp']];
    if(!is_array($i)||!isset($formats[$i[2]])||$i[0]<100||$i[1]<100||$i[0]>20000||$i[1]>20000||$i[0]*$i[1]>100000000)throw new RuntimeException('Invalid image');
    [$mime,$ext]=$formats[$i[2]];
    $hash=hash('sha256',$bytes);
    return ['mime'=>$mime,'ext'=>$ext,'width'=>$i[0],'height'=>$i[1],'pinned'=>hash_equals(UA_MAP_PIN,$hash)&&$i[0]===1536&&$i[1]===973];
}
function uaMapPath(string $root): string {
    $current=$root.'/official-map-upload.bin';
    return is_file($current)?$current:$root.'/official-map-reference.webp';
}
function uaMapRead(string $root): array {
    $f=uaMapPath($root);
    if(!is_file($f))throw new RuntimeException('Missing map');
    $bytes=file_get_contents($f,false,null,0,UA_MAP_MAX+1);
    if(!is_string($bytes))throw new RuntimeException('Read error');
    return [uaMapInspect($bytes),$bytes];
}
