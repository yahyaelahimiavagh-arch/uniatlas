<?php
declare(strict_types=1);
ini_set('display_errors','0');
$cli=PHP_SAPI==='cli';
if($cli&&($argv[1]??'')!=='--daily-fact'){fwrite(STDERR,"Use --daily-fact\n");exit(2);}
if (!$cli&&($_SERVER['REQUEST_METHOD']??'')!=='POST') { http_response_code(405); exit; }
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
if ($token==='' || (!$cli&&($secret===''||!hash_equals($secret,$_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']??'')))) { if($cli){fwrite(STDERR,"Bot configuration unavailable\n");exit(2);}http_response_code(403);exit; }
require_once $privateRoot.'/src/catalog.php';
require_once __DIR__.'/guide-feed.php';
require_once __DIR__.'/bot-cover.php';
require_once $privateRoot.'/src/production-routing.php';
require_once $privateRoot.'/src/native-telegram.php';
require_once $privateRoot.'/src/native-extras.php';
require_once $privateRoot.'/src/feedback-plus.php';
$feedbackAdmin=uaFbPlusAdminId($cfg['feedback_admin_chat_id']??getenv('UNIATLAS_FEEDBACK_ADMIN_CHAT_ID')?:null);
$update=[];if(!$cli){$raw=file_get_contents('php://input',false,null,0,1048576);$update=json_decode($raw,true);if(!is_array($update)){http_response_code(400);exit;}}
function telegram(string $method,array $payload): mixed {
    global $token,$uaReplyChat,$uaReplyThread;
    if(isset($uaReplyChat,$uaReplyThread)&&($payload['chat_id']??null)===$uaReplyChat&&!isset($payload['message_thread_id'])&&in_array($method,['sendMessage','sendPhoto','sendRichMessage','sendWidget','sendPoll'],true))$payload['message_thread_id']=$uaReplyThread;
    $c=curl_init('https://api.telegram.org/bot'.$token.'/'.$method);
    $multipart=isset($payload['photo'])&&($payload['photo'] instanceof CURLFile||$payload['photo'] instanceof CURLStringFile);
    if($multipart){$body=[];foreach($payload as $k=>$v)$body[$k]=is_array($v)||is_bool($v)?json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):$v;}
    else $body=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>$multipart?[]:['Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>12]);
    $result=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    $decoded=is_string($result)?json_decode($result,true):null;
    if($code!==200||!($decoded['ok']??false))throw new UaNativeApiError((int)$code,uaNativeApiReason($decoded['description']??null));
    return $decoded['result']??null;
}

function uaLocalizedTopics(string $locale): array {
    return $locale==='ru'?['study'=>'🎓 Учёба','living'=>'🏙 Жизнь в Стамбуле','notices'=>'📢 Объявления','tools'=>'🧰 Инструменты','support'=>'💬 Поддержка']:uaExtraTopics();
}
function uaExtraOpenTopic(string $root,int $chat,string $kind,string $locale='en'): void {
    $ru=$locale==='ru';$topics=uaLocalizedTopics($locale);
    try{
        $me=telegram('getMe',[]);
        if(empty($me['has_topics_enabled'])){telegram('sendMessage',['chat_id'=>$chat,'text'=>$ru?'Личные темы не включены в BotFather.':'Private topics are not enabled in BotFather.']);return;}
        $id=uaExtraTopic($root,$chat,$kind,static fn($name)=>telegram('createForumTopic',['chat_id'=>$chat,'name'=>$topics[$kind]??$name]));
        if($id===null){telegram('sendMessage',['chat_id'=>$chat,'text'=>$ru?'Попытка создания темы уже была; проверьте свои темы.':'Topic creation was previously attempted; check your topics.']);return;}
        uaExtraMetric($root,'topic',uaFactDay());
        $username=$me['username']??'';
        $p=['chat_id'=>$chat,'text'=>$topics[$kind]];
        if(preg_match('/^[a-zA-Z0-9_]{5,32}$/D',$username))$p['reply_markup']=['inline_keyboard'=>[[['text'=>$ru?'Открыть тему':'Open topic','url'=>'https://t.me/'.$username.'/'.$id]]]];
        telegram('sendMessage',$p);
    }catch(UaNativeApiError $e){telegram('sendMessage',['chat_id'=>$chat,'text'=>($ru?'Личная тема недоступна · HTTP ':'Private topic not available · HTTP ').$e->getCode().' · '.$e->reason]);}
}
function botWords(string $locale): array {
    if($locale==='ru')return ['🧰 Студенческие инструменты','📑 Бланки и документы','🗺 Карта метро','📰 Последние руководства','📋 Чек-лист нового студента','🧮 Ежемесячный бюджет','📅 Личные сроки','🔖 Сохранённое','🎓 Справочник университетов','Открыть в UniAtlas','Инструменты работают в браузере. Личные данные инструментов не хранятся в сообщениях Telegram. Нет синхронизации между устройствами.','Пока нет опубликованных руководств.','Руководства сейчас недоступны.','Все руководства','Официальные источники (уточняйте актуальность отдельно).','Выберите студенческий инструмент.','Опубликованные руководства','Ссылка приложения пока не настроена.'];
    return json_decode('{"tr":["🧰 Öğrenci araçları","📑 Formlar ve belgeler","🗺 Metro haritası","📰 Son yayımlanan rehberler","📋 Kontrol listesi","🧮 Aylık bütçe","📅 Kişisel son tarihler","🔖 Kaydedilenler","🎓 Üniversite rehberi","UniAtlas\'ta aç","Araçlar tarayıcıda çalışır; kişisel veriler Telegram mesajlarında tutulmaz. Cihazlar arası eşitleme yoktur.","Henüz yayımlanmış rehber yok.","Rehberler şu anda kullanılamıyor.","Tüm rehberleri gör","Resmî kaynaklar (güncellik ayrıca kontrol edilmeli).","Öğrenci araçlarını seçin.","Yayımlanmış rehberler","Uygulama bağlantısı henüz yapılandırılmadı."],"en":["🧰 Student toolkit","📑 Forms & documents","🗺 Metro map","📰 Latest published guides","📋 New student checklist","🧮 Monthly budget","📅 Personal deadlines","🔖 Saved items","🎓 University directory","Open in UniAtlas","Tools run in your browser. Personal tool data is not stored in Telegram messages. No cross-device sync.","No published guides yet.","Guides are currently unavailable.","View all guides","Official source links (check current information separately).","Choose a student tool.","Published guides","The app link is not configured yet."],"fa":["🧰 دستیار دانشجویی","📑 فرم‌ها و مدارک","🗺 نقشه مترو","📰 تازه‌ترین راهنماها","📋 چک‌لیست دانشجوی تازه‌وارد","🧮 بودجه ماهانه","📅 مهلت‌های شخصی","🔖 ذخیره‌شده‌ها","🎓 دایرةالمعارف دانشگاه‌ها","باز کردن در UniAtlas","ابزارها در مرورگر کار می‌کنند. اطلاعات شخصی ابزارها در پیام‌های تلگرام ذخیره نمی‌شوند و همگام‌سازی بین دستگاه‌ها وجود ندارد.","هنوز راهنمایی منتشر نشده است.","راهنماها فعلاً در دسترس نیستند.","مشاهده همه راهنماها","منابع رسمی (اطلاعات به‌روز را جداگانه بررسی کنید).","یکی از ابزارهای دانشجویی را انتخاب کن.","راهنماهای منتشرشده","لینک برنامه هنوز تنظیم نشده است."],"ar":["🧰 أدوات الطلاب","📑 النماذج والوثائق","🗺 خريطة المترو","📰 أحدث الأدلة المنشورة","📋 قائمة الطالب الجديد","🧮 الميزانية الشهرية","📅 مواعيدي الشخصية","🔖 المحفوظات","🎓 دليل الجامعات","افتح في UniAtlas","تعمل الأدوات في المتصفح ولا تُخزن بياناتها الشخصية في رسائل تيليغرام. لا توجد مزامنة بين الأجهزة.","لا توجد أدلة منشورة بعد.","الأدلة غير متاحة حالياً.","عرض جميع الأدلة","المصادر الرسمية (تحقق من أحدث المعلومات بشكل منفصل).","اختر أداة طلابية.","الأدلة المنشورة","لم يتم إعداد رابط التطبيق بعد."]}',true,512,JSON_THROW_ON_ERROR)[uaPublicLocale($locale)];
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
    if(in_array($GLOBALS['uaLinkLocale']??null,PUBLIC_LANGUAGES,true))$params['lang']=$GLOBALS['uaLinkLocale'];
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
    $curated=uaPublicGuides($locale,$category);
    try{
        $db=uaDatabase();
        $sql="SELECT a.id,a.slug,a.category_id,a.audience,r.revision,r.verified_at,r.review_due_at,r.expires_at,t.title,t.summary FROM ua_articles a JOIN ua_categories c ON c.id=a.category_id JOIN ua_article_revisions r ON r.article_id=a.id AND r.revision=a.published_revision JOIN ua_article_translations t ON t.article_id=r.article_id AND t.revision=r.revision WHERE c.enabled=1 AND a.status='published' AND t.locale=? AND t.review_status='approved' AND r.verified_at IS NOT NULL AND r.verified_at<=UTC_TIMESTAMP() AND (r.review_due_at IS NULL OR r.review_due_at>UTC_TIMESTAMP()) AND (r.expires_at IS NULL OR r.expires_at>UTC_TIMESTAMP()) AND EXISTS(SELECT 1 FROM ua_article_sources s WHERE s.article_id=r.article_id AND s.revision=r.revision AND s.verified_at IS NOT NULL AND s.verified_at<=UTC_TIMESTAMP())";
        $args=[uaPublicLocale($locale)];if($category!==''){$sql.=' AND a.category_id=?';$args[]=$category;}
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
        $seen=array_fill_keys(array_column($curated,'slug'),true);foreach($items as $x)if(!isset($seen[$x['slug']]))$curated[]=$x;
        return $curated;
    }catch(Throwable $e){error_log('UniAtlas bot DB guides unavailable');return $curated;}
}
function botGuideRows(array &$rows,?array $items,bool $private): void {
    foreach(array_slice($items??[],0,8) as $x){
        $title=$x['title'];if(preg_match('/^.{1,55}/us',$title,$m))$title=$m[0].($m[0]===$title?'':'…');
        botNavRow($rows,'📄 '.$title,'article/'.$x['slug'],$private);
    }
}
function sendToolkit(int $chat,string $locale,bool $private): void {
    $GLOBALS['uaLinkLocale']=$locale;
    $t=botWords($locale);$rows=[];
    foreach(['check','budget','dates','saved'] as $i=>$key)botNavRow($rows,$t[$i+4],'toolkit/'.$key,$private);
    $text=$t[15]."\n\n".($rows?$t[10]:$t[17]);
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$text,'reply_markup'=>['inline_keyboard'=>$rows]]);
}
function sendLatest(int $chat,string $locale,bool $private): void {
    $GLOBALS['uaLinkLocale']=$locale;
    $t=botWords($locale);$rows=[];$items=botPublished($locale);botGuideRows($rows,$items,$private);
    botNavRow($rows,$t[13],'topics',$private);
    $note=$items===null?$t[12]:(!$items?$t[11]: (botAppLink('home')===null?$t[17]:$t[16]));
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$t[3]."\n\n".$note,'reply_markup'=>['inline_keyboard'=>$rows]]);
}
function sendAppSection(int $chat,string $locale,string $id,bool $private): void {
    $GLOBALS['uaLinkLocale']=$locale;
    $t=botWords($locale);$map=['forms'=>[1,'forms'],'metro'=>[2,'metro'],'universities'=>[8,'universities']];
    if(!isset($map[$id]))return;[$i,$route]=$map[$id];$rows=[];botNavRow($rows,$t[9],$route,$private);
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$t[$i].($rows?'':"\n\n".$t[17]),'reply_markup'=>['inline_keyboard'=>$rows]]);
}

function uaPublicMenuLabels(string $locale): array {
    return array_combine(['dailyfacts','dailyoffers','dailynotices','dailycalendar','allguides'],[
        'tr'=>['💡 Bilgi arşivi','🎁 Fırsat arşivi','📢 Resmî duyurular','📅 Öğrenci takvimi','📚 Tüm rehberler'],
        'en'=>['💡 Facts archive','🎁 Opportunities archive','📢 Official notices','📅 Student calendar','📚 All guides'],'ru'=>['💡 Архив фактов','🎁 Архив возможностей','📢 Официальные объявления','📅 Студенческий календарь','📚 Все руководства'],
        'fa'=>['💡 آرشیو دانستنی‌ها','🎁 آرشیو فرصت‌ها','📢 اطلاعیه‌های رسمی','📅 تقویم دانشجویی','📚 همه راهنماها'],
        'ar'=>['💡 أرشيف المعلومات','🎁 أرشيف الفرص','📢 الإعلانات الرسمية','📅 التقويم الطلابي','📚 جميع الأدلة']
    ][uaPublicLocale($locale)]);
}
function uaPublicArchiveFacts(string $locale,bool $opportunity): array {
    return uaFactEligible(
        uaFactPool($opportunity,$locale),
        $locale,'all',uaFactDay(),$opportunity
    );
}
function uaPublicShort(string $s,int $n=48): string {
    $s=preg_replace('/\s+/u',' ',trim($s))??$s;
    if(preg_match('/^.{1,'.$n.'}/us',$s,$m))return $m[0].($m[0]===$s?'':'…');return $s;
}
// Initial archive opens a message; page callbacks edit that exact bot message.
function uaPublicArchiveReply(array $payload,?int $messageId,callable $send): void {
    if($messageId===null){$send('sendMessage',$payload);return;}
    if($messageId<1)return;
    $payload['message_id']=$messageId;
    try{$send('editMessageText',$payload);}catch(RuntimeException $e){
        // A repeated callback can legitimately result in "message is not modified".
        // Do not fall back to a new message, even if the original is no longer editable.
        if($e->getCode()!==400)throw $e;
        error_log('UniAtlas archive edit rejected');
    }
}
function uaPublicArchive(int $chat,string $locale,string $kind,int $page=0,?int $messageId=null): void {
    $GLOBALS['uaLinkLocale']=$locale;
    $labels=uaPublicMenuLabels($locale);if(!isset($labels[$kind]))return;
    $day=uaFactDay();
    if($kind==='dailycalendar'){uaSendCalendar(uaCalendarItems($locale,'all',$day),$locale,$day,$chat,null,'telegram');return;}
    if($kind==='dailynotices'){
        $items=uaNoticeItems($locale,'all',$day);
        if($items){uaSendNotice(array_slice($items,0,2),$locale,$chat,null,'telegram');return;}
    }else{
        $items=$kind==='allguides'?uaPublicGuides($locale):uaPublicArchiveFacts($locale,$kind==='dailyoffers');
        $page=max(0,min($page,max(0,(int)ceil(count($items)/8)-1)));$rows=[];
        foreach(array_slice($items,$page*8,8) as $x){
            $key=$kind==='allguides'?$x['slug']:$x['id'];$prefix=$kind==='allguides'?'g':($kind==='dailyoffers'?'o':'f');
            $title=$kind==='allguides'?$x['title']:$x['translations'][$locale];
            $rows[]=[['text'=>uaPublicShort($title),'callback_data'=>'pub:'.$prefix.':'.$locale.':'.$key]];
        }
        $nav=[];if($page>0)$nav[]=['text'=>'‹','callback_data'=>'list:'.$kind.':'.$locale.':'.($page-1)];
        if(($page+1)*8<count($items))$nav[]=['text'=>'›','callback_data'=>'list:'.$kind.':'.$locale.':'.($page+1)];if($nav)$rows[]=$nav;
        botNavRow($rows,botWords($locale)[9],$kind==='allguides'?'topics':'home',true);
        $empty=['fa'=>'فعلاً محتوای معتبر موجود نیست.','tr'=>'Şu anda geçerli içerik yok.','en'=>'No current content.','ru'=>'Нет актуального контента.','ar'=>'لا يوجد محتوى صالح حالياً.'][$locale];
        uaPublicArchiveReply(['chat_id'=>$chat,'text'=>$labels[$kind]."\n\n".($items?(($page+1).' / '.max(1,(int)ceil(count($items)/8)).' · '.count($items)):$empty),'reply_markup'=>['inline_keyboard'=>$rows]],$messageId,'telegram');return;
    }
    $empty=['fa'=>'اطلاعیه تازه تأییدشده‌ای موجود نیست.','tr'=>'Yeni doğrulanmış duyuru yok.','en'=>'No fresh verified notices.','ru'=>'Нет свежих проверенных объявлений.','ar'=>'لا توجد إعلانات جديدة موثقة.'][$locale];
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$labels[$kind]."\n\n".$empty]);
}
function uaPublicOpen(int $chat,string $locale,string $kind,string $key): void {
    $GLOBALS['uaLinkLocale']=$locale;
    if($kind!=='g'){
        foreach(uaPublicArchiveFacts($locale,$kind==='o') as $x)if($x['id']===$key){uaSendFact($x,$locale,$chat,null,'telegram',$kind==='o');return;}
        return;
    }
    $items=uaPublicGuides($locale,'',$key);if(!$items)return;$x=$items[0];$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $rows=[];foreach($x['sources'] as $s)$rows[]=[['text'=>'✓ '.uaPublicShort($s['name']),'url'=>$s['url'],'style'=>'success']];
    botNavRow($rows,botWords($locale)[9],'article/'.$key,true);
    uaAiAppend($rows,$locale,$x['title'],$x['sources'][0]['url']??'',$x['verified_at']??'',$key);
    uaFbPlusArticleRow($rows,$locale,$key);
    $checked=['tr'=>'Son kontrol','en'=>'Last checked','ru'=>'Последняя проверка','fa'=>'آخرین بررسی','ar'=>'آخر مراجعة'][$locale];
    $text='<b>'.$h($x['title'])."</b>\n\n".$h($x['body'])."\n\n".$h($checked).': '.$h($x['verified_at']);
    uaCoverSend(['chat_id'=>$chat,'text'=>$text,'parse_mode'=>'HTML','link_preview_options'=>['is_disabled'=>true],'reply_markup'=>['inline_keyboard'=>$rows]],[$x],$locale,'guide','telegram');
}

