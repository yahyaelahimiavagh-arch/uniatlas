<?php
require __DIR__.'/../src/catalog.php';
function check($ok,$name){if(!$ok){fwrite(STDERR,"FAIL $name\n");exit(1);}echo "PASS $name\n";}
foreach(PUBLIC_LANGUAGES as $l){$items=catalog($l);check(count($items)===13,"$l catalog");check(is_string($items[0]['title'])&&$items[0]['title']!=='',"$l title");}
check(count(catalog('tr','local'))===12,'local filter');
check(catalog('fa','all','اقامت')[0]['id']==='residence','Persian search');
check(catalog('ar','all','المتاحف')[0]['id']==='museums','Arabic search');
check(catalog('en','all','İETT')[0]['id']==='transport','source search');
check(lang('invalid')==='tr','locale fallback');
check(count(catalog('en','all','no_such_topic'))===0,'empty search');
foreach(catalog() as $i){check($i['review_status']==='unverified_directory'&&$i['last_verified_at']===null,'unverified '.$i['id']);}

check(catalog('ru','all','УНИВЕРСИТЕТЫ')[0]['id']==='universities','Cyrillic search');
check(uaPublicLocale('ru')==='ru'&&lang('ru')==='tr','public locale does not change existing DB schema');
