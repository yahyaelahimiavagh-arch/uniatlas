<?php
declare(strict_types=1);
require __DIR__.'/../public/guide-feed.php';
$root=dirname(__DIR__);
function checkRu(bool $ok,string $message): void { if(!$ok)throw new RuntimeException($message); }
$guides=uaPublicGuideBundle();
checkRu(count($guides)===60,'Expected 60 source guides');
foreach($guides as $g){
    $t=$g['translations']['ru']??[];
    foreach(['title','summary','body'] as $key)checkRu(is_string($t[$key]??null)&&trim($t[$key])!==''&&preg_match('/\\p{Cyrillic}/u',$t[$key])===1,'Missing Russian guide '.$g['slug'].' '.$key);
    checkRu(($g['translation_review_ru']??'')==='approved','Russian translation reviewed');
    checkRu(count($g['sources']??[])>0,'Missing source');
}
checkRu(count(uaPublicGuides('ru','','','all','2026-12-07'))===60,'All 60 Russian translations are available during source validity');
$draft=json_decode(file_get_contents($root.'/content-review/ru-feed-translations.json'),true,512,JSON_THROW_ON_ERROR);
checkRu(($draft['review_status']??null)==='approved','Feed review gate');
foreach(['facts'=>'student-facts.json','opportunities'=>'student-opportunities.json','notices'=>'official-notices.json','calendar'=>'student-calendar.json'] as $kind=>$file){
    $rows=json_decode(file_get_contents($root.'/data/'.$file),true,512,JSON_THROW_ON_ERROR);
    if($kind==='facts')checkRu(count($rows)===90,'90 fact records');
    if($kind==='opportunities')checkRu(count($rows)===60,'60 opportunity records');
    if($kind==='notices')$rows=$rows['items'];
    checkRu(count($rows)===count($draft[$kind]),'Coverage mismatch '.$kind);
    foreach($rows as $x){
        $d=$draft[$kind][$x['id']]??null;
        checkRu(is_array($d)&&$d['source']===$x['url']&&$d['source_text']===$x['translations']['en']&&preg_match('/\\p{Cyrillic}/u',$d['text'])===1,'Stale or missing translation '.$x['id']);
        checkRu(($x['ru_review']??'')==='approved'&&$x['translations']['ru']===$d['text'],'Integrated reviewed translation '.$x['id']);
        if(isset($x['details']))checkRu(!empty($d['details'])&&$x['details']['ru']===$d['details'],'Missing details '.$x['id']);
    }
}
$ui=json_decode(file_get_contents($root.'/content-review/ru-core-ui.json'),true,512,JSON_THROW_ON_ERROR);
checkRu(count($ui['dictionaries'])===10,'Core UI coverage');
$total=0;foreach(['facts','opportunities','notices','calendar'] as $kind)$total+=count($draft[$kind]);
echo "Russian staging coverage: 60 guides, ".$total." discovery records, 10 UI dictionaries; translation review and source-validity gates retained.\n";