function uaKeyboardWords(string $locale): array {
    return [
      'tr'=>['▾ Klavyeyi gizle','☰ Klavyeyi aç','Klavye gizlendi.','Menü: /menu · Mesaj içi: /menuinline'],
      'en'=>['▾ Hide keyboard','☰ Open keyboard','Keyboard hidden.','Menu: /menu · Inline: /menuinline'],
      'fa'=>['▾ مخفی کردن کیبورد','☰ باز کردن کیبورد','کیبورد مخفی شد.','منو: /menu · منوی داخل پیام: /menuinline'],
      'ar'=>['▾ إخفاء لوحة الأزرار','☰ فتح لوحة الأزرار','تم إخفاء لوحة الأزرار.','القائمة: /menu · قائمة داخل الرسالة: /menuinline'],
      'ru'=>['▾ Скрыть клавиатуру','☰ Открыть клавиатуру','Клавиатура скрыта.','Меню: /menu · В сообщении: /menuinline']
    ][uaPublicLocale($locale)];
}
function menuLabels(string $locale): array {
    $ids=['benefits','residence','transport','health','universities','museums','events','courses','career','rights','living','community','scholarships','language','help','web'];
    $labels=[
        'tr'=>['🎁 Öğrenci fırsatları','🪪 İkamet ve adres','🚇 Ulaşım','🛡️ Sağlık ve sigorta','🎓 Üniversiteler','🏛️ İstanbul keşfi','📅 Etkinlikler','📚 Ücretsiz kurslar','💼 Kariyer ve staj','⚖️ Öğrenci hakları','🏠 Yaşam ve belgeler','🤝 Topluluk','🏅 Burs ve yurt','🌐 Dil','❓ Yardım','🌐 UniAtlas uygulaması'],
        'en'=>['🎁 Student benefits','🪪 Residence & address','🚇 Transport','🛡️ Health & insurance','🎓 Universities','🏛️ Explore Istanbul','📅 Events','📚 Free courses','💼 Jobs & internships','⚖️ Student rights','🏠 Costs & documents','🤝 Community','🏅 Scholarships & housing','🌐 Language','❓ Help','🌐 Open UniAtlas app'],'ru'=>['🎁 Студенческие возможности','🪪 ВНЖ и адрес','🚇 Транспорт','🛡️ Здоровье и страхование','🎓 Университеты','🏛️ Изучайте Стамбул','📅 События','📚 Бесплатные курсы','💼 Работа и стажировки','⚖️ Права студентов','🏠 Расходы и документы','🤝 Сообщество','🏅 Стипендии и жильё','🌐 Язык','❓ Помощь','🌐 Открыть UniAtlas'],
        'fa'=>['🎁 فرصت‌های دانشجویی','🪪 اقامت و آدرس','🚇 حمل‌ونقل','🛡️ سلامت و بیمه','🎓 دانشگاه‌ها','🏛️ استانبول‌گردی','📅 رویدادها','📚 کلاس‌های رایگان','💼 کار و کارآموزی','⚖️ حقوق دانشجو','🏠 هزینه‌ها و فرم‌ها','🤝 جامعه دانشجویی','🏅 بورسیه و خوابگاه','🌐 زبان','❓ راهنما','🌐 ورود به اپلیکیشن UniAtlas'],
        'ar'=>['🎁 مزايا الطلاب','🪪 الإقامة والعنوان','🚇 المواصلات','🛡️ الصحة والتأمين','🎓 الجامعات','🏛️ اكتشف إسطنبول','📅 الفعاليات','📚 دورات مجانية','💼 العمل والتدريب','⚖️ حقوق الطلاب','🏠 المعيشة والوثائق','🤝 المجتمع','🏅 المنح والسكن','🌐 اللغة','❓ مساعدة','🌐 افتح تطبيق UniAtlas'],
    ];
    $t=botWords($locale);$tg=['tr'=>'✈️ Telegram grubu','en'=>'✈️ Telegram group','ru'=>'✈️ Группа Telegram','fa'=>'✈️ گروه تلگرام','ar'=>'✈️ مجموعة تيليجرام'];return array_merge(array_combine($ids,$labels[uaPublicLocale($locale)]),['telegramgroup'=>$tg[uaPublicLocale($locale)]],['toolkit'=>$t[0],'forms'=>$t[1],'metro'=>$t[2],'latest'=>$t[3]],uaPublicMenuLabels($locale),['feedback'=>uaFeedbackWords($locale)[0],'hidemenu'=>uaKeyboardWords($locale)[0]]);
}
function menuRoute(string $text,string $preferred): ?array {
    foreach(array_unique(array_merge([uaPublicLocale($preferred)],PUBLIC_LANGUAGES)) as $locale){
        $id=array_search($text,menuLabels($locale),true);
        if($id!==false)return [uaPublicLocale($preferred),$id];
    }
    return null;
}
function configureAppMenu(int $chat,string $locale): void {
    $url=botAppLink('home');if($url===null)return;
    $titles=['tr'=>'UniAtlas','en'=>'UniAtlas','ru'=>'UniAtlas','fa'=>'UniAtlas','ar'=>'UniAtlas'];
    try {telegram('setChatMenuButton',['chat_id'=>$chat,'menu_button'=>['type'=>'web_app','text'=>$titles[$locale],'web_app'=>['url'=>$url]]]);}catch(Throwable $e){error_log('UniAtlas menu button unavailable');}
}
function uaCommunityLinks(): array {
    $raw=@file_get_contents(__DIR__.'/community-links.json');
    $cfg=is_string($raw)?json_decode($raw,true):null;
    if(!is_array($cfg))return [];
    $out=[];foreach(['group','bot','channel'] as $key){$url=$cfg[$key]??null;if(is_string($url)&&preg_match('~^https://t\\.me/[A-Za-z0-9_]{5,32}$~D',$url))$out[$key]=$url;}
    return $out;
}
function uaCommunityMessage(int $chat,string $locale): void {
    $words=['tr'=>['Telegram topluluğu','Öğrenci grubuna katıl','UniAtlas botu','Duyuru kanalı'],'en'=>['Telegram community','Join student group','UniAtlas bot','Announcement channel'],'ru'=>['Сообщество Telegram','Вступить в группу студентов','Бот UniAtlas','Канал объявлений'],'fa'=>['جامعه تلگرامی دانشجویان','عضویت در گروه دانشجویان','ربات UniAtlas','کانال اطلاعیه‌ها'],'ar'=>['مجتمع الطلاب على تيليجرام','انضم إلى مجموعة الطلاب','بوت UniAtlas','قناة الإعلانات']];
    $t=$words[uaPublicLocale($locale)];$links=uaCommunityLinks();$rows=[];
    foreach(['group','bot','channel'] as $i=>$key)if(isset($links[$key]))$rows[]=[['text'=>$t[$i+1],'url'=>$links[$key]]];
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$t[0],'reply_markup'=>['inline_keyboard'=>$rows]]);
}
function uaPrivateMenuAction(int $chat,string $locale,string $id): void {
    if(!isset(menuLabels($locale)[$id]))return;
    $GLOBALS['uaLinkLocale']=$locale;
        if(isset(uaPublicMenuLabels($locale)[$id])){uaPublicArchive($chat,$locale,$id);}
        elseif($id==='toolkit'){sendToolkit($chat,$locale,true);}
        elseif($id==='latest'){sendLatest($chat,$locale,true);}
        elseif(in_array($id,['forms','metro'],true)){sendAppSection($chat,$locale,$id,true);}
        elseif($id==='telegramgroup'){uaCommunityMessage($chat,$locale);}
         elseif($id==='feedback'){telegram('sendMessage',['chat_id'=>$chat]+uaFbPlusMenu($locale));}
        elseif($id==='hidemenu'){uaHideReplyKeyboard($chat,$locale);}
         elseif($id==='language'){sendLanguages($chat);}
        elseif($id==='help'){
            $help=['tr'=>'Bir konu seçerek kaynaklara ulaşın. Dil düğmesiyle dili değiştirin. /start ana menüyü açar.','en'=>'Choose a topic for source links. Use Language to switch languages. /start opens the main menu.','ru'=>'Выберите тему, чтобы увидеть ссылки на источники. Используйте кнопку «Язык» для смены языка. /start открывает главное меню.','fa'=>'برای دیدن منابع، یک موضوع را انتخاب کنید. با دکمه زبان، زبان را تغییر دهید. دستور /start منوی اصلی را باز می‌کند.','ar'=>'اختر موضوعًا لعرض المصادر. استخدم زر اللغة لتغييرها. /start يفتح القائمة الرئيسية.'];
            telegram('sendMessage',['chat_id'=>$chat,'text'=>$help[$locale]]);
        }elseif($id==='web'){sendMenu($chat,$locale,true);}
        else sendTopic($chat,$locale,$id,true);
}
function uaRefreshKeyboard(int $chat,string $locale,callable $send): void {
    $notice=['tr'=>'Menü yenileniyor…','en'=>'Refreshing menu…','fa'=>'منو در حال به‌روزرسانی…','ar'=>'جارٍ تحديث القائمة…','ru'=>'Обновление меню…'][$locale];
    try{$send('sendMessage',['chat_id'=>$chat,'text'=>$notice,'reply_markup'=>['remove_keyboard'=>true],'disable_notification'=>true]);}
    catch(Throwable $e){error_log('UniAtlas keyboard removal unavailable');}
}
function uaInlineMenuRows(string $locale,bool $expanded): array {
    $GLOBALS['uaLinkLocale']=$locale;$labels=menuLabels($locale);
    $w=['tr'=>['☰ Menüyü aç','▴ Menüyü kapat'],'en'=>['☰ Open menu','▴ Close menu'],'fa'=>['☰ باز کردن منو','▴ بستن منو'],'ar'=>['☰ افتح القائمة','▴ أغلق القائمة'],'ru'=>['☰ Открыть меню','▴ Свернуть меню']][$locale];
    if(!$expanded)return [[['text'=>$w[0],'callback_data'=>'uamn:open','style'=>'primary']]];
    $rows=[[['text'=>$w[1],'callback_data'=>'uamn:close','style'=>'primary']]];
    $keys=[['dailyfacts','dailyoffers'],['dailynotices','dailycalendar'],['allguides'],['toolkit','latest'],['forms','metro'],['benefits'],['residence','transport'],['health','universities'],['museums','events'],['courses','career'],['rights','living'],['community','scholarships'],['language','help'],['telegramgroup']];
    $styles=['dailyfacts'=>'primary','dailyoffers'=>'success','allguides'=>'primary','toolkit'=>'primary','benefits'=>'success'];
    foreach($keys as $pair){$row=[];foreach($pair as $key){
        if($key==='telegramgroup'&&!isset(uaCommunityLinks()['group']))continue;
        $button=['text'=>$labels[$key],'callback_data'=>'uamn:nav:'.$key];if(isset($styles[$key]))$button['style']=$styles[$key];$row[]=$button;
    }if($row)$rows[]=$row;}
    if(($home=botAppLink('home'))!==null)$rows[]=[['text'=>$labels['web'],'web_app'=>['url'=>$home],'style'=>'primary']];
    $rows[]=[['text'=>$labels['feedback'],'callback_data'=>'uamn:nav:feedback']];
    return $rows;
}
function uaInlineMenu(int $chat,string $locale,bool $expanded=true): void {
    $welcome=['tr'=>'UniAtlas — Menü','en'=>'UniAtlas — Menu','fa'=>'UniAtlas — منوی اصلی','ar'=>'UniAtlas — القائمة','ru'=>'UniAtlas — Меню'][$locale];
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$welcome,'reply_markup'=>['inline_keyboard'=>uaInlineMenuRows($locale,$expanded)]]);
}
function uaInlineMenuEdit(int $chat,int $messageId,string $locale,bool $expanded,callable $send): void {
    if($messageId<1)return;
    try{$send('editMessageReplyMarkup',['chat_id'=>$chat,'message_id'=>$messageId,'reply_markup'=>['inline_keyboard'=>uaInlineMenuRows($locale,$expanded)]]);}
    catch(UaNativeApiError $e){if($e->reason!=='MESSAGE_NOT_MODIFIED')throw $e;}
}
function uaReplyMenuRows(string $locale): array {
    $GLOBALS['uaLinkLocale']=$locale;$labels=menuLabels($locale);
    $keys=[['dailyfacts','dailyoffers'],['dailynotices','dailycalendar'],['allguides'],['toolkit','latest'],['forms','metro'],['benefits'],['residence','transport'],['health','universities'],['museums','events'],['courses','career'],['rights','living'],['community','scholarships'],['language','help'],['telegramgroup']];
    $styles=['dailyfacts'=>'primary','dailyoffers'=>'success','allguides'=>'primary','toolkit'=>'primary','benefits'=>'success'];
    $rows=[];foreach($keys as $pair){$row=[];foreach($pair as $key){
        if($key==='telegramgroup'&&!isset(uaCommunityLinks()['group']))continue;
        $button=['text'=>$labels[$key]];if(isset($styles[$key]))$button['style']=$styles[$key];$row[]=$button;
    }if($row)$rows[]=$row;}
    if(($home=botAppLink('home'))!==null)$rows[]=[['text'=>$labels['web'],'web_app'=>['url'=>$home],'style'=>'primary']];
    $rows[]=[['text'=>$labels['hidemenu']]];
    $rows[]=[['text'=>$labels['feedback']]];
    return $rows;
}
function uaHideReplyKeyboard(int $chat,string $locale): void {
    $w=uaKeyboardWords($locale);
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$w[2],'reply_markup'=>['remove_keyboard'=>true]]);
    telegram('sendMessage',['chat_id'=>$chat,'text'=>$w[3],'reply_markup'=>['inline_keyboard'=>[[['text'=>$w[1],'callback_data'=>'uamn:keyboard','style'=>'primary']]]]]);
}
function sendMenu(int $chat,string $locale,bool $private): void {
    $GLOBALS['uaLinkLocale']=$locale;
    global $miniAppUrl;
    $labels=menuLabels($locale);
    $welcome=['tr'=>'UniAtlas — Bir konu seçin.','en'=>'UniAtlas — Choose a topic.','ru'=>'UniAtlas — Выберите тему.','fa'=>'به UniAtlas خوش آمدید! موضوعی انتخاب کنید.','ar'=>'مرحباً بك في UniAtlas — اختر موضوعًا.'];
    if(!$private){
        $rows=[];foreach(array_chunk(catalog($locale),2) as $chunk){$rows[]=array_map(fn($i)=>['text'=>$labels[$i['id']]??$i['title'],'callback_data'=>'topic:'.$locale.':'.$i['id']],$chunk);}
        $rows[]=[['text'=>$labels['toolkit'],'callback_data'=>'toolkit:'.$locale],['text'=>$labels['latest'],'callback_data'=>'latest:'.$locale]];
        foreach(['forms','metro'] as $section)botNavRow($rows,$labels[$section],$section,false);
        $rows[]=[['text'=>$labels['language'],'callback_data'=>'languages']];
        $rows[]=[['text'=>$labels['feedback'],'url'=>'https://t.me/UniAtlasBot?start=feedback']];
        telegram('sendMessage',['chat_id'=>$chat,'text'=>$welcome[$locale],'reply_markup'=>['inline_keyboard'=>$rows]]);return;
    }
    // Default: ordinary Telegram reply keyboard, reusable but not forced open.
    $payload=['chat_id'=>$chat,'text'=>$welcome[$locale]."\n".uaKeyboardWords($locale)[3],'reply_markup'=>['keyboard'=>uaReplyMenuRows($locale),'resize_keyboard'=>true,'is_persistent'=>false,'one_time_keyboard'=>false]];
    try{telegram('sendMessage',$payload);}
    catch(UaNativeApiError $e){if($e->getCode()!==400)throw $e;uaInlineMenu($chat,$locale);}
    configureAppMenu($chat,$locale);
}
function uaRussianMenu(int $chat): void { sendMenu($chat,'ru',true); }
function uaChooseBotLanguage(string $root,int $chat,string $locale): void {
    $saved=uaExtraLocaleSet($root,$chat,$locale);
    if(!$saved){
        telegram('sendMessage',['chat_id'=>$chat,'text'=>'Language could not be saved. / Не удалось сохранить язык.']);
    }
    sendMenu($chat,$locale,true);
}
function sendLanguages(int $chat): void {
    telegram('sendMessage',['chat_id'=>$chat,'text'=>'Dil / Language / زبان / اللغة / Язык','reply_markup'=>['inline_keyboard'=>[[['text'=>'Türkçe','callback_data'=>'lang:tr'],['text'=>'English','callback_data'=>'lang:en']],[['text'=>'فارسی','callback_data'=>'lang:fa'],['text'=>'العربية','callback_data'=>'lang:ar']],[['text'=>'Русский','callback_data'=>'lang:ru']]]]]);
}
function richTopic(array $item,string $locale,string $note): array {
    $h=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $labels=['tr'=>['Kaynak rehberi','Bağlantılar','Bu bilgi hakkında','Bu dizin henüz doğrulanmış bir öğrenci rehberi değildir.'], 'en'=>['Source directory','Links','About this information','This directory is not yet a verified student guide.'],'ru'=>['Справочник источников','Ссылки','Об этой информации','Этот справочник пока не является проверенным студенческим руководством.'], 'fa'=>['راهنمای منابع','پیوندها','درباره این اطلاعات','این فهرست هنوز یک راهنمای تأییدشده دانشجویی نیست.'], 'ar'=>['دليل المصادر','الروابط','حول هذه المعلومات','هذا الدليل ليس مرجعًا طلابيًا موثقًا بعد.']];
    $t=$labels[$locale];
    $html='<h1>'.$h($item['icon'].' '.$item['title']).'</h1><p>'.$h($note).'</p><hr/><h2>'.$h($t[1]).'</h2>';
    if($item['sources']){
        $html.='<ul>';foreach($item['sources'] as $src){if(!filter_var($src['url'],FILTER_VALIDATE_URL)||!str_starts_with($src['url'],'https://'))continue;$html.='<li><a href="'.$h($src['url']).'">'.$h($src['name']).'</a></li>';}$html.='</ul>';
    }else{$html.='<p>—</p>';}
    $html.='<details><summary>'.$h($t[2]).'</summary><p>'.$h($t[3]).'</p></details><footer>UniAtlas · '.$h($t[0]).'</footer>';
    return ['html'=>$html,'is_rtl'=>in_array($locale,['fa','ar'],true)];
}
function sendTopic(int $chat,string $locale,string $id,bool $private): void {
    $GLOBALS['uaLinkLocale']=$locale;
    $t=botWords($locale);
    foreach(catalog($locale) as $item){if($item['id']!==$id)continue;
        $rows=[];botNavRow($rows,$id==='universities'?$t[8]:$t[9],$id==='universities'?'universities':'topic/'.$id,$private);
        if($id==='transport')botNavRow($rows,$t[2],'metro',$private);
        if(in_array($id,['residence','living','rights'],true))botNavRow($rows,$t[1],'forms',$private);
        $items=botPublished($locale,$id);botGuideRows($rows,$items,$private);
        foreach(array_slice($item['sources'],0,8) as $s)if(filter_var($s['url'],FILTER_VALIDATE_URL)&&str_starts_with($s['url'],'https://'))$rows[]=[['text'=>$s['name'],'url'=>$s['url']]];
        $rows[]=[['text'=>['tr'=>'↩ Menü','en'=>'↩ Menu','ru'=>'↩ Меню','fa'=>'↩ منوی اصلی','ar'=>'↩ القائمة'][$locale],'callback_data'=>'lang:'.$locale]];
        $note=$items===null?$t[12]:(!$items?$t[11]:$t[16]);
        telegram('sendMessage',['chat_id'=>$chat,'text'=>$item['icon'].' '.$item['title']."\n\n".$note."\n".$t[14],'reply_markup'=>['inline_keyboard'=>$rows]]);return;
    }
}

