<?php
declare(strict_types=1);
// Private CLI staging only. Does not change public files, app.js, or deploy manifest.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function ua_stage_fail(string $message):never{throw new RuntimeException($message);}
function ua_stage_png(string $bytes):array{
    if(strlen($bytes)<8||strlen($bytes)>2097152||substr($bytes,0,8)!=="\x89PNG\r\n\x1a\n")ua_stage_fail('Not a bounded PNG');
    $info=@getimagesizefromstring($bytes);
    if(!$info||$info[2]!==IMAGETYPE_PNG||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096)ua_stage_fail('Invalid PNG dimensions');
    return ['sha256'=>hash('sha256',$bytes),'width'=>$info[0],'height'=>$info[1],'bytes'=>strlen($bytes)];
}
function ua_stage_fetch(string $url):string{
    $hosts=['mediastore.cc.bogazici.edu.tr','dosya2.gsu.edu.tr','www.khas.edu.tr','www.maltepe.edu.tr','uskudar.edu.tr'];
    $p=parse_url($url);
    if(!$p||($p['scheme']??'')!=='https'||!in_array($p['host']??'', $hosts,true)||(isset($p['user'])||isset($p['pass']))||isset($p['port'])||isset($p['query'])||isset($p['fragment'])||(!str_ends_with(strtolower($p['path']??''),'.png')&&$url!=='https://www.khas.edu.tr/wp-content/uploads/2024/11/KHAS-Logo-JPEG-scaled-1.jpg'))ua_stage_fail('Source not allowlisted');
    if(!function_exists('curl_init'))ua_stage_fail('PHP curl required');
    $c=curl_init($url);$bytes='';
    curl_setopt_array($c,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'UniAtlasMediaReview/1.0',CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$bytes):int{if(strlen($bytes)+strlen($chunk)>2097152)return 0;$bytes.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($c);$code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);
    if($ok===false||$code!==200)ua_stage_fail('Official source unavailable: HTTP '.$code);
    return $bytes;
}
function ua_stage_jpeg_info(string $bytes):array{
    if(strlen($bytes)<4||strlen($bytes)>2097152||substr($bytes,0,2)!=="\xff\xd8")ua_stage_fail('Not a bounded JPEG');
    $info=@getimagesizefromstring($bytes);
    if(!$info||$info[2]!==IMAGETYPE_JPEG||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>10000000)ua_stage_fail('JPEG exceeds safe decode dimensions');
    return ['sha256'=>hash('sha256',$bytes),'width'=>$info[0],'height'=>$info[1],'bytes'=>strlen($bytes)];
}
function ua_stage_jpeg_to_png(string $bytes):string{
    $m=ua_stage_jpeg_info($bytes);
    if(!function_exists('imagecreatefromstring')||!function_exists('imagecreatetruecolor')||!function_exists('imagecopyresampled')||!function_exists('imagepng'))ua_stage_fail('GD conversion unavailable');
    $limit=trim((string)ini_get('memory_limit'));
    if($limit!=='-1'){
        if(!preg_match('/^(\d+)([KMG]?)$/iD',$limit,$match))ua_stage_fail('Unknown PHP memory limit');
        $max=(float)$match[1]*(1024**([''=>0,'K'=>1,'M'=>2,'G'=>3][strtoupper($match[2])]));
        if($max-memory_get_usage(true)<$m['width']*$m['height']*8+33554432)ua_stage_fail('Insufficient PHP memory headroom for safe conversion');
    }
    $scale=min(1,960/max($m['width'],$m['height']));
    $w=max(1,(int)round($m['width']*$scale));$h=max(1,(int)round($m['height']*$scale));
    $src=@imagecreatefromstring($bytes);if(!$src)ua_stage_fail('JPEG decode failed');
    $dst=imagecreatetruecolor($w,$h);if(!$dst)ua_stage_fail('PNG canvas failed');
    if(!imagecopyresampled($dst,$src,0,0,0,0,$w,$h,$m['width'],$m['height']))ua_stage_fail('Resize failed');
    ob_start();
    try{if(!imagepng($dst,null,6))ua_stage_fail('PNG encode failed');$png=ob_get_contents();}
    finally{ob_end_clean();}
    if(!is_string($png))ua_stage_fail('PNG output failed');
    ua_stage_png($png);
    return $png;
}
function ua_stage_dir(string $path):void{
    if(is_link($path)||(!is_dir($path)&&!mkdir($path,0700))||!is_writable($path))ua_stage_fail('Unsafe private staging directory');
    if(!chmod($path,0700))ua_stage_fail('Private directory chmod failed');
}
function ua_stage_write(string $path,string $bytes):void{
    if(is_link($path)||file_exists($path))ua_stage_fail('Existing staging target; not overwritten');
    $temp=tempnam(dirname($path),'.stage-');
    if($temp===false)ua_stage_fail('Temporary file failed');
    try{
        if(dirname($temp)!==dirname($path)||file_put_contents($temp,$bytes,LOCK_EX)!==strlen($bytes)||!chmod($temp,0600))ua_stage_fail('Private staging write failed');
        if(!hash_equals(hash('sha256',$bytes),hash_file('sha256',$temp)))ua_stage_fail('Staged bytes differ');
        clearstatcache(true,$path);
        if(is_link($path)||file_exists($path)||!rename($temp,$path))ua_stage_fail('Private publish failed');
    }finally{if(is_file($temp))unlink($temp);}
}
function ua_stage_run():int{
    $private=realpath(dirname(__DIR__));
    if(!$private||basename($private)!=='uniatlas_private'||str_contains($private,'/public_html/'))ua_stage_fail('Run only from UniAtlas private tools directory');
    $catalog=json_decode(file_get_contents(__DIR__.'/university-logo-source-review.json'),true,512,JSON_THROW_ON_ERROR);
    if(($catalog['schema']??null)!==1)ua_stage_fail('Invalid source catalog');
    $root=$private.'/media-staging';ua_stage_dir($root);
    $dir=$root.'/university-logos';ua_stage_dir($dir);
    $lockPath=$dir.'/.review.lock';if(is_link($lockPath))ua_stage_fail('Unsafe lock');
    $lock=fopen($lockPath,'c');if(!$lock||!flock($lock,LOCK_EX))ua_stage_fail('Cannot lock staging');
    $report=[];$ok=0;$fail=0;$seen=[];
    try{
        foreach($catalog['entries'] as $entry){
            if(($entry['review']??'')!=='private_review_only')continue;
            $id=$entry['id'];
            try{
                if(!preg_match('/^[a-z0-9-]+$/D',$id)||isset($seen[$id]))ua_stage_fail('Invalid candidate ID');
                $seen[$id]=true;
                $target=$dir.'/'.$id.'.png';
                if(is_link($target))ua_stage_fail('Unsafe staged target');
                $sourceMeta=[];
                $convert=($entry['conversion']??'')==='jpeg_to_png_960';
                if($convert){
                    if($id!=='kadir-has'||$entry['asset']!=='https://www.khas.edu.tr/wp-content/uploads/2024/11/KHAS-Logo-JPEG-scaled-1.jpg')ua_stage_fail('Unreviewed conversion source');
                    $original=$dir.'/'.$id.'.source.jpg';
                    if(is_link($original))ua_stage_fail('Unsafe source target');
                    if(file_exists($original)){
                        if(!is_file($original)||filesize($original)>2097152)ua_stage_fail('Unsafe existing source');
                        $raw=file_get_contents($original);
                        if($raw===false)ua_stage_fail('Source read failed');
                        $originalMeta=ua_stage_jpeg_info($raw);
                    }else{
                        if(file_exists($target))ua_stage_fail('Existing derivative has no archived source');
                        $raw=ua_stage_fetch($entry['asset']);$originalMeta=ua_stage_jpeg_info($raw);
                        ua_stage_write($original,$raw);
                    }
                    $sourceMeta=['original'=>$originalMeta,'conversion'=>'jpeg_to_png_960_no_crop'];
                }
                if(file_exists($target)){
                    if(!is_file($target)||filesize($target)>2097152)ua_stage_fail('Unsafe existing staged file');
                    $bytes=file_get_contents($target);$meta=ua_stage_png($bytes);$status='existing_unmodified';
                    if($convert&&max($meta['width'],$meta['height'])>960)ua_stage_fail('Unexpected existing derivative dimensions');
                }else{
                    $bytes=$convert?ua_stage_jpeg_to_png($raw):ua_stage_fetch($entry['asset']);
                    $meta=ua_stage_png($bytes);ua_stage_write($target,$bytes);$status='new_candidate';
                }
                $report[]=['id'=>$id,'source'=>$entry['asset'],'page'=>$entry['page'],'status'=>$status,'review'=>'not_approved_for_publication']+$meta+$sourceMeta;
                echo "STAGED ".$id." ".$meta['sha256'].PHP_EOL;$ok++;
            }catch(Throwable $e){$report[]=['id'=>$id,'status'=>'failed','reason'=>$e->getMessage()];fwrite(STDERR,"FAILED ".$id.": ".$e->getMessage().PHP_EOL);$fail++;}
        }
        $reportPath=$dir.'/review-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
        ua_stage_write($reportPath,json_encode(['schema'=>1,'generated'=>gmdate('c'),'review_required'=>true,'records'=>$report],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");
        echo "$ok staged; $fail failed; nothing published".PHP_EOL;
        echo "Review report: ".$reportPath.PHP_EOL;
    }finally{flock($lock,LOCK_UN);fclose($lock);}
    return $fail?1:0;
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){umask(0077);try{exit(ua_stage_run());}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}}
