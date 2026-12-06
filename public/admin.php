<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Frame-Options: DENY');
if(($_SERVER['HTTPS']??'')!=='on'&&($_SERVER['HTTPS']??'')!=='1'&&(int)($_SERVER['SERVER_PORT']??0)!==443){http_response_code(403);exit('HTTPS required');}
$root=dirname(__DIR__,2).'/uniatlas_private';if(!is_dir($root))$root=dirname(__DIR__);
$authPath=$root.'/studio-auth.json';
function e(mixed $value): string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function go(): never{header('Location: admin.php',true,303);exit;}
function throttle(string $root): bool {
    $f=fopen($root.'/studio-rate.json','c+');if(!$f)return false;
    try{if(!flock($f,LOCK_EX))return false;$raw=stream_get_contents($f);$state=json_decode($raw?:'{}',true);$now=time();$start=(int)($state['start']??0);$count=(int)($state['count']??0);if($start>$now||$now-$start>=60){$start=$now;$count=0;}if($count>=8)return false;$s=json_encode(['start'=>$start,'count'=>$count+1]);rewind($f);if(!ftruncate($f,0)||fwrite($f,$s)!==strlen($s)||!fflush($f))return false;return true;}finally{flock($f,LOCK_UN);fclose($f);}
}
$auth=is_readable($authPath)?json_decode((string)file_get_contents($authPath),true):null;
if(!is_array($auth)||!is_string($auth['hash']??null)){http_response_code(503);exit('Studio is not initialized.');}
$sessionDir=$root.'/studio-sessions';if(!is_dir($sessionDir)&&!@mkdir($sessionDir,0700)&&!is_dir($sessionDir)){http_response_code(503);exit;}
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_save_path($sessionDir);session_name('UniAtlasStudio');
session_set_cookie_params(['lifetime'=>0,'path'=>'/admin.php','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
if(!session_start()){http_response_code(503);exit;}
$now=time();$fingerprint=hash('sha256',$auth['hash']);
if(isset($_SESSION['owner'])&&(!hash_equals($fingerprint,(string)$_SESSION['owner'])||$now-(int)($_SESSION['seen']??0)>1800||$now-(int)($_SESSION['since']??0)>28800)){$_SESSION=[];session_regenerate_id(true);}
$_SESSION['csrf']??=bin2hex(random_bytes(32));$error='';
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);exit('Invalid request');}
    $action=$_POST['action']??'';
    if($action==='logout'){$_SESSION=[];session_destroy();setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/admin.php','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);go();}
    if($action==='upload_map_reference'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        try{
            require_once $root.'/src/map-media.php';
            $u=$_FILES['map_reference']??null;
            if(!is_array($u)||($u['error']??null)!==UPLOAD_ERR_OK||!is_string($u['tmp_name']??null)||!is_uploaded_file($u['tmp_name']))throw new RuntimeException();
            $bytes=file_get_contents($u['tmp_name'],false,null,0,UA_MAP_MAX+1);
            if(!is_string($bytes))throw new RuntimeException();
            $info=uaMapInspect($bytes);
            $tmp=tempnam($root,'ua-map-');if($tmp===false)throw new RuntimeException();
            try{if(file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes))throw new RuntimeException();if(!chmod($tmp,0600))throw new RuntimeException();if(!rename($tmp,$root.'/official-map-upload.bin'))throw new RuntimeException();}finally{if(is_file($tmp))@unlink($tmp);}
            $_SESSION['map_notice']='Original image installed without recompression: '.$info['width'].' × '.$info['height'].' · '.strtoupper($info['ext']).'. '.($info['pinned']?'Mapped station hotspots enabled; visual audit pending.':'View-only until station coordinates are verified for this image.');
        }catch(Throwable $ex){$_SESSION['map_notice']='Upload rejected. Use a real JPG, PNG or WebP image up to 15 MiB (hosting upload limits may be lower). Previous map preserved.';}
        header('Location: admin.php#map-reference',true,303);exit;
    }
    if($action==='import_student_guides'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;$p=$_POST['password']??null;
        if(!throttle($root)||!is_string($p)||strlen($p)>128||!password_verify($p,$auth['hash'])){$_SESSION['studio_notice']='Password confirmation failed or temporarily limited.';header('Location: admin.php#content-import',true,303);exit;}
        try{require $root.'/src/catalog.php';require $root.'/src/studio-content-import.php';$r=studioImportStudentGuides(uaDatabase());$_SESSION['studio_notice']='Review drafts created: '.$r['created'].'; existing articles preserved: '.$r['skipped'];}catch(Throwable $e){$_SESSION['studio_notice']='Import failed; no publication confirmed.';error_log('UniAtlas guide import failed');}
        header('Location: admin.php#review',true,303);exit;
    }
    if($action==='import_goc_bundle'){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        try{
            require $root.'/src/catalog.php';require $root.'/src/studio-content-import.php';
            $result=studioImportGoc(uaDatabase());
            $_SESSION['studio_notice']='Göç Randevu import complete. Official directory link available; article remains private unless previously published. Existing articles are preserved.';
            header('Location: admin.php?review='.$result['id'].'#review',true,303);exit;
        }catch(Throwable $ex){$_SESSION['studio_notice']='Content import failed. No changes confirmed.';error_log('UniAtlas content import failed');}
        header('Location: admin.php#content-import',true,303);exit;
    }
    if(in_array($action,['publish_review','archive_article'],true)){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        $p=$_POST['password']??null;
        if(!throttle($root)||!is_string($p)||strlen($p)>128||!password_verify($p,$auth['hash'])){$_SESSION['studio_notice']='Password confirmation failed or temporarily limited.';header('Location: admin.php#review',true,303);exit;}
        try{
            require $root.'/src/catalog.php';require $root.'/src/studio-review.php';
            $id=$action==='publish_review'?studioPublish(uaDatabase(),$_POST):studioArchive(uaDatabase(),$_POST);
            $_SESSION['studio_notice']=$action==='publish_review'?'Verified revision published in public API.':'Article archived. History retained.';
        }catch(InvalidArgumentException $ex){$_SESSION['studio_notice']=$ex->getMessage();}
        catch(Throwable $ex){$_SESSION['studio_notice']='Operation failed. No publication confirmed.';error_log('UniAtlas Studio review operation failed');}
        header('Location: admin.php#review',true,303);exit;
    }
    if(in_array($action,['save_draft','submit_review'],true)){
        if(!isset($_SESSION['owner'])){http_response_code(403);exit('Sign in required');}
        $_SESSION['seen']=$now;
        try{
            require $root.'/src/catalog.php';require $root.'/src/studio-editor.php';
            $id=studioSaveDraft(uaDatabase(),$_POST,$action==='submit_review');
            $_SESSION['studio_notice']=$action==='submit_review'?'Saved for review. Not published.':'Draft saved. Not published.';
            header('Location: admin.php?article='.$id.'#editor',true,303);exit;
        }catch(InvalidArgumentException $ex){$_SESSION['studio_notice']=$ex->getMessage();}
        catch(Throwable $ex){$_SESSION['studio_notice']='Save failed. Check the slug is unique and database is available.';error_log('UniAtlas Studio draft save failed');}
        $id=filter_var($_POST['article_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        header('Location: admin.php?article='.(int)$id.'#editor',true,303);exit;
    }
    if($action!=='login'){http_response_code(400);exit;}
    $p=$_POST['password']??null;
    if(!throttle($root)){$error='Too many attempts. Try again later.';http_response_code(429);}
    elseif(is_string($p)&&strlen($p)<=128&&password_verify($p,$auth['hash'])){session_regenerate_id(true);$_SESSION=['owner'=>$fingerprint,'seen'=>$now,'since'=>$now,'csrf'=>bin2hex(random_bytes(32))];@unlink($root.'/studio-first-login.txt');go();}
    else{$error='Invalid password.';http_response_code(401);}
}elseif(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit;}
$logged=isset($_SESSION['owner']);$stats=[];$categories=[];$dbError=false;
if($logged){$_SESSION['seen']=$now;try{require $root.'/src/catalog.php';$db=uaDatabase();foreach(['categories','category_translations','sources','articles'] as $t)$stats[$t]=(int)$db->query('SELECT COUNT(*) FROM ua_'.$t)->fetchColumn();$stats['published']=(int)$db->query("SELECT COUNT(*) FROM ua_articles WHERE status='published'")->fetchColumn();$categories=uaDatabaseCatalog($db);}catch(Throwable $ex){$dbError=true;$stats=[];$categories=[];}}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>UniAtlas Studio</title><style>
*{box-sizing:border-box}body{margin:0;background:#f1f5f4;color:#153b40;font:15px system-ui,sans-serif}main{max-width:1060px;margin:auto;padding:24px}header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:25px}.brand{display:flex;align-items:center;gap:12px}.mark{background:#17635f;color:white;border-radius:14px;padding:13px;font-weight:800;font-size:23px}small{display:block;color:#526e70}h1{font-size:30px;line-height:1.2}h2{font-size:20px}.hero{border-radius:22px;background:linear-gradient(130deg,#103f4a,#24847b);color:white;padding:24px}.hero p{color:#d3eeeb}.panel,.stat,details{background:white;border:1px solid #dce7e4;border-radius:16px;padding:20px;margin:12px 0}.login{max-width:440px;margin:45px auto}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:12px}.stat strong{display:block;font-size:32px;margin-top:8px}button,input{font:inherit;border-radius:10px;padding:12px;border:1px solid #bfd3cf}input{display:block;width:100%;margin:10px 0 16px}button{background:#17635f;color:white;border:0;cursor:pointer}button:focus-visible,summary:focus-visible{outline:3px solid #d29b36;outline-offset:3px}.error{color:#a12222}summary{cursor:pointer;font-weight:700}.source{overflow-wrap:anywhere;color:#526e70;font-size:13px}dl{display:grid;grid-template-columns:50px 1fr;gap:8px}dd{margin:0}footer{margin-top:24px;color:#526e70}a{color:inherit}@media(max-width:480px){main{padding:15px}.hero{padding:18px}h1{font-size:25px}.stat{padding:14px}}
textarea,select{display:block;width:100%;font:inherit;color:inherit;background:white;border:1px solid #bfd3cf;border-radius:10px;padding:12px;margin:8px 0 16px}textarea{resize:vertical}.draft-list{display:grid;gap:8px;margin:12px 0}.draft-list a{padding:10px;border:1px solid #dce7e4;border-radius:10px;overflow-wrap:anywhere}.editor-actions{display:flex;gap:10px;flex-wrap:wrap}.editor-actions button:last-child{background:#234f80}.panel label{display:block;margin-top:10px}/* Yolname-inspired Studio palette and compact editorial layout */
:root{--ua-ink:#1d1b17;--ua-muted:#625e56;--ua-line:#e8d8b6;--ua-metal:linear-gradient(135deg,#ffe8a4,#e1b250 46%,#c18a2a)}
body{background:radial-gradient(ellipse at 100% 15%,#ffe2a033,transparent 45%),linear-gradient(145deg,#fefdfb,#faf9f6,#f5f5f3);color:var(--ua-ink);min-height:100vh}main{padding:20px clamp(16px,4vw,32px);max-width:1060px}header{margin-bottom:16px}.mark{background:var(--ua-metal);color:#221b10;border:1px solid var(--ua-line);border-radius:18px;padding:12px}.brand{gap:10px}small,footer,.source{color:var(--ua-muted)}.hero{background:radial-gradient(ellipse at 100% 0%,#9b743745,transparent 60%),linear-gradient(135deg,#1c1b19,#292620);border:1px solid #665234;border-radius:27px;padding:22px;color:#f7f5f0}.hero p{color:#e9dfcb}.hero small{color:#ffe2a0!important}.panel,.stat,details{background:linear-gradient(145deg,#ffffffeb,#fff3da55);border:1px solid var(--ua-line);border-radius:25px;box-shadow:0 7px 22px #1d160d0c}.grid{gap:10px;grid-template-columns:repeat(auto-fit,minmax(128px,1fr));margin:14px 0}.stat{margin:0;padding:16px;min-width:0}.stat strong{font-size:30px;line-height:1.1}.panel{padding:20px;margin:14px 0}details{padding:16px;margin:10px 0}h1{font-weight:900;letter-spacing:-.6px}h2{font-weight:850;letter-spacing:-.3px}button{background:var(--ua-metal);color:#221b10;font-weight:750;min-height:44px;border-radius:17px}input,select,textarea{border:1px solid var(--ua-line);border-radius:18px;color:var(--ua-ink);background:#fff}input:focus,select:focus,textarea:focus{outline:2px solid #c7932d;outline-offset:1px}.editor-actions button:last-child{background:#292620;color:#fff3da}.draft-list a{border-color:var(--ua-line);border-radius:16px;text-decoration:none;background:#fff}.studio-nav{display:flex;flex-wrap:wrap;gap:7px;margin:14px 0}.studio-nav a{padding:10px 13px;min-height:44px;display:flex;align-items:center;border:1px solid var(--ua-line);border-radius:17px;text-decoration:none;font-weight:700;font-size:13px;background:#ffffffb0;color:#785315}.studio-nav a:focus-visible{outline:2px solid #c7932d}.login{max-width:440px;margin:45px auto}.login button{width:100%}.error{color:#a12222}@media(max-width:480px){main{padding:16px}.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hero{padding:20px}.panel{padding:16px}.stat{padding:14px}h1{font-size:27px}}

/* Blue Studio, matches public app without WebGL or JS. */
:root{--ua-ink:#102844;--ua-muted:#45617b;--ua-line:#c3d9f2;--ua-metal:linear-gradient(145deg,#d8f3ff,#87c8ff 48%,#4595f0)}
body{background:radial-gradient(ellipse at 0% 0%,#8bc9ff38,transparent 42%),radial-gradient(ellipse at 100% 38%,#5e9dff1c,transparent 45%),linear-gradient(160deg,#f8fcff,#eaf4ff,#f3f8ff);color:var(--ua-ink)}
.mark{color:#0b3767;border-color:#ffffffb0;box-shadow:inset 0 1px 2px #fff,0 7px 17px #1e64af25}
.hero{background:radial-gradient(ellipse at 100% 0%,#5aa9ff6b,transparent 65%),linear-gradient(135deg,#0b2346,#154c83);border-color:#8bc9ff80;box-shadow:inset 0 1px 1px #ffffff70,0 12px 26px #204c8425}.hero p{color:#e5f4ff}.hero small{color:#bce9ff!important}
.panel,.stat,details{background:linear-gradient(145deg,#ffffffed,#e4f1ffb0);border-color:var(--ua-line);box-shadow:inset 0 1px 0 #ffffff90,0 12px 32px #204c8417}
button{color:#0b315d;background:var(--ua-metal);border:1px solid #d6eeff;box-shadow:inset 0 1px 1px #fff9,0 4px 12px #236db824;transition:transform .2s,box-shadow .2s}.editor-actions button:last-child{background:#174c84;color:white}.editor-actions button[style*="background"]{color:white}.studio-nav a{color:#145ec8;background:#f8fcffcc;box-shadow:inset 0 1px 0 #fff;transition:transform .2s,background .2s}
input:focus,select:focus,textarea:focus,.studio-nav a:focus-visible,button:focus-visible,summary:focus-visible{outline:2px solid #1769df;outline-offset:2px}button:active,.studio-nav a:active{transform:scale(.97)}@media(hover:hover){button:hover,.studio-nav a:hover{box-shadow:0 6px 18px #236db833}}@media(prefers-reduced-motion:reduce){button,.studio-nav a{transition:none}button:active,.studio-nav a:active{transform:none}}
/* Matte blue Studio */ :root{--ua-ink:#17283c;--ua-muted:#536579;--ua-line:#d4dce6;--ua-metal:#dbe8f8}body{background:#f4f6f9}.mark{background:#2462ad;color:white;box-shadow:none;border:0}.hero{background:#214b80;border:0;box-shadow:none}.panel,.stat,details{background:#fff;box-shadow:0 3px 12px #203b5810}.studio-nav a,button{background:#dbe8f8;color:#214b80;box-shadow:none;border:1px solid #d4dce6}.editor-actions button:last-child{background:#214b80;color:white}input,select,textarea{border-radius:13px}.studio-nav a:hover,button:hover{box-shadow:none}</style></head><body><main><header><div class="brand"><span class="mark">U✦</span><div><b>UniAtlas Studio</b><small>Content management · Istanbul</small></div></div><?php if($logged):?><form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><button name="action" value="logout">Sign out</button></form><?php endif;?></header>
<?php if(!$logged):?><section class="panel login"><h1>Welcome to Studio</h1><p>Private administrator access.</p><?php if($error):?><p class="error" role="alert"><?=e($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><label for="password">Access password</label><input id="password" name="password" type="password" autocomplete="current-password" required maxlength="128"><button name="action" value="login">Sign in</button></form></section>
<?php else:?><section class="hero"><small style="color:#b8e8de">M03 · ARTICLE STUDIO</small><h1>Knowledge base overview</h1><p>Live database · Editorial workspace</p></section><nav class="studio-nav" aria-label="Studio navigation"><a href="#content-import">Import</a><a href="#editor">Articles</a><a href="#review">Review</a><a href="#studio-sources">Sources</a><a href="#map-reference">Map</a></nav><section class="panel" id="map-reference"><h2>Official map reference</h2><p>Upload the original high-resolution JPG, PNG or WebP (up to 15 MiB). The original bytes are preserved. A new image is view-only until its station coordinates are verified; the approved 5315 × 3366 July 2026 JPEG enables the current manually mapped station points.</p><?php if(isset($_SESSION['map_notice'])):?><p role="status"><?=e($_SESSION['map_notice'])?></p><?php unset($_SESSION['map_notice']);endif;?><p>Status: <?php try{require_once $root.'/src/map-media.php';[$mapInfo,$mapBytes]=uaMapRead($root);unset($mapBytes);echo e(strtoupper($mapInfo['ext']).' · '.$mapInfo['width'].' × '.$mapInfo['height'].' · '.($mapInfo['pinned']?'Mapped hotspots enabled (audit pending)':'View-only; coordinates pending'));}catch(Throwable $ex){echo 'Reference not installed';}?></p><form method="post" enctype="multipart/form-data" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="file" name="map_reference" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required><button name="action" value="upload_map_reference">Install original map</button></form><small>PHP upload limit: <?=e(ini_get('upload_max_filesize'))?> · request limit: <?=e(ini_get('post_max_size'))?></small></section><?php if($dbError):?><p class="panel error">Database unavailable. No fallback data is shown.</p><?php else:?><section class="grid"><?php foreach(['categories'=>'Categories','category_translations'=>'Translations','sources'=>'Sources','articles'=>'Articles','published'=>'Published status'] as $k=>$title):?><div class="stat"><small><?=e($title)?></small><strong><?=e($stats[$k])?></strong></div><?php endforeach;?></section><?php if(isset($_SESSION['studio_notice'])):?><p class="panel" role="status"><?=e($_SESSION['studio_notice'])?></p><?php unset($_SESSION['studio_notice']);endif;?>
<section class="panel" id="content-import"><h2>Curated content import</h2><p>Göç Randevu · Official directory link + four-language address and appointments guide. Existing articles are not overwritten. The article enters review; no public article or group message is published automatically.</p><form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><button name="action" value="import_goc_bundle">Import Göç Randevu</button></form><h3>Student guides · 28 drafts</h3><p>Four-language drafts only; existing slugs are preserved. Check every source and translation before publication.</p><form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><label>Confirm Studio password<input type="password" name="password" required maxlength="128" autocomplete="current-password"></label><button name="action" value="import_student_guides">Import 28 guides into review</button></form></section>
<?php try{require $root.'/src/studio-editor.php';studioRenderEditor($db,$categories);}catch(Throwable $ex){echo '<p class="panel error">Editor unavailable.</p>';}?>
<?php try{require $root.'/src/studio-review.php';studioRenderReview($db);}catch(Throwable $ex){echo '<p class="panel error">Review workspace unavailable.</p>';}?>
<h2 id="studio-sources">Enabled categories & sources</h2><?php foreach($categories as $c):?><details><summary><?=e($c['icon'].' '.$c['title']['en'])?> · <?=count($c['sources'])?> sources</summary><p><?=e($c['id'].' · '.$c['audience'].' · '.$c['review_status'])?></p><dl><?php foreach(LANGUAGES as $l):?><dt><?=e(strtoupper($l))?></dt><dd dir="auto"><?=e($c['title'][$l])?></dd><?php endforeach;?></dl><?php foreach($c['sources'] as $s):?><p><?=e($s['name'])?><br><span class="source"><?=e($s['url'])?></span></p><?php endforeach;?></details><?php endforeach;?><?php endif;?><footer>Manual verification and publication workspace. No automatic Telegram posts.</footer><?php endif;?></main></body></html>
