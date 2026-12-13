<?php
declare(strict_types=1);
// Read-only projection of the same published bundles consumed by the website.
// Never execute JavaScript or open a URL supplied by a caller.
function uaDiscoveryBundle(string $js,string $name): array {
    if(!preg_match('/^const '.preg_quote($name,'/').'=(.+);$/m',$js,$m))throw new RuntimeException('missing_bundle');
    $out=json_decode($m[1],true,64,JSON_THROW_ON_ERROR);
    if(!is_array($out))throw new RuntimeException('invalid_bundle');
    return $out;
}
// Locale and feed identifiers are limited to the published bundles.
function uaDiscoveryFeed(string $js,string $name,string $locale): array {
    $version=uaDiscoveryBundle($js,strtoupper($name).'_VERSIONS')[$locale]??null;
    if(!is_string($version)||!in_array($name,['facts','opportunity'],true)||!in_array($locale,['tr','en','fa','ar','ru'],true))throw new RuntimeException('invalid_feed');
    $raw=file_get_contents(dirname(__DIR__,2)."/assets/$name-$locale.json");
    if($raw===false||substr(hash('sha256',$raw),0,12)!==$version)throw new RuntimeException('feed_mismatch');
    $rows=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    if(!is_array($rows)||!array_is_list($rows))throw new RuntimeException('invalid_feed');
    return $rows;
}
function uaDiscoveryDate(mixed $s): bool {
    if(!is_string($s)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s))return false;
    [$y,$m,$d]=array_map('intval',explode('-',$s));return checkdate($m,$d,$y);
}
function uaDiscoveryHttps(mixed $url): bool {
    return is_string($url)&&filter_var($url,FILTER_VALIDATE_URL)!==false&&parse_url($url,PHP_URL_SCHEME)==='https'&&parse_url($url,PHP_URL_USER)===null&&parse_url($url,PHP_URL_PASS)===null&&parse_url($url,PHP_URL_PORT)===null;
}
function uaDiscoveryOfficial(mixed $url): bool {
    return uaDiscoveryHttps($url)&&preg_match('~^https://(?:[a-z0-9-]+\.)*(?:gov\.tr|edu\.tr|ibb\.istanbul|metro\.istanbul|istanbulkart\.istanbul)(?:/|$)~iD',$url)===1;
}
function uaDiscoveryAudience(array $row,string $locale,string $audience): bool {
    return in_array($row['audience']??null,['all','local','international'],true)
        &&($audience==='all'||$row['audience']==='all'||$row['audience']===$audience)
        &&($locale!=='ru'||($row['ru_review']??null)==='approved')
        &&is_string($row['translations'][$locale]??null)&&trim($row['translations'][$locale])!==''
        &&is_string($row['source']??null)&&trim($row['source'])!==''
        &&is_string($row['id']??null)&&preg_match('/^[a-z0-9-]{1,100}$/D',$row['id'])===1;
}
// Copy only explicit reviewed metadata, not arbitrary asset URLs or HTML.
function uaDirectoryMedia(mixed $m,bool $logo=false): ?array {
    if(!is_array($m)||($m['display_review']??null)==='hold')return null;
    foreach(['author','license','caption'] as $key)if(!is_string($m[$key]??null)||trim($m[$key])==='')return null;
    foreach(['source','license_url'] as $key)if(!uaDiscoveryHttps($m[$key]??null))return null;
    $out=array_intersect_key($m,array_flip(['kind','author','license','caption','source','license_url','research_date']));
    if($logo){
        $path=$m['host']['path']??null;
        if(!is_string($path)||!preg_match('~^assets/university-logos/[a-z0-9-]+-[a-f0-9]{12}\.png$~D',$path))return null;
        $out['path']=$path;
    }else{
        if(($m['kind']??null)!=='photo'||!uaDiscoveryHttps($m['full']??null)||parse_url($m['full'],PHP_URL_HOST)!=='commons.wikimedia.org'||
            !str_starts_with(parse_url($m['full'],PHP_URL_PATH),'/wiki/Special:FilePath/'))return null;
        $out['full']=$m['full'];
    }
    return $out;
}
function uaDiscoveryProject(string $js,string $kind,string $locale,string $audience,string $day): array {
    if(!in_array($kind,['universities','notices','opportunities','facts','calendar'],true)||!in_array($locale,['tr','en','fa','ar','ru'],true)||!in_array($audience,['all','local','international'],true)||!uaDiscoveryDate($day))throw new InvalidArgumentException('invalid_filter');
    $result=['version'=>'1','language'=>$locale,'audience'=>$audience,'kind'=>$kind,'items'=>[]];
    if($kind==='universities'){
        $bundle=uaDiscoveryBundle($js,'UA_UNIVERSITIES');
        $result['offline_copy']=1;
        $result['coverage']='partial_directory';
        $result['research_date']=$bundle['research_date']??null;
        $result['program_atlas']=uaDiscoveryHttps($bundle['program_atlas']??null)?$bundle['program_atlas']:null;
        $result['official_directory']=uaDiscoveryHttps($bundle['official_directory']??null)?$bundle['official_directory']:null;
        foreach($bundle['records']??[] as $row){
            if(!is_array($row)||!is_string($row['id']??null)||!preg_match('/^[a-z0-9-]{1,60}$/D',$row['id'])||!is_string($row['name']??null)||!uaDiscoveryHttps($row['source']??null))continue;
            $links=[];
            foreach($row['links']??[] as $link){
                if(!is_array($link)||!uaDiscoveryHttps($link['url']??null)||!uaDiscoveryHttps($link['source']??null)||!is_string($link['kind']??null))continue;
                $links[]=['kind'=>$link['kind'],'url'=>$link['url'],'source'=>$link['source'],'status'=>$link['status']??'unknown','research_date'=>$link['research_date']??null];
            }
            $aliases=array_values(array_filter($row['aliases']??[],static fn($v)=>is_string($v)&&trim($v)!==''));
            $campuses=[];
            foreach($row['campuses']??[] as $c){
                if(!is_array($c)||!is_string($c['name']??null)||!uaDiscoveryHttps($c['source']??null))continue;
                $campuses[]=['name'=>$c['name'],'district'=>is_string($c['district']??null)?$c['district']:'',
                    'address'=>is_string($c['address']??null)?$c['address']:'','source'=>$c['source'],
                    'research_date'=>$c['research_date']??null,'gallery'=>uaDiscoveryHttps($c['gallery']??null)?$c['gallery']:null,
                    'photo'=>uaDirectoryMedia($c['photo']??null)];
            }
            $result['items'][]=['id'=>$row['id'],'name'=>$row['name'],'type'=>$row['type']??'unknown','status'=>$row['status']??'unknown','source'=>$row['source'],'research_date'=>$row['research_date']??null,'links'=>$links,
                'aliases'=>$aliases,'campuses'=>$campuses,'city'=>$row['city']??null,
                'scope_note'=>$row['scope_note'][$locale]??$row['scope_note']['en']??null,
                'scope_source'=>uaDiscoveryHttps($row['scope_source']??null)?$row['scope_source']:null,
                'logo'=>uaDirectoryMedia($row['logo']??null,true),'photo'=>uaDirectoryMedia($row['photo']??null),
                'brand_source'=>uaDiscoveryHttps($row['brand_source']['source']??null)?$row['brand_source']['source']:null,
                'gallery'=>uaDiscoveryHttps($row['gallery']??null)?$row['gallery']:null];
        }
        return $result;
    }
    if($kind==='facts'||$kind==='calendar'){
        $rows=$kind==='facts'?uaDiscoveryFeed($js,'facts',$locale):uaDiscoveryBundle($js,'UA_STUDENT_CALENDAR');
        $seen=[];
        foreach($rows as $row){
            if(!is_array($row)||!uaDiscoveryAudience($row,$locale,$audience)||isset($seen[$row['id']])||
                !uaDiscoveryOfficial($row['url']??null)||!uaDiscoveryDate($row['checked']??null)||$row['checked']>$day)continue;
            if($kind==='facts'){
                if(!uaDiscoveryDate($row['until']??null)||$row['until']<$day||$row['until']<$row['checked'])continue;
                $extra=['until'=>$row['until'],'category_id'=>$row['category']??''];
            }else{
                if(!in_array($row['kind']??null,['deadline','exam','event'],true)||
                    !uaDiscoveryDate($row['start']??null)||!uaDiscoveryDate($row['end']??null)||
                    !uaDiscoveryDate($row['review_until']??null)||$row['start']>$row['end']||
                    $row['review_until']<$day||$row['end']<$day)continue;
                $extra=['calendar_kind'=>$row['kind'],'start'=>$row['start'],'until'=>$row['end'],'review_until'=>$row['review_until']];
            }
            $seen[$row['id']]=true;
            $result['items'][]=['id'=>$row['id'],'title'=>$row['translations'][$locale],'source'=>$row['source'],
                'url'=>$row['url'],'checked'=>$row['checked']]+$extra;
        }
        if($kind==='calendar'){
            usort($result['items'],static fn($a,$b)=>strcmp($a['calendar_kind']==='deadline'?$a['until']:$a['start'],$b['calendar_kind']==='deadline'?$b['until']:$b['start']));
        }
        return $result;
    }
    $isNotice=$kind==='notices';
    if($isNotice){
        $bundle=uaDiscoveryBundle($js,'UA_OFFICIAL_NOTICES');$checked=$bundle['checked']??null;
        $result['checked']=$checked;$result['stale']=true;
        if(!uaDiscoveryDate($checked)||$checked>$day||strtotime($day.'T00:00:00Z')-strtotime($checked.'T00:00:00Z')>172800)return $result;
        $result['stale']=false;$rows=$bundle['items']??[];
    }else{
        $rows=uaDiscoveryFeed($js,'opportunity',$locale);
        // Extract only the existing explicit static provider URL allowlist. Fail
        // closed if the web selector changes format; CI checks real parity.
        if(!preg_match('/^function dailyOpportunity\([^\r\n]+?sourceUrl\(u\)\|\|(\[[^\r\n]+?\])\.includes\(u\)/m',$js,$m))throw new RuntimeException('missing_provider_allowlist');
        $allowed=json_decode($m[1],true,64,JSON_THROW_ON_ERROR);
    }
    $rank=['urgent'=>0,'important'=>1,'normal'=>2];$seen=[];
    foreach($rows as $row){
        if(!is_array($row)||!uaDiscoveryAudience($row,$locale,$audience)||isset($seen[$row['id']])||!uaDiscoveryDate($row['until']??null)||$row['until']<$day)continue;
        if($isNotice){
            $priority=$row['priority']??'normal';
            if(!is_string($priority)||!isset($rank[$priority])||!uaDiscoveryOfficial($row['url']??null)||!uaDiscoveryDate($row['published']??null)||$row['published']>$checked||$row['published']>$day||$row['until']<$row['published'])continue;
            if($priority==='urgent'&&(($row['urgent_approved']??false)!==true||($row['urgent_approved_on']??null)!==$day||$checked!==$day))continue;
            $extra=['priority'=>$priority,'published'=>$row['published'],'checked'=>$checked];
        }else{
            if(!uaDiscoveryDate($row['checked']??null)||$row['checked']>$day||$row['until']<$row['checked']||!uaDiscoveryHttps($row['url']??null)||(!uaDiscoveryOfficial($row['url'])&&!in_array($row['url'],$allowed,true)))continue;
            $type=$row['opportunity_type']??null;
            if(!in_array($type,['student_benefit','program_directory','general_resource'],true))continue;
            $extra=['opportunity_type'=>$type,'checked'=>$row['checked']];
        }
        $seen[$row['id']]=true;
        $result['items'][]=['id'=>$row['id'],'title'=>$row['translations'][$locale],'source'=>$row['source'],'url'=>$row['url'],'until'=>$row['until']]+$extra;
    }
    if($isNotice){
        usort($result['items'],static fn($a,$b)=>$rank[$a['priority']]<=>$rank[$b['priority']]?:strcmp($b['published'],$a['published']));
        $result['items']=array_slice($result['items'],0,8);
    }
    return $result;
}
if(!defined('UA_DISCOVERY_TEST')){
    ini_set('display_errors','0');
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);header('Allow: GET');exit;}
    try{
        foreach(['kind','lang','audience'] as $key)if(isset($_GET[$key])&&!is_string($_GET[$key]))throw new InvalidArgumentException('invalid_filter');
        $js=file_get_contents(dirname(__DIR__,2).'/assets/app.js');
        if($js===false)throw new RuntimeException('unavailable');
        $day=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        echo json_encode(uaDiscoveryProject($js,$_GET['kind']??'universities',$_GET['lang']??'tr',$_GET['audience']??'all',$day),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }catch(InvalidArgumentException $e){http_response_code(400);echo '{"error":"invalid_filter"}';}
    catch(Throwable $e){http_response_code(503);echo '{"error":"discovery_unavailable"}';}
}