/* Test-only daily facts. Read the exact published website data; no duplicate content. */
function uaFactDate(string $s): bool {
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s))return false;
    [$y,$m,$d]=array_map('intval',explode('-',$s));return checkdate($m,$d,$y);
}
function uaFactDay(): string {return (new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');}
function uaFactUrl(string $url): bool {
    return filter_var($url,FILTER_VALIDATE_URL)!==false&&preg_match('~^https://(?:[a-z0-9-]+\.)*(?:gov\.tr|edu\.tr|ibb\.istanbul|metro\.istanbul|istanbulkart\.istanbul)(?:/|$)~iD',$url)===1;
}
function uaOpportunityUrl(string $url): bool {
    return uaFactUrl($url)||in_array($url,['https://github.com/education/students','https://sales.jetbrains.com/hc/en-gb/articles/11557849416594-Who-is-eligible-for-free-individual-educational-licenses','https://www.autodesk.com/support/account/education/students-educators/overview','https://www.microsoft.com/en/education/products/office','https://unity.com/products/unity-student','https://help.figma.com/hc/en-us/articles/360041061214-Figma-for-Education-eligibility-application-and-verification','https://ocw.mit.edu/pages/get-started/','https://www.open.edu/openlearn/free-courses/full-catalogue','https://learn.microsoft.com/en-us/training/support/faq','https://skillsbuild.org/tr/university/students','https://developer.android.com/courses/android-basics-compose/course','https://support.khanacademy.org/hc/tr/articles/202260114-Does-it-cost-money-to-use-Khan-Academy','https://doaj.org/','https://inkscape.org/about/','https://www.zotero.org/','https://www.libreoffice.org/','https://azure.microsoft.com/en-us/pricing/offers/ms-azr-0170p','https://www.canva.com/education/students/','https://www.notion.com/help/notion-for-education','https://erasmus-plus.ec.europa.eu/opportunities/individuals/students/studying-abroad','https://erasmus-plus.ec.europa.eu/opportunities/individuals/students/traineeships-abroad-for-students','https://erasmus-plus.ec.europa.eu/opportunities/individuals/students/erasmus-mundus-joint-masters','https://www2.daad.de/deutschland/stipendium/datenbank/en/21148-scholarship-database/','https://www.blender.org/about/','https://www2.qgis.org/en/site/about/','https://docs.posit.co/ide/user/download.html','https://helpx.adobe.com/in/express/web/adobe-express-subscription/free.html','https://cs50.harvard.edu/x/','https://www.freecodecamp.org/news/free-certificates','https://info.orcid.org/researchers/','https://openstax.org/higher-education','https://dergipark.org.tr/tr/','https://turkce.yee.org.tr/','https://europa.eu/europass/en/create-europass-cv','https://careers.cern/students','https://www.unv.org/become-online-volunteer','https://learnenglish.britishcouncil.org/','https://learngerman.dw.com/en/learn-german/s-9528','https://collections.louvre.fr/en/'],true);
}
function uaFactEligible(array $facts,string $locale,string $audience,string $day,bool $opportunity=false): array {
    if(!uaFactDate($day)||!in_array($locale,['tr','en','fa','ar','ru'],true)||!in_array($audience,['all','local','international'],true))return [];
    $valid=[];$seen=[];
    foreach($facts as $x){
        if($locale==='ru'&&($x['ru_review']??'pending')!=='approved')continue;
        if(!is_array($x)||!is_string($x['id']??null)||!preg_match('/^[a-z0-9-]{1,60}$/D',$x['id'])||isset($seen[$x['id']]))continue;
        if(!in_array($x['audience']??null,['all','local','international'],true)||($audience!=='all'&&$x['audience']!=='all'&&$x['audience']!==$audience))continue;
        if(!is_string($x['checked']??null)||!is_string($x['until']??null)||!uaFactDate($x['checked'])||!uaFactDate($x['until'])||$x['checked']>$day||$x['until']<$day)continue;
        if(!is_string($x['url']??null)||!($opportunity?uaOpportunityUrl($x['url']):uaFactUrl($x['url']))||!is_string($x['source']??null)||trim($x['source'])===''||!is_string($x['translations'][$locale]??null)||trim($x['translations'][$locale])==='')continue;
        if(strlen($x['translations'][$locale])>2400||strlen($x['source'])>240)continue;
        if(isset($x['details'])){if(!is_array($x['details'])||!is_string($x['details'][$locale]??null)||trim($x['details'][$locale])===''||strlen($x['details'][$locale])>1800||strlen($x['details'][$locale])+strlen($x['translations'][$locale])>3200)continue;}
        $seen[$x['id']]=true;$valid[]=$x;
    }
    return $valid;
}
function uaFactChoose(array $facts,string $locale,string $audience,string $day,bool $opportunity=false): ?array {
    $valid=uaFactEligible($facts,$locale,$audience,$day,$opportunity);if(!$valid)return null;
    $index=(int)floor(strtotime($day.'T00:00:00Z')/86400);return $valid[$index%count($valid)];
}
function uaFactRead(string $locale,string $audience,string $day,bool $opportunity=false): ?array {
    return uaFactChoose(uaFactPool($opportunity,$locale),$locale,$audience,$day,$opportunity);
}
function uaFactPool(bool $opportunity=false,string $locale='tr'): array {
    if(!in_array($locale,['tr','en','fa','ar','ru'],true))
        throw new RuntimeException('Invalid locale');

    $kind=$opportunity?'opportunity':'facts';
    $dir=__DIR__.'/assets/';
    $js=file_get_contents($dir.'app.js',false,null,0,8000001);
    $name=strtoupper($kind).'_VERSIONS';

    if(!is_string($js)||strlen($js)>8000000||
       !preg_match('/^const '.$name.'=(.+);$/m',$js,$m))
        throw new RuntimeException('Feed manifest missing');

    $versions=json_decode($m[1],true,64,JSON_THROW_ON_ERROR);
    $raw=file_get_contents($dir.$kind.'-'.$locale.'.json',false,null,0,8000001);

    if(!is_string($raw)||strlen($raw)>8000000||
       substr(hash('sha256',$raw),0,12)!==($versions[$locale]??null))
        throw new RuntimeException('Feed unavailable');

    $data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    if(!is_array($data)||!array_is_list($data))
        throw new RuntimeException('Feed invalid');

    return $data;
}


// Group language buttons identify public, reviewed feed entries, not users.
// Keep the public message unchanged; only use ephemeral methods on callbacks.
function uaPersonalLanguageKey(array $item): string {
    if(($item['id']??'')==='ibb-student-abonman-2027')return substr(hash('sha256','ibb-student-abonman-2027|localized-cover-v1'),0,12);
    return substr(hash('sha256',($item['id']??'').'|'.($item['checked']??'')),0,12);
}
function uaPersonalLanguageButtons(array $p,string $kind,array $items,string $locale): array {
    if(($p['chat_id']??0)>=0||!$items||count($items)>3)return $p;
    $keys=implode('.',array_map('uaPersonalLanguageKey',$items));
    $row=[];
    foreach(['tr','en','fa','ru','ar'] as $lang){
        $row[]=['text'=>($lang===$locale?'✓ ':'').strtoupper($lang),'callback_data'=>'ual:'.$kind.':'.$lang.':'.$keys];
    }
    $p['reply_markup']['inline_keyboard'][]=$row;
    return $p;
}
function uaPersonalLanguageCallback(array $c,callable $send): bool {
    $data=$c['data']??'';
    if(!is_string($data)||!str_starts_with($data,'ual:'))return false;
    $qid=$c['id']??null;$m=$c['message']??[];$user=$c['from']['id']??null;
    $chat=$m['chat']['id']??null;
    if(!is_string($qid))return true;
    $locale='en';
    try{
        if(!preg_match('/^ual:(f|fd|o|od|n|c):(tr|en|fa|ru|ar):([a-f0-9]{12}(?:\.[a-f0-9]{12}){0,2})$/D',$data,$a)||
           !is_int($user)||!is_int($chat)||$chat>=0||
           !in_array($m['chat']['type']??null,['group','supergroup'],true)||($c['from']['is_bot']??false))
            throw new RuntimeException('Invalid language request');
        [, $kind,$locale,$keyString]=$a;
        $keys=explode('.',$keyString);$day=uaFactDay();
        $isFact=in_array($kind,['f','fd','o','od'],true);
        $opportunity=in_array($kind,['o','od'],true);
        if(($isFact&&count($keys)!==1)||($kind==='n'&&count($keys)>2))
            throw new RuntimeException('Invalid language selection');
        $pool=$isFact?uaFactEligible(uaFactPool($opportunity,$locale),$locale,'all',$day,$opportunity):
            ($kind==='n'?uaNoticeItems($locale,'all',$day):uaCalendarItems($locale,'all',$day));
        $index=[];foreach($pool as $item)$index[uaPersonalLanguageKey($item)]=$item;
        $items=[];foreach($keys as $key){
            if(!isset($index[$key]))throw new RuntimeException('Translation unavailable');
            $items[]=$index[$key];
        }
        $GLOBALS['uaLinkLocale']=$locale;
        $GLOBALS['uaPersonalLanguageView']=true;
        if($isFact){
            $p=uaFactPayload($items[0],$locale,$chat,null,$opportunity);
            if(in_array($kind,['fd','od'],true)){
                $q=uaProductionDiscussion($items[0],$locale,$opportunity);
                if($q!=='')$p['text'].="\n\n".htmlspecialchars($q,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
            }
        }else $p=$kind==='n'?uaNoticePayload($items,$locale,$chat,null):uaCalendarPayload($items,$locale,$day,$chat,null);
        $p=uaPersonalLanguageButtons($p,$kind,$items,$locale);
        // The manually published student-pass announcement has a dedicated cover per language.
        if($kind==='n'&&count($items)===1&&($items[0]['id']??'')==='ibb-student-abonman-2027'){
            $cover='https://raw.githubusercontent.com/yahyaelahimiavagh-arch/uniatlas/6d6040e491a3c5220184c332243c4642c3055569/branding/announcements/2027-student-pass-'.$locale.'.jpg';
            $caption=$p['text'];
            if(isset($m['ephemeral_message_id'])||isset($m['receiver_user'])){
                if(!is_int($m['ephemeral_message_id']??null)||($m['receiver_user']['id']??null)!==$user)
                    throw new RuntimeException('Invalid ephemeral recipient');
                $photo=['type'=>'photo','media'=>$cover,'caption'=>$caption,'parse_mode'=>'HTML'];
                try{$send('editEphemeralMessageMedia',['chat_id'=>$chat,'receiver_user_id'=>$user,'ephemeral_message_id'=>$m['ephemeral_message_id'],'media'=>$photo,'reply_markup'=>$p['reply_markup']]);}
                catch(UaNativeApiError $e){if($e->reason!=='MESSAGE_NOT_MODIFIED')throw $e;}
            }else{
                $send('sendPhoto',['chat_id'=>$chat,'photo'=>$cover,'caption'=>$caption,'parse_mode'=>'HTML','reply_markup'=>$p['reply_markup'],'ephemeral_message_parameters'=>['callback_query_id'=>$qid,'replace_callback_query_message'=>true]]);
            }
            $send('answerCallbackQuery',['callback_query_id'=>$qid]);
            return true;
        }
        if(isset($m['ephemeral_message_id'])||isset($m['receiver_user'])){
            if(!is_int($m['ephemeral_message_id']??null)||($m['receiver_user']['id']??null)!==$user)
                throw new RuntimeException('Invalid ephemeral recipient');
            $p['receiver_user_id']=$user;$p['ephemeral_message_id']=$m['ephemeral_message_id'];
            try{$send('editEphemeralMessageText',$p);}
            catch(UaNativeApiError $e){if($e->reason!=='MESSAGE_NOT_MODIFIED')throw $e;}
        }else{
            $p['ephemeral_message_parameters']=['callback_query_id'=>$qid,'replace_callback_query_message'=>true];
            $send('sendMessage',$p);
        }
        $send('answerCallbackQuery',['callback_query_id'=>$qid]);
    }catch(Throwable $e){
        $messages=['tr'=>'Bu dilde güncel içerik gösterilemiyor.','en'=>'This translation is currently unavailable.','fa'=>'نسخه معتبر این زبان فعلاً در دسترس نیست.','ru'=>'Перевод сейчас недоступен.','ar'=>'الترجمة غير متاحة حالياً.'];
        try{$send('answerCallbackQuery',['callback_query_id'=>$qid,'text'=>$messages[$locale]??$messages['en'],'show_alert'=>true]);}
        catch(Throwable $ignored){}
        error_log('UniAtlas personal language view unavailable');
    }finally{unset($GLOBALS['uaPersonalLanguageView']);}
    return true;
}

function uaGroupMiniApp(string $route='home'): ?string {
    $fallback=botAppLink($route);if($fallback===null)return null;
    if(($GLOBALS['uaPersonalLanguageView']??false)||($GLOBALS['uaLinkLocale']??null)==='ru')return $fallback;
    if(!in_array($route,['home','topics','universities','forms','metro'],true))return $fallback;
    static $me=null,$checked=false;
    if(!$checked){$checked=true;try{$me=telegram('getMe',[]);}catch(Throwable $e){$me=null;}}
    if(is_array($me)&&($me['has_main_web_app']??false)===true&&is_string($me['username']??null)&&preg_match('/^[A-Za-z0-9_]{5,32}$/D',$me['username'])){
        return 'https://t.me/'.$me['username'].'?startapp='.rawurlencode('ua_'.$route);
    }
    return $fallback;
}
function uaFactButtons(array $x,string $locale): array {
    $t=['tr'=>['Resmî kaynak','UniAtlas’ı aç','Daha fazla rehber'],'en'=>['Official source','Open UniAtlas','More guides'],'ru'=>['Официальный источник','Открыть UniAtlas','Другие руководства'],'fa'=>['مشاهده منبع رسمی','ورود به UniAtlas','راهنماهای بیشتر'],'ar'=>['المصدر الرسمي','افتح UniAtlas','المزيد من الأدلة']][$locale];
    $rows=[[['text'=>'✓ '.$t[0],'url'=>$x['url'],'style'=>'success']]];
    if(($url=uaGroupMiniApp('home'))!==null)$rows[]=[['text'=>'✨ '.$t[1],'url'=>$url,'style'=>'primary']];
    if(($url=uaGroupMiniApp('topics'))!==null)$rows[]=[['text'=>'📚 '.$t[2],'url'=>$url]];
    uaAiAppend($rows,$locale,$x['translations'][$locale],$x['url'],$x['checked']);
    return $rows;
}
function uaFactPayload(array $x,string $locale,int $chat,?int $thread=null,bool $opportunity=false): array {
    $t=['tr'=>['Kaynak','Son kontrol'],'en'=>['Source','Last checked'],'ru'=>['Источник','Последняя проверка'],'fa'=>['منبع','آخرین بررسی'],'ar'=>['المصدر','آخر مراجعة']][$locale];
    $h=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    [$summary,$body]=uaFactCaptionParts($x,$locale);
    $detail=$body!==''?"\n\n".$h($body):'';
    $kindLabels=['tr'=>['Koşullu öğrenci avantajı','Program rehberi · Açık başvuru doğrulanmadı','Genel kaynak'],'en'=>['Conditional student benefit','Program directory · Open applications not verified','General resource'],'fa'=>['مزیت مشروط دانشجویی','معرفی برنامه؛ باز بودن ثبت‌نام تأیید نشده','منبع عمومی'],'ar'=>['ميزة طلابية مشروطة','دليل برنامج؛ فتح الطلبات غير مؤكد','مورد عام'],'ru'=>['Условная льгота для студентов','Каталог программ · Приём заявок не подтверждён','Общий ресурс']];$kindIndex=['student_benefit'=>0,'program_directory'=>1,'general_resource'=>2];$prefix=$opportunity?$h($kindLabels[$locale][$kindIndex[$x['opportunity_type']??'']??1])."\n\n":'';
    $caption=$prefix.$h($summary).$detail."\n\n".'<b>'.$h($t[0]).':</b> '.$h($x['source'])."\n".$h($t[1]).': <code>'.$h($x['checked']).'</code>'."\n\n#UniAtlas";
    $p=['chat_id'=>$chat,'text'=>$caption,'parse_mode'=>'HTML','link_preview_options'=>['is_disabled'=>true],'reply_markup'=>['inline_keyboard'=>uaFactButtons($x,$locale)]];
    if($thread!==null)$p['message_thread_id']=$thread;return $p;
}
function uaSendFact(array $x,string $locale,int $chat,?int $thread,callable $send,bool $opportunity=false,bool $discussion=false): void {
    $p=uaFactPayload($x,$locale,$chat,$thread,$opportunity);
    if($discussion){$q=uaProductionDiscussion($x,$locale,$opportunity);if($q!=='')$p['text'].="\n\n".htmlspecialchars($q,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    $p=uaPersonalLanguageButtons($p,$opportunity?($discussion?'od':'o'):($discussion?'fd':'f'),[$x],$locale);
    // Corrected legal summary: avoid stale bundled cover text until cover assets are reviewed.
    if(!$opportunity&&in_array($x['id']??'',['student-work-permit','foreign-student-gss','post-graduation-residence','work-permit-residence-criteria-2026','employer-work-permit-application','student-istanbulkart-online','discounted-museum-card-international'],true)){$send('sendMessage',$p);return;}
    if($opportunity&&in_array($x['id']??'',['jetbrains-education','autodesk-education','microsoft-education-a1','unity-student-plan','turkiye-scholarships-eligibility','national-internship-portal','azure-students-credit'],true)){$send('sendMessage',$p);return;}
    uaCoverSend($p,[$x],$locale,$opportunity?'opportunity':'fact',$send);
}
function uaGroupLaunch(array $m,string $locale): void {
    $t=['tr'=>['İstanbul öğrenci rehberin','Üniversiteler','Metro','Formlar'],'en'=>['Your Istanbul student guide','Universities','Metro','Forms'],'ru'=>['Ваш студенческий гид по Стамбулу','Университеты','Метро','Бланки'],'fa'=>['راهنمای دانشجویی استانبول','دانشگاه‌ها','مترو','فرم‌ها'],'ar'=>['دليلك الطلابي في إسطنبول','الجامعات','المترو','النماذج']][$locale];
    $rows=[];foreach(['home','universities','metro','forms'] as $i=>$route){$url=uaGroupMiniApp($route);if($url!==null)$rows[]=[['text'=>$i===0?'✨ UniAtlas':$t[$i],'url'=>$url,'style'=>$i===0?'primary':'success']];}
    if(!$rows){uaFactDiagnostic($m,'UniAtlas: app URL not configured.');return;}
    $p=['chat_id'=>$m['chat']['id'],'text'=>'<b>✦ UniAtlas</b>'."\n\n".$t[0],'parse_mode'=>'HTML','reply_markup'=>['inline_keyboard'=>$rows]];
    $thread=uaFactThread($m);if($thread!==null)$p['message_thread_id']=$thread;
    telegram('sendMessage',$p);
}

function uaIntroCommand(array $m,string $text,bool $private): bool {
    if(!preg_match('/^\/uaintro(?:@\w+)?\s*$/D',$text))return false;
    if($private||!uaFactAdmin($m))return true;
    global $privateRoot;
    $c=uaProductionRead($privateRoot);
    if(!uaProductionIntroAllowed($c,(int)$m['chat']['id'],uaFactThread($m)))return true;
    $locale=$c['locale'];$intro=uaProductionIntro($locale);
    $rows=[];
    foreach(['home','topics','universities','metro','forms'] as $i=>$route){
        $url=uaGroupMiniApp($route);
        if($url!==null)$rows[]=[['text'=>$intro['buttons'][$i],'url'=>$url,'style'=>$i===0?'primary':'success']];
    }
    if(count($rows)!==5){uaFactDiagnostic($m,'UniAtlas: app links unavailable; introduction not sent.');return true;}
    $rows[]=[['text'=>['fa'=>'💬 راهنمای خصوصی','tr'=>'💬 Özel yardım','en'=>'💬 Private help','ru'=>'💬 Личная помощь','ar'=>'💬 مساعدة خاصة'][$locale],'callback_data'=>'ua:private-help']];
    telegram('sendMessage',['chat_id'=>$c['chat_id'],'message_thread_id'=>$c['topics']['social'],'text'=>$intro['text'],'parse_mode'=>'HTML','link_preview_options'=>['is_disabled'=>true],'reply_markup'=>['inline_keyboard'=>$rows]]);
    return true;
}

function uaManagedFactConfig(string $root): ?array {
    $path=$root.'/telegram-facts-config.php';if(!is_readable($path))return null;
    $base=require $path;
    if(!is_array($base)||($base['test_only']??null)!==true||!is_int($base['chat_id']??null)||$base['chat_id']>=0||!in_array($base['locale']??null,['tr','en','fa','ar'],true)||!in_array($base['audience']??null,['all','local','international'],true))return null;
    $thread=$base['thread_id']??null;if($thread!==null&&(!is_int($thread)||$thread<1))return null;
    $c=['chat_id'=>$base['chat_id'],'thread_id'=>$thread,'locale'=>$base['locale'],'audience'=>$base['audience'],'manual_enabled'=>($base['manual_enabled']??false)===true,'daily_enabled'=>($base['daily_enabled']??false)===true,'send_at'=>'10:00','managed'=>false];
    $file=$root.'/telegram-facts-settings.json';
    if(file_exists($file)){
        $raw=file_get_contents($file,false,null,0,8193);if(!is_string($raw)||strlen($raw)>8192)throw new RuntimeException('Invalid bot settings');
        $s=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($s)||($s['test_only']??null)!==true||($s['chat_id']??null)!==$c['chat_id']||!array_key_exists('thread_id',$s)||$s['thread_id']!==$thread||!in_array($s['locale']??null,['tr','en','fa','ar'],true)||!in_array($s['audience']??null,['all','local','international'],true)||!is_bool($s['manual_enabled']??null)||!is_bool($s['daily_enabled']??null)||!is_string($s['send_at']??null)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$s['send_at']))throw new RuntimeException('Invalid bot settings');
        foreach(['locale','audience','manual_enabled','daily_enabled','send_at'] as $k)$c[$k]=$s[$k];$c['managed']=true;
    }
    return $c;
}

function uaFactConfig(): ?array {global $privateRoot;return uaManagedFactConfig($privateRoot);}
function uaFactAdmin(array $m): bool {
    if(!in_array($m['chat']['type']??null,['group','supergroup'],true)||!is_int($m['chat']['id']??null)||!is_int($m['from']['id']??null)||isset($m['sender_chat'])||($m['from']['is_bot']??false))return false;
    try{$r=telegram('getChatMember',['chat_id'=>$m['chat']['id'],'user_id'=>$m['from']['id']]);return is_array($r)&&in_array($r['status']??null,['creator','administrator'],true);}catch(Throwable $e){return false;}
}
function uaFactThread(array $m): ?int {return ($m['is_topic_message']??false)&&is_int($m['message_thread_id']??null)?$m['message_thread_id']:null;}
function uaFactDiagnostic(array $m,string $text): void {
    $p=['chat_id'=>$m['chat']['id'],'text'=>$text];$thread=uaFactThread($m);if($thread!==null)$p['message_thread_id']=$thread;telegram('sendMessage',$p);
}
function uaFactDeliver(array $c,string $day,callable $send,bool $opportunity=false): string {
    global $privateRoot;
    if(!empty($c['production'])){
        $eligible=uaFactEligible(uaFactPool($opportunity,$c['locale']),$c['locale'],$c['audience'],$day,$opportunity);
        return uaProductionPublishNext($privateRoot,$c['chat_id'],$day,$opportunity?'opportunity':'fact',$eligible,static function($item)use($c,$send,$opportunity){
            uaSendFact($item,$c['locale'],$c['chat_id'],$c['topics'][uaProductionTopic($item,$opportunity)],$send,$opportunity,true);
        });
    }
    $fact=uaFactRead($c['locale'],$c['audience'],$day,$opportunity);if($fact===null)return 'no_valid_fact';
    if(!empty($c['production']))$c['thread_id']=$c['topics'][uaProductionTopic($fact,$opportunity)];
    // Persist an attempt before delivery to avoid duplicate posts even if the network result is uncertain.
    $path=$privateRoot.($opportunity?'/telegram-opportunities-delivery.json':'/telegram-facts-delivery.json');
    $fh=fopen($path,'c+');if($fh===false)throw new RuntimeException('Fact state unavailable');
    try{
        if(!flock($fh,LOCK_EX))throw new RuntimeException('Fact lock unavailable');
        rewind($fh);$raw=stream_get_contents($fh,65537);if($raw===false||strlen($raw)>65536)throw new RuntimeException('Fact state invalid');
        $state=$raw===''?[]:json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($state))throw new RuntimeException('Fact state invalid');
        $key=(string)$c['chat_id'].':'.(!empty($c['production'])?'production':($c['thread_id']??'general'));
        foreach($state as $k=>$d){if(!is_array($d)||!is_string($d['day']??null)||!uaFactDate($d['day']))throw new RuntimeException('Fact state invalid');if($d['day']<$day)unset($state[$k]);}
        if(isset($state[$key])&&$state[$key]['day']>=$day)return 'already_attempted';
        $state[$key]=['day'=>$day,'fact'=>$fact['id']];
        $json=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        rewind($fh);if(!ftruncate($fh,0)||fwrite($fh,$json)!==strlen($json)||!fflush($fh))throw new RuntimeException('Fact state write failed');
        if(function_exists('fsync')&&!fsync($fh))throw new RuntimeException('Fact state sync failed');
        uaSendFact($fact,$c['locale'],$c['chat_id'],$c['thread_id'],$send,$opportunity,!empty($c['production']));
        return 'sent';
    }finally{flock($fh,LOCK_UN);fclose($fh);}
}
function uaFactCommand(array $m,string $text,string $locale,bool $private): bool {
    if(!preg_match('/^\/(uafactpreview|uaopportunitypreview|uatestid|uafact|uaopportunity|uaapp)(?:@\w+)?(?:\s+(fa|tr|en|ar|ru))?\s*$/D',$text,$match))return false;
    $cmd=$match[1];$locale=$match[2]??$locale;
    $opportunity=in_array($cmd,['uaopportunity','uaopportunitypreview'],true);
    if($cmd==='uafactpreview'||$cmd==='uaopportunitypreview'){
        if(!$private)return true;
        $x=uaFactRead($locale,'all',uaFactDay(),$opportunity);
        if($x)uaSendFact($x,$locale,(int)$m['chat']['id'],null,'telegram',$opportunity);else uaFactDiagnostic($m,'UniAtlas: no current verified fact.');
        return true;
    }
    if($private||!uaFactAdmin($m))return true;
    if($cmd==='uatestid'){uaFactDiagnostic($m,"UniAtlas test setup\nChat ID: ".$m['chat']['id']."\nTopic ID: ".(uaFactThread($m)??'none')."\nNo sending enabled by this command.");return true;}
    $c=uaFactConfig();
    if(!$c||!$c['manual_enabled']||$c['chat_id']!==$m['chat']['id']||$c['thread_id']!==uaFactThread($m))return true;
    if($cmd==='uaapp'){uaGroupLaunch($m,$c['locale']);return true;}
    $result=uaFactDeliver($c,uaFactDay(),'telegram',$opportunity);
    if($result!=='sent')uaFactDiagnostic($m,$result==='already_attempted'?'UniAtlas: today has already been attempted.':'UniAtlas: no current verified fact.');
    return true;
}

function uaNoticeSettings(string $root): ?array {
    $fact=uaManagedFactConfig($root);if(!$fact)return null;
    $file=$root.'/telegram-notices-settings.json';
    if(!file_exists($file))return ['chat_id'=>$fact['chat_id'],'thread_id'=>$fact['thread_id'],'locale'=>$fact['locale'],'audience'=>$fact['audience'],'send_at'=>'10:15','manual_enabled'=>false,'daily_enabled'=>false];
    $raw=file_get_contents($file,false,null,0,8193);if(!is_string($raw)||strlen($raw)>8192)throw new RuntimeException('Invalid notice settings');
    $s=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($s)||($s['test_only']??null)!==true||($s['chat_id']??null)!==$fact['chat_id']||!is_int($s['thread_id']??null)||$s['thread_id']<1||!in_array($s['locale']??null,['tr','en','fa','ar'],true)||!in_array($s['audience']??null,['all','local','international'],true)||!is_string($s['send_at']??null)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$s['send_at'])||!is_bool($s['manual_enabled']??null)||!is_bool($s['daily_enabled']??null))throw new RuntimeException('Invalid notice settings');
    return $s;
}
function uaNoticeDate($s): bool {
    if(!is_string($s)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s))return false;
    [$y,$m,$d]=array_map('intval',explode('-',$s));return checkdate($m,$d,$y);
}
function uaNoticeItems(string $locale,string $audience,string $day): array {
    $raw=file_get_contents(__DIR__.'/assets/app.js',false,null,0,8000001);
    if(!is_string($raw)||strlen($raw)>8000000||preg_match_all('/^const UA_OFFICIAL_NOTICES=(.+);$/m',$raw,$m)!==1)throw new RuntimeException('Notice feed unavailable');
    $d=json_decode($m[1][0],true,512,JSON_THROW_ON_ERROR);
    if(!is_array($d)||!uaNoticeDate($d['checked']??null)||!is_array($d['items']??null)||!uaNoticeDate($day))throw new RuntimeException('Invalid notice feed');
    if($d['checked']>$day||strtotime($day.'T00:00:00Z')-strtotime($d['checked'].'T00:00:00Z')>172800)return [];
    $items=[];$seen=[];
    foreach($d['items'] as $x){
        if($locale==='ru'&&($x['ru_review']??'pending')!=='approved')continue;
        if(!is_array($x)||!is_string($x['id']??null)||!preg_match('/^[a-z0-9-]{1,100}$/D',$x['id'])||!uaNoticeDate($x['published']??null)||!uaNoticeDate($x['until']??null)||$x['published']>$d['checked']||$x['until']<$day||$x['until']<$x['published'])continue;
        if(!in_array($x['audience']??null,['all','local','international'],true)||($audience!=='all'&&$x['audience']!=='all'&&$x['audience']!==$audience))continue;
        if(!is_string($x['url']??null)||!filter_var($x['url'],FILTER_VALIDATE_URL)||!preg_match('~^https://(?:[a-z0-9-]+\.)*(?:gov\.tr|edu\.tr|ibb\.istanbul|metro\.istanbul|istanbulkart\.istanbul)(?:/|$)~iD',$x['url'])||!is_string($x['source']??null)||trim($x['source'])===''||strlen($x['source'])>240||!is_string($x['translations'][$locale]??null)||trim($x['translations'][$locale])===''||strlen($x['translations'][$locale])>1800)continue;
        // Only explicit, same-day editorial approval may bypass the normal schedule.
        $priority=$x['priority']??'normal';
        if(!in_array($priority,['urgent','important','normal'],true))continue;
        if($priority==='urgent'&&(($x['urgent_approved']??false)!==true||($x['urgent_approved_on']??null)!==$day||$d['checked']!==$day))continue;
        $x['priority']=$priority;
        $urlKey=hash('sha256',strtolower(rtrim(explode('#',$x['url'],2)[0],'/')));
        $key=hash('sha256',$x['id']);if(isset($seen[$key])||isset($seen[$urlKey]))continue;$seen[$key]=true;$seen[$urlKey]=true;
        $x['checked']=$d['checked'];$x['key']=$key;$x['url_key']=$urlKey;$items[]=$x;
    }
    $rank=['urgent'=>0,'important'=>1,'normal'=>2];
    usort($items,static fn($a,$b)=>(($a['priority']==='urgent'?0:1)<=>($b['priority']==='urgent'?0:1))?:strcmp($a['until'],$b['until'])?:($rank[$a['priority']]<=>$rank[$b['priority']])?:strcmp($b['published'],$a['published'])?:strcmp($a['id'],$b['id']));
    return $items;
}


