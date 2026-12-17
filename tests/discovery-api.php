<?php
declare(strict_types=1);
define('UA_DISCOVERY_TEST',true);
require __DIR__.'/../public/api/v1/discovery.php';
function checkDiscovery(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);}
$js=file_get_contents(__DIR__.'/../public/assets/app.js');
$universities=uaDiscoveryBundle($js,'UA_UNIVERSITIES');
$notice=uaDiscoveryBundle($js,'UA_OFFICIAL_NOTICES');
$day=$notice['checked'];
foreach(['tr','en','fa','ar','ru'] as $locale){
    $u=uaDiscoveryProject($js,'universities',$locale,'all',$day);
    checkDiscovery($u['coverage']==='partial_directory'&&array_column($u['items'],'id')===array_column($universities['records'],'id'),'directory parity '.$locale);
    checkDiscovery($u['offline_copy']===1,'directory offline permission');
    foreach($u['items'] as $i=>$item){
        $original=$universities['records'][$i];
        checkDiscovery($item['aliases']===$original['aliases'],'alias parity');
        checkDiscovery(count($item['campuses'])===count($original['campuses']),'campus parity');
        if(($original['logo']['display_review']??null)==='hold')checkDiscovery($item['logo']===null,'held logo withheld');
        if($item['logo']!==null)checkDiscovery(str_starts_with($item['logo']['path'],'assets/university-logos/'),'hosted logo only');
    }
    $n=uaDiscoveryProject($js,'notices',$locale,'all',$day);
    checkDiscovery($n['stale']===false&&count($n['items'])<=8,'notice freshness '.$locale);
    foreach($n['items'] as $x)checkDiscovery(uaDiscoveryOfficial($x['url'])&&$x['until']>=$day,'notice gates');
    $facts=uaDiscoveryProject($js,'facts',$locale,'all',$day);
    $cal=uaDiscoveryProject($js,'calendar',$locale,'all',$day);
    checkDiscovery(!isset($facts['offline_copy'])&&!isset($cal['offline_copy']),'dated feeds never cached');
    foreach($facts['items'] as $x)checkDiscovery($x['checked']<=$day&&$x['until']>=$day&&uaDiscoveryOfficial($x['url']),'fact gates');
    foreach($cal['items'] as $x)checkDiscovery($x['checked']<=$day&&$x['review_until']>=$day&&$x['until']>=$day&&$x['start']<=$x['until'],'calendar gates');
    $o=uaDiscoveryProject($js,'opportunities',$locale,'all',$day);
    checkDiscovery(!isset($n['offline_copy'])&&!isset($o['offline_copy']),'no offline permission for time-sensitive feeds');
    checkDiscovery(count($o['items'])>0,'real opportunities '.$locale);
    foreach($o['items'] as $x)checkDiscovery($x['until']>=$day&&uaDiscoveryHttps($x['url']),'opportunity gates');
}
$future=(new DateTimeImmutable($day))->modify('+3 days')->format('Y-m-d');
$n=uaDiscoveryProject($js,'notices','en','all',$future);
checkDiscovery($n['stale']===true&&$n['items']===[],'stale feed withheld');
checkDiscovery(uaDiscoveryProject($js,'calendar','en','all','2100-01-01')['items']===[],'expired calendar withheld');
checkDiscovery(uaDiscoveryProject($js,'facts','en','all','2100-01-01')['items']===[],'expired facts withheld');
try{uaDiscoveryProject($js,'wrong','en','all',$day);throw new RuntimeException('invalid filter accepted');}catch(InvalidArgumentException $e){}
checkDiscovery(!uaDiscoveryOfficial('https://fakegov.tr/a')&&!uaDiscoveryHttps('https://user@example.org'),'URL safety');
// Runtime never falls back to the legacy embedded bundle, including after withdrawals.
$empty=uaDiscoveryProject($js,'notices','en','all',$day,['checked'=>null,'items'=>[]]);
checkDiscovery($empty['stale']===true&&$empty['items']===[],'missing live feed fails closed');
$empty=uaDiscoveryProject($js,'notices','en','all',$day,['checked'=>$day,'items'=>[]]);
checkDiscovery($empty['stale']===false&&$empty['items']===[],'authoritative live empty');
$row=['id'=>'live-fixture','source'=>'Fixture','url'=>'https://example.gov.tr/fixture','published'=>'2026-12-09','until'=>'2026-12-20','checked'=>'2026-12-10','audience'=>'international','translations'=>array_fill_keys(['tr','en','fa','ar','ru'],'Live fixture'),'ru_review'=>'approved'];
$live=['checked'=>'2026-12-10','items'=>[$row]];
foreach(['tr','en','fa','ar','ru'] as $locale){
    $n=uaDiscoveryProject($js,'notices',$locale,'international','2026-12-10',$live);
    checkDiscovery(array_column($n['items'],'id')===['live-fixture'],'live projection '.$locale);
    checkDiscovery(uaDiscoveryProject($js,'notices',$locale,'local','2026-12-10',$live)['items']===[],'audience isolation '.$locale);
}
$live['checked']='2026-12-13';
checkDiscovery(uaDiscoveryProject($js,'notices','en','all','2026-12-13',$live)['items']===[],'old item evidence not renewed');
echo "Shared discovery API fixtures passed\n";
