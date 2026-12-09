<?php
declare(strict_types=1);
require_once __DIR__.'/../src/ai-connect.php';
if(PHP_SAPI!=='cli')exit(1);
function expect($ok,string $name):void{if(!$ok)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
$src=file_get_contents(__DIR__.'/../public/webhook.php');
$root=sys_get_temp_dir().'/ua-calendar-'.bin2hex(random_bytes(8));mkdir($root,0700);mkdir($root.'/assets');
try{
    $a=strpos($src,'function uaFactDate(');$b=strpos($src,'function uaFactChoose(');
    $c=strpos($src,'function uaCalendarItems(');$d=strpos($src,'function uaCalendarCommand(');
    if($a===false||$b===false||$c===false||$d===false)throw new RuntimeException('Missing functions');
    file_put_contents($root.'/fixture.php',"<?php\n".substr($src,$a,$b-$a).substr($src,$c,$d-$c));require $root.'/fixture.php';
    $items=json_decode(file_get_contents(__DIR__.'/../data/student-calendar.json'),true,512,JSON_THROW_ON_ERROR);
    file_put_contents($root.'/assets/app.js','const UA_STUDENT_CALENDAR='.json_encode($items,JSON_THROW_ON_ERROR).";\n");
    $day='2026-12-06';$x=uaCalendarItems('fa','all',$day);
    expect(count($x)===3&&$x[0]['kind']==='deadline','sort deadline and future events');
    expect(count(uaCalendarItems('tr','all','2026-12-09'))===2,'stale deadline suppressed');
    expect(uaCalendarItems('en','all','2026-12-14')===[],'review cutoff');
    $p=uaCalendarPayload($x,'fa',$day,-1000000000000,2);
    expect(str_contains($p['text'],'4 روز مانده')&&$p['message_thread_id']===2,'countdown and topic');
    expect(count($p['reply_markup']['inline_keyboard'])===6,'official and AI links');
}finally{foreach([$root.'/fixture.php',$root.'/assets/app.js'] as $f)if(is_file($f))unlink($f);rmdir($root.'/assets');rmdir($root);}