function uaNoticePayload(array $items,string $locale,int $chat,?int $thread): array {
    $t=['fa'=>['اطلاعیه‌های رسمی','تاریخ انتشار','آخرین بررسی منابع','منبع رسمی','ورود به UniAtlas'],'tr'=>['Resmî duyurular','Yayın tarihi','Son kaynak kontrolü','Resmî kaynak','UniAtlas’ı aç'],'en'=>['Official notices','Published','Sources checked','Official source','Open UniAtlas'],'ru'=>['Официальные объявления','Опубликовано','Источники проверены','Официальный источник','Открыть UniAtlas'],'ar'=>['الإعلانات الرسمية','تاريخ النشر','آخر فحص للمصادر','المصدر الرسمي','افتح UniAtlas']][$locale];
    $h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $text='<b>'.$h($t[0]).'</b>';
    $labels=['fa'=>['urgent'=>'فوری','important'=>'مهم'],'tr'=>['urgent'=>'Acil','important'=>'Önemli'],'en'=>['urgent'=>'Urgent','important'=>'Important'],'ru'=>['urgent'=>'Срочно','important'=>'Важно'],'ar'=>['urgent'=>'عاجل','important'=>'مهم']][$locale];
    $rows=[];foreach($items as $i=>$x){$priority=$x['priority']??'normal';$prefix=isset($labels[$priority])?($priority==='urgent'?'🔴 ':'🟡 ').$labels[$priority].' · ':'';$text.="\n\n".'<b>'.($i+1).'. '.$h($prefix.$x['translations'][$locale]).'</b>'."\n".$h($x['source'])."\n".$h($t[1]).': <code>'.$h($x['published']).'</code>'; $rows[]=[['text'=>'✓ '.$t[3].' '.($i+1).' · '.$x['source'],'url'=>$x['url'],'style'=>'success']];}
    foreach($items as $i=>$x)uaAiAppend($rows,$locale,$x['translations'][$locale],$x['url'],$x['checked'],'',$x['published'],' · '.($i+1));
    $text.="\n\n".$h($t[2]).': <code>'.$h($items[0]['checked'])."</code>\n#UniAtlas";
    if(($url=uaGroupMiniApp('home'))!==null)$rows[]=[['text'=>'✨ '.$t[4],'url'=>$url,'style'=>'primary']];
    $p=['chat_id'=>$chat,'text'=>$text,'parse_mode'=>'HTML','link_preview_options'=>['is_disabled'=>true],'reply_markup'=>['inline_keyboard'=>$rows]];
    if($thread!==null)$p['message_thread_id']=$thread;return $p;
}
function uaSendNotice(array $items,string $locale,int $chat,?int $thread,callable $send): void {
    $p=uaPersonalLanguageButtons(uaNoticePayload($items,$locale,$chat,$thread),'n',$items,$locale);
    uaCoverSend($p,$items,$locale,'notice',$send);
}
function uaNoticeDeliver(array $c,string $day,callable $send,bool $urgent=false): string {
    global $privateRoot;
    $items=array_values(array_filter(uaNoticeItems($c['locale'],$c['audience'],$day),static fn($x)=>($x['priority']==='urgent')===$urgent));
    if(!$items)return $urgent?'no_urgent_notice':'no_valid_notice';
    $path=$privateRoot.'/telegram-notices-delivery.json';$f=fopen($path,'c+');if(!$f)throw new RuntimeException('Notice state unavailable');
    try{
        if(!flock($f,LOCK_EX))throw new RuntimeException('Notice lock unavailable');
        rewind($f);$raw=stream_get_contents($f,262145);if(!is_string($raw)||strlen($raw)>262144)throw new RuntimeException('Notice state invalid');
        $state=$raw===''?[]:json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($state))throw new RuntimeException('Notice state invalid');
        $key=(string)$c['chat_id'].':'.(!empty($c['production'])?'production':$c['thread_id']);$dest=$state[$key]??['day'=>'','attempts'=>[]];if(!is_array($dest)||!is_string($dest['day']??null)||!is_array($dest['attempts']??null))throw new RuntimeException('Notice destination state invalid');
        if($dest['day']!==''&&!uaNoticeDate($dest['day']))throw new RuntimeException('Notice day invalid');
        if(!$urgent&&$dest['day']>=$day)return 'notice_already_attempted';
        $cut=(new DateTimeImmutable($day,new DateTimeZone('UTC')))->modify('-90 days')->format('Y-m-d');
        foreach($dest['attempts'] as $k=>$d){if(!preg_match('/^[a-f0-9]{64}$/D',(string)$k)||!uaNoticeDate($d))throw new RuntimeException('Notice attempt invalid');if(empty($c['production'])&&$d<$cut)unset($dest['attempts'][$k]);}
        $new=array_values(array_filter($items,static fn($x)=>!isset($dest['attempts'][$x['key']])&&!isset($dest['attempts'][$x['url_key']])));
        if(!$new)return $urgent?'no_new_urgent_notice':'no_new_notice';
        // Single bounded digest. Remaining notices stay eligible on later days.
        $new=array_slice($new,0,2);if(!$urgent)$dest['day']=$day;foreach($new as $x){$dest['attempts'][$x['key']]=$day;$dest['attempts'][$x['url_key']]=$day;}
        $state[$key]=$dest;$json=json_encode($state,JSON_THROW_ON_ERROR);
        if(strlen($json)>262144)throw new RuntimeException('Notice state too large');
        rewind($f);if(!ftruncate($f,0)||fwrite($f,$json)!==strlen($json)||!fflush($f))throw new RuntimeException('Notice state write failed');
        if(function_exists('fsync')&&!fsync($f))throw new RuntimeException('Notice state sync failed');
        uaSendNotice($new,$c['locale'],$c['chat_id'],$c['thread_id'],$send);return $urgent?'urgent_notice_sent':'notice_sent';
    }finally{flock($f,LOCK_UN);fclose($f);}
}
function uaNoticeCommand(array $m,string $text,string $locale,bool $private): bool {
    if(!preg_match('/^\/(uanoticepreview|uanotice)(?:@\w+)?(?:\s+(fa|tr|en|ar|ru))?\s*$/D',$text,$match))return false;
    $cmd=$match[1];$locale=$match[2]??$locale;
    if($cmd==='uanoticepreview'){if(!$private)return true;$items=uaNoticeItems($locale,'all',uaFactDay());if($items)uaSendNotice(array_slice($items,0,2),$locale,(int)$m['chat']['id'],null,'telegram');else uaFactDiagnostic($m,'UniAtlas: no fresh official notice.');return true;}
    if($private||!uaFactAdmin($m))return true;
    global $privateRoot;$c=uaNoticeSettings($privateRoot);
    if(!$c||!$c['manual_enabled']||$c['chat_id']!==$m['chat']['id']||$c['thread_id']===null||$c['thread_id']!==uaFactThread($m))return true;
    $day=uaFactDay();$urgent=uaNoticeDeliver($c,$day,'telegram',true);
    $result=uaNoticeDeliver($c,$day,'telegram');
    if($result!=='notice_sent'&&$urgent!=='urgent_notice_sent')uaFactDiagnostic($m,'UniAtlas: '.$result);return true;
}
function uaNoticeCron(): string {
    global $privateRoot;$c=uaProductionCronConfig($privateRoot,'notice',fn()=>uaNoticeSettings($privateRoot));if(!$c||!$c['daily_enabled']||$c['thread_id']===null)return 'notices_disabled';
    $clock=new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul'));$day=$clock->format('Y-m-d');
    $urgent=uaNoticeDeliver($c,$day,'telegram',true);
    if($clock->format('H:i')<$c['send_at'])return $urgent.';notices_not_due';
    return $urgent.';'.uaNoticeDeliver($c,$day,'telegram');
}

