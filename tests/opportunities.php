<?php
declare(strict_types=1);
require_once __DIR__.'/../src/ai-connect.php';
if(PHP_SAPI!=='cli')exit(1);
function expect($ok,string $name): void {if(!$ok)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
$src=file_get_contents(__DIR__.'/../public/webhook.php');
$start=strpos($src,'function uaFactDate(');$end=strpos($src,'function uaFactRead(');
if($start===false||$end===false||$end<=$start)throw new RuntimeException('Fact functions missing');
$tmp=tempnam(sys_get_temp_dir(),'ua-opp-');
try{
    file_put_contents($tmp,"<?php\n".substr($src,$start,$end-$start));require $tmp;
    $items=json_decode(file_get_contents(__DIR__.'/../data/student-opportunities.json'),true,512,JSON_THROW_ON_ERROR);
    expect(count($items)===60,'60 opportunities');
    foreach($items as $x)expect(in_array($x['opportunity_type']??null,['student_benefit','program_directory','general_resource'],true),'explicit opportunity kind '.$x['id']);
    $byId=array_column($items,null,'id');expect($byId['national-internship-portal']['url']==='https://staj.iskur.gov.tr/','current official internship portal');expect($byId['blender-open-source']['opportunity_type']==='general_resource','general resource not a student-only benefit');
    $day='2026-12-06';
    foreach(['tr','en','fa','ar'] as $locale)expect(uaFactChoose($items,$locale,'all',$day,true)!==null,'valid '.$locale);
    expect(uaFactChoose([$items[1]],'fa','all',$day,true)['id']==='github-education','approved provider URL');
    expect(uaFactChoose([$items[1]],'fa','all',$day)===null,'fact allowlist unchanged');
    expect(uaFactChoose(array_slice($items,0,5),'fa','all','2026-12-21',true)===null,'original opportunities review expiry');
    expect(uaFactChoose($items,'fa','all','2027-01-06',true)===null,'expanded opportunities review expiry');
    foreach(array_slice($items,11) as $x)foreach(['fa','tr','en','ar'] as $l)expect(uaFactChoose([$x],$l,'all','2026-12-07',true)!==null,'new opportunity '.$x['id'].' '.$l);
    foreach(array_slice($items,18) as $x){foreach(['tr','en','fa','ar','ru'] as $l)expect(uaFactChoose([$x],$l,'all','2026-12-07',true)!==null,'reviewed external opportunity '.$x['id'].' '.$l);if(!uaFactUrl($x['url']))expect(uaFactChoose([$x],'fa','all','2026-12-07')===null,'external source never added to facts');}
    $invalid=$items[1];$invalid['url']='https://github.com/unknown';
    expect(uaFactChoose([$invalid],'fa','all',$day,true)===null,'unknown provider rejected');
    $local=$items[0];$local['audience']='local';
    expect(uaFactChoose([$local],'fa','international',$day,true)===null,'audience gate');
    $facts=json_decode(file_get_contents(__DIR__.'/../data/student-facts.json'),true,512,JSON_THROW_ON_ERROR);
    foreach(array_slice($facts,32) as $x)foreach(['fa','tr','en','ar'] as $l)expect(uaFactChoose([$x],$l,'all','2026-12-07')!==null,'new fact '.$x['id'].' '.$l);
    $count=0;foreach($facts as $fact){if(!isset($fact['details']))continue;$count++;foreach(['tr','en','fa','ar'] as $locale)expect(uaFactChoose([$fact],$locale,'all',$fact['checked'])!==null,'published guide '.$fact['id'].' '.$locale);$invalid=$fact;unset($invalid['details']['fa']);expect(uaFactChoose([$invalid],'fa','all',$fact['checked'])===null,'missing guide translation rejected');}
    expect($count>=6,'six directly approved guides in rotation');
}finally{unlink($tmp);}
