<?php
declare(strict_types=1);
require __DIR__.'/../src/notice-review.php';
function ck(bool $v): void {if(!$v)throw new RuntimeException('Notice review assertion failed');}
$root=sys_get_temp_dir().'/ua-review-'.bin2hex(random_bytes(8));mkdir($root,0700);
$today='2026-12-13';
function item(string $id): array{return ['id'=>$id,'source'=>'ÖSYM','url'=>'https://www.osym.gov.tr/'.$id,'published'=>'2026-12-12','until'=>'2026-12-15','audience'=>'all','translations'=>array_fill_keys(['tr','en','fa','ar','ru'],'Reviewed text'),'ru_review'=>'approved','ru_review_method'=>'editorial','ru_review_date'=>'2026-12-13'];}
try{
    $a=item('one');$b=item('two');$c=item('three');$bad=item('bad');$bad['until']='2026-12-12';$dup=item('dup');$dup['url']=$a['url'];$raw=item('raw');unset($raw['translations']);
    $r=uaReviewImport($root,['checked'=>$today,'items'=>[$a,$b,$c,$bad,$dup,$raw]],[],$today);ck($r===['added'=>3,'skipped'=>3]);
    $v=uaReviewVersion(uaReviewRead($root));$r=uaReviewApprove($root,'one',$v,[],$today);ck($r['approved']===1);
    try{uaReviewApprove($root,null,$v,[],$today);throw new RuntimeException('Stale version accepted');}catch(InvalidArgumentException $e){}
    $s=uaReviewRead($root);ck(count(uaReviewExport($s,[],$today)['items'])===1);
    $r=uaReviewApprove($root,null,uaReviewVersion($s),['id:three'=>true],$today);ck($r===['approved'=>1,'skipped'=>2]);
    $s=uaReviewRead($root);ck(count(uaReviewExport($s,[],$today)['items'])===2);
    $r=uaReviewImport($root,['checked'=>$today,'items'=>[$a,$b]],[],$today);ck($r['added']===0&&count(uaReviewExport(uaReviewRead($root),[],$today)['items'])===2);
    try{uaReviewExport($s,[],'2026-12-16');throw new RuntimeException('Stale queue exported');}catch(InvalidArgumentException $e){}
    $bad=item('unsafe');$bad['url']='https://www.osym.gov.tr.evil.example/test';ck(!uaReviewValid($bad,$today,$today));
    $app=$root.'/app.js';file_put_contents($app,'const UA_OFFICIAL_NOTICES={"checked":"2026-12-13","items":[]};'."\n");
    $r=uaReviewPublish($root,$app,$today);ck($r['published']===2);
    ck(uaReviewPublish($root,$app,$today)['published']===0);
    $live=uaReviewLive($root);ck(count($live['items'])===2);
    ck(count(uaReviewEffective($root,$app,$today)['items'])===2);
    $old=item('old');$old['published']='2026-12-10';
    $base=['checked'=>'2026-12-10','items'=>[$old]];
    ck(count(uaReviewMerge($base,$live,$today)['items'])===2);
    ck(count(uaReviewMerge($base,$live,'2026-12-16')['items'])===0);
    echo "Notice review tests passed\n";
}finally{foreach(glob($root.'/*') as $p)unlink($p);rmdir($root);}
