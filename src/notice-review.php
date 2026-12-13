<?php
declare(strict_types=1);

// Private editorial queue and data-only live notice publication.
function uaReviewDate(mixed $v): bool {
    if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))return false;
    [$y,$m,$d]=array_map('intval',explode('-',$v));return checkdate($m,$d,$y);
}
function uaReviewToday(): string {return (new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');}
function uaReviewFresh(mixed $checked,string $today): bool {
    return uaReviewDate($checked)&&$checked<=$today&&strtotime($today.'T00:00:00Z')-strtotime($checked.'T00:00:00Z')<=172800;
}
function uaReviewUrlKey(string $url): string {return strtolower(rtrim(explode('#',$url,2)[0],'/'));}
function uaReviewText(mixed $v,int $max): bool {return is_string($v)&&trim($v)!==''&&strlen($v)<=$max;}
function uaReviewValid(mixed $x,string $checked,string $today): bool {
    if(!is_array($x)||!is_string($x['id']??null)||!preg_match('/^[a-z0-9-]{1,100}$/D',$x['id']))return false;
    if(!uaReviewText($x['url']??null,2000)||!filter_var($x['url'],FILTER_VALIDATE_URL)||!preg_match('~^https://(?:[a-z0-9-]+\.)*(?:gov\.tr|edu\.tr|ibb\.istanbul|metro\.istanbul|istanbulkart\.istanbul)(?:/|$)~iD',$x['url']))return false;
    if(!uaReviewDate($x['published']??null)||!uaReviewDate($x['until']??null)||$x['published']>$checked||$x['until']<$x['published']||$x['until']<$today)return false;
    if(!uaReviewText($x['source']??null,240)||!in_array($x['audience']??null,['all','local','international'],true)||!is_array($x['translations']??null))return false;
    foreach(['tr','en','fa','ar','ru'] as $l)if(!uaReviewText($x['translations'][$l]??null,1800))return false;
    $p=$x['priority']??'normal';if(!in_array($p,['normal','important','urgent'],true))return false;
    if(array_key_exists('notice_level',$x)&&!($p==='important'&&in_array($x['notice_level'],[2,3],true)))return false;
    if($p==='urgent'&&(($x['urgent_approved']??null)!==true||($x['urgent_approved_on']??null)!==$checked))return false;
    return ($x['ru_review']??null)==='approved'&&uaReviewText($x['ru_review_method']??null,500)&&uaReviewDate($x['ru_review_date']??null)&&$x['ru_review_date']<=$today;
}
function uaReviewRead(string $root): array {
    $p=$root.'/notice-review-queue.json';if(!file_exists($p))return ['checked'=>null,'rows'=>[]];
    $raw=file_get_contents($p,false,null,0,1048577);
    if(!is_string($raw)||strlen($raw)>1048576)throw new RuntimeException('Queue unavailable');
    $s=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    if(!is_array($s)||!uaReviewDate($s['checked']??null)||!is_array($s['rows']??null)||count($s['rows'])>100)throw new RuntimeException('Invalid queue');
    return $s;
}
function uaReviewChange(string $root,callable $fn): mixed {
    $lock=fopen($root.'/notice-review.lock','c');if(!$lock)throw new RuntimeException('Queue unavailable');
    try {
        if(!flock($lock,LOCK_EX))throw new RuntimeException('Queue unavailable');
        $s=uaReviewRead($root);[$next,$result]=$fn($s);
        $raw=json_encode($next,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
        if(strlen($raw)>1048576)throw new RuntimeException('Queue too large');
        $tmp=tempnam($root,'ua-review-');if($tmp===false)throw new RuntimeException('Queue unavailable');
        try{if(!chmod($tmp,0600)||file_put_contents($tmp,$raw)!==strlen($raw)||!rename($tmp,$root.'/notice-review-queue.json'))throw new RuntimeException('Queue save failed');}
        finally{if(is_file($tmp))@unlink($tmp);}
        return $result;
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}
function uaReviewPublished(string $app,?string $root=null): array {
    $raw=file_get_contents($app,false,null,0,8000001);
    if(!is_string($raw)||strlen($raw)>8000000||preg_match_all('/^const UA_OFFICIAL_NOTICES=(.+);$/m',$raw,$m)!==1)throw new RuntimeException('Published feed unavailable');
    $b=json_decode($m[1][0],true,64,JSON_THROW_ON_ERROR);
    if(!is_array($b['items']??null))throw new RuntimeException('Published feed unavailable');
    $seen=[];
    if($root!==null)$b['items']=array_merge($b['items'],uaReviewLive($root)['items']);
    foreach($b['items'] as $x){if(!is_string($x['id']??null)||!is_string($x['url']??null))throw new RuntimeException('Invalid published feed');$seen['id:'.$x['id']]=true;$seen['url:'.uaReviewUrlKey($x['url'])]=true;}
    return $seen;
}
function uaReviewDuplicate(array $x,array $seen): bool {return isset($seen['id:'.$x['id']])||isset($seen['url:'.uaReviewUrlKey($x['url'])]);}
function uaReviewImport(string $root,array $bundle,array $published,string $today): array {
    $checked=$bundle['checked']??null;$items=$bundle['items']??null;
    if(!uaReviewFresh($checked,$today)||!is_array($items)||!array_is_list($items)||count($items)>100||!$items)throw new InvalidArgumentException('Expected a fresh reviewed notice bundle (checked + items).');
    return uaReviewChange($root,static function(array $s)use($checked,$items,$published,$today): array {
        if(($s['checked']??'')>$checked)throw new InvalidArgumentException('An older batch cannot replace a newer batch.');
        $rows=[];foreach($s['rows'] as $row){$date=$row['checked']??$s['checked'];if(uaReviewFresh($date,$today)&&uaReviewValid($row['item'],$date,$today)){$row['checked']=$date;$rows[]=$row;}}
        $seen=$published;foreach($rows as $row){$x=$row['item'];$seen['id:'.$x['id']]=true;$seen['url:'.uaReviewUrlKey($x['url'])]=true;}
        $added=0;$skipped=0;
        foreach($items as $x){
            if(!uaReviewValid($x,$checked,$today)||uaReviewDuplicate($x,$seen)||count($rows)>=100){$skipped++;continue;}
            $rows[]=['item'=>$x,'approved'=>false,'checked'=>$checked];$seen['id:'.$x['id']]=true;$seen['url:'.uaReviewUrlKey($x['url'])]=true;$added++;
        }
        if($added===0&&$s['checked']!==$checked)throw new InvalidArgumentException('No eligible new notices; existing queue retained.');
        return [['checked'=>$checked,'rows'=>$rows],['added'=>$added,'skipped'=>$skipped]];
    });
}
function uaReviewVersion(array $s): string {return hash('sha256',json_encode($s,JSON_THROW_ON_ERROR));}
function uaReviewApprove(string $root,?string $id,string $version,array $published,string $today): array {
    return uaReviewChange($root,static function(array $s)use($id,$version,$published,$today): array {
        if(!hash_equals(uaReviewVersion($s),$version))throw new InvalidArgumentException('Queue changed. Refresh and try again.');
        if(!uaReviewFresh($s['checked'],$today))throw new InvalidArgumentException('Queue is stale; import a freshly reviewed batch.');
        $approved=0;$skipped=0;$seen=$published;
        foreach($s['rows'] as $row){$x=$row['item'];if($row['approved']===true){$seen['id:'.$x['id']]=true;$seen['url:'.uaReviewUrlKey($x['url'])]=true;}}
        foreach($s['rows'] as &$row){
            $x=$row['item'];if($id!==null&&$x['id']!==$id)continue;
            if($row['approved']===true||!(uaReviewFresh($row['checked']??$s['checked'],$today)&&uaReviewValid($x,$row['checked']??$s['checked'],$today))||uaReviewDuplicate($x,$seen)){$skipped++;continue;}
            $row['approved']=true;$approved++;$seen['id:'.$x['id']]=true;$seen['url:'.uaReviewUrlKey($x['url'])]=true;
        }unset($row);
        return [$s,['approved'=>$approved,'skipped'=>$skipped]];
    });
}
function uaReviewExport(array $s,array $published,string $today): array {
    if(!uaReviewFresh($s['checked'],$today))throw new InvalidArgumentException('Queue is stale.');
    $items=[];$seen=$published;
    foreach($s['rows'] as $row){$x=$row['item'];if($row['approved']!==true||!(uaReviewFresh($row['checked']??$s['checked'],$today)&&uaReviewValid($x,$row['checked']??$s['checked'],$today))||uaReviewDuplicate($x,$seen))continue;$items[]=$x;$seen['id:'.$x['id']]=true;$seen['url:'.uaReviewUrlKey($x['url'])]=true;}
    if(!$items)throw new InvalidArgumentException('No eligible approved notices.');
    return ['checked'=>$s['checked'],'items'=>$items];
}

function uaReviewRemote(): array {
    $url='https://raw.githubusercontent.com/yahyaelahimiavagh-arch/uniatlas/dev/flutter-native-foundation/data/notice-inbox.json';
    $body='';$ch=curl_init($url);if($ch===false)throw new RuntimeException('Refresh unavailable');
    try {
        curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Accept: application/json','Cache-Control: no-cache'],CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$body): int{if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]);
        if(curl_exec($ch)!==true||curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new RuntimeException('Notice source unavailable');
    }finally{curl_close($ch);}
    $b=json_decode($body,true,64,JSON_THROW_ON_ERROR);if(!is_array($b))throw new RuntimeException('Invalid notice source');return $b;
}
function uaReviewRefresh(string $root,string $app,string $today): array {
    $b=uaReviewRemote();return uaReviewImport($root,$b,uaReviewPublished($app,$root),$today);
}

function uaReviewBase(string $app): array {
    $raw=file_get_contents($app,false,null,0,8000001);
    if(!is_string($raw)||strlen($raw)>8000000||preg_match_all('/^const UA_OFFICIAL_NOTICES=(.+);$/m',$raw,$m)!==1)throw new RuntimeException('Notice feed unavailable');
    $b=json_decode($m[1][0],true,64,JSON_THROW_ON_ERROR);if(!is_array($b)||!uaReviewDate($b['checked']??null)||!is_array($b['items']??null))throw new RuntimeException('Invalid notice feed');return $b;
}
function uaReviewLive(string $root): array {
    $path=$root.'/official-notices-live.json';if(!file_exists($path))return ['checked'=>null,'items'=>[]];
    $raw=file_get_contents($path,false,null,0,1048577);if(!is_string($raw)||strlen($raw)>1048576)throw new RuntimeException('Live notice feed unavailable');
    $b=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($b)||!uaReviewDate($b['checked']??null)||!is_array($b['items']??null)||count($b['items'])>100)throw new RuntimeException('Invalid live feed');return $b;
}
// A newer approval must not renew older evidence.
function uaReviewMerge(array $base,array $live,string $today): array {
    $checked=null;$seen=[];$items=[];$candidates=[];
    foreach([$live,$base] as $bundle){
        if(!uaReviewDate($bundle['checked']??null))continue;
        if($bundle['checked']<=$today&&($checked===null||$bundle['checked']>$checked))$checked=$bundle['checked'];
        foreach($bundle['items'] as $x){
            if(!is_array($x))continue;$d=$x['checked']??$bundle['checked'];
            if(!uaReviewFresh($d,$today)||!uaReviewValid($x,$d,$today))continue;
            $x['checked']=$d;$candidates[]=$x;
        }
    }
    usort($candidates,static fn($a,$b)=>strcmp($b['checked'],$a['checked']));
    foreach($candidates as $x){
        if(uaReviewDuplicate($x,$seen))continue;
        $seen['id:'.$x['id']]=true;$seen['url:'.uaReviewUrlKey($x['url'])]=true;$items[]=$x;
    }
    return ['checked'=>$checked??($base['checked']??null),'items'=>$items];
}
function uaReviewEffective(string $root,string $app,string $today): array {
    $base=uaReviewBase($app);
    try{$live=uaReviewLive($root);return $live['checked']===null?$base:uaReviewMerge($base,$live,$today);}catch(Throwable $e){error_log('UniAtlas live notice read failed');return $base;}
}
function uaReviewPublish(string $root,string $app,string $today): array {
    $lock=fopen($root.'/notice-publish.lock','c');if(!$lock)throw new RuntimeException('Publication unavailable');
    try{
        if(!flock($lock,LOCK_EX))throw new RuntimeException('Publication unavailable');
        $s=uaReviewRead($root);$live=uaReviewLive($root);$new=['checked'=>$s['checked'],'items'=>[]];$prior=uaReviewPublished($app,$root);
        foreach($s['rows'] as $row){$x=$row['item'];$d=$row['checked']??$s['checked'];if($row['approved']!==true||!uaReviewFresh($d,$today)||!uaReviewValid($x,$d,$today)||uaReviewDuplicate($x,$prior))continue;$x['checked']=$d;$new['items'][]=$x;$prior['id:'.$x['id']]=true;$prior['url:'.uaReviewUrlKey($x['url'])]=true;}
        if(!$new['items'])return ['published'=>0];
        $merged=uaReviewMerge($live,$new,$today);if(count($merged['items'])>100)throw new RuntimeException('Live feed capacity exceeded');
        $raw=json_encode($merged,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
        $tmp=tempnam($root,'ua-live-');if($tmp===false)throw new RuntimeException('Publication unavailable');
        try{if(!chmod($tmp,0600)||file_put_contents($tmp,$raw)!==strlen($raw)||!rename($tmp,$root.'/official-notices-live.json'))throw new RuntimeException('Publication failed');}
        finally{if(is_file($tmp))@unlink($tmp);}
        return ['published'=>count($new['items'])];
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
