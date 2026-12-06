<?php
declare(strict_types=1);
ini_set('display_errors','0');
if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { http_response_code(405); exit; }
$privateRoot=dirname(__DIR__,2).'/uniatlas_private';
if (!is_dir($privateRoot)) $privateRoot=dirname(__DIR__);
$token=getenv('TELEGRAM_BOT_TOKEN')?:'';
$secret=getenv('TELEGRAM_WEBHOOK_SECRET')?:'';
$miniAppUrl=getenv('MINI_APP_URL')?:'';
try {
    if (is_readable($privateRoot.'/telegram-config.php')) {
        $cfg=require $privateRoot.'/telegram-config.php';
        if (!is_array($cfg)) throw new RuntimeException('Invalid config');
        $token=(string)($cfg['token']??'');
        $miniAppUrl=(string)($cfg['mini_app_url']??'');
        $secret=is_readable($privateRoot.'/telegram-webhook-secret.txt') ? trim((string)file_get_contents($privateRoot.'/telegram-webhook-secret.txt')) : '';
    }
} catch (Throwable $e) { http_response_code(503); exit; }
if ($secret==='' || $token==='' || !hash_equals($secret,$_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']??'')) { http_response_code(403); exit; }
require $privateRoot.'/src/catalog.php';
$raw=file_get_contents('php://input',false,null,0,1048576);
$update=json_decode($raw,true);
if(!is_array($update)){http_response_code(400);exit;}
function telegram(string $method,array $payload): void {
    global $token;
    $c=curl_init('https://api.telegram.org/bot'.$token.'/'.$method);
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE),CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8]);
    $result=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    if($result===false || $code!==200 || !(json_decode($result,true)['ok']??false)) throw new RuntimeException('Telegram request failed',(int)$code);
}

