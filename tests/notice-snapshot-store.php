<?php
declare(strict_types=1);
require __DIR__.'/../src/notice-snapshot-store.php';
$root=sys_get_temp_dir().'/ua-snapshot-test-'.bin2hex(random_bytes(8));
mkdir($root,0700);
$today='2026-12-17';
$valid=static fn(array $x,string $d,string $t):bool=>($x['approved']??false)===true;
$row=['id'=>'one','url'=>'https://www.osym.gov.tr/one','published'=>'2026-12-15','until'=>'2026-12-20','approved'=>true];
$bundle=['checked'=>$today,'items'=>[$row]];
$count=0;
function checkStore(bool $ok,string $name):void { global $count; if(!$ok) throw new RuntimeException($name); ++$count; echo "PASS: $name\n"; }
function rejectedStore(callable $fn):bool {try{$fn();return false;}catch(InvalidArgumentException $e){return true;}}
try {
    checkStore(uaSnapshotStoreEffective($root,$today,$valid)['items']===[],'missing feed fails closed');
    $rev=uaSnapshotStorePublish($root,$bundle,null,$today,$valid);
    checkStore(uaSnapshotStoreRead($root)['revision']===$rev,'revision matches persisted bytes');
    checkStore(count(uaSnapshotStoreEffective($root,$today,$valid)['items'])===1,'published item available');
    checkStore((fileperms($root.'/official-notices-snapshot.json')&0777)===0600,'private file permissions');
    checkStore(rejectedStore(fn()=>uaSnapshotStorePublish($root,$bundle,null,$today,$valid)),'stale approval rejected');
    $bad=$bundle;$bad['items'][0]['approved']=false;
    checkStore(rejectedStore(fn()=>uaSnapshotStorePublish($root,$bad,$rev,$today,$valid)),'invalid candidate rejected');
    checkStore(uaSnapshotStoreRead($root)['revision']===$rev,'invalid candidate preserves current');
    checkStore(rejectedStore(fn()=>uaSnapshotStorePublish($root,['checked'=>'2026-12-16','items'=>[]],$rev,$today,$valid)),'older snapshot rejected');
    $bundle['items'][0]['text']='corrected';
    $rev=uaSnapshotStorePublish($root,$bundle,$rev,$today,$valid);
    checkStore(uaSnapshotStoreEffective($root,$today,$valid)['items'][0]['text']==='corrected','same ID corrected');
    checkStore(uaSnapshotStoreEffective($root,'2026-12-20',$valid)['items']===[],'stale feed suppressed');
    $rev=uaSnapshotStorePublish($root,['checked'=>$today,'items'=>[]],$rev,$today,$valid);
    checkStore(uaSnapshotStoreEffective($root,$today,$valid)===['checked'=>$today,'items'=>[]],'empty publication authoritative');
    file_put_contents($root.'/official-notices-snapshot.json','broken');
    checkStore(uaSnapshotStoreEffective($root,$today,$valid)===['checked'=>null,'items'=>[]],'corrupt feed fails closed');
    echo "$count checks passed\n";
} finally {foreach(glob($root.'/*') as $p) unlink($p);rmdir($root);}
