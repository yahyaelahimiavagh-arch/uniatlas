<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/src/feedback.php';
$root=dirname(__DIR__);if(basename($root)!=='uniatlas_private'){fwrite(STDERR,"Run from deployed private project directory.\n");exit(2);}
$action=$argv[1]??'list';$ref=strtoupper($argv[2]??'');
if(!in_array($action,['list','delete','prune'],true)||($action==='delete'&&!preg_match('/^[A-F0-9]{16}$/D',$ref))){fwrite(STDERR,"Usage: php tools/ua-feedback-inbox.php [list|prune|delete REFERENCE]\n");exit(2);}
try{
 $result=uaFeedbackInbox($root,static function(array &$rows)use($action,$ref){
   if($action==='delete'){$n=count($rows);$rows=array_values(array_filter($rows,static fn($r)=>($r['ref']??null)!==$ref));return ['deleted'=>$n-count($rows)];}
   return $action==='list'?$rows:['remaining'=>count($rows)];
 },time());
 echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";
}catch(Throwable $e){fwrite(STDERR,"Feedback inbox unavailable.\n");exit(1);}