function botWords(string $locale): array {
    return json_decode('{"tr":["🧰 Öğrenci araçları","📑 Formlar ve belgeler","🗺 Metro haritası","📰 Son yayımlanan rehberler","📋 Kontrol listesi","🧮 Aylık bütçe","📅 Kişisel son tarihler","🔖 Kaydedilenler","🎓 Üniversite rehberi","UniAtlas\'ta aç","Araçlar tarayıcıda çalışır; kişisel veriler Telegram mesajlarında tutulmaz. Cihazlar arası eşitleme yoktur.","Henüz yayımlanmış rehber yok.","Rehberler şu anda kullanılamıyor.","Tüm rehberleri gör","Resmî kaynaklar (güncellik ayrıca kontrol edilmeli).","Öğrenci araçlarını seçin.","Yayımlanmış rehberler","Uygulama bağlantısı henüz yapılandırılmadı."],"en":["🧰 Student toolkit","📑 Forms & documents","🗺 Metro map","📰 Latest published guides","📋 New student checklist","🧮 Monthly budget","📅 Personal deadlines","🔖 Saved items","🎓 University directory","Open in UniAtlas","Tools run in your browser. Personal tool data is not stored in Telegram messages. No cross-device sync.","No published guides yet.","Guides are currently unavailable.","View all guides","Official source links (check current information separately).","Choose a student tool.","Published guides","The app link is not configured yet."],"fa":["🧰 دستیار دانشجویی","📑 فرم‌ها و مدارک","🗺 نقشه مترو","📰 تازه‌ترین راهنماها","📋 چک‌لیست دانشجوی تازه‌وارد","🧮 بودجه ماهانه","📅 مهلت‌های شخصی","🔖 ذخیره‌شده‌ها","🎓 دایرةالمعارف دانشگاه‌ها","باز کردن در UniAtlas","ابزارها در مرورگر کار می‌کنند. اطلاعات شخصی ابزارها در پیام‌های تلگرام ذخیره نمی‌شوند و همگام‌سازی بین دستگاه‌ها وجود ندارد.","هنوز راهنمایی منتشر نشده است.","راهنماها فعلاً در دسترس نیستند.","مشاهده همه راهنماها","منابع رسمی (اطلاعات به‌روز را جداگانه بررسی کنید).","یکی از ابزارهای دانشجویی را انتخاب کن.","راهنماهای منتشرشده","لینک برنامه هنوز تنظیم نشده است."],"ar":["🧰 أدوات الطلاب","📑 النماذج والوثائق","🗺 خريطة المترو","📰 أحدث الأدلة المنشورة","📋 قائمة الطالب الجديد","🧮 الميزانية الشهرية","📅 مواعيدي الشخصية","🔖 المحفوظات","🎓 دليل الجامعات","افتح في UniAtlas","تعمل الأدوات في المتصفح ولا تُخزن بياناتها الشخصية في رسائل تيليغرام. لا توجد مزامنة بين الأجهزة.","لا توجد أدلة منشورة بعد.","الأدلة غير متاحة حالياً.","عرض جميع الأدلة","المصادر الرسمية (تحقق من أحدث المعلومات بشكل منفصل).","اختر أداة طلابية.","الأدلة المنشورة","لم يتم إعداد رابط التطبيق بعد."]}',true,512,JSON_THROW_ON_ERROR)[lang($locale)];
}
function botAppLink(string $route): ?string {
    global $miniAppUrl;
    if(!filter_var($miniAppUrl,FILTER_VALIDATE_URL)||!str_starts_with($miniAppUrl,'https://'))return null;
    if(!preg_match('~^(home|topics|services|metro|forms|universities|toolkit/(check|budget|dates|saved)|topic/[a-z0-9-]{1,40}|article/[a-z0-9-]{1,100}|university/[a-z0-9-]{1,60})$~D',$route))return null;
    // Telegram reserves the fragment for Mini App launch data.
    $base=explode('#',$miniAppUrl,2)[0];
    $parts=explode('?',$base,2);
    $params=[];if(isset($parts[1]))parse_str($parts[1],$params);
    $params['ua_route']=$route;
    return $parts[0].'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
}
function botAppButton(string $label,string $route,bool $private): ?array {
    $url=botAppLink($route);if($url===null)return null;
    return $private?['text'=>$label,'web_app'=>['url'=>$url]]:['text'=>$label,'url'=>$url];
}
function botNavRow(array &$rows,string $label,string $route,bool $private): void {
    $b=botAppButton($label,$route,$private);if($b!==null)$rows[]=[$b];
}
function botPublished(string $locale,string $category=''): ?array {
    try{
        $db=uaDatabase();
        $sql="SELECT a.id,a.slug,a.category_id,a.audience,r.revision,r.verified_at,r.review_due_at,r.expires_at,t.title,t.summary FROM ua_articles a JOIN ua_categories c ON c.id=a.category_id JOIN ua_article_revisions r ON r.article_id=a.id AND r.revision=a.published_revision JOIN ua_article_translations t ON t.article_id=r.article_id AND t.revision=r.revision WHERE c.enabled=1 AND a.status='published' AND t.locale=? AND t.review_status='approved' AND r.verified_at IS NOT NULL AND r.verified_at<=UTC_TIMESTAMP() AND (r.review_due_at IS NULL OR r.review_due_at>UTC_TIMESTAMP()) AND (r.expires_at IS NULL OR r.expires_at>UTC_TIMESTAMP()) AND EXISTS(SELECT 1 FROM ua_article_sources s WHERE s.article_id=r.article_id AND s.revision=r.revision AND s.verified_at IS NOT NULL AND s.verified_at<=UTC_TIMESTAMP())";
        $args=[lang($locale)];if($category!==''){$sql.=' AND a.category_id=?';$args[]=$category;}
        $sql.=' ORDER BY a.id DESC LIMIT 12';
        $st=$db->prepare($sql);$st->execute($args);
        $src=$db->prepare('SELECT name,url,verified_at FROM ua_article_sources WHERE article_id=? AND revision=? AND verified_at IS NOT NULL AND verified_at<=UTC_TIMESTAMP() ORDER BY source_order');
        $items=[];foreach($st->fetchAll() as $x){
            if(!preg_match('/^[a-z0-9-]{1,100}$/D',$x['slug']))continue;
            $src->execute([$x['id'],$x['revision']]);
            $sources=array_values(array_filter($src->fetchAll(),fn($s)=>filter_var($s['url'],FILTER_VALIDATE_URL)&&str_starts_with($s['url'],'https://')));
            if(!$sources)continue;
            $items[]=['slug'=>$x['slug'],'title'=>$x['title'],'sources'=>$sources];
            if(count($items)>=8)break;
        }
        return $items;
    }catch(Throwable $e){error_log('UniAtlas bot guides unavailable');return null;}
}
function botGuideRows(array &$rows,?array $items,bool $private): void {
    foreach($items??[] as $x){
        $title=$x['title'];if(preg_match('/^.{1,55}/us',$title,$m))$title=$m[0].($m[0]===$title?'':'…');
        botNavRow($rows,'📄 '.$title,'article/'.$x['slug'],$private);
    }
}
function sendToolkit(int $chat,string $locale,bool $private): void {
    $t=botWords($locale);$rows=[];
    foreach(['check','budget','dates','saved'] as $i=>$key)botNavRow($rows,$t[$i+4],'toolkit/'.$key,$private);
    $text=$t[15]."\n\n".($rows?$t[10]:$t[17]);
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$text,'reply_markup'=>['inline_keyboard'=>$rows]]);
}
function sendLatest(int $chat,string $locale,bool $private): void {
    $t=botWords($locale);$rows=[];$items=botPublished($locale);botGuideRows($rows,$items,$private);
    botNavRow($rows,$t[13],'topics',$private);
    $note=$items===null?$t[12]:(!$items?$t[11]: (botAppLink('home')===null?$t[17]:$t[16]));
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$t[3]."\n\n".$note,'reply_markup'=>['inline_keyboard'=>$rows]]);
}
function sendAppSection(int $chat,string $locale,string $id,bool $private): void {
    $t=botWords($locale);$map=['forms'=>[1,'forms'],'metro'=>[2,'metro'],'universities'=>[8,'universities']];
    if(!isset($map[$id]))return;[$i,$route]=$map[$id];$rows=[];botNavRow($rows,$t[9],$route,$private);
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$t[$i].($rows?'':"\n\n".$t[17]),'reply_markup'=>['inline_keyboard'=>$rows]]);
}

