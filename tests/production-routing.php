<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../src/production-routing.php';
function expect($ok,string $label):void{if(!$ok)throw new RuntimeException('FAIL '.$label);echo "PASS $label\n";}
$root=sys_get_temp_dir().'/ua-production-'.bin2hex(random_bytes(8));mkdir($root,0700);
try{
    $legacy=fn()=>['chat_id'=>-1000000000001,'thread_id'=>7];
    expect(uaProductionCronConfig($root,'fact',$legacy)===$legacy(),'no config leaves test intact');
    $c=['version'=>1,'mode'=>'paused','chat_id'=>-1000000000002,'locale'=>'fa','audience'=>'all','topics'=>['study'=>11,'living'=>12,'housing'=>13,'social'=>14,'notices'=>15]];
    uaProductionSave($root,$c);
    expect(uaProductionRead($root)===$c,'paused settings roundtrip');
    foreach(['fact','notice','opportunity'] as $kind)expect(uaProductionCronConfig($root,$kind,$legacy)===null,'paused '.$kind);
    $c['mode']='production';uaProductionSave($root,$c);
    $data=uaProductionCronConfig($root,'fact',$legacy);
    expect($data['chat_id']===$c['chat_id']&&$data['send_at']==='10:00','explicit production target');
    expect(uaProductionCronConfig($root,'notice',$legacy)['thread_id']===15,'notice topic');
    expect(uaProductionCronConfig($root,'opportunity',$legacy)['thread_id']===11,'opportunity topic');
    foreach(['universities'=>'study','health'=>'living','residence'=>'living','rights'=>'living','housing'=>'housing','events'=>'social'] as $k=>$v)expect(uaProductionTopic(['category'=>$k])===$v,'category '.$k);
    expect(uaProductionTopic(['id'=>'deposit','category'=>'rights'])==='housing','deposit goes to housing');
    expect(uaProductionTopic(['category'=>'benefits'],true)==='study','all opportunities study');
    expect(uaProductionDiscussion(['id'=>'emergency'],'fa',false)==='','no discussion on emergency post');
    expect(uaProductionDiscussion(['category'=>'health'],'fa',false)!=='','discussion prompt');
    expect(uaProductionStatusAllowed($c,$c['chat_id'],12)&&!uaProductionStatusAllowed($c,-1000000000003,12),'status only configured destination');
    expect(uaProductionIntroAllowed($c,$c['chat_id'],14),'intro allowed in social');
    expect(!uaProductionIntroAllowed($c,$c['chat_id'],11),'intro denied in study');
    expect(!uaProductionIntroAllowed($c,-1000000000003,14),'intro denied in other group');
    expect(!uaProductionIntroAllowed(array_replace($c,['mode'=>'paused']),$c['chat_id'],14),'intro denied while paused');
    foreach(['fa','tr','en','ar'] as $l){$intro=uaProductionIntro($l);expect(count($intro['buttons'])===5&&str_contains($intro['text'],'#UniAtlas'),'localized intro '.$l);}
    $bad=$c;$bad['topics']['study']=12;
    try{uaProductionSave($root,$bad);throw new LogicException('duplicate accepted');}catch(InvalidArgumentException $e){expect(uaProductionRead($root)===$c,'invalid settings preserve good config');}
    file_put_contents($root.'/telegram-production-routing.json','broken');
    try{uaProductionCronConfig($root,'fact',$legacy);throw new LogicException('invalid config accepted');}catch(JsonException $e){expect(true,'corrupt config fails closed');}
    uaProductionSave($root,['version'=>1,'mode'=>'test']);expect(uaProductionCronConfig($root,'fact',$legacy)===$legacy(),'return to test');
}finally{foreach(glob($root.'/*')?:[] as $p)unlink($p);rmdir($root);}
