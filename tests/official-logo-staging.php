<?php
declare(strict_types=1);
require dirname(__DIR__).'/tools/ua-stage-official-logos.php';
function stage_assert(bool $b,string $msg):void{if(!$b)throw new RuntimeException($msg);}
$catalog=json_decode(file_get_contents(dirname(__DIR__).'/tools/university-logo-source-review.json'),true,512,JSON_THROW_ON_ERROR);
stage_assert(count(array_filter($catalog['entries'],fn($e)=>$e['review']==='private_review_only'))===5,'five review-only assets');
$bytes=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j4JkAAAAASUVORK5CYII=',true);
$meta=ua_stage_png($bytes);stage_assert($meta['width']===1&&$meta['height']===1,'fixture');
$dir=sys_get_temp_dir().'/ua-stage-test-'.bin2hex(random_bytes(8));
ua_stage_dir($dir);$path=$dir.'/fixture.png';
try{
    ua_stage_write($path,$bytes);
    stage_assert(hash_file('sha256',$path)===$meta['sha256'],'hash');
    stage_assert((fileperms($path)&0777)===0600,'private permissions');
    $rejected=false;try{ua_stage_write($path,'changed');}catch(RuntimeException $e){$rejected=true;}
    stage_assert($rejected&&file_get_contents($path)===$bytes,'no overwrite');
    $rejected=false;try{ua_stage_png('<html>');}catch(RuntimeException $e){$rejected=true;}
    stage_assert($rejected,'not PNG');
    $rejected=false;try{ua_stage_fetch('https://example.com/logo.png');}catch(RuntimeException $e){$rejected=true;}
    stage_assert($rejected,'not allowlisted');
    echo "Official logo staging fixtures passed\n";
}finally{if(is_file($path))unlink($path);rmdir($dir);}
