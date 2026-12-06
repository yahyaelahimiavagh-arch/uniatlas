<?php
declare(strict_types=1);
$src=file_get_contents(__DIR__.'/../public/webhook.php');
$a=strpos($src,'function uaPublicArchiveReply(');$b=strpos($src,'function uaPublicArchive(');
if($a===false||$b===false||$b<=$a)throw new RuntimeException('missing reply helper');
eval(substr($src,$a,$b-$a));
function expect($ok,string $name):void{if(!$ok)throw new RuntimeException($name);echo "PASS $name\n";}
$sent=[];$send=function($method,$payload)use(&$sent){$sent[]=[$method,$payload];};
$p=['chat_id'=>123,'text'=>'2 / 4','reply_markup'=>['inline_keyboard'=>[[['text'=>'Next','callback_data'=>'list:allguides:en:2']]]]];
uaPublicArchiveReply($p,null,$send);expect($sent===[['sendMessage',$p]],'initial archive sends one message');
$sent=[];uaPublicArchiveReply($p,42,$send);expect($sent===[['editMessageText',$p+['message_id'=>42]]],'pagination edits exact message and keyboard');
$sent=[];uaPublicArchiveReply($p,0,$send);expect(!$sent,'invalid message id ignored');
$send=function($method,$payload)use(&$sent){$sent[]=$method;throw new RuntimeException('not modified',400);};
uaPublicArchiveReply($p,42,$send);expect($sent===['editMessageText'],'no duplicate send on edit rejection');
$sent=[];$send=function($method,$payload)use(&$sent){$sent[]=$method;throw new RuntimeException('network error',500);};
try{uaPublicArchiveReply($p,42,$send);throw new LogicException('expected failure');}catch(RuntimeException $e){expect($e->getCode()===500&&$sent===['editMessageText'],'network failure does not send new message');}
