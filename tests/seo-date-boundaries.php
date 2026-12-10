<?php
declare(strict_types=1);
require __DIR__.'/../public/guide-feed.php';
function assertDate(bool $ok,string $msg): void {if(!$ok)throw new RuntimeException($msg);}
foreach(uaPublicGuideBundle() as $g){
    if($g['status']!=='published')continue;
    $start=new DateTimeImmutable($g['checked']);$end=new DateTimeImmutable($g['until']);
    assertDate($start->format('Y-m-d')===$g['checked']&&$end->format('Y-m-d')===$g['until']&&$start<=$end,$g['slug']);
    foreach(['tr','en','fa','ar','ru'] as $l){
        assertDate(uaPublicGuides($l,'',$g['slug'],'all',$start->modify('-1 day')->format('Y-m-d'))===[],'future guide: '.$g['slug']);
        assertDate(uaPublicGuides($l,'',$g['slug'],'all',$end->modify('+1 day')->format('Y-m-d'))===[],'expired guide: '.$g['slug']);
        if($l!=='ru'||($g['translation_review_ru']??'')==='approved')assertDate(count(uaPublicGuides($l,'',$g['slug'],'all',$g['until']))===1,'valid through boundary: '.$g['slug']);
    }
}
echo "Guide date boundaries verified in five locales\n";
