<?php
declare(strict_types=1);
// Offline environment check. Does not read credentials, load configuration or call the network.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
if(count($argv)!==3){fwrite(STDERR,"Usage: php ai-cafe-preflight.php PRIVATE_DIRECTORY PUBLIC_WEBROOT\n");exit(1);}
$checks=[];
$checks['PHP >= 8.1']=PHP_VERSION_ID>=80100;
foreach(['curl','json','pcre','hash'] as $ext)$checks['Extension '.$ext]=extension_loaded($ext);
$checks['64-bit integers']=PHP_INT_SIZE>=8;
$dir=realpath($argv[1]);$web=realpath($argv[2]);
$valid=$dir!==false&&$web!==false&&is_dir($dir)&&is_dir($web);
$checks['Existing paths']=$valid;
$private=$valid&&$web!==DIRECTORY_SEPARATOR&&$dir!==$web&&!str_starts_with($dir,$web.DIRECTORY_SEPARATOR)
    &&!str_starts_with($web,$dir.DIRECTORY_SEPARATOR);
$checks['Private directory outside supplied webroot']=$private;
$checks['Private directory mode 0700']=$private&&!is_link($argv[1])&&(fileperms($dir)&0777)===0700;
$checks['Private directory writable']=$private&&is_writable($dir);
if($private&&$checks['Private directory mode 0700']){
    foreach(['ai-cafe-config.php','ai-cafe-state.json','ai-cafe.lock','ua-ai-cafe-social.php'] as $file){
        $p=$dir.DIRECTORY_SEPARATOR.$file;
        if(is_link($p))$checks['Private file '.$file]=false;
        elseif(file_exists($p))$checks['Private file '.$file]=is_file($p)&&is_readable($p)&&(fileperms($p)&0077)===0;
    }
    $probe=$dir.'/.preflight-'.bin2hex(random_bytes(12));
    $f=null;$g=null;$ok=false;
    $old=umask(0077);
    try{
        $f=fopen($probe,'xb');
        if($f&&flock($f,LOCK_EX|LOCK_NB)&&fwrite($f,'probe')===5&&fflush($f)){
            $g=fopen($probe,'r+');
            $ok=$g!==false&&!flock($g,LOCK_EX|LOCK_NB);
        }
    }catch(Throwable $e){$ok=false;}
    finally{
        if(is_resource($g))fclose($g);
        if(is_resource($f)){flock($f,LOCK_UN);fclose($f);unlink($probe);}
        umask($old);
    }
    $checks['Filesystem exclusive lock probe']=$ok;
}
$failed=false;
foreach($checks as $name=>$ok){echo ($ok?'PASS ':'FAIL ').$name."\n";if(!$ok)$failed=true;}
echo "Offline only. Verify all actual webroots, cron, TLS and Telegram permissions separately.\n";
exit($failed?1:0);