function menuLabels(string $locale): array {
    $ids=['benefits','residence','transport','health','universities','museums','events','courses','career','rights','living','community','scholarships','language','help','web'];
    $labels=[
        'tr'=>['🎁 Öğrenci fırsatları','🪪 İkamet ve adres','🚇 Ulaşım','🛡️ Sağlık ve sigorta','🎓 Üniversiteler','🏛️ İstanbul keşfi','📅 Etkinlikler','📚 Ücretsiz kurslar','💼 Kariyer ve staj','⚖️ Öğrenci hakları','🏠 Yaşam ve belgeler','🤝 Topluluk','🏅 Burs ve yurt','🌐 Dil','❓ Yardım','🌐 UniAtlas uygulaması'],
        'en'=>['🎁 Student benefits','🪪 Residence & address','🚇 Transport','🛡️ Health & insurance','🎓 Universities','🏛️ Explore Istanbul','📅 Events','📚 Free courses','💼 Jobs & internships','⚖️ Student rights','🏠 Costs & documents','🤝 Community','🏅 Scholarships & housing','🌐 Language','❓ Help','🌐 Open UniAtlas app'],
        'fa'=>['🎁 فرصت‌های دانشجویی','🪪 اقامت و آدرس','🚇 حمل‌ونقل','🛡️ سلامت و بیمه','🎓 دانشگاه‌ها','🏛️ استانبول‌گردی','📅 رویدادها','📚 کلاس‌های رایگان','💼 کار و کارآموزی','⚖️ حقوق دانشجو','🏠 هزینه‌ها و فرم‌ها','🤝 جامعه دانشجویی','🏅 بورسیه و خوابگاه','🌐 زبان','❓ راهنما','🌐 ورود به اپلیکیشن UniAtlas'],
        'ar'=>['🎁 مزايا الطلاب','🪪 الإقامة والعنوان','🚇 المواصلات','🛡️ الصحة والتأمين','🎓 الجامعات','🏛️ اكتشف إسطنبول','📅 الفعاليات','📚 دورات مجانية','💼 العمل والتدريب','⚖️ حقوق الطلاب','🏠 المعيشة والوثائق','🤝 المجتمع','🏅 المنح والسكن','🌐 اللغة','❓ مساعدة','🌐 افتح تطبيق UniAtlas'],
    ];
    $t=botWords($locale);return array_merge(array_combine($ids,$labels[lang($locale)]),['toolkit'=>$t[0],'forms'=>$t[1],'metro'=>$t[2],'latest'=>$t[3]]);
}
function menuRoute(string $text,string $preferred): ?array {
    foreach(array_unique(array_merge([lang($preferred)],LANGUAGES)) as $locale){
        $id=array_search($text,menuLabels($locale),true);
        if($id!==false)return [$locale,$id];
    }
    return null;
}
function configureAppMenu(int $chat,string $locale): void {
    $url=botAppLink('home');if($url===null)return;
    $titles=['tr'=>'UniAtlas','en'=>'UniAtlas','fa'=>'UniAtlas','ar'=>'UniAtlas'];
    try {telegram('setChatMenuButton',['chat_id'=>$chat,'menu_button'=>['type'=>'web_app','text'=>$titles[$locale],'web_app'=>['url'=>$url]]]);}catch(Throwable $e){error_log('UniAtlas menu button unavailable');}
}
function sendMenu(int $chat,string $locale,bool $private): void {
    global $miniAppUrl;
    $labels=menuLabels($locale);
    $welcome=['tr'=>'UniAtlas — Bir konu seçin.','en'=>'UniAtlas — Choose a topic.','fa'=>'به UniAtlas خوش آمدید! موضوعی انتخاب کنید.','ar'=>'مرحباً بك في UniAtlas — اختر موضوعًا.'];
    if(!$private){
        $rows=[];foreach(array_chunk(catalog($locale),2) as $chunk){$rows[]=array_map(fn($i)=>['text'=>$labels[$i['id']]??$i['title'],'callback_data'=>'topic:'.$locale.':'.$i['id']],$chunk);}
        $rows[]=[['text'=>$labels['toolkit'],'callback_data'=>'toolkit:'.$locale],['text'=>$labels['latest'],'callback_data'=>'latest:'.$locale]];
        foreach(['forms','metro'] as $section)botNavRow($rows,$labels[$section],$section,false);
        $rows[]=[['text'=>$labels['language'],'callback_data'=>'languages']];
        telegram('sendMessage',['chat_id'=>$chat,'text'=>$welcome[$locale],'reply_markup'=>['inline_keyboard'=>$rows]]);return;
    }
    $rows=[[['text'=>$labels['toolkit'],'style'=>'primary'],['text'=>$labels['latest']]], [['text'=>$labels['forms']],['text'=>$labels['metro']]], [['text'=>$labels['benefits'],'style'=>'success']]];
    foreach(array_chunk(['residence','transport','health','universities','museums','events','courses','career','rights','living','community','scholarships','language','help'],2) as $pair){$rows[]=array_map(fn($id)=>['text'=>$labels[$id]],$pair);}
    if(($home=botAppLink('home'))!==null)$rows[]=[['text'=>$labels['web'],'style'=>'primary','web_app'=>['url'=>$home]]];
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$welcome[$locale],'reply_markup'=>['keyboard'=>$rows,'resize_keyboard'=>true,'is_persistent'=>false,'one_time_keyboard'=>false]]);
    configureAppMenu($chat,$locale);
}
function sendLanguages(int $chat): void {
    telegram('sendMessage',['chat_id'=>$chat,'text'=>'Dil / Language / زبان / اللغة','reply_markup'=>['inline_keyboard'=>[[['text'=>'Türkçe','callback_data'=>'lang:tr'],['text'=>'English','callback_data'=>'lang:en']],[['text'=>'فارسی','callback_data'=>'lang:fa'],['text'=>'العربية','callback_data'=>'lang:ar']]]]]);
}
function richTopic(array $item,string $locale,string $note): array {
    $h=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $labels=['tr'=>['Kaynak rehberi','Bağlantılar','Bu bilgi hakkında','Bu dizin henüz doğrulanmış bir öğrenci rehberi değildir.'], 'en'=>['Source directory','Links','About this information','This directory is not yet a verified student guide.'], 'fa'=>['راهنمای منابع','پیوندها','درباره این اطلاعات','این فهرست هنوز یک راهنمای تأییدشده دانشجویی نیست.'], 'ar'=>['دليل المصادر','الروابط','حول هذه المعلومات','هذا الدليل ليس مرجعًا طلابيًا موثقًا بعد.']];
    $t=$labels[$locale];
    $html='<h1>'.$h($item['icon'].' '.$item['title']).'</h1><p>'.$h($note).'</p><hr/><h2>'.$h($t[1]).'</h2>';
    if($item['sources']){
        $html.='<ul>';foreach($item['sources'] as $src){if(!filter_var($src['url'],FILTER_VALIDATE_URL)||!str_starts_with($src['url'],'https://'))continue;$html.='<li><a href="'.$h($src['url']).'">'.$h($src['name']).'</a></li>';}$html.='</ul>';
    }else{$html.='<p>—</p>';}
    $html.='<details><summary>'.$h($t[2]).'</summary><p>'.$h($t[3]).'</p></details><footer>UniAtlas · '.$h($t[0]).'</footer>';
    return ['html'=>$html,'is_rtl'=>in_array($locale,['fa','ar'],true)];
}
function sendTopic(int $chat,string $locale,string $id,bool $private): void {
    $t=botWords($locale);
    foreach(catalog($locale) as $item){if($item['id']!==$id)continue;
        $rows=[];botNavRow($rows,$id==='universities'?$t[8]:$t[9],$id==='universities'?'universities':'topic/'.$id,$private);
        if($id==='transport')botNavRow($rows,$t[2],'metro',$private);
        if(in_array($id,['residence','living','rights'],true))botNavRow($rows,$t[1],'forms',$private);
        $items=botPublished($locale,$id);botGuideRows($rows,$items,$private);
        foreach(array_slice($item['sources'],0,8) as $s)if(filter_var($s['url'],FILTER_VALIDATE_URL)&&str_starts_with($s['url'],'https://'))$rows[]=[['text'=>$s['name'],'url'=>$s['url']]];
        $rows[]=[['text'=>['tr'=>'↩ Menü','en'=>'↩ Menu','fa'=>'↩ منوی اصلی','ar'=>'↩ القائمة'][$locale],'callback_data'=>'lang:'.$locale]];
        $note=$items===null?$t[12]:(!$items?$t[11]:$t[16]);
        telegram('sendMessage',['chat_id'=>$chat,'text'=>$item['icon'].' '.$item['title']."\n\n".$note."\n".$t[14],'reply_markup'=>['inline_keyboard'=>$rows]]);return;
    }
}

