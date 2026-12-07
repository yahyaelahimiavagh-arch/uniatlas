<?php
declare(strict_types=1);
const LANGUAGES = ['tr', 'en', 'fa', 'ar'];
function lang(string $input): string { return in_array($input, LANGUAGES, true) ? $input : 'tr'; }
const PUBLIC_LANGUAGES = ['tr','en','fa','ar','ru'];
function uaPublicLocale(string $input): string { return in_array($input,PUBLIC_LANGUAGES,true)?$input:'tr'; }
function uaRussianCategoryTitles(): array { return ['residence'=>'ВНЖ и регистрация адреса','transport'=>'Транспорт и Istanbulkart','health'=>'Здоровье и страхование','benefits'=>'Студенческие возможности','museums'=>'Музеи и знакомство со Стамбулом','courses'=>'Бесплатные курсы','events'=>'Мероприятия','universities'=>'Университеты','career'=>'Работа и стажировки','rights'=>'Права студентов и потребителей','community'=>'Сообщество и волонтёрство','living'=>'Расходы на жизнь и документы','scholarships'=>'Стипендии и общежития']; }
function uaDatabase(): PDO {
    static $db=null;
    if($db instanceof PDO)return $db;
    $cfg=require __DIR__.'/../db-config.php';
    if(!is_array($cfg)||($cfg['host']??'')!=='localhost'||!is_string($cfg['database']??null)||!str_ends_with($cfg['database'],'_uniatlas'))throw new RuntimeException('invalid_database_config');
    $candidate=new PDO('mysql:host=localhost;dbname='.$cfg['database'].';charset=utf8mb4',$cfg['username'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $candidate->exec("SET time_zone = '+00:00'");
    if($candidate->query("SELECT version FROM ua_migrations WHERE version='001-foundation'")->fetchColumn()===false)throw new RuntimeException('migration_missing');
    return $db=$candidate;
}
function uaCatalogSource(): string { return $GLOBALS['ua_catalog_source']??'unknown'; }
function uaDatabaseCatalog(PDO $db): array {
    $items=[];
    foreach($db->query('SELECT id,icon,audience,review_status,last_verified_at FROM ua_categories WHERE enabled=1 ORDER BY sort_order,id') as $row){$row['title']=[];$row['sources']=[];$items[$row['id']]=$row;}
    foreach($db->query('SELECT category_id,locale,title FROM ua_category_translations') as $row){if(isset($items[$row['category_id']]))$items[$row['category_id']]['title'][$row['locale']]=$row['title'];}
    foreach($db->query('SELECT category_id,name,url FROM ua_sources ORDER BY category_id,sort_order') as $row){if(isset($items[$row['category_id']])&&filter_var($row['url'],FILTER_VALIDATE_URL)&&str_starts_with($row['url'],'https://'))$items[$row['category_id']]['sources'][]=['name'=>$row['name'],'url'=>$row['url']];}
    foreach($items as $item){foreach(LANGUAGES as $locale){if(!isset($item['title'][$locale])||trim($item['title'][$locale])==='')throw new RuntimeException('translation_missing');}}
    return array_values($items);
}
function uaCatalogItems(): array {
    static $items=null;
    if($items!==null)return $items;
    if(is_readable(__DIR__.'/../db-config.php')){
        try{$items=uaDatabaseCatalog(uaDatabase());$GLOBALS['ua_catalog_source']='mysql';return $items;}
        catch(Throwable $e){error_log('UniAtlas catalog database unavailable');}
    }
    $GLOBALS['ua_catalog_source']='json_fallback';
    return $items=json_decode(file_get_contents(__DIR__.'/../data/catalog.json'),true,512,JSON_THROW_ON_ERROR);
}
function catalog(string $language='tr', string $audience='all', string $query=''): array {
    $language=uaPublicLocale($language);$items=uaCatalogItems();$query=trim($query);
    if(preg_match('/^.{0,100}/us',$query,$match)!==1)$query='';else $query=$match[0];
    $result=[];
    foreach($items as $item){
        if($audience==='local'&&$item['audience']==='international')continue;
        if($audience==='international'&&$item['audience']==='local')continue;
        $ru=$item['title']['ru']??uaRussianCategoryTitles()[$item['id']]??null;if($ru!==null)$item['title']['ru']=$ru;
        if(!isset($item['title'][$language]))continue;
        $haystack=implode(' ',array_merge([$item['id']],array_values($item['title']),array_column($item['sources'],'name'),$language==='ru'?['Стамбул','Стамбульский']:[]));
        if($query!==''&&preg_match('/'.preg_quote($query,'/').'/iu',$haystack)!==1)continue;
        $item['title']=$item['title'][$language];$result[]=$item;
    }
    return $result;
}