function uaCalendarItems(string $locale,string $audience,string $day): array {
    $raw=file_get_contents(__DIR__.'/assets/app.js',false,null,0,8000001);
    if(!is_string($raw)||strlen($raw)>8000000||preg_match_all('/^const UA_STUDENT_CALENDAR=(.+);$/m',$raw,$m)!==1)throw new RuntimeException('Calendar unavailable');
    $data=json_decode($m[1][0],true,512,JSON_THROW_ON_ERROR);if(!is_array($data)||!uaFactDate($day))return [];
    $items=[];$seen=[];
    foreach($data as $x){
        if($locale==='ru'&&($x['ru_review']??'pending')!=='approved')continue;
        if(!is_array($x)||!is_string($x['id']??null)||!preg_match('/^[a-z0-9-]{1,100}$/D',$x['id'])||isset($seen[$x['id']])||!in_array($x['kind']??null,['deadline','exam','event'],true))continue;
        foreach(['start','end','checked','review_until'] as $k)if(!is_string($x[$k]??null)||!uaFactDate($x[$k]))continue 2;
        if($x['start']>$x['end']||$x['checked']>$day||$x['review_until']<$day||$x['end']<$day||!in_array($x['audience']??null,['all','local','international'],true)||($audience!=='all'&&$x['audience']!=='all'&&$x['audience']!==$audience))continue;
        if(!is_string($x['url']??null)||!uaFactUrl($x['url'])||!is_string($x['source']??null)||trim($x['source'])===''||strlen($x['source'])>240||!is_string($x['translations'][$locale]??null)||trim($x['translations'][$locale])===''||strlen($x['translations'][$locale])>800)continue;
        $seen[$x['id']]=true;$items[]=$x;
    }
    usort($items,static fn($a,$b)=>strcmp($a['kind']==='deadline'?$a['end']:$a['start'],$b['kind']==='deadline'?$b['end']:$b['start'])?:strcmp($a['id'],$b['id']));
    return $items;
}
function uaCalendarPayload(array $items,string $locale,string $day,int $chat,?int $thread): array {
    $t=['fa'=>['تقویم و مهلت‌های رسمی','امروز','روز مانده','در حال برگزاری','منبع رسمی','تاریخ آخرین بررسی','تاریخ تأییدشده‌ای موجود نیست'],'tr'=>['Takvim ve son tarihler','Bugün','gün kaldı','Devam ediyor','Resmî kaynak','Son kontrol','Doğrulanmış tarih yok'],'en'=>['Calendar & deadlines','Today','days left','Ongoing','Official source','Last checked','No verified dates'],'ru'=>['Календарь и сроки','Сегодня','дн. осталось','Идёт сейчас','Официальный источник','Последняя проверка','Нет проверенных дат'],'ar'=>['التقويم والمواعيد','اليوم','أيام متبقية','مستمر','المصدر الرسمي','آخر مراجعة','لا توجد مواعيد موثقة']][$locale];
    $h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $text="<b>".$h($t[0]).'</b>';$rows=[];
    if(!$items)$text.="\n\n".$h($t[6]);
    foreach(array_slice($items,0,3) as $i=>$x){$date=$x['kind']==='deadline'?$x['end']:$x['start'];$days=(int)((strtotime($date.'T00:00:00Z')-strtotime($day.'T00:00:00Z'))/86400);
        $count=$days<0?$t[3]:($days===0?$t[1]:$days.' '.$t[2]);$range=$x['kind']==='deadline'?$x['end']:($x['start']===$x['end']?$x['start']:$x['start'].' – '.$x['end']);
        $text.="\n\n<b>".$h($x['translations'][$locale])."</b>\n".$h($range).' · '.$h($count)."\n".$h($x['source']).' · '.$h($t[5]).': '.$h($x['checked']);
        $rows[]=[['text'=>'✓ '.$t[4].' '.($i+1),'url'=>$x['url'],'style'=>'success']];
        uaAiAppend($rows,$locale,$x['translations'][$locale],$x['url'],$x['checked'],'','',' · '.($i+1));
    }
    $p=['chat_id'=>$chat,'text'=>$text."\n\n#UniAtlas",'parse_mode'=>'HTML','link_preview_options'=>['is_disabled'=>true],'reply_markup'=>['inline_keyboard'=>$rows]];
    if($thread!==null)$p['message_thread_id']=$thread;return $p;
}
function uaSendCalendar(array $items,string $locale,string $day,int $chat,?int $thread,callable $send): void {
    $items=array_slice($items,0,3);$p=uaPersonalLanguageButtons(uaCalendarPayload($items,$locale,$day,$chat,$thread),'c',$items,$locale);
    uaCoverSend($p,$items,$locale,'calendar',$send);
}
function uaCalendarCommand(array $m,string $text,string $locale,bool $private): bool {
    if(!preg_match('/^\/(uacalendar)(?:@\w+)?(?:\s+(fa|tr|en|ar|ru))?\s*$/D',$text,$match))return false;
    $locale=$match[2]??$locale;$chat=(int)$m['chat']['id'];$thread=null;$aud='all';
    if(!$private){if(!uaFactAdmin($m))return true;$c=uaFactConfig();if(!$c||!$c['manual_enabled']||$c['chat_id']!==$chat||$c['thread_id']!==uaFactThread($m))return true;$locale=$match[2]??$c['locale'];if($locale==='ru')$locale=$c['locale'];$thread=$c['thread_id'];$aud=$c['audience'];}
    $day=uaFactDay();uaSendCalendar(uaCalendarItems($locale,$aud,$day),$locale,$day,$chat,$thread,'telegram');return true;
}
function uaOpportunityCron(): string {
    global $privateRoot;$c=uaProductionCronConfig($privateRoot,'opportunity','uaFactConfig');if(!$c||!$c['daily_enabled'])return 'opportunities_disabled';
    $now=new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul'));
    $at=max('10:30',$c['send_at']);if($now->format('H:i')<$at)return 'opportunities_not_due';
    return 'opportunity_'.uaFactDeliver($c,$now->format('Y-m-d'),'telegram',true);
}

