<?php
declare(strict_types=1);
require __DIR__.'/../src/studio-review.php';
function ck(bool $ok,string $name):void{if(!$ok)throw new RuntimeException($name);}
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=ua_student_ci_fixture;charset=utf8mb4','ua_fixture','ci-fixture-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec("CREATE TEMPORARY TABLE ua_categories(id VARCHAR(50) PRIMARY KEY,audience VARCHAR(20),enabled INT)");
$db->exec("CREATE TEMPORARY TABLE ua_articles(id INT PRIMARY KEY,slug VARCHAR(100),status VARCHAR(20),published_revision INT NULL,audience VARCHAR(20),category_id VARCHAR(50))");
$db->exec("CREATE TEMPORARY TABLE ua_article_revisions(article_id INT,revision INT,verified_at DATETIME NULL,review_due_at DATETIME NULL,expires_at DATETIME NULL,PRIMARY KEY(article_id,revision))");
$db->exec("CREATE TEMPORARY TABLE ua_article_translations(article_id INT,revision INT,locale VARCHAR(8),title TEXT,summary TEXT,body TEXT,review_status VARCHAR(20))");
$db->exec("CREATE TEMPORARY TABLE ua_article_sources(article_id INT,revision INT,source_order INT,name TEXT,url TEXT,verified_at DATETIME NULL)");
$db->exec("INSERT INTO ua_categories VALUES('study','all',1)");
$add=$db->prepare("INSERT INTO ua_articles VALUES(?,?,?,NULL,'all','study')");
foreach([1=>['one','review'],2=>['two','review'],3=>['incomplete','review'],4=>['private-draft','draft'],5=>['test-studio','review'],6=>['expired','review']] as $id=>$x){
    $add->execute([$id,$x[0],$x[1]]);
    $db->exec("INSERT INTO ua_article_revisions VALUES($id,1,NULL,NULL,".($id===6?"'2000-01-01'":"NULL").")");
    foreach($id===3?['tr']:['tr','en','fa','ar'] as $locale)$db->exec("INSERT INTO ua_article_translations VALUES($id,1,'$locale','Title','Summary','Body','draft')");
    $db->exec("INSERT INTO ua_article_sources VALUES($id,1,1,'Official','https://example.gov.tr/test',NULL)");
}
$batch=studioBulkCandidates($db);ck(count($batch)===4,'scope');
$post=['review_days'=>'30','bulk_version'=>studioBulkVersion($batch),'confirm_bulk'=>'yes'];
try{studioPublishAll($db,array_replace($post,['confirm_bulk'=>'no']));throw new RuntimeException('missing confirmation accepted');}catch(InvalidArgumentException $e){}
try{studioPublishAll($db,array_replace($post,['bulk_version'=>str_repeat('0',64)]));throw new RuntimeException('stale snapshot accepted');}catch(InvalidArgumentException $e){}
$r=studioPublishAll($db,$post);ck($r['published']===2&&count($r['skipped'])===2&&!$r['interrupted'],'bulk counts');
ck($db->query("SELECT COUNT(*) FROM ua_articles WHERE status='published'")->fetchColumn()==2,'published status');
ck($db->query("SELECT COUNT(*) FROM ua_article_sources WHERE verified_at IS NOT NULL")->fetchColumn()==2,'source rollback on expiry');
ck($db->query("SELECT status FROM ua_articles WHERE id=4")->fetchColumn()==='draft','private draft unchanged');
try{studioPublishAll($db,$post);throw new RuntimeException('replay accepted');}catch(InvalidArgumentException $e){}
echo "Studio bulk publication MySQL fixtures passed\n";
