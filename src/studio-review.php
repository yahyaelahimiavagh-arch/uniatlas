<?php
declare(strict_types=1);
// Called only after Studio authentication and CSRF validation.
function reviewInput(array $post): array {
    $id=filter_var($post['article_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $rev=filter_var($post['revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $days=filter_var($post['review_days']??null,FILTER_VALIDATE_INT);
    if(!$id||!$rev||!in_array($days,[7,30,90],true)||($post['confirm']??null)!=='yes')throw new InvalidArgumentException('Confirm the review and select a review period.');
    $checks=$post['source_checked']??[];
    if(!is_array($checks)||count($checks)>10)throw new InvalidArgumentException('Invalid source checks.');
    $orders=[];foreach($checks as $v){if(!is_string($v)||!preg_match('/^(?:[1-9]|10)$/D',$v))throw new InvalidArgumentException('Invalid source check.');$orders[]=(int)$v;}
    if(count(array_unique($orders))!==count($orders))throw new InvalidArgumentException('Duplicate source check.');
    sort($orders);return [$id,$rev,$days,$orders];
}
function studioPublish(PDO $db,array $post): int {
    [$id,$rev,$days,$orders]=reviewInput($post);$db->beginTransaction();
    try{
        $s=$db->prepare('SELECT a.status,a.slug,a.published_revision,a.audience,c.audience AS category_audience,c.enabled FROM ua_articles a JOIN ua_categories c ON c.id=a.category_id WHERE a.id=? FOR UPDATE');$s->execute([$id]);$a=$s->fetch();
        if(!$a||$a['status']!=='review'||$a['published_revision']!==null||(int)$a['enabled']!==1||($a['category_audience']!=='all'&&$a['category_audience']!==$a['audience']))throw new InvalidArgumentException('Article is not eligible for publication.');
        if($a['slug']==='studio-test'||str_starts_with($a['slug'],'test-'))throw new InvalidArgumentException('Test articles cannot be published.');
        $s=$db->prepare('SELECT MAX(revision) FROM ua_article_revisions WHERE article_id=?');$s->execute([$id]);if((int)$s->fetchColumn()!==$rev)throw new InvalidArgumentException('Revision changed. Reopen the review.');
        $s=$db->prepare('SELECT locale,title,summary,body FROM ua_article_translations WHERE article_id=? AND revision=?');$s->execute([$id,$rev]);$translations=$s->fetchAll();$locales=[];
        foreach($translations as $t){if(trim($t['title'])===''||trim($t['summary'])===''||trim($t['body'])==='')throw new InvalidArgumentException('Incomplete translation.');$locales[]=$t['locale'];}sort($locales);
        if($locales!==['ar','en','fa','tr'])throw new InvalidArgumentException('Four complete translations are required.');
        $s=$db->prepare('SELECT source_order,name,url FROM ua_article_sources WHERE article_id=? AND revision=? ORDER BY source_order');$s->execute([$id,$rev]);$sources=$s->fetchAll();$actual=[];
        foreach($sources as $v){if(trim($v['name'])===''||!filter_var($v['url'],FILTER_VALIDATE_URL)||!str_starts_with($v['url'],'https://')||parse_url($v['url'],PHP_URL_USER)!==null||parse_url($v['url'],PHP_URL_PASS)!==null)throw new InvalidArgumentException('Invalid source.');$actual[]=(int)$v['source_order'];}
        if(!$actual||$actual!==$orders)throw new InvalidArgumentException('Confirm every source individually.');
        $s=$db->prepare('UPDATE ua_article_sources SET verified_at=UTC_TIMESTAMP() WHERE article_id=? AND revision=?');$s->execute([$id,$rev]);
        $s=$db->prepare("UPDATE ua_article_translations SET review_status='approved' WHERE article_id=? AND revision=?");$s->execute([$id,$rev]);
        $s=$db->prepare('UPDATE ua_article_revisions SET verified_at=UTC_TIMESTAMP(),review_due_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL '.$days.' DAY) WHERE article_id=? AND revision=? AND (expires_at IS NULL OR expires_at>UTC_TIMESTAMP())');$s->execute([$id,$rev]);if($s->rowCount()!==1)throw new InvalidArgumentException('Revision expired or unavailable.');
        $s=$db->prepare("UPDATE ua_articles SET status='published',published_revision=? WHERE id=?");$s->execute([$rev,$id]);$db->commit();return $id;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function studioArchive(PDO $db,array $post): int {
    $id=filter_var($post['article_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$id||($post['confirm']??null)!=='yes')throw new InvalidArgumentException('Confirm archive.');
    $s=$db->prepare("UPDATE ua_articles SET status='archived' WHERE id=? AND status IN ('draft','review','published')");$s->execute([$id]);if($s->rowCount()!==1)throw new InvalidArgumentException('Article unavailable.');return $id;
}
function studioRenderReview(PDO $db): void {
    $rows=$db->query("SELECT a.id,a.slug,a.status,a.published_revision,(SELECT MAX(r.revision) FROM ua_article_revisions r WHERE r.article_id=a.id) AS latest FROM ua_articles a WHERE a.status IN ('review','published','draft') ORDER BY a.id DESC LIMIT 50")->fetchAll();
    $selected=filter_var($_GET['review']??'0',FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    ?> <section class="panel" id="review"><h2>Review & publication</h2><p>Review saved revisions only. The owner must check each source and translation manually. Publication makes the article visible in the public API; it does not send a Telegram group post.</p>
    <?php foreach($rows as $row):?><p><a href="admin.php?review=<?=e($row['id'])?>#review"><?=e($row['slug'])?></a> · <?=e($row['status'])?> · revision <?=e($row['latest'])?></p><?php endforeach;?>
    <?php if($selected){$s=$db->prepare("SELECT a.id,a.slug,a.status,a.published_revision,a.category_id,a.audience,(SELECT MAX(r.revision) FROM ua_article_revisions r WHERE r.article_id=a.id) AS latest FROM ua_articles a WHERE a.id=? AND a.status IN ('draft','review','published')");$s->execute([$selected]);$a=$s->fetch();if($a){$rev=(int)($a['published_revision']??$a['latest']);$s=$db->prepare('SELECT locale,title,summary,body FROM ua_article_translations WHERE article_id=? AND revision=? ORDER BY locale');$s->execute([$selected,$rev]);$translations=$s->fetchAll();$s=$db->prepare('SELECT source_order,name,url,verified_at FROM ua_article_sources WHERE article_id=? AND revision=? ORDER BY source_order');$s->execute([$selected,$rev]);$sources=$s->fetchAll();?>
    <h3><?=e($a['slug'])?> · revision <?=e($rev)?></h3><p><?=e($a['category_id'].' · '.$a['audience'].' · '.$a['status'])?></p>
    <?php foreach($translations as $t):?><details><summary><?=e(strtoupper($t['locale']).' · '.$t['title'])?></summary><div dir="auto"><p><b><?=e($t['summary'])?></b></p><p style="white-space:pre-wrap;overflow-wrap:anywhere"><?=e($t['body'])?></p></div></details><?php endforeach;?>
    <?php if($a['status']==='review'):?><form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="article_id" value="<?=e($selected)?>"><input type="hidden" name="revision" value="<?=e($rev)?>"><h4>Verify each source</h4>
    <?php foreach($sources as $s):?><label><input style="display:inline;width:auto" type="checkbox" name="source_checked[]" value="<?=e($s['source_order'])?>" required> <?=e($s['name'])?> <?php if(filter_var($s['url'],FILTER_VALIDATE_URL)&&str_starts_with($s['url'],'https://')):?><a href="<?=e($s['url'])?>" target="_blank" rel="noopener noreferrer">Open source</a><?php endif;?><small class="source"><?=e($s['url'])?></small></label><?php endforeach;?>
    <label>Review again after<select name="review_days"><option value="7">7 days</option><option value="30">30 days</option><option value="90">90 days</option></select></label><label><input style="display:inline;width:auto" type="checkbox" name="confirm" value="yes" required> I checked all four translations and every source, and approve public API publication.</label><label>Confirm Studio password<input type="password" name="password" required maxlength="128" autocomplete="current-password"></label><button name="action" value="publish_review">Publish verified revision</button></form><?php endif;?>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="article_id" value="<?=e($selected)?>"><label><input style="display:inline;width:auto" type="checkbox" name="confirm" value="yes" required> Archive this article; remove it from public results if published. History is retained. No restore in this preview.</label><label>Confirm Studio password<input type="password" name="password" required maxlength="128" autocomplete="current-password"></label><button name="action" value="archive_article" style="background:#9b3131">Archive article</button></form>
    <?php }}?></section><?php
}
