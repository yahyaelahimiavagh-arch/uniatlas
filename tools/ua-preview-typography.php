<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/public/bot-cover.php';
$out=$argv[1]??sys_get_temp_dir().'/ua-previews';
if(!is_dir($out)&&!mkdir($out,0755,true))exit(1);
$records=json_decode(file_get_contents(dirname(__DIR__).'/data/student-facts.json'),true,512,JSON_THROW_ON_ERROR);
foreach(['mobile-lines','mhrs','certificate'] as $id){
    $matches=array_values(array_filter($records,fn($r)=>$r['id']===$id));if(!$matches)continue;
    foreach(['modern','classic'] as $style){
        $meta=uaCoverMeta([$matches[0]],'fa','fact');$meta['font_style']=$style;
        $p=uaCoverRender($meta);if($p===null)throw new RuntimeException('Preview failed '.$id.' '.$style);
        if(!copy($p,$out.'/'.$id.'-'.$style.'.jpg'))throw new RuntimeException('Preview copy failed');unlink($p);
    }
}
