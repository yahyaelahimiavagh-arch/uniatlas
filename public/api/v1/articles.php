<?php
declare(strict_types=1);
ini_set('display_errors','0');
$root=dirname(__DIR__,4).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__,3);
require $root.'/src/catalog.php';
header('Content-Type: application/json; charset=utf-8');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);header('Allow: GET');exit;}
function arg(string $key,string $default=''): string{return is_string($_GET[$key]??null)?$_GET[$key]:$default;}
$language=lang(arg('lang','tr'));$category=arg('category');$slug=arg('slug');$audience=arg('audience','all');
if(!in_array($audience,['all','local','international'],true)||($category!==''&&!preg_match('/^[a-z0-9-]{1,40}$/D',$category))||($slug!==''&&!preg_match('/^[a-z0-9-]{1,100}$/D',$slug))){http_response_code(400);echo '{"error":"invalid_filter"}';exit;}
$page=filter_var(arg('page','1'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);if($page===false){http_response_code(400);echo '{"error":"invalid_page"}';exit;}
try{
    $db=uaDatabase();
    $sql="SELECT a.id,a.slug,a.category_id,a.audience,r.revision,r.verified_at,r.review_due_at,r.expires_at,t.title,t.summary".($slug!==''?',t.body':'')." FROM ua_articles a JOIN ua_categories c ON c.id=a.category_id JOIN ua_article_revisions r ON r.article_id=a.id AND r.revision=a.published_revision JOIN ua_article_translations t ON t.article_id=r.article_id AND t.revision=r.revision WHERE c.enabled=1 AND a.status='published' AND t.locale=? AND t.review_status='approved' AND r.verified_at IS NOT NULL AND r.verified_at<=UTC_TIMESTAMP() AND (r.review_due_at IS NULL OR r.review_due_at>UTC_TIMESTAMP()) AND (r.expires_at IS NULL OR r.expires_at>UTC_TIMESTAMP()) AND EXISTS(SELECT 1 FROM ua_article_sources s WHERE s.article_id=r.article_id AND s.revision=r.revision AND s.verified_at IS NOT NULL AND s.verified_at<=UTC_TIMESTAMP())";
    $args=[$language];if($category!==''){$sql.=' AND a.category_id=?';$args[]=$category;}if($slug!==''){$sql.=' AND a.slug=?';$args[]=$slug;}if($audience!=='all'){$sql.=" AND a.audience IN ('all',?) AND c.audience IN ('all',?)";$args[]=$audience;$args[]=$audience;}
    $sql.=' ORDER BY a.id DESC LIMIT 51 OFFSET '.(($page-1)*50);$st=$db->prepare($sql);$st->execute($args);$items=$st->fetchAll();$more=count($items)>50;if($more)array_pop($items);
    $source=$db->prepare('SELECT name,url,verified_at FROM ua_article_sources WHERE article_id=? AND revision=? AND verified_at IS NOT NULL AND verified_at<=UTC_TIMESTAMP() ORDER BY source_order');
    $public=[];foreach($items as $item){$source->execute([$item['id'],$item['revision']]);$item['sources']=array_values(array_filter($source->fetchAll(),fn($s)=>filter_var($s['url'],FILTER_VALIDATE_URL)&&str_starts_with($s['url'],'https://')));if(!$item['sources'])continue;unset($item['id']);$public[]=$item;}
    if($slug!==''&&!$public){http_response_code(404);echo '{"error":"article_not_found"}';exit;}
    echo json_encode(['version'=>'1','language'=>$language,'data_source'=>'mysql','page'=>$page,'has_more'=>$more,'items'=>$public],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(503);echo '{"error":"articles_unavailable"}';}
