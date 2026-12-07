<?php
declare(strict_types=1);
require dirname(__DIR__).'/tools/ua-import-university-logos.php';
function verify(bool $b,string $m):void{if(!$b)throw new RuntimeException($m);}
$bytes=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j4JkAAAAASUVORK5CYII=',true);
$m=['id'=>'fixture','width'=>1,'height'=>1,'sha256'=>hash('sha256',$bytes)];
ua_logo_validate($bytes,$m);
$dir=sys_get_temp_dir().'/ua-media-test-'.bin2hex(random_bytes(8));
mkdir($dir,0700);
$path=$dir.'/fixture.png';
try{
  verify(!function_exists('link'),'run with php -d disable_functions=link to mirror host');
  ua_logo_install($path,$bytes,$m);
  verify(file_get_contents($path)===$bytes,'first import');
  ua_logo_install($path,$bytes,$m);
  verify(file_get_contents($path)===$bytes,'idempotent import');
  $bad=$m;$bad['sha256']=str_repeat('0',64);
  $rejected=false;try{ua_logo_validate($bytes,$bad);}catch(RuntimeException $e){$rejected=true;}
  verify($rejected,'bad hash accepted');
  $rejected=false;try{ua_logo_install($path,$bytes,$bad);}catch(RuntimeException $e){$rejected=true;}
  verify($rejected&&file_get_contents($path)===$bytes,'immutable existing file overwritten');
  $rejected=false;try{ua_logo_install($dir.'/bad.png','not a PNG',$m);}catch(RuntimeException $e){$rejected=true;}
  verify($rejected&&!file_exists($dir.'/bad.png'),'invalid input published');
  $rejected=false;try{ua_logo_validate('not a PNG',$m);}catch(RuntimeException $e){$rejected=true;}
  verify($rejected,'bad image accepted');
  echo "Host media fixture: import, idempotence, hash mismatch and no-overwrite passed\n";
}finally{if(is_file($path))unlink($path);rmdir($dir);}
