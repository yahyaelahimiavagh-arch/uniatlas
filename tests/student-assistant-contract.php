<?php
declare(strict_types=1);
require_once __DIR__.'/../src/student-assistant-contract.php';
function assistant_check(bool $value,string $label):void {if(!$value)throw new RuntimeException($label);}
$root=dirname(__DIR__);
$journey=json_decode(file_get_contents($root.'/public/assets/student-journey.json'),true,512,JSON_THROW_ON_ERROR);
preg_match('/^const UA_PREFERRED_SOURCES=(.+);$/m',file_get_contents($root.'/public/assets/app.js'),$m);
$directory=json_decode($m[1],true,512,JSON_THROW_ON_ERROR);
$items=[];foreach($journey['sections'] as $section)foreach($section['items'] as $item)$items[]=$item['id'];
$sources=array_column($directory['records'],'id');
require_once __DIR__.'/../src/student-assistant-store.php';
sort($items,SORT_STRING);sort($sources,SORT_STRING);
assistant_check(ua_assistant_catalog()===['items'=>$items,'sources'=>$sources],'server catalog matches public content');
$empty=['version'=>1,'completed'=>[],'preferred'=>[],'preferred_only'=>false];
assistant_check(ua_assistant_normalize($empty,$items,$sources)===$empty,'empty');
$valid=array_replace($empty,['completed'=>[$items[1],$items[0]],'preferred'=>[$sources[1],$sources[0]],'preferred_only'=>true]);
$canonical=ua_assistant_normalize($valid,$items,$sources);
assistant_check($canonical!==null&&$canonical['preferred_only']===true,'valid');
assistant_check(ua_assistant_normalize($canonical,$items,$sources)===$canonical,'idempotent');
foreach([
 array_replace($valid,['version'=>'1']),
 array_replace($valid,['completed'=>[$items[0],$items[0]]]),
 array_replace($valid,['preferred'=>['unknown-source']]),
 array_replace($valid,['completed'=>['passport-123456']]),
 array_replace($valid,['preferred_only'=>1]),
 array_replace($valid,['completed'=>['x'=>$items[0]]]),
 array_replace($valid,['completed'=>array_fill(0,129,$items[0])]),
 $valid+['account_id'=>'other'],
 $valid+['address'=>'fixture'],
] as $bad)assistant_check(ua_assistant_normalize($bad,$items,$sources)===null,'reject malformed');
$a=str_repeat('a',32);$b=str_repeat('b',32);
assistant_check(ua_assistant_revision_matches(null,null),'initial revision');
assistant_check(ua_assistant_revision_matches($a,$a),'matching revision');
assistant_check(!ua_assistant_revision_matches($a,$b)&&!ua_assistant_revision_matches(null,$a)&&!ua_assistant_revision_matches('bad','bad'),'conflict');
echo "Assistant snapshot contract fixtures passed.\n";

require_once __DIR__.'/../src/student-auth-pilot.php';
require_once __DIR__.'/../src/student-native-session.php';
$csrf=str_repeat('a',64);
$save=['action'=>'assistant_save','revision'=>null,'snapshot'=>$empty];
assistant_check(ua_student_pilot_parse(json_encode($save+['csrf'=>$csrf]))!==null,'web assistant save parser');
assistant_check(ua_student_pilot_parse(json_encode($save))===null,'web CSRF required');
assistant_check(ua_student_native_request(json_encode($save))!==null,'native assistant parser');
assistant_check(ua_student_native_request(json_encode($save+['csrf'=>$csrf]))===null,'native rejects browser CSRF');
assistant_check(ua_student_native_request(json_encode($save+['account_id'=>'other']))===null,'native rejects account selection');
assistant_check(ua_student_pilot_parse(json_encode(array_replace($save,['snapshot'=>null])+['csrf'=>$csrf]))===null,'web rejects ambiguous reset');
