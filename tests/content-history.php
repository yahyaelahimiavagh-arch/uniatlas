<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../src/production-routing.php';
function expect($ok,string $name):void{if(!$ok)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
$root=sys_get_temp_dir().'/ua-history-'.bin2hex(random_bytes(8));mkdir($root,0700);
$chat=-1000000000001;
try{
    file_put_contents($root.'/telegram-facts-delivery.json',json_encode([$chat.':production'=>['day'=>'2026-12-07','fact'=>'legacy']]));
    $item=fn($id,$until,$cat='study')=>['id'=>$id,'until'=>$until,'checked'=>'2026-12-06','category'=>$cat];
    $items=[$item('legacy','2027-01-05'),$item('later','2027-01-05'),$item('soon','2026-12-10'),$item('expired','2026-12-06')];
    $sent=[];$send=function($x)use(&$sent){$sent[]=$x['id'];};
    expect(uaProductionPublishNext($root,$chat,'2026-12-07','fact',$items,$send)==='already_attempted','legacy same-day migration');
    expect(uaProductionPublishNext($root,$chat,'2026-12-08','fact',$items,$send)==='sent'&&$sent===['soon'],'earliest expiry first');
    expect(uaProductionPublishNext($root,$chat,'2026-12-08','fact',$items,$send)==='already_attempted','daily lock');
    expect(uaProductionPublishNext($root,$chat,'2026-12-09','fact',array_reverse($items),$send)==='sent'&&$sent===['soon','later'],'no repeat after reordered feed');
    expect(uaProductionPublishNext($root,$chat,'2026-12-09','opportunity',$items,$send)==='inventory_exhausted','shared history across kinds');
    expect(uaProductionPublishNext($root,$chat,'2026-12-10','fact',$items,$send)==='inventory_exhausted','stop rather than recycle');
    expect(uaProductionPublishNext($root,$chat,'2027-01-06','fact',$items,$send)==='no_valid_fact','expired never sent');
    $new=[$item('new','2027-01-05')];
    try{uaProductionPublishNext($root,$chat,'2026-12-11','fact',$new,static function(){throw new RuntimeException('network uncertain');});throw new LogicException('expected failure');}catch(RuntimeException $e){expect($e->getMessage()==='network uncertain','network failure propagated');}
    expect(uaProductionPublishNext($root,$chat,'2026-12-12','fact',$new,$send)==='inventory_exhausted','uncertain attempt retained');
    expect(uaProductionPublishNext($root,-1000000000002,'2026-12-12','fact',$new,$send)==='sent','separate group history');
    expect((fileperms($root.'/telegram-production-content-history.json')&0777)===0600,'private persistent state');
    file_put_contents($root.'/telegram-production-content-history.json','broken');
    try{uaProductionPublishNext($root,$chat,'2026-12-13','fact',$new,$send);throw new LogicException('invalid history accepted');}catch(JsonException $e){expect(true,'corrupt history fails closed');}
}finally{foreach(glob($root.'/*')?:[] as $p)unlink($p);rmdir($root);}