try{
    if(isset($update['message'])){
        $m=$update['message'];$text=$m['text']??'';
        if(!is_string($text)||!isset($m['chat']['id']))exit;
        $private=($m['chat']['type']??'')==='private';$chat=(int)$m['chat']['id'];
        $preferred=lang(explode('-',$m['from']['language_code']??'tr')[0]);
        if(preg_match('/^\/(start|menu)(?:@\w+)?(?:\s|$)/',$text)){sendMenu($chat,$preferred,$private);exit;}
        if(preg_match('/^\/(toolkit|forms|metro|universities|latest)(?:@\w+)?(?:\s|$)/',$text,$cmd)){
            if(!$private)exit;
            if($cmd[1]==='toolkit')sendToolkit($chat,$preferred,true);
            elseif($cmd[1]==='latest')sendLatest($chat,$preferred,true);
            else sendAppSection($chat,$preferred,$cmd[1],true);
            exit;
        }
        if(!$private)exit;
        $route=menuRoute($text,$preferred);if($route===null)exit;
        [$locale,$id]=$route;
        if($id==='toolkit'){sendToolkit($chat,$locale,true);}
        elseif($id==='latest'){sendLatest($chat,$locale,true);}
        elseif(in_array($id,['forms','metro'],true)){sendAppSection($chat,$locale,$id,true);}
        elseif($id==='language'){sendLanguages($chat);}
        elseif($id==='help'){
            $help=['tr'=>'Bir konu seçerek kaynaklara ulaşın. Dil düğmesiyle dili değiştirin. /start ana menüyü açar.','en'=>'Choose a topic for source links. Use Language to switch languages. /start opens the main menu.','fa'=>'برای دیدن منابع، یک موضوع را انتخاب کنید. با دکمه زبان، زبان را تغییر دهید. دستور /start منوی اصلی را باز می‌کند.','ar'=>'اختر موضوعًا لعرض المصادر. استخدم زر اللغة لتغييرها. /start يفتح القائمة الرئيسية.'];
            telegram('sendMessage',['chat_id'=>$chat,'text'=>$help[$locale]]);
        }elseif($id==='web'){sendMenu($chat,$locale,true);}
        else sendTopic($chat,$locale,$id,true);
    }elseif(isset($update['callback_query'])){
        $c=$update['callback_query'];$d=$c['data']??'';$chat=$c['message']['chat']??null;
        if(!is_array($chat)||!is_string($d)||!isset($c['id'],$chat['id']))exit;
        telegram('answerCallbackQuery',['callback_query_id'=>$c['id']]);
        $id=(int)$chat['id'];$private=($chat['type']??'')==='private';
        if($d==='languages')sendLanguages($id);
        elseif(preg_match('/^lang:(tr|en|fa|ar)$/',$d,$match))sendMenu($id,$match[1],$private);
        elseif(preg_match('/^toolkit:(tr|en|fa|ar)$/',$d,$match))sendToolkit($id,$match[1],$private);
        elseif(preg_match('/^latest:(tr|en|fa|ar)$/',$d,$match))sendLatest($id,$match[1],$private);
        elseif(preg_match('/^topic:(tr|en|fa|ar):([a-z]+)$/',$d,$match))sendTopic($id,$match[1],$match[2],$private);
    }
}catch(Throwable $e){error_log('UniAtlas Telegram delivery failed');http_response_code(502);}
