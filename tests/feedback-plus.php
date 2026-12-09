<?php
declare(strict_types=1);
require __DIR__.'/../src/feedback-plus.php';
function ck($v,$s){if(!$v)throw new RuntimeException($s);}
$root=sys_get_temp_dir().'/ua-fbp-'.bin2hex(random_bytes(8));mkdir($root,0700);$t=1800000000;$s='fixture-only';
try{
foreach(['fa','tr','en','ar','ru'] as $l){
 ck(count(uaFbPlusMenu($l)['reply_markup']['inline_keyboard'])===9,'menu');ck(count(uaFbPlusVoteMenu($l)['reply_markup']['inline_keyboard'])===4,'votes');
 $m=['chat'=>['type'=>'private','id'=>10],'from'=>['id'=>10],'reply_to_message'=>['from'=>['is_bot'=>true,'username'=>'UniAtlasBot'],'date'=>$t,'text'=>uaFbPlusPrompt($l,'correction','guide-test')]];
 ck(uaFbPlusReply($m,$t)===[$l,'correction','guide-test'],'article context');$m['chat']['type']='group';ck(uaFbPlusReply($m,$t)===null,'private only');
}
$r=uaFbPlusRecord($root,'en','bug','Caption',1,$s,10,$t,'ABC_file_123');ck($r&&$r['new'],'photo record');$ref=$r['ref'];
ck(uaFbPlusRecord($root,'en','bug','Caption',1,$s,10,$t)['new']===false,'dedup');
ck(uaFbPlusTrack($root,$ref,$s,11,$t)===null,'other user denied');
ck(uaFbPlusAdminUpdate($root,$ref,'resolved','Fixed',$t),'admin update');
ck(uaFbPlusTrack($root,$ref,$s,10,$t)===['status'=>'resolved','answer'=>'Fixed'],'owner tracking');
ck(uaFbPlusAllowedAdmin(['chat'=>['id'=>10,'type'=>'private'],'from'=>['id'=>10]],10),'admin');ck(!uaFbPlusAllowedAdmin(['chat'=>['id'=>10,'type'=>'group'],'from'=>['id'=>10]],10),'group denied');
ck(uaFbPlusVote($root,$s,10,'planner',$t)['planner']===1,'vote');$v=uaFbPlusVote($root,$s,10,'maps',$t);ck($v['planner']===0&&$v['maps']===1,'replacement');
ck(uaFbPlusArticleUrl(str_repeat('a',55))!==null&&uaFbPlusArticleUrl(str_repeat('a',56))===null,'deep link bound');
ck(uaFbPlusTrack($root,$ref,$s,10,$t+31*86400)===null,'expiry');
echo "Feedback Plus fixtures passed\n";
}finally{foreach(glob($root.'/feedback-votes/*')?:[] as $p)unlink($p);if(is_dir($root.'/feedback-votes'))rmdir($root.'/feedback-votes');foreach(glob($root.'/*')?:[] as $p)unlink($p);rmdir($root);}
