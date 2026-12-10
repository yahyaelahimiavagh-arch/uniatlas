<?php
// Read-only date audit: never changes publication, sources or review dates.
declare(strict_types=1);
require __DIR__.'/../public/guide-feed.php';
$today=$argv[1]??(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
function uaAuditDate(string $s): DateTimeImmutable {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s,new DateTimeZone('Europe/Istanbul'));
    if(!$d||$d->format('Y-m-d')!==$s)throw new RuntimeException('invalid date: '.$s);
    return $d;
}
$now=uaAuditDate($today);$out=['as_of'=>$today,'expired'=>[],'due_within_14_days'=>[],'due_within_30_days'=>[],'later'=>[],'future_source_check'=>[]];
foreach(uaPublicGuideBundle() as $g){
    if(($g['status']??'')!=='published')continue;
    $check=uaAuditDate($g['checked']);$until=uaAuditDate($g['until']);
    if($until<$check)throw new RuntimeException('inverted dates: '.$g['slug']);
    $days=(int)$now->diff($until)->format('%r%a');
    $key=$check>$now?'future_source_check':($days<0?'expired':($days<=14?'due_within_14_days':($days<=30?'due_within_30_days':'later')));
    $out[$key][]=['slug'=>$g['slug'],'category'=>$g['category_id'],'checked'=>$g['checked'],'valid_through'=>$g['until'],'days_remaining'=>$days,'sources'=>array_column($g['sources'],'url')];
}
foreach(['expired','due_within_14_days','due_within_30_days','later','future_source_check'] as $k)usort($out[$k],fn($a,$b)=>[$a['valid_through'],$a['slug']]<=>[$b['valid_through'],$b['slug']]);
echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