// Scheduler receipt contains only bounded operational statuses; never chat IDs, tokens or content.
function uaSchedulerReceipt(string $root,array $results,DateTimeImmutable $clock): void {
    $allowed=['fact','notice','opportunity'];$safe=[];
    foreach($allowed as $job){
        $v=$results[$job]??'failed';
        $safe[$job]=is_string($v)&&preg_match('/^[a-z_]{1,64}(?:;[a-z_]{1,64})?$/D',$v)?$v:'failed';
    }
    $body=json_encode(['version'=>1,'finished_at'=>$clock->format(DATE_ATOM),'results'=>$safe],JSON_THROW_ON_ERROR);
    $tmp=tempnam($root,'.ua-cron-');if($tmp===false)throw new RuntimeException('Scheduler receipt unavailable');
    try{if(!chmod($tmp,0600)||file_put_contents($tmp,$body,LOCK_EX)!==strlen($body)||!rename($tmp,$root.'/scheduler-receipt.json'))throw new RuntimeException('Scheduler receipt failed');}
    finally{if(is_file($tmp))@unlink($tmp);}
}
function uaSchedulerRead(string $root): ?array {
    try{
        $raw=@file_get_contents($root.'/scheduler-receipt.json',false,null,0,4097);
        if(!is_string($raw)||strlen($raw)>4096)return null;
        $r=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(($r['version']??null)!==1||!is_string($r['finished_at']??null)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/D',$r['finished_at'])||!is_array($r['results']??null))return null;
        foreach(['fact','notice','opportunity'] as $job)if(!is_string($r['results'][$job]??null)||!preg_match('/^[a-z_]{1,64}(?:;[a-z_]{1,64})?$/D',$r['results'][$job]))return null;
        return ['finished_at'=>$r['finished_at'],'results'=>array_intersect_key($r['results'],array_fill_keys(['fact','notice','opportunity'],true))];
    }catch(Throwable $e){return null;}
}
function uaSchedulerStatus(string $root,DateTimeImmutable $now): string {
    $r=uaSchedulerRead($root);
    $lines=['UniAtlas · Scheduler status','Istanbul: '.$now->format('Y-m-d H:i')];
    if($r===null)$lines[]='Cron receipt: not recorded';
    else{
        $last=new DateTimeImmutable($r['finished_at']);$age=$now->getTimestamp()-$last->getTimestamp();
        $lines[]='Last completed run: '.$last->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('Y-m-d H:i:s');
        $lines[]='Cron heartbeat: '.($age>=0&&$age<=900?'recent':'stale / check schedule');
        foreach($r['results'] as $job=>$result)$lines[]=ucfirst($job).': '.$result;
    }
    try{$c=uaProductionCronConfig($root,'fact',fn()=>uaManagedFactConfig($root));$lines[]='Daily facts: '.($c&&$c['daily_enabled']?'enabled':'disabled').' · '.($c['send_at']??'--');}catch(Throwable $e){$lines[]='Daily facts: config error';}
    try{$c=uaProductionCronConfig($root,'notice',fn()=>uaNoticeSettings($root));$lines[]='Daily notices: '.($c&&$c['daily_enabled']&&$c['thread_id']!==null?'enabled':'disabled').' · '.($c['send_at']??'--');}catch(Throwable $e){$lines[]='Daily notices: config error';}
    try{
        $prod=uaProductionRead($root);$lines[]='Publication mode: '.$prod['mode'];
        if($prod['mode']==='production'){
            $g=uaProductionHistoryGroup($root,$prod['chat_id']);$day=$now->format('Y-m-d');
            foreach(['fact','opportunity'] as $kind){
                $eligible=uaFactEligible(uaFactPool($kind==='opportunity',$prod['locale']),$prod['locale'],$prod['audience'],$day,$kind==='opportunity');
                $left=count(array_filter($eligible,static fn($x)=>!isset($g['seen'][$x['id']])));
                $lines[]=ucfirst($kind).' unused valid: '.$left;
            }
        }
    }catch(Throwable $e){$lines[]='Publication inventory unavailable / check configuration';}
    $lines[]='An attempt is not proof of delivery. Check the actual destination messages.';
    return implode("\n",$lines);
}
if($cli){
    $failed=false;$results=[];
    // One bounded scheduler invocation at a time. Individual delivery locks remain unchanged.
    $lock=fopen($privateRoot.'/scheduler-run.lock','c+');
    if($lock===false){fwrite(STDERR,"Scheduler lock unavailable\n");exit(1);}
    if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);echo "scheduler_busy\n";exit(0);}
    try{
        try{$c=uaProductionCronConfig($privateRoot,'fact','uaFactConfig');$result='disabled';
            if($c&&$c['daily_enabled']){$now=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('H:i');$result=$c['managed']&&$now<$c['send_at']?'not_due':uaFactDeliver($c,uaFactDay(),'telegram');}
            $results['fact']=$result;echo $result."\n";
        }catch(Throwable $e){$results['fact']='failed';fwrite(STDERR,"UniAtlas daily fact failed; inspect delivery state before retrying.\n");$failed=true;}
        try{$results['notice']=uaNoticeCron();echo $results['notice']."\n";}catch(Throwable $e){$results['notice']='failed';fwrite(STDERR,"UniAtlas notice delivery failed; inspect settings and state.\n");$failed=true;}
        try{$results['opportunity']=uaOpportunityCron();echo $results['opportunity']."\n";}catch(Throwable $e){$results['opportunity']='failed';fwrite(STDERR,"UniAtlas opportunity delivery failed; inspect state.\n");$failed=true;}
        // Personal reminders are independent of group publication mode, explicit opt-in only.
        // Bound each invocation to three sends; the reservation is removed before transmission.
        try{for($i=0;$i<3;$i++){
            $rem=uaExtraReminderTake($privateRoot,new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')));if($rem===null)break;
            try{telegram('sendMessage',['chat_id'=>$rem[0],'text'=>uaExtraReminderText($rem[2],$rem[1])]);}catch(Throwable $e){error_log('UniAtlas personal reminder attempt failed');}
        }}catch(Throwable $e){error_log('UniAtlas personal reminder state unavailable');}
        try{uaSchedulerReceipt($privateRoot,$results,new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')));}catch(Throwable $e){fwrite(STDERR,"Scheduler receipt failed\n");$failed=true;}
    }finally{flock($lock,LOCK_UN);fclose($lock);}
    exit($failed?1:0);
}

try{
    if(isset($update['inline_query'])){
        $q=$update['inline_query'];if(!is_array($q)||!is_string($q['id']??null)||!is_string($q['query']??null)||($q['from']['is_bot']??false))exit;
        $l=uaNativeLocale($q['from']['language_code']??'en');$GLOBALS['uaLinkLocale']=$l;$results=[];
        foreach(uaNativeSearch($q['query'],$l) as $g)$results[]=uaNativeGuideResult($g,$l,botAppLink('article/'.$g['slug']));
        uaExtraMetric($privateRoot,'inline',uaFactDay());
        telegram('answerInlineQuery',['inline_query_id'=>$q['id'],'results'=>$results,'cache_time'=>15,'is_personal'=>true]);exit;
    }
    if(isset($update['guest_message'])){
        $q=$update['guest_message'];if(!is_array($q)||!is_string($q['guest_query_id']??null)||!is_string($q['text']??null)||($q['from']['is_bot']??false))exit;
        $l=uaNativeLocale($q['from']['language_code']??'en');$GLOBALS['uaLinkLocale']=$l;
        $query=preg_replace('/@UniAtlasBot\b/i','',$q['text'])??'';$g=uaNativeSearch($query,$l,null,false)[0]??null;
        $w=uaNativeWords($l);
        $result=$g?uaNativeGuideResult($g,$l,botAppLink('article/'.$g['slug'])):['type'=>'article','id'=>'no-match','title'=>$w[0],'input_message_content'=>['message_text'=>$w[1]]];
        uaExtraMetric($privateRoot,'guest',uaFactDay());
        telegram('answerGuestQuery',['guest_query_id'=>$q['guest_query_id'],'result'=>$result]);exit;
    }
    if(isset($update['message'])){
        $m=$update['message'];$text=$m['text']??$m['caption']??'';
        if(!is_string($text)||!isset($m['chat']['id']))exit;
        $private=($m['chat']['type']??'')==='private';$chat=(int)$m['chat']['id'];
        $preferred=uaPublicLocale(explode('-',$m['from']['language_code']??'tr')[0]);
        if($private){$uaReplyChat=$chat;$uaReplyThread=uaExtraThread($m);$preferred=uaExtraLocale($privateRoot,$chat,$preferred);}$GLOBALS['uaLinkLocale']=$preferred;
        if(preg_match('/^\/(start|guides|budget|rich|uapoll|uaquiz)(?:@\w+)?(?:\s|$)/',$text,$metric)&&$private)uaExtraMetric($privateRoot,['uapoll'=>'poll','uaquiz'=>'quiz'][$metric[1]]??$metric[1],uaFactDay());
        if($private&&($m['from']['id']??null)===$chat&&!($m['from']['is_bot']??false)){
            if(preg_match('/^\/uafeatures(?:@\w+)?\s*$/D',$text)){
                $me=telegram('getMe',[]);$wh=telegram('getWebhookInfo',[]);$updates=$wh['allowed_updates']??null;
                $lines=['UniAtlas alpha.62.2 · Features','locale: '.$preferred];
                foreach(['supports_inline_queries','supports_guest_queries','has_topics_enabled','has_topic_sidebar','has_main_web_app'] as $k)$lines[]=$k.': '.(!empty($me[$k])?'enabled':'not reported / off');
                foreach(['inline_query','guest_message'] as $k)$lines[]=$k.': '.(is_array($updates)?(in_array($k,$updates,true)?'subscribed':'not explicitly subscribed'):'default / unknown');
                telegram('sendMessage',['chat_id'=>$chat,'text'=>implode("\n",$lines)]);exit;
            }
            if(preg_match('/^\/resetlanguage(?:@\w+)?\s*$/D',$text)){
                $ok=uaExtraLocaleReset($privateRoot,$chat);telegram('sendMessage',['chat_id'=>$chat,'text'=>$ok?'✓ Language reset / Язык сброшен':'Language reset unavailable / Не удалось сбросить язык']);if($ok)sendLanguages($chat);exit;
            }
            if(preg_match('/^\/(remind|reminders|cancelreminders)(?:@\w+)?(?:\s+(\S+))?\s*$/D',$text,$a)){
                $l=uaNativeLocale($preferred);$cmd=$a[1];$arg=$a[2]??'';
                $help=['fa'=>'برای یادآوری شخصی یک تاریخ میلادی آینده وارد کن: /remind YYYY-MM-DD. ساعت ۹ استانبول. /reminders فهرست و /cancelreminders لغو همه. تاریخ و شناسه چت تا زمان ارسال یا لغو ذخیره می‌شوند.','tr'=>'Hatırlatma: /remind YYYY-MM-DD (gelecek tarih), İstanbul 09:00. /reminders liste, /cancelreminders tümünü iptal. Tarih ve sohbet kimliği gönderim veya iptale kadar saklanır.','en'=>'Set a future date: /remind YYYY-MM-DD, 09:00 Istanbul. /reminders lists; /cancelreminders cancels all. Date and chat ID are stored until delivery attempt or cancellation.','ru'=>'Укажите будущую дату: /remind YYYY-MM-DD, 09:00 по Стамбулу. /reminders — список; /cancelreminders — отменить все. Дата и ID чата хранятся до попытки отправки или отмены.','ar'=>'للتذكير: /remind YYYY-MM-DD (تاريخ مستقبلي)، 09:00 إسطنبول. /reminders القائمة و /cancelreminders إلغاء الكل. يحفظ التاريخ ومعرف المحادثة حتى محاولة الإرسال أو الإلغاء.'][$l];
                if($cmd==='remind'&&$arg!==''){
                    $r=uaExtraRemind($privateRoot,$chat,$arg,$l,new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')));
                    $labels=['fa'=>['saved'=>'یادآوری ثبت شد','exists'=>'قبلاً ثبت شده','limit'=>'ظرفیت یادآوری پر است','invalid_date'=>'تاریخ معتبر آینده (حداکثر ۳۶۵ روز) وارد کن'],'tr'=>['saved'=>'Hatırlatma kaydedildi','exists'=>'Zaten kayıtlı','limit'=>'Hatırlatma sınırı dolu','invalid_date'=>'Geçerli gelecek tarih girin (365 gün)'],'en'=>['saved'=>'Reminder saved','exists'=>'Already saved','limit'=>'Reminder limit reached','invalid_date'=>'Enter a valid future date (within 365 days)'],'ru'=>['saved'=>'Напоминание сохранено','exists'=>'Уже сохранено','limit'=>'Достигнут лимит напоминаний','invalid_date'=>'Укажите действительную будущую дату (до 365 дней)'],'ar'=>['saved'=>'تم حفظ التذكير','exists'=>'مسجل مسبقاً','limit'=>'بلغت الحد','invalid_date'=>'أدخل تاريخاً مستقبلياً صالحاً (365 يوماً)']];
                    if($r==='saved')uaExtraMetric($privateRoot,'reminder',uaFactDay());$help=$labels[$l][$r]."\n".$help;
                }elseif($cmd!=='remind'&&$arg===''){
                    $dates=uaExtraReminders($privateRoot,$chat,$cmd==='cancelreminders');
                    $help=($cmd==='cancelreminders'?'✓ ':($dates?implode("\n",$dates):'—'))."\n".$help;
                }
                telegram('sendMessage',['chat_id'=>$chat,'text'=>$help]);exit;
            }
            if(preg_match('/^\/uatopic(?:@\w+)?(?:\s+(study|living|notices|tools|support))?\s*$/D',$text,$a)){
                $kind=$a[1]??'';$rows=[];
                if($kind===''){
                    foreach(uaLocalizedTopics($preferred) as $k=>$v)$rows[]=[['text'=>$v,'callback_data'=>'uatopic:'.$k]];
                    telegram('sendMessage',['chat_id'=>$chat,'text'=>$preferred==='ru'?'UniAtlas · Личные темы':'UniAtlas · Private topics / تاپیک‌های شخصی','reply_markup'=>['inline_keyboard'=>$rows]]);exit;
                }
                uaExtraOpenTopic($privateRoot,$chat,$kind,$preferred);exit;
            }
            if(preg_match('/^\/start(?:@\w+)?\s+report_([a-z0-9-]{1,55})\s*$/D',$text,$article)){
                $g=uaPublicGuides($preferred,'',$article[1]);
                if($g)telegram('sendMessage',['chat_id'=>$chat,'text'=>uaFbPlusPrompt($preferred,'correction',$article[1]),'reply_markup'=>['force_reply'=>true,'selective'=>true]]);
                else telegram('sendMessage',['chat_id'=>$chat,'text'=>uaFbPlusWords($preferred)[19]]);exit;
            }
            if(uaFbPlusAllowedAdmin($m,$feedbackAdmin)&&basename($privateRoot)==='uniatlas_private'){
                if(preg_match('/^\/fbadmin(?:@\w+)?\s*$/D',$text)){
                    $reports=uaFeedbackInbox($privateRoot,static fn($r)=>array_slice(array_reverse($r),0,10),time());$lines=['UniAtlas · latest feedback'];foreach($reports as $r)$lines[]=$r['ref'].' · '.$r['kind'].' · '.($r['status']??'received');
                    telegram('sendMessage',['chat_id'=>$chat,'text'=>implode("\n",$lines)."\n\n/fbview REF\n/fbstatus REF review|resolved|closed|received\n/fbreply REF message"]);exit;
                }
                if(preg_match('/^\/fbview(?:@\w+)?\s+([A-Fa-f0-9]{16})\s*$/D',$text,$a)){
                    $ref=strtoupper($a[1]);$r=uaFeedbackInbox($privateRoot,static function($rows)use($ref){foreach($rows as $r)if($r['ref']===$ref)return $r;return null;},time());
                    if(!$r){telegram('sendMessage',['chat_id'=>$chat,'text'=>'Report not found']);exit;}
                    $body=$ref.' · '.$r['kind'].' · '.($r['status']??'received')."\n".($r['article']??'')."\n".$r['text'];
                    foreach(preg_split('/(?<=\G.{800})/us',$body,-1,PREG_SPLIT_NO_EMPTY)?:[$body] as $part)telegram('sendMessage',['chat_id'=>$chat,'text'=>$part]);
                    if(!empty($r['photo']))telegram('sendPhoto',['chat_id'=>$chat,'photo'=>$r['photo'],'caption'=>$ref]);exit;
                }
                if(preg_match('/^\/fbstatus(?:@\w+)?\s+([A-Fa-f0-9]{16})\s+(received|review|resolved|closed)\s*$/D',$text,$a)){
                    $ok=uaFbPlusAdminUpdate($privateRoot,strtoupper($a[1]),$a[2],null,time());telegram('sendMessage',['chat_id'=>$chat,'text'=>$ok?'Status saved':'Report unavailable']);exit;
                }
                if(preg_match('/^\/fbreply(?:@\w+)?\s+([A-Fa-f0-9]{16})\s+(.+)$/sD',$text,$a)){
                    $ok=uaFbPlusAdminUpdate($privateRoot,strtoupper($a[1]),'review',$a[2],time());telegram('sendMessage',['chat_id'=>$chat,'text'=>$ok?'Reply saved for student to retrieve':'Report unavailable / answer too long']);exit;
                }
            }
            if(preg_match('/^\/(?:feedback(?:@\w+)?|start(?:@\w+)?\s+feedback)\s*$/D',$text)){telegram('sendMessage',['chat_id'=>$chat]+uaFbPlusMenu($preferred));exit;}
            if(preg_match('/^\/privacy(?:@\w+)?\s*$/D',$text,$a)){
                $url=botAppLink('home');$privacy=$url?explode('?',$url,2)[0].'privacy.html':null;
                $rows=[[['text'=>$preferred==='ru'?'Связь · @YahyaElahi':'Contact · @YahyaElahi','url'=>'https://t.me/YahyaElahi']]];
                if($privacy)$rows[]=[['text'=>$preferred==='ru'?'Конфиденциальность':'Privacy / حریم خصوصی','url'=>$privacy]];
                telegram('sendMessage',['chat_id'=>$chat,'text'=>$preferred==='ru'?'UniAtlas · Отзывы и конфиденциальность. Не отправляйте конфиденциальные документы или данные.':'UniAtlas · Feedback & privacy / پیشنهادها و حریم خصوصی. لطفاً مدارک یا اطلاعات حساس ارسال نکنید. Do not send sensitive documents.','reply_markup'=>['inline_keyboard'=>$rows]]);exit;
            }
        }
        if(!$private&&preg_match('/^\/uastats(?:@\w+)?\s*$/D',$text)){
            if(uaFactAdmin($m)&&uaProductionStatusAllowed(uaProductionRead($privateRoot),$chat,uaFactThread($m))){
                $lines=['UniAtlas · Last 7 days · aggregate request counts (not unique users)'];
                foreach(uaExtraMetrics($privateRoot,uaFactDay()) as $k=>$v)$lines[]=$k.': '.$v;
                uaFactDiagnostic($m,implode("\n",$lines));
            }exit;
        }
        if(preg_match('/^\/uastatus(?:@\w+)?\s*$/D',$text)){
            // Only an administrator in the already authorized test group/topic may see status.
            if(!$private&&uaFactAdmin($m)){
                $c=uaFactConfig();
                if(($c&&$c['chat_id']===$chat&&$c['thread_id']===uaFactThread($m))||uaProductionStatusAllowed(uaProductionRead($privateRoot),$chat,uaFactThread($m)))uaFactDiagnostic($m,uaSchedulerStatus($privateRoot,new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul'))));
            }
            exit;
        }
        if($private&&preg_match('/^\/(facts|opportunities|notices|calendar|guides)(?:@\w+)?(?:\s+(tr|en|fa|ar|ru))?\s*$/D',$text,$p)){uaPublicArchive($chat,$p[2]??$preferred,['facts'=>'dailyfacts','opportunities'=>'dailyoffers','notices'=>'dailynotices','calendar'=>'dailycalendar','guides'=>'allguides'][$p[1]]);exit;}
        if($private&&preg_match('/^\/uadynamicpreview(?:@\w+)?(?:\s+(tr|en|fa|ar|ru))?(?:\s+(modern|classic))?\s*$/D',$text,$preview)){
            $l=$preview[1]??$preferred;$x=uaFactRead($l,'all',uaFactDay());
            if(!$x){telegram('sendMessage',['chat_id'=>$chat,'text'=>'UniAtlas alpha.62.2: no current fact']);exit;}
            $meta=uaCoverMeta([$x],$l,'fact');$meta['font_style']=$preview[2]??'modern';$path=uaCoverRender($meta);
            if($path===null){telegram('sendMessage',['chat_id'=>$chat,'text'=>'Dynamic JPEG: FAILED']);exit;}
            try{
                $size=getimagesize($path);
                if(!$size||$size[0]!==1200||$size[1]!==675||$size[2]!==IMAGETYPE_JPEG){telegram('sendMessage',['chat_id'=>$chat,'text'=>'Dynamic JPEG: invalid']);exit;}
                $payload=uaFactPayload($x,$l,$chat);$payload['photo']=new CURLFile($path,'image/jpeg','uniatlas-dynamic.jpg');$payload['caption']=$payload['text'];unset($payload['text'],$payload['link_preview_options']);
                telegram('sendPhoto',$payload);
                telegram('sendMessage',['chat_id'=>$chat,'text'=>'UniAtlas alpha.62.2 · Dynamic JPEG: OK · '.(in_array($l,['fa','ar'],true)?($meta['font_style']==='classic'?'Amiri':'Vazirmatn'):'Latin').' · 1200 × 675 · Telegram upload: OK']);
            }finally{if(is_file($path))@unlink($path);}
            exit;
        }
        if($private&&preg_match('/^\/uacovercheck(?:@\w+)?(?:\s+(tr|en|fa|ar|ru))?\s*$/D',$text,$check)){
            $l=$check[1]??$preferred;$x=uaFactRead($l,'all',uaFactDay());
            if(!$x){telegram('sendMessage',['chat_id'=>$chat,'text'=>'UniAtlas alpha.62.2: no current fact']);exit;}
            $meta=uaCoverMeta([$x],$l,'fact');
            $ready=uaCoverBundled($meta)!==null;
            telegram('sendMessage',['chat_id'=>$chat,'text'=>'UniAtlas alpha.62.2 · Cover check'."\n".'Bundled cover: '.($ready?'OK':'missing')."\n".'Dynamic renderer: '.(in_array(false,uaCoverCapabilities($l),true)?'unavailable':'available')."\n".implode(' · ',array_map(static fn($name,$ok)=>$name.': '.($ok?'OK':'missing'),array_keys(uaCoverCapabilities($l)),array_values(uaCoverCapabilities($l))))]);
            uaSendFact($x,$l,$chat,null,'telegram');exit;
        }
        if($private&&preg_match('/^\/uawidgetcheck(?:@\w+)?\s*$/D',$text)){
            $report=['UniAtlas alpha.62.2 · Widget diagnostic'];
            foreach(['minimal'=>'<p>UniAtlas widget test</p>','budget'=>uaNativeBudget(uaNativeLocale($preferred))] as $kind=>$html){
                try{telegram('sendWidget',['chat_id'=>$chat,'html'=>$html]);$report[]=$kind.': accepted by API (check rendering)';}
                catch(UaNativeApiError $e){$report[]=$kind.': HTTP '.$e->getCode().' · '.$e->reason;if(!in_array($e->getCode(),[400,404],true))break;}
            }
            telegram('sendMessage',['chat_id'=>$chat,'text'=>implode("\n",$report)]);exit;
        }
        if(preg_match('/^\/(budget|rich|uapoll|uaquiz)(?:@\w+)?(?:\s+(.*))?$/Du',$text,$native)){
            $cmd=$native[1];$arg=trim($native[2]??'');$l=uaNativeLocale($preferred);
            if($cmd==='budget'||$cmd==='rich'){
                if(!$private)exit;
                if($cmd==='budget'){
                    try{telegram('sendWidget',['chat_id'=>$chat,'html'=>uaNativeBudget($l),'height'=>300]);}
                    catch(UaNativeApiError $e){if(!in_array($e->getCode(),[400,404],true))throw $e;
                        $view=uaNativeBudgetKeyboard($l,[0,0,0,0],botAppLink('toolkit/budget'));
                        telegram('sendMessage',['chat_id'=>$chat]+$view);
                    }
                }else{
                    $g=uaNativeSearch($arg,$l)[0]??null;if(!$g){telegram('sendMessage',['chat_id'=>$chat,'text'=>uaNativeWords($l)[1]]);exit;}
                    try{telegram('sendRichMessage',['chat_id'=>$chat,'rich_message'=>uaNativeRich($g,$l)]);}
                    catch(RuntimeException $e){if(!in_array($e->getCode(),[400,404],true))throw $e;uaPublicOpen($chat,$l,'g',$g['slug']);}
                }
                exit;
            }
            if($arg!=='')exit;
            $payload=['chat_id'=>$chat];
            if(!$private){
                if(!uaFactAdmin($m))exit;
                $c=uaProductionRead($privateRoot);
                if(!uaProductionIntroAllowed($c,$chat,uaFactThread($m)))exit;
                if(!uaNativePollReserve($privateRoot,$chat,uaFactDay())){uaFactDiagnostic($m,'UniAtlas: daily interactive poll already attempted.');exit;}
                $l=$c['locale'];$payload['message_thread_id']=$c['topics']['social'];
            }
            telegram('sendPoll',$payload+uaNativePoll($l,$cmd==='uaquiz'));exit;
        }
        if(uaIntroCommand($m,$text,$private))exit;
        if(uaCalendarCommand($m,$text,$preferred,$private))exit;
        if(uaNoticeCommand($m,$text,$preferred,$private))exit;
        if(uaFactCommand($m,$text,$preferred,$private))exit;
        if($private&&preg_match('/^\/(tr|en|fa|ar|ru)(?:@\w+)?\s*$/D',$text,$mLang)){uaChooseBotLanguage($privateRoot,$chat,$mLang[1]);exit;}
        if($private&&preg_match('/^\/start(?:@\w+)?\s+(tr|en|fa|ar|ru)\s*$/D',$text,$mLang)){uaChooseBotLanguage($privateRoot,$chat,$mLang[1]);exit;}
        if($private&&preg_match('/^\/language(?:@\w+)?\s*$/D',$text)){sendLanguages($chat);exit;}
        if($private&&preg_match('/^\/hidemenu(?:@\w+)?\s*$/D',$text)){uaHideReplyKeyboard($chat,$preferred);exit;}
        if($private&&preg_match('/^\/menuinline(?:@\w+)?\s*$/D',$text)){uaRefreshKeyboard($chat,$preferred,'telegram');uaInlineMenu($chat,$preferred);exit;}
        if(preg_match('/^\/(start|menu)(?:@\w+)?(?:\s|$)/',$text)){sendMenu($chat,$preferred,$private);exit;}
        if(preg_match('/^\/(toolkit|forms|metro|universities|latest)(?:@\w+)?(?:\s|$)/',$text,$cmd)){
            if(!$private)exit;
            if($cmd[1]==='toolkit')sendToolkit($chat,$preferred,true);
            elseif($cmd[1]==='latest')sendLatest($chat,$preferred,true);
            else sendAppSection($chat,$preferred,$cmd[1],true);
            exit;
        }
        if(!$private)exit;
        if(preg_match('/^\\/uacommunity(?:@\\w+)?\\s*$/D',$text)){uaCommunityMessage($chat,$preferred);exit;}
        $route=menuRoute($text,$preferred);
        if($route===null&&!str_starts_with(trim($text),'/')&&($fb=uaFbPlusReply($m,time()))!==null){
            [$fl,$kind,$article]=$fb;$w=uaFeedbackWords($fl);$clean=trim($text);$result=null;
            if(basename($privateRoot)!=='uniatlas_private'){telegram('sendMessage',['chat_id'=>$chat,'text'=>$w[10]]);exit;}
            if($kind==='track'){
                try{$r=uaFbPlusTrack($privateRoot,$clean,$secret,$chat,time());}catch(Throwable $e){$r=null;}
                telegram('sendMessage',['chat_id'=>$chat,'text'=>uaFbPlusStatusText($fl,$r)]);exit;
            }
            if(strlen($clean)<3||strlen($clean)>6000){telegram('sendMessage',['chat_id'=>$chat,'text'=>$w[11]]);exit;}
            $photo=uaFbPlusPhoto($m,$kind);
            try{if(is_int($update['update_id']??null))$result=uaFbPlusRecord($privateRoot,$fl,$kind,$clean,$update['update_id'],$secret,$chat,time(),$photo,$article);}catch(Throwable $e){error_log('UniAtlas feedback inbox unavailable');}
            if($result!==null&&$result['new']&&$feedbackAdmin!==null){
                try{telegram('sendMessage',['chat_id'=>$feedbackAdmin,'text'=>'UniAtlas · New feedback: '.$kind."\n".'Reference: '.$result['ref']."\n".'/fbview '.$result['ref']]);}catch(Throwable $e){error_log('UniAtlas feedback notification unavailable');}
            }
            telegram('sendMessage',['chat_id'=>$chat,'text'=>$result!==null?$w[9].$result['ref']."\n".uaFbPlusWords($fl)[20]:$w[10],'reply_markup'=>['inline_keyboard'=>[[['text'=>uaFbPlusWords($fl)[0],'callback_data'=>'uafb:track']],[['text'=>$w[14],'callback_data'=>'uanav:feedback']]]]]);exit;
        }
        if($route===null)exit;
        [$locale,$id]=$route;
        uaPrivateMenuAction($chat,$locale,$id);
    }elseif(isset($update['callback_query'])){
        $c=$update['callback_query'];if(uaPersonalLanguageCallback($c,'telegram'))exit;
        $d=$c['data']??'';$chat=$c['message']['chat']??null;
        if(!is_array($chat)||!is_string($d)||!isset($c['id'],$chat['id']))exit;
        $id=(int)$chat['id'];$private=($chat['type']??'')==='private';
        if($private){$uaReplyChat=$id;$uaReplyThread=uaExtraThread($c['message']);$GLOBALS['uaLinkLocale']=uaExtraLocale($privateRoot,$id,$c['from']['language_code']??'en');}
        if(!$private&&$d==='ua:private-help'&&is_int($c['from']['id']??null)&&!($c['from']['is_bot']??false)&&uaProductionStatusAllowed(uaProductionRead($privateRoot),$id,uaFactThread($c['message']))){
            try{telegram('sendMessage',['chat_id'=>$id,'ephemeral_message_parameters'=>['callback_query_id'=>$c['id']],'text'=>'UniAtlas · راهنمای خصوصی / Private help: https://t.me/UniAtlasBot?start=help']);telegram('answerCallbackQuery',['callback_query_id'=>$c['id']]);}
            catch(Throwable $e){telegram('answerCallbackQuery',['callback_query_id'=>$c['id'],'text'=>'Open @UniAtlasBot in private chat.','show_alert'=>true]);}
            exit;
        }
        telegram('answerCallbackQuery',['callback_query_id'=>$c['id']]);
        if($private&&($c['from']['id']??null)===$id&&!($c['from']['is_bot']??false)&&$d==='uamn:keyboard'){
            sendMenu($id,uaExtraLocale($privateRoot,$id,$c['from']['language_code']??'en'),true);exit;
        }
        if($private&&($c['from']['id']??null)===$id&&!($c['from']['is_bot']??false)&&preg_match('/^uamn:(open|close|nav:([a-z]{1,24}))$/D',$d,$nav)){
            $mid=$c['message']['message_id']??null;
            if(!is_int($mid)||$mid<1)exit;
            $l=uaExtraLocale($privateRoot,$id,$c['from']['language_code']??'en');
            if($nav[1]==='open'||$nav[1]==='close'){uaInlineMenuEdit($id,$mid,$l,$nav[1]==='open','telegram');exit;}
            if(!isset(menuLabels($l)[$nav[2]??'']))exit;
            uaInlineMenuEdit($id,$mid,$l,false,'telegram');
            uaPrivateMenuAction($id,$l,$nav[2]);exit;
        }
        if($private&&($c['from']['id']??null)===$id&&!($c['from']['is_bot']??false)&&preg_match('/^uafb:([a-z]+)$/D',$d,$fb)){
            $l=uaExtraLocale($privateRoot,$id,$c['from']['language_code']??'en');
            if($fb[1]==='vote'){telegram('sendMessage',['chat_id'=>$id]+uaFbPlusVoteMenu($l));exit;}
            $prompt=$fb[1]==='track'?uaFbPlusTrackPrompt($l):uaFbPlusPrompt($l,$fb[1]);
            if($prompt!==null)telegram('sendMessage',['chat_id'=>$id,'text'=>$prompt,'reply_markup'=>['force_reply'=>true,'selective'=>true]]);exit;
        }
        if($private&&($c['from']['id']??null)===$id&&!($c['from']['is_bot']??false)&&preg_match('/^uafv:(planner|alerts|tools|maps)$/D',$d,$vote)){
            $l=uaExtraLocale($privateRoot,$id,$c['from']['language_code']??'en');$w=uaFbPlusWords($l);$counts=null;
            try{if(basename($privateRoot)==='uniatlas_private')$counts=uaFbPlusVote($privateRoot,$secret,$id,$vote[1],time());}catch(Throwable $e){error_log('UniAtlas feedback vote unavailable');}
            $lines=[$counts===null?uaFeedbackWords($l)[10]:$w[11]];if($counts!==null)foreach(array_values($counts) as $i=>$n)$lines[]=$w[12+$i].': '.$n;
            telegram('sendMessage',['chat_id'=>$id,'text'=>implode("\n",$lines)]);exit;
        }
        if($private&&($c['from']['id']??null)===$id&&preg_match('/^uatopic:(study|living|notices|tools|support)$/D',$d,$a)){uaExtraOpenTopic($privateRoot,$id,$a[1],uaExtraLocale($privateRoot,$id,$c['from']['language_code']??'en'));exit;}
        if($private&&str_starts_with($d,'uab:')){
            $state=uaNativeBudgetCallback($d);$mid=$c['message']['message_id']??null;
            if($state!==null&&is_int($mid)&&$mid>0&&($c['from']['id']??null)===$id){
                [$l,$values]=$state;
                try{telegram('editMessageText',['chat_id'=>$id,'message_id'=>$mid]+uaNativeBudgetKeyboard($l,$values,botAppLink('toolkit/budget')));}
                catch(UaNativeApiError $e){if($e->reason!=='MESSAGE_NOT_MODIFIED')throw $e;}
            }
        }
        elseif($private&&($c['from']['id']??null)===$id&&preg_match('/^uanav:([a-z]{1,24})$/D',$d,$nav)){uaPrivateMenuAction($id,uaExtraLocale($privateRoot,$id,$c['from']['language_code']??'en'),$nav[1]);}
        elseif($private&&preg_match('/^list:(dailyfacts|dailyoffers|allguides):(tr|en|fa|ar|ru):([0-9]{1,3})$/D',$d,$match)){
            $messageId=$c['message']['message_id']??null;
            if(is_int($messageId)&&$messageId>0)uaPublicArchive($id,$match[2],$match[1],(int)$match[3],$messageId);
        }
        elseif($private&&preg_match('/^pub:([gof]):(tr|en|fa|ar|ru):([a-z0-9-]{1,49})$/D',$d,$match))uaPublicOpen($id,$match[2],$match[1],$match[3]);
        elseif($private&&$d==='ua:ru'){uaChooseBotLanguage($privateRoot,$id,'ru');}
        elseif($d==='languages')sendLanguages($id);
        elseif(preg_match('/^lang:(tr|en|fa|ar|ru)$/',$d,$match)){if($private)uaChooseBotLanguage($privateRoot,$id,$match[1]);else sendMenu($id,$match[1],false);}
        elseif(preg_match('/^toolkit:(tr|en|fa|ar|ru)$/',$d,$match))sendToolkit($id,$match[1],$private);
        elseif(preg_match('/^latest:(tr|en|fa|ar|ru)$/',$d,$match))sendLatest($id,$match[1],$private);
        elseif(preg_match('/^topic:(tr|en|fa|ar|ru):([a-z]+)$/',$d,$match))sendTopic($id,$match[1],$match[2],$private);
    }
}catch(Throwable $e){error_log('UniAtlas Telegram delivery failed');http_response_code(502);}
