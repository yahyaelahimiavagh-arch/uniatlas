<?php
declare(strict_types=1);
// Private CLI only. Install immutable, reviewed PNGs independently of code deployment.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function ua_logo_fail(string $message): never { throw new RuntimeException($message); }
function ua_logo_validate(string $bytes, array $m): void {
    if (strlen($bytes)<8 || strlen($bytes)>2097152 || substr($bytes,0,8)!=="\x89PNG\r\n\x1a\n" || !hash_equals($m['sha256'],hash('sha256',$bytes))) ua_logo_fail('PNG/hash mismatch: '.$m['id']);
    $info=@getimagesizefromstring($bytes);
    if (!$info || $info[2]!==IMAGETYPE_PNG || $info[0]!==$m['width'] || $info[1]!==$m['height']) ua_logo_fail('PNG dimensions mismatch: '.$m['id']);
}
function ua_logo_read(string $path): string {
    if (!is_file($path) || is_link($path) || filesize($path)>2097152) ua_logo_fail('Missing or unsafe file: '.basename($path));
    $bytes=file_get_contents($path); if($bytes===false) ua_logo_fail('Read failed'); return $bytes;
}
function ua_logo_bootstrap(string $commit,string $path): string {
    if (!function_exists('curl_init')) ua_logo_fail('PHP curl required for bootstrap; use --from-dir instead');
    $url='https://raw.githubusercontent.com/yahyaelahimiavagh-arch/uniatlas/'.$commit.'/public/'.$path;
    $c=curl_init($url); $bytes='';
    curl_setopt_array($c,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'UniAtlasHostMedia/1.0',CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk) use (&$bytes):int {if(strlen($bytes)+strlen($chunk)>2097152)return 0;$bytes.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($c); $code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);
    if($ok===false || $code!==200) ua_logo_fail('Temporary source retrieval failed: '.basename($path));
    return $bytes;
}
function ua_logo_install(string $target,string $bytes,array $m):void {
    // Lock cooperating installers on a stable private lock file, never on a public image.
    $lockPath=__DIR__.'/.ua-logo-import.lock';
    if(is_link($lockPath))ua_logo_fail('Refusing symlink lock');
    $lock=fopen($lockPath,'c');
    if(!$lock)ua_logo_fail('Cannot open import lock');
    $temp=null;
    try {
        if(!flock($lock,LOCK_EX))ua_logo_fail('Cannot acquire import lock');
        clearstatcache(true,$target);
        if(is_link($target))ua_logo_fail('Refusing symlink target');
        if(file_exists($target)){ua_logo_validate(ua_logo_read($target),$m);return;}
        ua_logo_validate($bytes,$m);
        $temp=tempnam(dirname($target),'.ua-logo-');
        if($temp===false)ua_logo_fail('Temporary file failed');
        if(dirname($temp)!==dirname($target))ua_logo_fail('Temporary file outside media directory');
        if(file_put_contents($temp,$bytes,LOCK_EX)!==strlen($bytes))ua_logo_fail('Write failed');
        ua_logo_validate(ua_logo_read($temp),$m);
        if(!chmod($temp,0644))ua_logo_fail('chmod failed');
        // The lock serializes importers; recheck before atomic same-directory rename.
        clearstatcache(true,$target);
        if(is_link($target))ua_logo_fail('Refusing symlink target');
        if(file_exists($target)){ua_logo_validate(ua_logo_read($target),$m);return;}
        if(!rename($temp,$target))ua_logo_fail('Atomic publish failed');
        $temp=null;
        ua_logo_validate(ua_logo_read($target),$m);
    } finally {
        if(is_string($temp)&&is_file($temp))unlink($temp);
        flock($lock,LOCK_UN);fclose($lock);
    }
}
function ua_logo_run(array $args):int {
    $o=getopt('', ['public-root:','from-dir:','bootstrap','check']);
    $root=realpath((string)($o['public-root']??''));
    if(!$root || !is_file($root.'/index.html') || !is_dir($root.'/assets') || is_link($root.'/assets'))ua_logo_fail('Specify the exact UniAtlas public document root with --public-root');
    $modes=(int)isset($o['check'])+(int)isset($o['bootstrap'])+(int)isset($o['from-dir']);
    if($modes!==1)ua_logo_fail('Choose exactly one: --check, --bootstrap, --from-dir=/absolute/path/to/pngs');
    $catalog=json_decode(file_get_contents(__DIR__.'/university-logo-bootstrap.json'),true,512,JSON_THROW_ON_ERROR);
    $commit=$catalog['temporary_source_commit']??'';
    if(($catalog['schema']??null)!==1||!preg_match('/^[a-f0-9]{40}$/D',$commit)||count($catalog['files']??[])!==28)ua_logo_fail('Invalid bootstrap catalog');
    $dir=$root.'/assets/university-logos';
    if(is_link($dir))ua_logo_fail('Refusing symlink directory');
    if(!isset($o['check'])&&!is_dir($dir)&&!mkdir($dir,0755))ua_logo_fail('Cannot create media directory');
    $source=isset($o['from-dir'])?realpath((string)$o['from-dir']):null;
    if(isset($o['from-dir'])&&(!$source||!is_dir($source)))ua_logo_fail('Invalid staging directory');
    $ok=0;$failed=0;$seen=[];
    foreach($catalog['files'] as $entry){
        try{
            $path=$entry['path'];$id=$entry['id'];$sha=$entry['sha256'];
            if(!preg_match('~^assets/university-logos/([a-z0-9-]+)-([a-f0-9]{12})\.png$~D',$path,$match)||$match[1]!==$id||!preg_match('/^[a-f0-9]{64}$/D',$sha)||$match[2]!==substr($sha,0,12)||isset($seen[$path]))ua_logo_fail('Unsafe or duplicate catalog path');
            $seen[$path]=true;$target=$root.'/'.$path;
            if(is_link($target))ua_logo_fail('Refusing symlink target');
            if(is_file($target)){ua_logo_validate(ua_logo_read($target),$entry);}
            elseif(isset($o['check']))ua_logo_fail('Not installed');
            else{$bytes=$source?ua_logo_read($source.'/'.basename($path)):ua_logo_bootstrap($commit,$path);ua_logo_validate($bytes,$entry);ua_logo_install($target,$bytes,$entry);}
            echo "OK ".$id.PHP_EOL;$ok++;
        }catch(Throwable $e){fwrite(STDERR,"FAILED ".$entry['id'].": ".$e->getMessage().PHP_EOL);$failed++;}
    }
    echo "$ok verified; $failed missing/failed".PHP_EOL;
    return $failed?1:0;
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){try{exit(ua_logo_run($argv));}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}}
