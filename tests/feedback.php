<?php
declare(strict_types=1);
require __DIR__.'/../src/feedback.php';
function fbOk($v,$why){if(!$v)throw new RuntimeException($why);}
$now=1800000000;$root=sys_get_temp_dir().'/ua-feedback-'.bin2hex(random_bytes(8));mkdir($root,0700);
try{
foreach(['fa','tr','en','ar','ru'] as $l){
 $menu=uaFeedbackMenu($l);fbOk(count($menu['reply_markup']['inline_keyboard'])===7,'six categories plus links');
 foreach(uaFeedbackKinds() as $k){
  $m=['chat'=>['id'=>123,'type'=>'private'],'from'=>['id'=>123],'reply_to_message'=>['from'=>['is_bot'=>true,'username'=>'UniAtlasBot'],'date'=>$now,'text'=>uaFeedbackPrompt($l,$k)]];
  fbOk(uaFeedbackReplyKind($m,$now)===[$l,$k],'reply routing');$m['chat']['type']='group';fbOk(uaFeedbackReplyKind($m,$now)===null,'group denied');$m['chat']['type']='private';$m['reply_to_message']['from']['username']='OtherBot';fbOk(uaFeedbackReplyKind($m,$now)===null,'other bot denied');
 }
}
$a=uaFeedbackRecord($root,'fa','bug','test bug',42,'fixture-secret',$now);fbOk(is_string($a),'receipt');
fbOk(uaFeedbackRecord($root,'fa','bug','test bug',42,'fixture-secret',$now)===$a,'retry dedup');
$rows=uaFeedbackInbox($root,static fn($r)=>$r,$now);fbOk(count($rows)===1&&!isset($rows[0]['chat_id'])&&$rows[0]['kind']==='bug','private record without raw identity');
fbOk((fileperms($root.'/feedback-inbox.json')&0777)===0600,'private mode');
fbOk(uaFeedbackRecord($root,'fa','bug','x',43,'fixture-secret',$now)===null,'short');
fbOk(uaFeedbackInbox($root,static fn($r)=>$r,$now+31*86400)===[],'expired');
$src=file_get_contents(__DIR__.'/../public/webhook.php');fbOk(str_contains($src,"\$rows[]=[['text'=>\$labels['feedback'],'callback_data'=>'uamn:nav:feedback']];"),'last keyboard row');fbOk(str_contains($src,'start=feedback'),'group private link');
echo "Feedback tests passed\n";
}finally{foreach(glob($root.'/*')?:[] as $p)unlink($p);rmdir($root);}
