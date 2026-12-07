<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
function expect($ok,string $name):void{if(!$ok)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
$src=file_get_contents(__DIR__.'/../public/webhook.php');
$a=strpos($src,'function uaSchedulerReceipt(');$b=strpos($src,'if($cli){',$a);
if($a===false||$b===false||$b<=$a)throw new RuntimeException('Scheduler helpers missing');
$dir=sys_get_temp_dir().'/ua-cron-test-'.bin2hex(random_bytes(8));mkdir($dir,0700);
try{
    file_put_contents($dir.'/helpers.php',"<?php\n".substr($src,$a,$b-$a));require $dir.'/helpers.php';
    $clock=new DateTimeImmutable('2026-12-07T10:00:00+03:00');
    expect(uaSchedulerRead($dir)===null,'no fabricated receipt');
    uaSchedulerReceipt($dir,['fact'=>'sent','notice'=>'no_urgent_notice;notices_not_due','opportunity'=>'opportunities_not_due','token'=>'secret'],$clock);
    $r=uaSchedulerRead($dir);
    expect($r['finished_at']===$clock->format(DATE_ATOM)&&$r['results']['fact']==='sent','receipt roundtrip');
    expect(!isset($r['results']['token'])&&(fileperms($dir.'/scheduler-receipt.json')&0777)===0600,'private minimal receipt');
    uaSchedulerReceipt($dir,['fact'=>'invalid secret value','notice'=>'failed'],$clock);
    expect(uaSchedulerRead($dir)['results']===['fact'=>'failed','notice'=>'failed','opportunity'=>'failed'],'bounded failure status');
    file_put_contents($dir.'/scheduler-receipt.json','broken');expect(uaSchedulerRead($dir)===null,'corrupt receipt safe');
}finally{@unlink($dir.'/scheduler-receipt.json');@unlink($dir.'/helpers.php');@rmdir($dir);}
