<?php
declare(strict_types=1);
require __DIR__.'/../public/bot-cover.php';
function expect($ok,string $name):void{if(!$ok)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
$x=['id'=>'certificate','category'=>'universities','translations'=>['fa'=>'متن','tr'=>'Metin','en'=>'Text','ar'=>'نص']];
foreach(['fa','tr','en','ar'] as $l)expect(uaCoverMeta([$x],$l,'fact')['title']!==$x['translations'][$l],'short specific title '.$l);
expect(uaCoverMeta([$x+['priority'=>'urgent']], 'fa','notice')['variant']==='urgent','urgent badge');
expect(uaCoverMeta([$x,$x],'en','notice')['more']==='','no duplicate count on artwork');
expect(uaCoverMeta([['id'=>'mobile-lines','category'=>'rights','translations'=>['fa'=>'خطوط']]],'fa','fact')['motif']==='sim','SIM illustration overrides generic rights category');
expect(uaCoverMeta([['id'=>'mobile-lines','translations'=>['fa'=>'خطوط']]],'fa','fact')['title']==='سیم‌کارت‌های ثبت‌شده به نام شما','meaningful Persian headline');
expect(array_keys(uaCoverCapabilities('fa'))===['GD','FreeType','Font','cURL upload'],'renderer diagnostics expose capability names only');
expect(uaCoverVisual('سلام',true)!=='سلام'&&str_contains(uaCoverVisual('شماره ۱۲۳',true),'۱۲۳'),'RTL joining and numeric order');
expect(uaCoverCaptionFits('<b>'.str_repeat('آ',1024).'</b>'),'Persian character limit');
expect(!uaCoverCaptionFits(str_repeat('😀',513)),'emoji UTF-16 limit');
expect(!uaCoverCaptionFits(str_repeat('x',1025)),'long caption not truncated');
$p=['chat_id'=>-1000000000000,'message_thread_id'=>2,'text'=>'<b>متن</b>','parse_mode'=>'HTML','link_preview_options'=>['is_disabled'=>true],'reply_markup'=>['inline_keyboard'=>[[['text'=>'Source','url'=>'https://example.gov.tr/']]]]];
$sent=[];$send=static function($m,$p)use(&$sent){$sent[]=[$m,$p];};
uaCoverSend($p,[$x],'fa','fact',$send,static fn()=>null);
expect($sent===[['sendMessage',$p]],'render unavailable preserves all content');
$sent=[];$long=$p;$long['text']=str_repeat('x',1025);uaCoverSend($long,[$x],'fa','fact',$send,static function(){throw new RuntimeException('long text must not render');});
expect($sent===[['sendMessage',$long]],'long guide preserved');
if(class_exists('CURLFile')){
    $make=static function(){return tempnam(sys_get_temp_dir(),'ua-cover-test-');};
    $path=$make();$sent=[];uaCoverSend($p,[$x],'fa','fact',$send,static fn()=>$path);
    expect(count($sent)===1&&$sent[0][0]==='sendPhoto'&&$sent[0][1]['caption']===$p['text']&&$sent[0][1]['reply_markup']===$p['reply_markup']&&$sent[0][1]['message_thread_id']===2&&!file_exists($path),'photo, intact caption, topic, buttons and cleanup');
    $path=$make();$sent=[];$reject=static function($m,$p)use(&$sent){$sent[]=$m;if($m==='sendPhoto')throw new RuntimeException('rejected',400);};
    uaCoverSend($p,[$x],'fa','fact',$reject,static fn()=>$path);expect($sent===['sendPhoto','sendMessage']&&!file_exists($path),'definitive rejection fallback');
    $path=$make();$sent=[];$timeout=static function($m,$p)use(&$sent){$sent[]=$m;throw new RuntimeException('timeout',0);};
    try{uaCoverSend($p,[$x],'fa','fact',$timeout,static fn()=>$path);throw new LogicException('expected timeout');}catch(RuntimeException $e){expect($sent===['sendPhoto']&&!file_exists($path),'ambiguous delivery never retried');}
}else echo "SKIP multipart fixture: PHP curl unavailable\n";
if(function_exists('imagettftext')&&uaCoverFont(true)!==null&&class_exists('CURLFile')){
    foreach(['fa','ar','tr','en'] as $l){$path=uaCoverRender(uaCoverMeta([$x],$l,'fact'),static fn()=>null);expect(is_string($path)&&is_file($path),'render real JPEG '.$l);$size=getimagesize($path);expect($size[0]===1200&&$size[1]===675&&$size[2]===IMAGETYPE_JPEG,'JPEG dimensions '.$l);unlink($path);}
}else echo "SKIP real JPEG: requires GD/FreeType, DejaVu Sans and curl\n";

if(class_exists('CURLStringFile')){
    $sent=[];$records=json_decode(file_get_contents(__DIR__.'/../data/student-facts.json'),true,512,JSON_THROW_ON_ERROR);$real=array_values(array_filter($records,fn($a)=>$a['id']==='certificate'))[0];$meta=uaCoverMeta([$real],'fa','fact');$jpeg=uaCoverBundled($meta);
    expect(is_string($jpeg)&&strlen($jpeg)>1000,'packed Persian JPEG is available without GD or host fonts');
    uaCoverSend($p,[$real],'fa','fact',$send);
    expect(count($sent)===1&&$sent[0][0]==='sendPhoto'&&$sent[0][1]['photo'] instanceof CURLStringFile&&$sent[0][1]['photo']->data===$jpeg&&$sent[0][1]['caption']===$p['text']&&$sent[0][1]['reply_markup']===$p['reply_markup'],'packed JPEG upload uses memory and preserves caption and buttons');
}

if(is_file(__DIR__.'/../public/assets/cover-packs/runtime-font.json')){
    $font=uaCoverPackFont();expect(is_string($font)&&is_readable($font),'bundled font loads independently of system font paths');
    expect(uaCoverFont(false)===$font,'Latin runtime font retained');
    expect(uaCoverFont(true)===uaCoverPackFont('modern')&&uaCoverFont(true)!==$font,'Persian defaults to Vazirmatn instead of DejaVu');
    expect(uaCoverFont(true,'classic')===uaCoverPackFont('classic')&&uaCoverFont(true,'classic')!==uaCoverFont(true),'classical Amiri profile is separate');
    if(function_exists('imagettfbbox'))expect(imagettfbbox(24,0,$font,uaCoverVisual('سیم‌کارت',true))!==false,'bundled font accepted by FreeType for Persian');
}

$records=json_decode(file_get_contents(__DIR__.'/../data/student-facts.json'),true,512,JSON_THROW_ON_ERROR);
$sim=array_values(array_filter($records,fn($a)=>$a['id']==='mobile-lines'))[0];
foreach(['fa','ar','tr','en'] as $l){
    expect(uaFactCaptionParts($sim,$l)===[$sim['details'][$l],''],'reviewed semantic duplicate removed '.$l);
    $changed=$sim;$changed['translations'][$l].=' Additional condition.';expect(uaFactCaptionParts($changed,$l)[0]===$changed['translations'][$l],'changed content remains intact '.$l);
}
if(function_exists('imagettftext')&&class_exists('CURLFile')&&uaCoverFont(true)!==null){
    $brand=uaCoverBrand();expect($brand!==false,'original runtime brand available');imagedestroy($brand);
    foreach(['fa','ar','tr','en'] as $l)foreach(['fact','notice','opportunity'] as $type){
        $meta=uaCoverMeta([$sim],$l,$type);
        $path=uaCoverRender($meta,static function(){throw new LogicException('Network not permitted');});
        expect(is_string($path)&&is_file($path),'network-independent editorial JPEG '.$l.' '.$type);
        $s=getimagesize($path);expect($s[0]===1200&&$s[1]===675&&$s[2]===IMAGETYPE_JPEG,'editorial JPEG dimensions');unlink($path);
    }
}

if(function_exists('imagettftext')&&class_exists('CURLFile')){
    foreach(['modern','classic'] as $style){
        $meta=uaCoverMeta([$sim],'fa','fact');$meta['font_style']=$style;
        $path=uaCoverRender($meta);expect(is_string($path)&&is_file($path),'Persian typography '.$style);
        unlink($path);
    }
}
expect(uaCoverVisual('BTK · e-Devlet',true)==='BTK · e-Devlet','Latin-only provider keeps reading order');

$studio=uaCoverStudioDefaults();
expect($studio['font_style']==='modern','Studio defaults to Vazirmatn');
expect(uaCoverStudioPlan($studio,'notice')===['bundled','dynamic'],'old publication priority preserved');
$studio['modes']['notice']='dynamic';
expect(uaCoverStudioPlan($studio,'notice')===['dynamic','bundled'],'dynamic-first falls back to bundled');
expect(uaCoverStudioPlan($studio,'fact')===['bundled','dynamic'],'mode change isolated by type');
$tmpdir=sys_get_temp_dir().'/ua-studio-test-'.bin2hex(random_bytes(8));mkdir($tmpdir,0700);
try{
    expect(uaCoverStudioRead($tmpdir)===uaCoverStudioDefaults(),'missing settings safe default');
    uaCoverStudioSave($tmpdir,$studio);expect(uaCoverStudioRead($tmpdir)===$studio,'private settings round trip');
    expect((fileperms($tmpdir.'/cover-studio.json')&0777)===0600,'settings file owner-only');
    $bad=$studio;$bad['modes']['fact']='../../invalid';try{uaCoverStudioSave($tmpdir,$bad);throw new LogicException('invalid mode accepted');}catch(InvalidArgumentException $e){expect(uaCoverStudioRead($tmpdir)===$studio,'invalid input does not overwrite settings');}
    file_put_contents($tmpdir.'/cover-studio.json','broken');expect(uaCoverStudioRead($tmpdir)===uaCoverStudioDefaults(),'corrupt settings safe default');
}finally{@unlink($tmpdir.'/cover-studio.json');@rmdir($tmpdir);}
if(function_exists('imagettftext')&&class_exists('CURLFile')){
    foreach(['fact','guide','opportunity','notice','calendar'] as $type){
        $sample=uaCoverStudioSample($type,'fa','modern');$path=uaCoverRender($sample);
        expect(is_string($path)&&is_file($path),'Studio real sample '.$type);unlink($path);
    }
}
