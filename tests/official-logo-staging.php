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
    $rejected=false;try{ua_stage_jpeg_info($bytes);}catch(RuntimeException $e){$rejected=true;}
    stage_assert($rejected,'PNG rejected by JPEG validator');
    if(function_exists('imagecreatetruecolor')&&function_exists('imagejpeg')){
        $im=imagecreatetruecolor(1200,600);
        ob_start();imagejpeg($im,null,90);$jpeg=ob_get_clean();
        $jm=ua_stage_jpeg_info($jpeg);
        stage_assert($jm['width']===1200&&$jm['height']===600,'source dimensions');
        $pm=ua_stage_png(ua_stage_jpeg_to_png($jpeg));
        stage_assert($pm['width']===960&&$pm['height']===480,'bounded aspect ratio');
        // Synthetic SOF marker edit: reject oversized header before GD decode.
        $pos=strpos($jpeg,"\xff\xc0");
        if($pos===false)throw new RuntimeException('Missing fixture SOF');
        $big=substr_replace($jpeg,pack('nn',11160,11160),$pos+5,4);
        $rejected=false;try{ua_stage_jpeg_to_png($big);}catch(RuntimeException $e){$rejected=true;}
        stage_assert($rejected,'oversized decode rejected');
        echo "GD conversion fixtures passed\n";
    }else{echo "GD not installed on runner; live conversion test pending\n";}
    echo "Official logo staging fixtures passed\n";
}finally{if(is_file($path))unlink($path);rmdir($dir);}
