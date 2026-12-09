<?php
declare(strict_types=1);
require __DIR__.'/../src/catalog.php';
$src=file_get_contents(__DIR__.'/../public/webhook.php');
function uaPublicMenuLabels(string $locale): array {return ['dailyfacts'=>$locale==='ru'?'Факты':'Facts'];}
function menuLabels(string $locale): array {return uaPublicMenuLabels($locale)+['language'=>$locale==='ru'?'Язык':'Language'];}
$a=strpos($src,'function menuRoute(');$z=strpos($src,'function configureAppMenu(',$a);
if($a===false||$z===false||$z<=$a)throw new RuntimeException('Missing menu route');
eval(substr($src,$a,$z-$a));
function ok($condition,$message){if(!$condition)throw new RuntimeException($message);}
ok(menuRoute('Facts','ru')===['ru','dailyfacts'],'stale English keyboard uses selected Russian');
ok(menuRoute('Факты','en')===['en','dailyfacts'],'stale Russian keyboard uses selected English');
ok(menuRoute('Language','ru')===['ru','language'],'language picker reachable');
ok(menuRoute('invalid','ru')===null,'unknown text ignored');
echo "Localized keyboard routing OK\n";

$a=strpos($src,'function uaRefreshKeyboard(');$z=strpos($src,'function uaInlineMenu(',$a);
if($a===false||$z===false||$z<=$a)throw new RuntimeException('Missing refresh function');
eval(substr($src,$a,$z-$a));
foreach(PUBLIC_LANGUAGES as $locale){
    $calls=[];
    uaRefreshKeyboard(123,$locale,static function($method,$payload)use(&$calls){$calls[]=[$method,$payload];});
    ok(count($calls)===1&&$calls[0][0]==='sendMessage'&&$calls[0][1]['chat_id']===123&&$calls[0][1]['reply_markup']===['remove_keyboard'=>true],'Remove old keyboard '.$locale);
    if($locale==='ru')ok(preg_match('/\\p{Cyrillic}/u',$calls[0][1]['text'])===1,'Russian refresh notice');
}
uaRefreshKeyboard(123,'ru',static function(){throw new RuntimeException('mock delivery failure');});
$a=strpos($src,'function sendMenu(');$z=strpos($src,'function uaRussianMenu(',$a);$menu=substr($src,$a,$z-$a);
ok(str_contains($menu,"'is_persistent'=>false,'one_time_keyboard'=>true"),'hideable single-use keyboard');
ok(!str_contains($menu,"'is_persistent'=>true"),'no persistent keyboard');
ok(strpos($menu,'uaRefreshKeyboard($chat,$locale')<strpos($menu,"'is_persistent'=>false"),'remove old keyboard before replacement');
ok(str_contains($src,'hidemenu')&&str_contains($src,"'remove_keyboard'=>true"),'explicit hide command');
ok(str_contains($src,"uaRefreshKeyboard(\$chat,\$preferred,'telegram');uaInlineMenu(\$chat,\$preferred);"),'inline alternative removes old keyboard');
ok(str_contains($menu,'uaInlineMenu($chat,$locale)'),'inline fallback');
ok(str_contains($src,'/menuinline')&&str_contains($src,'uanav:'),'inline navigation');
echo "Keyboard refresh tests passed\n";
