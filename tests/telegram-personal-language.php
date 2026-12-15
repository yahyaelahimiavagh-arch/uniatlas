<?php
declare(strict_types=1);
// Exercise the actual isolated group-language handler without network or credentials.
$src=file_get_contents(__DIR__.'/../public/webhook.php');
$a=strpos($src,'function uaPersonalLanguageKey(');
$b=strpos($src,'function uaGroupMiniApp(',$a===false?0:$a);
if($a===false||$b===false||$b<=$a)throw new RuntimeException('Missing personal language helpers');
eval(substr($src,$a,$b-$a));
function expect(bool $ok,string $name):void{if(!$ok)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
function uaFactDay():string{return '2026-12-15';}
function uaFactPool(bool $opportunity,string $locale):array{return [['id'=>'one','checked'=>'2026-12-06','translations'=>[$locale=>'Text '.$locale]],['id'=>'two','checked'=>'2026-12-06','translations'=>[$locale=>'Other '.$locale]]];}
function uaFactEligible(array $pool,string $locale,string $audience,string $day,bool $opportunity):array{return $pool;}
function uaNoticeItems(string $locale,string $audience,string $day):array{return uaFactPool(false,$locale);}
function uaCalendarItems(string $locale,string $audience,string $day):array{return uaFactPool(false,$locale);}
function uaFactPayload(array $x,string $locale,int $chat,?int $thread,bool $opportunity):array{return ['chat_id'=>$chat,'text'=>$x['translations'][$locale],'reply_markup'=>['inline_keyboard'=>[]]];}
function uaNoticePayload(array $items,string $locale,int $chat,?int $thread):array{return ['chat_id'=>$chat,'text'=>implode('|',array_column(array_column($items,'translations'),$locale)),'reply_markup'=>['inline_keyboard'=>[]]];}
function uaCalendarPayload(array $items,string $locale,string $day,int $chat,?int $thread):array{return uaNoticePayload($items,$locale,$chat,$thread);}
function uaProductionDiscussion(array $x,string $locale,bool $opportunity):string{return 'Discussion '.$locale;}
$chat=-1001234567890;$user=42;$item=uaFactPool(false,'tr')[0];
$p=['chat_id'=>$chat,'text'=>'Public TR','reply_markup'=>['inline_keyboard'=>[[['text'=>'Source','url'=>'https://example.org']]]]];
$q=uaPersonalLanguageButtons($p,'f',[$item],'tr');
$row=$q['reply_markup']['inline_keyboard'][1];
expect(count($row)===5&&$q['text']===$p['text']&&$q['reply_markup']['inline_keyboard'][0]===$p['reply_markup']['inline_keyboard'][0],'five languages, public text and links intact');
foreach($row as $btn)expect(strlen($btn['callback_data'])<=64,'callback size');
expect(uaPersonalLanguageButtons(['chat_id'=>42],'f',[$item],'tr')===['chat_id'=>42],'private chat unchanged');
$c=['id'=>'cb1','data'=>$row[1]['callback_data'],'from'=>['id'=>$user,'is_bot'=>false],'message'=>['chat'=>['id'=>$chat,'type'=>'supergroup']]];
$calls=[];$send=function($method,$payload)use(&$calls){$calls[]=[$method,$payload];};
expect(uaPersonalLanguageCallback($c,$send),'callback handled');
expect(array_column($calls,0)===['sendMessage','answerCallbackQuery'],'ephemeral send then ack only');
expect($calls[0][1]['text']==='Text en'&&$calls[0][1]['ephemeral_message_parameters']===['callback_query_id'=>'cb1','replace_callback_query_message'=>true],'same-post private English overlay');
$c['id']='cb2';$c['data']=$row[2]['callback_data'];$c['message']['receiver_user']=['id'=>$user];$c['message']['ephemeral_message_id']=100;
$calls=[];uaPersonalLanguageCallback($c,$send);
expect(array_column($calls,0)===['editEphemeralMessageText','answerCallbackQuery']&&$calls[0][1]['receiver_user_id']===$user&&$calls[0][1]['ephemeral_message_id']===100&&$calls[0][1]['text']==='Text fa','personal overlay language switch');
$c['from']['id']=43;$calls=[];uaPersonalLanguageCallback($c,$send);
expect(array_column($calls,0)===['answerCallbackQuery']&&$calls[0][1]['show_alert']===true,'recipient mismatch never edits or sends');
unset($c['message']['receiver_user'],$c['message']['ephemeral_message_id']);
$c['data']='ual:f:en:000000000000';$calls=[];uaPersonalLanguageCallback($c,$send);
expect(array_column($calls,0)===['answerCallbackQuery'],'missing translation never publishes');
$c['data']='unrelated';$calls=[];expect(!uaPersonalLanguageCallback($c,$send)&&!$calls,'other callbacks unaffected');
$items=array_reverse(uaNoticeItems('tr','all',uaFactDay()));$q=uaPersonalLanguageButtons($p,'n',$items,'tr');
$c['data']=$q['reply_markup']['inline_keyboard'][1][1]['callback_data'];$calls=[];uaPersonalLanguageCallback($c,$send);
expect($calls[0][1]['text']==='Other en|Text en','digest preserves exact entries and order');
