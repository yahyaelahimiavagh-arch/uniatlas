<?php
declare(strict_types=1);
// Included only by authenticated Studio routes.
function studioText(array $data,string $key,int $max): string {
    $value=$data[$key]??'';
    if(!is_string($value)||!mb_check_encoding($value,'UTF-8')||mb_strlen($value)>$max)throw new InvalidArgumentException('Invalid or oversized field: '.$key);
    return trim($value);
}
function studioDraftInput(array $post,bool $review): array {
    $slug=studioText($post,'slug',100);$category=studioText($post,'category',40);$audience=studioText($post,'audience',20);
    if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||!preg_match('/^[a-z0-9-]+$/D',$category)||!in_array($audience,['all','local','international'],true))throw new InvalidArgumentException('Check slug, category and audience.');
    $translations=[];
    foreach(['tr','en','fa','ar'] as $locale){
        $title=studioText($post,'title_'.$locale,255);$summary=studioText($post,'summary_'.$locale,1500);$body=studioText($post,'body_'.$locale,20000);
        if($title===''&&$summary===''&&$body==='')continue;
        if($title===''||$summary===''||$body==='')throw new InvalidArgumentException('Complete all three fields for '.strtoupper($locale).'.');
        $translations[$locale]=[$title,$summary,$body];
    }
    if(!$translations)throw new InvalidArgumentException('At least one complete translation is required.');
    $sources=[];$raw=studioText($post,'sources',15000);
    foreach(preg_split('/\R/u',$raw)?:[] as $line){
        if(trim($line)==='')continue;
        $parts=explode('|',$line,2);if(count($parts)!==2)throw new InvalidArgumentException('Use source name | https://url on each line.');
        [$name,$url]=array_map('trim',$parts);
        if($name===''||mb_strlen($name)>255||strlen($url)>1024||!filter_var($url,FILTER_VALIDATE_URL)||!str_starts_with($url,'https://')||parse_url($url,PHP_URL_USER)!==null||parse_url($url,PHP_URL_PASS)!==null)throw new InvalidArgumentException('Invalid HTTPS source.');
        $sources[]=[$name,$url];if(count($sources)>10)throw new InvalidArgumentException('Maximum 10 sources.');
    }
    if($review&&(count($translations)!==4||!$sources))throw new InvalidArgumentException('Review requires four complete translations and at least one source.');
    $id=filter_var($post['article_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    $base=filter_var($post['base_revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($id===false||$base===false||($id===0&&$base!==0))throw new InvalidArgumentException('Invalid article revision.');
    return compact('slug','category','audience','translations','sources','id','base');
}
function studioSaveDraft(PDO $db,array $post,bool $review): int {
    $d=studioDraftInput($post,$review);$db->beginTransaction();
    try{
        $cat=$db->prepare('SELECT audience FROM ua_categories WHERE id=? AND enabled=1');$cat->execute([$d['category']]);$allowed=$cat->fetchColumn();
        if($allowed===false||($allowed!=='all'&&$allowed!==$d['audience']))throw new InvalidArgumentException('Audience must match the selected category.');
        $id=$d['id'];$rev=1;$status=$review?'review':'draft';
        if($id===0){
            $st=$db->prepare('INSERT INTO ua_articles(slug,category_id,audience,status) VALUES(?,?,?,?)');$st->execute([$d['slug'],$d['category'],$d['audience'],$status]);$id=(int)$db->lastInsertId();
        }else{
            $st=$db->prepare('SELECT status,published_revision FROM ua_articles WHERE id=? FOR UPDATE');$st->execute([$id]);$a=$st->fetch();
            if(!$a||!in_array($a['status'],['draft','review'],true)||$a['published_revision']!==null)throw new InvalidArgumentException('Article cannot be edited in this preview.');
            $st=$db->prepare('SELECT COALESCE(MAX(revision),0) FROM ua_article_revisions WHERE article_id=?');$st->execute([$id]);$latest=(int)$st->fetchColumn();
            if($latest!==$d['base'])throw new InvalidArgumentException('Revision changed. Reopen the article before saving.');
            $rev=$latest+1;$st=$db->prepare('UPDATE ua_articles SET slug=?,category_id=?,audience=?,status=? WHERE id=?');$st->execute([$d['slug'],$d['category'],$d['audience'],$status,$id]);
        }
        $st=$db->prepare('INSERT INTO ua_article_revisions(article_id,revision) VALUES(?,?)');$st->execute([$id,$rev]);
        $st=$db->prepare('INSERT INTO ua_article_translations(article_id,revision,locale,title,summary,body) VALUES(?,?,?,?,?,?)');
        foreach($d['translations'] as $l=>$v)$st->execute([$id,$rev,$l,...$v]);
        $st=$db->prepare('INSERT INTO ua_article_sources(article_id,revision,source_order,name,url) VALUES(?,?,?,?,?)');
        foreach($d['sources'] as $i=>$v)$st->execute([$id,$rev,$i+1,...$v]);
        $db->commit();return $id;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function studioRenderEditor(PDO $db,array $categories): void {
    $selected=filter_var($_GET['article']??'0',FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    $a=['id'=>0,'slug'=>'','category_id'=>'','audience'=>'all','status'=>'draft'];$rev=0;$translations=[];$sources=[];
    $list=$db->query("SELECT a.id,a.slug,a.status,(SELECT MAX(r.revision) FROM ua_article_revisions r WHERE r.article_id=a.id) AS latest FROM ua_articles a WHERE a.status IN ('draft','review') AND a.published_revision IS NULL ORDER BY a.id DESC LIMIT 50")->fetchAll();
    if($selected===false){echo '<p class="error">Invalid article.</p>';return;}
    if($selected>0){
        $st=$db->prepare("SELECT id,slug,category_id,audience,status FROM ua_articles WHERE id=? AND status IN ('draft','review') AND published_revision IS NULL");$st->execute([$selected]);$a=$st->fetch();
        if(!$a){echo '<p class="error">Article not available for editing.</p>';return;}
        $st=$db->prepare('SELECT COALESCE(MAX(revision),0) FROM ua_article_revisions WHERE article_id=?');$st->execute([$selected]);$rev=(int)$st->fetchColumn();
        $st=$db->prepare('SELECT locale,title,summary,body FROM ua_article_translations WHERE article_id=? AND revision=?');$st->execute([$selected,$rev]);foreach($st->fetchAll() as $t)$translations[$t['locale']]=$t;
        $st=$db->prepare('SELECT name,url FROM ua_article_sources WHERE article_id=? AND revision=? ORDER BY source_order');$st->execute([$selected,$rev]);foreach($st->fetchAll() as $s)$sources[]=$s['name'].' | '.$s['url'];
    }
    ?>
    <section class="panel" id="editor"><h2>Article editor</h2><p>Drafts and review submissions remain private. Each save creates a new revision.</p><p><a href="admin.php#editor">+ New article</a></p>
    <?php if($list):?><div class="draft-list"><?php foreach($list as $item):?><a href="admin.php?article=<?=e($item['id'])?>#editor"><?=e($item['slug'])?> <small><?=e($item['status'])?> · revision <?=e($item['latest'])?></small></a><?php endforeach;?></div><?php endif;?>
    <form method="post" action="admin.php">
      <input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
      <input type="hidden" name="article_id" value="<?=e($a['id'])?>"><input type="hidden" name="base_revision" value="<?=e($rev)?>">
      <label>Article slug <small>Lowercase letters, numbers and hyphens</small><input name="slug" required maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?=e($a['slug'])?>"></label>
      <label>Category<select name="category" required><option value="">Choose category</option><?php foreach($categories as $c):?><option value="<?=e($c['id'])?>" <?=$a['category_id']===$c['id']?'selected':''?>><?=e($c['title']['en'])?></option><?php endforeach;?></select></label>
      <label>Audience<select name="audience"><?php foreach(['all'=>'All students','local'=>'Turkish students','international'=>'International students'] as $v=>$label):?><option value="<?=e($v)?>" <?=$a['audience']===$v?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></label>
      <?php foreach(['tr'=>'Türkçe','en'=>'English','fa'=>'فارسی','ar'=>'العربية'] as $l=>$label):$t=$translations[$l]??[];?><details <?=$l==='tr'||$t?'open':''?>><summary><?=e($label)?></summary><div dir="<?=in_array($l,['fa','ar'],true)?'rtl':'ltr'?>"><label>Title<input name="title_<?=e($l)?>" maxlength="255" value="<?=e($t['title']??'')?>"></label><label>Summary<textarea name="summary_<?=e($l)?>" maxlength="1500" rows="3"><?=e($t['summary']??'')?></textarea></label><label>Article body (plain text)<textarea name="body_<?=e($l)?>" maxlength="20000" rows="8"><?=e($t['body']??'')?></textarea></label></div></details><?php endforeach;?>
      <label>Sources <small>One source per line: name | https://example.org. Not verified automatically.</small><textarea name="sources" maxlength="15000" rows="5"><?=e(implode("\n",$sources))?></textarea></label>
      <div class="editor-actions"><button name="action" value="save_draft">Save draft</button><button name="action" value="submit_review">Submit for review</button></div>
    </form></section>
    <?php
}
