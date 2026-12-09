<?php
declare(strict_types=1);
// Execute the actual webhook module-loading block, not individual isolated imports.
// No production config, token, network call, or scheduler is used.
$privateRoot=dirname(__DIR__);
$cfg=[];$src=file_get_contents($privateRoot.'/public/webhook.php');
$a=strpos($src,"require_once \$privateRoot.'/src/catalog.php';");
$b=strpos($src,'$update=[];',$a===false?0:$a);
if($a===false||$b===false||$b<=$a)throw new RuntimeException('webhook bootstrap block missing');
$block=substr($src,$a,$b-$a);
$block=str_replace('__DIR__',var_export($privateRoot.'/public',true),$block);
eval($block);
eval($block); // re-entry must not redeclare feedback or any other function
foreach(['catalog','uaNativeGuideResult','uaFbPlusMenu','uaFeedbackWords','uaExtraLocale','uaAiButton'] as $fn)if(!function_exists($fn))throw new RuntimeException('Missing '.$fn);
// Use the real menu labels and routing on top of the actual combined imports.
foreach([['function botWords(','function botAppButton('],['function uaPublicMenuLabels(','function uaPublicArchiveReply('],['function uaKeyboardWords(','function configureAppMenu(']] as [$from,$to]){
 $a=strpos($src,$from);$b=strpos($src,$to,$a===false?0:$a);
 if($a===false||$b===false||$b<=$a)throw new RuntimeException('menu fixture range missing: '.$from);
 eval(substr($src,$a,$b-$a));
}
foreach(PUBLIC_LANGUAGES as $locale){
 $labels=menuLabels($locale);
 foreach(['help','dailyfacts','dailyoffers','dailycalendar','dailynotices','allguides','toolkit','latest','scholarships','feedback'] as $id){
  if(menuRoute($labels[$id],$locale)!==[$locale,$id])throw new RuntimeException('menu routing '.$locale.' '.$id);
 }
}
function uaCommunityLinks(): array {return ['group'=>'https://t.me/fixture'];}
$miniAppUrl='https://uniatlas.elahimiavagh.com/';
$a=strpos($src,'function uaReplyMenuRows(');$b=strpos($src,'function uaHideReplyKeyboard(',$a);
if($a===false||$b===false)throw new RuntimeException('keyboard fixture missing');
eval(substr($src,$a,$b-$a));
foreach(PUBLIC_LANGUAGES as $locale){
 $rows=uaReplyMenuRows($locale);$labels=menuLabels($locale);
 if(end($rows)!==[['text'=>$labels['feedback']]])throw new RuntimeException('feedback must be last');
 $flat=array_merge(...$rows);$texts=array_column($flat,'text');
 foreach(['dailyfacts','dailyoffers','language','help','hidemenu','web','feedback'] as $id)if(!in_array($labels[$id],$texts,true))throw new RuntimeException('missing keyboard row '.$id);
 foreach($flat as $button)if(isset($button['callback_data']))throw new RuntimeException('callback in reply keyboard');
 if(menuRoute($labels['hidemenu'],$locale)!==[$locale,'hidemenu'])throw new RuntimeException('hide route');
}
echo "Webhook combined bootstrap and actual menu routing passed\n";
