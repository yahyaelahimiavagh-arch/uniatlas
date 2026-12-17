<?php
declare(strict_types=1);
require __DIR__.'/../src/notice-snapshot-studio.php';
$root=sys_get_temp_dir().'/ua-studio-test-'.bin2hex(random_bytes(8));mkdir($root,0700);
$today='2026-12-17';
$valid=static fn(array $x,string $d,string $t):bool=>($x['approved']??false)===true;
$row=['id'=>'one','url'=>'https://www.osym.gov.tr/one','published'=>'2026-12-15','until'=>'2026-12-20','approved'=>true];
$bundle=['checked'=>$today,'items'=>[$row]];
function studioCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
function studioReject(callable $f):bool{try{$f();return false;}catch(InvalidArgumentException $e){return true;}}
try{
    $p=uaSnapshotStudioPreview($root,$bundle,$today,$valid);
    studioCheck($p['revision']===null&&$p['withdrawn']===[],'initial preview');
    studioCheck(studioReject(fn()=>uaSnapshotStudioApprove($root,$bundle,$p['token'],false,$today,$valid)),'explicit confirmation required');
    $changed=$bundle;$changed['items'][0]['text']='changed';
    studioCheck(studioReject(fn()=>uaSnapshotStudioApprove($root,$changed,$p['token'],true,$today,$valid)),'changed content invalidates approval');
    uaSnapshotStudioApprove($root,$bundle,$p['token'],true,$today,$valid);
    studioCheck(count(uaSnapshotStoreEffective($root,$today,$valid)['items'])===1,'approved snapshot persisted');
    studioCheck(studioReject(fn()=>uaSnapshotStudioApprove($root,$bundle,$p['token'],true,$today,$valid)),'old approval rejected after revision change');
    $p=uaSnapshotStudioPreview($root,$changed,$today,$valid);
    uaSnapshotStudioApprove($root,$changed,$p['token'],true,$today,$valid);
    studioCheck(uaSnapshotStoreEffective($root,$today,$valid)['items'][0]['text']==='changed','correction published');
    $expired=$bundle;$expired['items'][0]['until']='2026-12-16';
    studioCheck(studioReject(fn()=>uaSnapshotStudioPreview($root,$expired,$today,$valid)),'silent expiry removal rejected at review');
    $empty=['checked'=>$today,'items'=>[]];$p=uaSnapshotStudioPreview($root,$empty,$today,$valid);
    studioCheck($p['withdrawn']===['one'],'withdrawals shown before approval');
    uaSnapshotStudioApprove($root,$empty,$p['token'],true,$today,$valid);
    studioCheck(uaSnapshotStoreEffective($root,$today,$valid)['items']===[],'explicit withdrawal published');
    studioCheck(studioReject(fn()=>uaSnapshotStudioPreview($root,['checked'=>null,'items'=>[]],$today,$valid)),'unreviewed inbox rejected');
    echo "10 checks passed\n";
}finally{foreach(glob($root.'/*') as $p)unlink($p);rmdir($root);}
