<?php
declare(strict_types=1);
require_once __DIR__.'/../src/ai-connect.php';
require_once __DIR__.'/../src/notice-snapshot-runtime.php';
// Run only via CLI; load actual notice functions in a disposable fixture with no webhook boot or network.
if(PHP_SAPI!=='cli')exit(1);
function expect($ok,string $name): void {if(!$ok)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
function uaGroupMiniApp(string $route): ?string {return null;}
// Keep the priority/lock test offline; the cover sender is tested separately.
function uaCoverSend(array $p,array $items,string $locale,string $type,callable $send): void {if($type!=='notice'||!$items)throw new RuntimeException('wrong cover route');$send('sendMessage',$p);}
$privateRoot=sys_get_temp_dir().'/ua-notice-test-'.bin2hex(random_bytes(8));
mkdir($privateRoot,0700);mkdir($privateRoot.'/assets',0700);
try{
    $src=file_get_contents(__DIR__.'/../public/webhook.php');
    $start=strpos($src,'function uaNoticeDate(');$end=strpos($src,'function uaNoticeCommand(');
    if($start===false||$end===false||$end<=$start)throw new RuntimeException('Notice functions missing');
    file_put_contents($privateRoot.'/notice-fixture.php',"<?php\n".substr($src,$start,$end-$start));
    require $privateRoot.'/notice-fixture.php';
    $day='2026-12-06';
    $item=static fn($id,$extra=[])=>array_replace(['id'=>$id,'published'=>'2026-12-05','until'=>'2026-12-10','audience'=>'all','source'=>'Fixture','url'=>'https://example.gov.tr/'.$id,'translations'=>array_fill_keys(['tr','en','fa','ar','ru'],'Fixture '.$id),'ru_review'=>'approved','ru_review_method'=>'fixture','ru_review_date'=>'2026-12-06'],$extra);
    $feed=static function($items,$checked='2026-12-06')use($privateRoot){
        $items=array_values(array_filter($items,static fn($x)=>uaSnapshotRuntimeValid($x,$checked,$checked)));
        $prior=uaSnapshotStoreRead($privateRoot);
        uaSnapshotStorePublish($privateRoot,['checked'=>$checked,'items'=>$items],$prior['revision'],$checked,'uaSnapshotRuntimeValid');
    };
    $normal=$item('normal');$important=$item('important',['priority'=>'important']);
    $urgent=$item('urgent',['priority'=>'urgent','urgent_approved'=>true,'urgent_approved_on'=>'2026-12-06']);
    $feed([$normal,$important,$item('unapproved',['priority'=>'urgent']),$urgent,$item('bad',['url'=>'https://example.com/bad']),$item('expired',['until'=>'2026-12-05'])]);
    expect(array_column(uaNoticeItems('fa','all',$day),'id')===['urgent','important','normal'],'priority order and approval/source/expiry gate');
    expect(array_column(uaNoticeItems('fa','all','2026-12-07'),'id')===['important','normal'],'urgent same-day approval');
    expect(uaNoticeItems('fa','all','2026-12-09')===[],'stale feed rejected');
    $feed([$urgent,$important,$item('deadline',['until'=>'2026-12-06'])]);expect(array_column(uaNoticeItems('fa','all',$day),'id')===['urgent','deadline','important'],'urgent then earliest expiry');
    $feed([$normal,$important,$urgent]);
    $c=['chat_id'=>-1000000000000,'thread_id'=>2,'locale'=>'fa','audience'=>'international'];
    $sent=[];$send=static function($method,$payload)use(&$sent){$sent[]=$payload;};
    expect(uaNoticeDeliver($c,$day,$send)==='notice_sent','normal digest');
    expect(uaNoticeDeliver($c,$day,$send)==='notice_already_attempted','daily lock');
    expect(uaNoticeDeliver($c,$day,$send,true)==='urgent_notice_sent','urgent after daily lock');
    expect(uaNoticeDeliver($c,$day,$send,true)==='no_new_urgent_notice','urgent dedupe');
    expect(count($sent)===2&&$sent[1]['message_thread_id']===2&&str_contains($sent[1]['text'],'🔴'),'correct topic and urgent label');
    $feed([$urgent,$item('same-url',['priority'=>'urgent','urgent_approved'=>true,'urgent_approved_on'=>'2026-12-06','url'=>$normal['url']])]);
    expect(uaNoticeDeliver($c,$day,$send,true)==='no_new_urgent_notice','shared URL dedupe across priority');
    $feed([$item('failure',['priority'=>'urgent','urgent_approved'=>true,'urgent_approved_on'=>'2026-12-06'])]);
    try{uaNoticeDeliver($c,$day,static function(){throw new RuntimeException('simulated network failure');},true);throw new LogicException('Expected failure');}catch(RuntimeException $e){expect($e->getMessage()==='simulated network failure','network failure propagated');}
    expect(uaNoticeDeliver($c,$day,$send,true)==='no_new_urgent_notice','uncertain delivery not retried');
}finally{
    foreach([$privateRoot.'/assets/app.js',$privateRoot.'/notice-fixture.php',$privateRoot.'/telegram-notices-delivery.json',$privateRoot.'/official-notices-snapshot.json',$privateRoot.'/notice-snapshot.lock'] as $file)if(is_file($file))unlink($file);
    rmdir($privateRoot.'/assets');rmdir($privateRoot);
}
