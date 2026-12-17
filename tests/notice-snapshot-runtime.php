<?php
declare(strict_types=1);
require __DIR__.'/../src/notice-snapshot-runtime.php';
$root=sys_get_temp_dir().'/ua-runtime-test-'.bin2hex(random_bytes(8));
mkdir($root,0700);
$today='2026-12-17';
$valid='uaSnapshotRuntimeValid';
$item=['id'=>'test-notice','source'=>'ÖSYM','url'=>'https://www.osym.gov.tr/test-notice','published'=>'2026-12-15','until'=>'2026-12-20','audience'=>'all','translations'=>array_fill_keys(['tr','en','fa','ar','ru'],'Fixture text'),'ru_review'=>'approved','ru_review_method'=>'fixture','ru_review_date'=>'2026-12-17'];
$bundle=['checked'=>$today,'items'=>[$item]];
function runtimeCheck(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
function runtimeRejected(callable $fn):bool {try{$fn();return false;}catch(InvalidArgumentException $e){return true;}}
try{
    runtimeCheck(uaSnapshotRuntimeEffective($root,$today)===['checked'=>null,'items'=>[]],'uninitialized store suppressed');
    runtimeCheck(runtimeRejected(fn()=>uaSnapshotRuntimeCandidate(['checked'=>null,'items'=>[]],$today)),'unreviewed inbox rejected');
    foreach(['https://www.osym.gov.tr.evil.example/test','https://user@www.osym.gov.tr/test','https://www.osym.gov.tr:443/test'] as $url){
        $bad=$bundle;$bad['items'][0]['url']=$url;
        runtimeCheck(runtimeRejected(fn()=>uaSnapshotRuntimeCandidate($bad,$today)),'unsafe URL rejected');
    }
    $bad=$bundle;unset($bad['items'][0]['translations']['ru']);
    runtimeCheck(runtimeRejected(fn()=>uaSnapshotRuntimeCandidate($bad,$today)),'missing translation rejected');
    $bad=$bundle;$bad['items'][0]['ru_review_date']='2026-12-18';
    runtimeCheck(runtimeRejected(fn()=>uaSnapshotRuntimeCandidate($bad,$today)),'future review rejected');
    $bad=$bundle;$bad['items'][0]['priority']='urgent';
    runtimeCheck(runtimeRejected(fn()=>uaSnapshotRuntimeCandidate($bad,$today)),'unapproved urgent rejected');
    $p=uaSnapshotStudioPreview($root,uaSnapshotRuntimeCandidate($bundle,$today),$today,$valid);
    uaSnapshotStudioApprove($root,$bundle,$p['token'],true,$today,$valid);
    runtimeCheck(count(uaSnapshotRuntimeEffective($root,$today)['items'])===1,'approved complete snapshot readable');
    $changed=$bundle;$changed['items'][0]['translations']['en']='Corrected fixture';
    $p=uaSnapshotStudioPreview($root,$changed,$today,$valid);
    uaSnapshotStudioApprove($root,$changed,$p['token'],true,$today,$valid);
    runtimeCheck(uaSnapshotRuntimeEffective($root,$today)['items'][0]['translations']['en']==='Corrected fixture','existing ID corrected');
    runtimeCheck(uaSnapshotRuntimeEffective($root,'2026-12-20')['items']===[],'stale source evidence suppressed');
    $empty=['checked'=>$today,'items'=>[]];$p=uaSnapshotStudioPreview($root,$empty,$today,$valid);
    runtimeCheck($p['withdrawn']===['test-notice'],'withdrawal preview');
    uaSnapshotStudioApprove($root,$empty,$p['token'],true,$today,$valid);
    runtimeCheck(uaSnapshotRuntimeEffective($root,$today)===$empty,'authoritative empty feed');
    echo "Runtime integration assertions passed\n";
}finally{foreach(glob($root.'/*') as $p)unlink($p);rmdir($root);}
