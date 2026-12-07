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
