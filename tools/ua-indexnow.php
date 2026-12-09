<?php
declare(strict_types=1);
// Operator-only CLI. No automatic submission or network in plan/self-test modes.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
const UA_IN_ORIGIN='https://uniatlas.elahimiavagh.com';
const UA_IN_LIMIT=25;
function uaInCanonical(string $url): bool {
    if($url===UA_IN_ORIGIN.'/')return true;
    return preg_match('~^https://uniatlas[.]elahimiavagh[.]com/seo[.]php[?]lang=(tr|en|fa|ar|ru)(?:&page=(guides|universities|telegram|tools|about)|&page=(guide|topic|university|tool|form|line)&id=[a-z0-9-]{1,100})?$~D',$url)===1;
}
function uaInPlan(array $rows): array {
    if(!array_is_list($rows)||count($rows)<1||count($rows)>UA_IN_LIMIT)throw new RuntimeException('Expected 1–25 approved changes');
    $out=[];
    foreach($rows as $r){
        if(!is_array($r)||count($r)!==2||!is_string($r['url']??null)||!uaInCanonical($r['url'])||!in_array($r['change']??null,['upsert','delete'],true))throw new RuntimeException('Invalid canonical change');
        if(isset($out[$r['url']]))throw new RuntimeException('Duplicate URL');
        if($r['change']==='delete'&&$r['url']===UA_IN_ORIGIN.'/')throw new RuntimeException('Cannot submit root deletion');
        $out[$r['url']]=$r['change'];
    }
    return $out;
}
function uaInRead(string $url,?string $post=null): array {
    $ch=curl_init($url);$body='';$headers=[];
    curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_USERAGENT=>'UniAtlas-IndexNow-owner-check/1.0',
        CURLOPT_HEADERFUNCTION=>static function($c,string $s)use(&$headers):int{
            if(str_starts_with($s,'HTTP/'))$headers=[];
            elseif(str_contains($s,':')){[$k,$v]=explode(':',$s,2);$headers[strtolower(trim($k))][]=trim($v);}
            return strlen($s);
        },
        CURLOPT_WRITEFUNCTION=>static function($c,string $s)use(&$body):int{
            if(strlen($body)+strlen($s)>1048576)return 0;
            $body.=$s;return strlen($s);
        }]);
    if($post!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$post,CURLOPT_HTTPHEADER=>['Content-Type: application/json; charset=utf-8']]);
    $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
    if($ok===false)throw new RuntimeException('HTTPS request failed; no automatic retry');
    return [$status,$headers,$body];
}
function uaInCheckPage(string $url,string $change,int $status,array $headers,string $body): bool {
    if($change==='delete')return in_array($status,[404,410],true);
    if($status!==200||!str_contains(strtolower(implode(' ',$headers['content-type']??[])),'text/html')||stripos(implode(' ',$headers['x-robots-tag']??[]),'noindex')!==false)return false;
    if(preg_match('~<meta[^>]+name=["\']robots["\'][^>]+content=["\'][^"\']*noindex~i',$body))return false;
    if(!preg_match('~<link rel="canonical" href="([^"]+)">~i',$body,$m))return false;
    return html_entity_decode($m[1],ENT_QUOTES|ENT_HTML5,'UTF-8')===$url;
}
function uaInSelfTest(): void {
    $good=UA_IN_ORIGIN.'/seo.php?lang=tr&page=tool&id=gpa';
    $valid=uaInPlan([['url'=>$good,'change'=>'upsert']]);
    if($valid!==[$good=>'upsert'])throw new RuntimeException('plan fixture failed');
    foreach(['https://example.com/','http://uniatlas.elahimiavagh.com/','https://uniatlas.elahimiavagh.com/student-account.html','https://uniatlas.elahimiavagh.com/api/v1/catalog.php',$good.'&user=123',$good.'#x',UA_IN_ORIGIN.'/seo.php?lang=xx'] as $bad){
        if(uaInCanonical($bad))throw new RuntimeException('unsafe URL accepted');
    }
    try{uaInPlan([['url'=>$good,'change'=>'upsert'],['url'=>$good,'change'=>'delete']]);throw new LogicException('duplicate accepted');}catch(RuntimeException $e){}
    $html='<link rel="canonical" href="'.htmlspecialchars($good,ENT_QUOTES,'UTF-8').'">';
    $h=['content-type'=>['text/html; charset=utf-8']];
    if(!uaInCheckPage($good,'upsert',200,$h,$html)||uaInCheckPage($good,'upsert',200,$h,$html.'<meta name="robots" content="noindex">')||uaInCheckPage($good,'upsert',503,$h,$html)||uaInCheckPage($good,'delete',200,$h,$html)||!uaInCheckPage($good,'delete',410,[],'')||uaInCheckPage($good,'delete',503,[],''))throw new RuntimeException('response fixture failed');
    echo "IndexNow offline safety fixtures passed\n";
}
try{
    $mode=$argv[1]??'';
    if($mode==='--self-test'&&count($argv)===2){uaInSelfTest();exit;}
    if(!in_array($mode,['--plan','--send'],true)||count($argv)!==3)throw new RuntimeException('Usage: php tools/ua-indexnow.php --plan|--send approved-changes.json');
    $raw=file_get_contents($argv[2],false,null,0,65537);
    if(!is_string($raw)||strlen($raw)>65536)throw new RuntimeException('Change list missing or too large');
    $rows=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($rows))throw new RuntimeException('Expected array');
    $plan=uaInPlan($rows);
    if($mode==='--plan'){echo json_encode(['mode'=>'offline plan','changes'=>$plan],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";exit;}
    $key=getenv('UA_INDEXNOW_KEY');
    if(!is_string($key)||!preg_match('/^[a-fA-F0-9]{32}$/D',$key))throw new RuntimeException('Set owner-provided 32 hex IndexNow key');
    $keyLocation=UA_IN_ORIGIN.'/'.$key.'.txt';
    [$status,,$body]=uaInRead($keyLocation);
    if($status!==200||trim($body)!==$key)throw new RuntimeException('Live ownership key not verified; nothing submitted');
    foreach($plan as $url=>$change){
        [$status,$headers,$body]=uaInRead($url);
        if(!uaInCheckPage($url,$change,$status,$headers,$body))throw new RuntimeException('Live page validation failed: '.$url.'; nothing submitted');
    }
    $payload=json_encode(['host'=>'uniatlas.elahimiavagh.com','key'=>$key,'keyLocation'=>$keyLocation,'urlList'=>array_keys($plan)],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    [$status]=uaInRead('https://api.indexnow.org/indexnow',$payload);
    if(!in_array($status,[200,202],true))throw new RuntimeException('IndexNow HTTP '.$status.'; inspect status before manual retry');
    echo 'IndexNow HTTP '.$status.'; '.count($plan).' URL(s) accepted or pending key validation; indexing is not guaranteed.'."\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
