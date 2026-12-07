<?php
declare(strict_types=1);
require __DIR__.'/../public/guide-feed.php';
require __DIR__.'/../src/native-telegram.php';
function ok($v,$label){if(!$v)throw new RuntimeException($label);echo "PASS $label\n";}
$day='2026-12-07';
foreach(['fa','en','tr','ar','ru'] as $l){
    $guides=uaNativeSearch('',$l,$day);ok(count($guides)===8,'bounded results '.$l);
    $g=$guides[0];$r=uaNativeGuideResult($g,$l,'https://example.org/guide');
    ok($r['id']===$g['slug']&&isset($r['reply_markup'])&&str_contains($r['input_message_content']['message_text'],$g['sources'][0]['url']),'source in result '.$l);
    $rich=uaNativeRich($g,$l);ok(str_contains($rich['html'],'<h2>')&&$rich['is_rtl']===in_array($l,['fa','ar'],true),'rich article '.$l);
    $widget=uaNativeBudget($l);ok(strlen($widget)<=32768&&strlen(gzcompress($widget,9))<=4096&&str_contains($widget,'addEventListener')&&!str_contains($widget,'fetch('),'bounded offline widget '.$l);
    $poll=uaNativePoll($l,false);$quiz=uaNativePoll($l,true);ok($poll['is_anonymous']&&count($poll['options'])===4&&$quiz['correct_option_ids']===[0],'poll and quiz '.$l);
}
ok(uaNativeSearch('zzzznotfound','fa',$day)===[],'no unrelated match');
ok(uaNativeSearch('','fa',$day,false)===[],'no empty guest result');
ok(uaNativeSearch('','fa','2027-02-01')===[],'expired guide excluded');
ok(count(uaNativeSearch('سیم کارت','fa',$day))>0,'Persian search');
ok(uaNativeSearch(str_repeat('x',513),'fa',$day)===[],'oversize input denied');
$dir=sys_get_temp_dir().'/ua-poll-'.bin2hex(random_bytes(8));mkdir($dir,0700);
try{ok(uaNativePollReserve($dir,-1000000000001,$day),'reserve');ok(!uaNativePollReserve($dir,-1000000000001,$day),'duplicate prevented');ok(uaNativePollReserve($dir,-1000000000001,'2026-12-08'),'next day');}finally{foreach(glob($dir.'/*')?:[] as $p)unlink($p);rmdir($dir);}

ok(uaNativeApiReason('Bad Request: INPUT_MEDIA_WIDGET_HTML_INVALID')==='INPUT_MEDIA_WIDGET_HTML_INVALID','safe widget error classification');
ok(uaNativeApiReason('Not Found')==='OTHER_API_ERROR','no unsupported inference');
ok(uaNativeApiReason('secret token 1234')==='OTHER_API_ERROR','never expose raw error');
foreach(['fa','tr','en','ar','ru'] as $l){
    $v=uaNativeBudgetKeyboard($l,[1,2,3,4],'https://example.org/budget');
    ok(str_contains($v['text'],'5,000')&&count($v['reply_markup']['inline_keyboard'])===6,'button budget '.$l);
    foreach($v['reply_markup']['inline_keyboard'] as $row)foreach($row as $b)if(isset($b['callback_data']))ok(strlen($b['callback_data'])<=64,'callback limit');
}
ok(uaNativeBudgetCallback('uab:fa:0:2:3:4:0:m')===['fa',[0,2,3,4]],'lower bound');
ok(uaNativeBudgetCallback('uab:fa:200:2:3:4:0:p')===['fa',[200,2,3,4]],'upper bound');
ok(uaNativeBudgetCallback('uab:fa:0:2:3:4:0:p')===['fa',[1,2,3,4]],'increment');
ok(uaNativeBudgetCallback('uab:fa:1:2:3:4:0:r')===['fa',[0,0,0,0]],'reset');
ok(uaNativeBudgetCallback('uab:fa:201:2:3:4:0:p')===null,'invalid state denied');

ok(uaNativeLocale('ru-RU')==='ru','Russian Telegram locale');
ok(count(uaNativeSearch('УНИВЕРСИТЕТ','ru',$day))>0,'Cyrillic native search');
ok(uaNativeBudgetCallback('uab:ru:0:2:3:4:0:p')===['ru',[1,2,3,4]],'Russian budget callback');
