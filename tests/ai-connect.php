<?php
declare(strict_types=1);
require __DIR__.'/../src/ai-connect.php';
function aiOk(bool $ok): void {if(!$ok)throw new RuntimeException('AI Connect fixture failed');}
foreach(['tr','en','fa','ar','ru'] as $l){
    $r=[];uaAiAppend($r,$l,'İstanbul دانشجو & <script>','https://www.osym.gov.tr/','2026-12-09','student-guide','2026-12-08');
    aiOk(count($r)===1&&str_starts_with($r[0][0]['url'],'https://uniatlas.elahimiavagh.com/ai-connect.html#'));
    parse_str(parse_url($r[0][0]['url'],PHP_URL_FRAGMENT),$p);
    aiOk($p['lang']===$l&&$p['title']==='İstanbul دانشجو & <script>'&&$p['checked']==='2026-12-09'&&$p['published']==='2026-12-08'&&$p['slug']==='student-guide');
}
aiOk(uaAiPublicUrl('javascript:alert(1)')===''&&uaAiPublicUrl('https://user:pass@example.org/')==='');
aiOk(uaAiButton('en','')===[]);
aiOk(strlen(uaAiButton('fa',str_repeat('آ',500))['url'])<=2048);
echo "AI Connect fixtures passed\n";
