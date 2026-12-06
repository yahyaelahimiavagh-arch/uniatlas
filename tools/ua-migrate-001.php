<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');umask(0077);
$root=dirname(__DIR__);$result=$root.'/ua-migration-result.json';
$status=['migration'=>'001-foundation','status'=>'starting','checked_at'=>gmdate('c')];$db=null;$lock=false;$stage='config';
try{
    $cfg=require $root.'/db-config.php';
    if(!is_array($cfg)||!is_string($cfg['database']??null)||!str_ends_with($cfg['database'],'_uniatlas')||($cfg['host']??'')!=='localhost')throw new RuntimeException('invalid_target');
    $stage='connection';
    $db=new PDO('mysql:host=localhost;dbname='.$cfg['database'].';charset=utf8mb4',$cfg['username'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    if($db->query('SELECT DATABASE()')->fetchColumn()!==$cfg['database'])throw new RuntimeException('wrong_database');
    $db->exec("SET time_zone = '+00:00'");
    $stage='lock';$lock=$db->query("SELECT GET_LOCK('uniatlas_migration_001',0)")->fetchColumn()==1;
    if(!$lock)throw new RuntimeException('busy');
    $stage='schema';$sql=file_get_contents($root.'/migrations/001-foundation.sql');if($sql===false)throw new RuntimeException('missing_schema');
    foreach(explode(';',$sql) as $stmt){if(trim($stmt)!=='')$db->exec($stmt);}
    $done=$db->query("SELECT version FROM ua_migrations WHERE version='001-foundation'")->fetchColumn()!==false;
    if(!$done){
        $stage='seed';$items=json_decode((string)file_get_contents($root.'/data/catalog.json'),true,512,JSON_THROW_ON_ERROR);
        if(!is_array($items)||count($items)!==13)throw new RuntimeException('invalid_seed');
        $db->beginTransaction();
        $cat=$db->prepare('INSERT INTO ua_categories(id,icon,audience,sort_order,review_status) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id');
        $tr=$db->prepare('INSERT INTO ua_category_translations(category_id,locale,title) VALUES(?,?,?) ON DUPLICATE KEY UPDATE title=title');
        $src=$db->prepare('INSERT INTO ua_sources(category_id,name,url,sort_order) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE id=id');
        foreach($items as $i=>$item){
            $cat->execute([$item['id'],$item['icon'],$item['audience'],$i+1,'unverified_directory']);
            foreach(['tr','en','fa','ar'] as $locale)$tr->execute([$item['id'],$locale,$item['title'][$locale]]);
            foreach($item['sources'] as $j=>$source)$src->execute([$item['id'],$source['name'],$source['url'],$j+1]);
        }
        if((int)$db->query('SELECT COUNT(*) FROM ua_categories')->fetchColumn()!==13||(int)$db->query('SELECT COUNT(*) FROM ua_category_translations')->fetchColumn()!==52)throw new RuntimeException('seed_count_mismatch');
        $db->exec("INSERT INTO ua_migrations(version) VALUES('001-foundation')");$db->commit();
    }
    $stage='verify';foreach(['categories','category_translations','sources','articles'] as $table)$status[$table]=(int)$db->query('SELECT COUNT(*) FROM ua_'.$table)->fetchColumn();
    $status['status']=$done?'already_applied':'ok';
}catch(Throwable $e){if($db instanceof PDO&&$db->inTransaction())$db->rollBack();$status['status']='failed';$status['stage']=$stage;}
finally{if($lock&&$db instanceof PDO){try{$db->query("SELECT RELEASE_LOCK('uniatlas_migration_001')");}catch(Throwable $ignored){}}}
file_put_contents($result,json_encode($status,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n",LOCK_EX);@chmod($result,0600);
echo $status['status'].PHP_EOL;exit(in_array($status['status'],['ok','already_applied'],true)?0:1);
