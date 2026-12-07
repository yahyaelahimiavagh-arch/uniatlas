<?php
declare(strict_types=1);
// Production is a separate, owner-approved configuration. Missing = legacy test mode;
// invalid = fail closed. Never accept destinations from an incoming Telegram command.
function uaProductionValidate(array $c): array {
    $mode=$c['mode']??null;
    if(($c['version']??null)!==1||!in_array($mode,['test','paused','production'],true))throw new InvalidArgumentException('Invalid publication mode');
    if($mode==='test')return ['version'=>1,'mode'=>'test'];
    if(!is_int($c['chat_id']??null)||!preg_match('/^-100[0-9]{6,12}$/D',(string)$c['chat_id']))throw new InvalidArgumentException('Enter the main supergroup Chat ID');
    if(!in_array($c['locale']??null,['fa','tr','en','ar'],true)||!in_array($c['audience']??null,['all','international','local'],true))throw new InvalidArgumentException('Invalid language or audience');
    $topics=[];foreach(['study','living','housing','social','notices'] as $key){
        $v=$c['topics'][$key]??null;
        if(!is_int($v)||$v<1||$v>2147483647)throw new InvalidArgumentException('Every topic requires its actual numeric ID');
        $topics[$key]=$v;
    }
    if(count(array_unique($topics))!==count($topics))throw new InvalidArgumentException('Use five distinct topics');
    return ['version'=>1,'mode'=>$mode,'chat_id'=>$c['chat_id'],'locale'=>$c['locale'],'audience'=>$c['audience'],'topics'=>$topics];
}
function uaProductionRead(string $root): array {
    $file=$root.'/telegram-production-routing.json';
    if(!file_exists($file))return ['version'=>1,'mode'=>'test'];
    $raw=file_get_contents($file,false,null,0,4097);
    if(!is_string($raw)||strlen($raw)>4096)throw new RuntimeException('Invalid production configuration');
    $c=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
    if(!is_array($c))throw new RuntimeException('Invalid production configuration');
    return uaProductionValidate($c);
}
function uaProductionSave(string $root,array $c): void {
    $c=uaProductionValidate($c);
    $lock=fopen($root.'/scheduler-run.lock','c+');if(!$lock)throw new RuntimeException('Scheduler lock unavailable');
    $tmp=null;
    try{
        if(!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Scheduler busy; save again later');
        $body=json_encode($c,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT);
        $tmp=tempnam($root,'.ua-production-');if($tmp===false||!chmod($tmp,0600)||file_put_contents($tmp,$body,LOCK_EX)!==strlen($body)||!rename($tmp,$root.'/telegram-production-routing.json'))throw new RuntimeException('Cannot save publication settings');
    }finally{if(is_string($tmp)&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
}
function uaProductionTopic(array $item,bool $opportunity=false): string {
    if($opportunity)return 'study';
    if(in_array($item['id']??'',['deposit','rental-deposit-limit'],true))return 'housing';
    return match($item['category']??$item['category_id']??''){
        'universities','career','courses','scholarships','benefits'=>'study',
        'housing','rent'=>'housing',
        'community','events','museums'=>'social',
        default=>'living'
    };
}
function uaProductionCronConfig(string $root,string $kind,callable $legacy): ?array {
    $c=uaProductionRead($root);
    if($c['mode']==='test')return $legacy();
    if($c['mode']==='paused')return null;
    if(!in_array($kind,['fact','notice','opportunity'],true))throw new InvalidArgumentException('Invalid scheduled job');
    return ['chat_id'=>$c['chat_id'],'thread_id'=>$c['topics'][$kind==='notice'?'notices':'study'],'locale'=>$c['locale'],'audience'=>$c['audience'],'send_at'=>$kind==='notice'?'10:15':($kind==='opportunity'?'10:30':'10:00'),'manual_enabled'=>false,'daily_enabled'=>true,'managed'=>true,'production'=>true,'topics'=>$c['topics']];
}
function uaProductionStatusAllowed(array $c,int $chat,?int $topic): bool {
    return $c['mode']!=='test'&&($c['chat_id']??null)===$chat&&$topic!==null&&in_array($topic,$c['topics']??[],true);
}
function uaProductionDiscussion(array $item,string $locale,bool $opportunity): string {
    if(in_array($item['id']??'',['emergency','emergency-112'],true))return '';
    if($locale==='fa'){
        if($opportunity)return '💬 کسی از این فرصت استفاده کرده؟ تجربه‌تان را برای دیگر دانشجویان بنویسید.';
        return match(uaProductionTopic($item)){
            'study'=>'💬 شما در دانشگاهتان از این خدمت استفاده کرده‌اید؟ تجربه‌تان را بنویسید.',
            'housing'=>'💬 در اجاره خانه چه تجربه‌ای داشته‌اید؟ بدون ذکر اطلاعات شخصی به دیگران کمک کنید.',
            'social'=>'💬 چه پیشنهاد دیگری برای دانشجویان استانبول دارید؟',
            default=>'💬 تجربه یا نکته کاربردی دیگری درباره این موضوع دارید؟ بدون انتشار اطلاعات شخصی با دیگران به اشتراک بگذارید.'
        };
    }
    return ['tr'=>'💬 Bu konuda deneyim veya öneriniz var mı? Kişisel bilgi paylaşmadan yazın.','en'=>'💬 Have a useful tip or experience? Share it without posting personal information.','ar'=>'💬 هل لديكم تجربة أو نصيحة مفيدة؟ شاركوها دون نشر معلومات شخصية.'][$locale]??'';
}

function uaProductionIntroAllowed(array $c,int $chat,?int $topic): bool {
    return ($c['mode']??null)==='production'&&($c['chat_id']??null)===$chat&&$topic!==null&&($c['topics']['social']??null)===$topic;
}
function uaProductionIntro(string $locale): array {
    return match($locale){
        'fa'=>['text'=>"👋 سلام دوستان! من <b>UniAtlas</b> هستم.\n\nدستیار دانشجویی شما در استانبول؛ برای اینکه پیدا کردن اطلاعات ضروری و منابع رسمی، ساده‌تر باشد.\n\n🎓 راهنمای دانشگاه‌ها و امور دانشجویی\n📚 راهنماهای تحصیل، اقامت، بیمه و زندگی\n📢 اطلاعیه‌های رسمی و مهلت‌های مهم\n💼 فرصت‌های آموزشی و دانشجویی\n🗺 نقشه مترو، فرم‌ها و ابزارهای کاربردی\n\nمطالب را در تاپیک مرتبط منتشر می‌کنم تا بتوانیم درباره آن‌ها گفتگو کنیم. استفاده از UniAtlas رایگان است.\n\n💬 به نظرتان کدام مشکل زندگی دانشجویی در استانبول بیشتر نیاز به راهنما دارد؟ پیشنهادتان را همین‌جا بنویسید.\n\nخوشحالم که در کنار شما هستم! 💙\n#UniAtlas",'buttons'=>['✨ ورود به UniAtlas','📚 راهنماها','🎓 دانشگاه‌ها','🗺 نقشه مترو','📑 فرم‌ها و مدارک']],
        'tr'=>['text'=>"👋 Merhaba! Ben <b>UniAtlas</b>, İstanbul öğrenci rehberinizim.\n\nÜniversiteler, öğrenci işlemleri, resmî duyurular, eğitim fırsatları, metro haritası ve belgeler tek yerde. İlgili konularda paylaşımlar yapacağım. UniAtlas ücretsizdir.\n\n💬 İstanbul’da öğrenciler için hangi konuda rehber hazırlayalım?\n#UniAtlas",'buttons'=>['✨ UniAtlas','📚 Rehberler','🎓 Üniversiteler','🗺 Metro','📑 Formlar']],
        'en'=>['text'=>"👋 Hi everyone! I'm <b>UniAtlas</b>, your student guide to Istanbul.\n\nFind university information, student guides, official notices, learning opportunities, metro maps and forms in one place. I'll share relevant posts in their own topics. UniAtlas is free.\n\n💬 What should we cover next to make student life easier?\n#UniAtlas",'buttons'=>['✨ Open UniAtlas','📚 Guides','🎓 Universities','🗺 Metro map','📑 Forms']],
        'ar'=>['text'=>"👋 أهلاً بالجميع! أنا <b>UniAtlas</b>، دليلكم الطلابي في إسطنبول.\n\nمعلومات الجامعات والأدلة الطلابية والإعلانات الرسمية والفرص التعليمية وخريطة المترو والنماذج في مكان واحد. سأشارك المنشورات في المواضيع المناسبة. استخدام UniAtlas مجاني.\n\n💬 ما الموضوع الذي ترغبون في أن نغطيه لتسهيل الحياة الطلابية؟\n#UniAtlas",'buttons'=>['✨ افتح UniAtlas','📚 الأدلة','🎓 الجامعات','🗺 المترو','📑 النماذج']],
        default=>throw new InvalidArgumentException('Invalid introduction locale')
    };
}

/** Production attempt history is independent of the deploy manifest and never pruned automatically. */
function uaProductionHistoryDate(mixed $s): bool {
    if(!is_string($s)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s))return false;
    [$y,$m,$d]=array_map('intval',explode('-',$s));return checkdate($m,$d,$y);
}
function uaProductionHistoryId(mixed $s): bool {
    return is_string($s)&&preg_match('/^[a-z0-9-]{1,60}$/D',$s)===1;
}
function uaProductionHistoryRead(string $root): array {
    $path=$root.'/telegram-production-content-history.json';
    if(!file_exists($path))return ['version'=>1,'groups'=>[]];
    $raw=file_get_contents($path,false,null,0,2097153);
    if(!is_string($raw)||strlen($raw)>2097152)throw new RuntimeException('Publication history unavailable');
    $s=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
    if(($s['version']??null)!==1||!is_array($s['groups']??null))throw new RuntimeException('Invalid publication history');
    foreach($s['groups'] as $key=>$g){
        if(!preg_match('/^-100[0-9]{6,12}$/D',(string)$key)||!is_array($g['seen']??null)||!is_array($g['daily']??null)||!is_array($g['last_category']??null))throw new RuntimeException('Invalid group history');
        foreach($g['seen'] as $id=>$date)if(!uaProductionHistoryId((string)$id)||!uaProductionHistoryDate($date))throw new RuntimeException('Invalid content history');
        foreach($g['daily'] as $kind=>$date)if(!in_array($kind,['fact','opportunity'],true)||!uaProductionHistoryDate($date))throw new RuntimeException('Invalid daily history');
        foreach($g['last_category'] as $kind=>$category)if(!in_array($kind,['fact','opportunity'],true)||!uaProductionHistoryId($category))throw new RuntimeException('Invalid history category');
    }
    return $s;
}
function uaProductionHistorySeed(string $root,int $chat): array {
    $g=['seen'=>[],'daily'=>[],'last_category'=>[]];
    // Earlier releases stored only the last attempt per production group and kind.
    foreach(['fact'=>'telegram-facts-delivery.json','opportunity'=>'telegram-opportunities-delivery.json'] as $kind=>$file){
        $path=$root.'/'.$file;if(!file_exists($path))continue;
        $h=fopen($path,'r');if(!$h)throw new RuntimeException('Legacy history unavailable');
        try{
            if(!flock($h,LOCK_SH))throw new RuntimeException('Legacy history lock unavailable');
            $raw=stream_get_contents($h,65537);
            if(!is_string($raw)||strlen($raw)>65536)throw new RuntimeException('Invalid legacy history');
            $old=$raw===''?[]:json_decode($raw,true,16,JSON_THROW_ON_ERROR);
            if(!is_array($old))throw new RuntimeException('Invalid legacy history');
            $v=$old[$chat.':production']??null;if($v===null)continue;
            if(!uaProductionHistoryDate($v['day']??null)||!uaProductionHistoryId($v['fact']??null))throw new RuntimeException('Invalid legacy attempt');
            $g['daily'][$kind]=$v['day'];$g['seen'][$v['fact']]=max($g['seen'][$v['fact']]??'',$v['day']);
        }finally{flock($h,LOCK_UN);fclose($h);}
    }
    return $g;
}
function uaProductionHistoryGroup(string $root,int $chat): array {
    $s=uaProductionHistoryRead($root);return $s['groups'][(string)$chat]??uaProductionHistorySeed($root,$chat);
}
function uaProductionHistoryWrite(string $root,array $s): void {
    $body=json_encode($s,JSON_THROW_ON_ERROR);
    if(strlen($body)>2097152)throw new RuntimeException('Publication history full; review before sending');
    $tmp=tempnam($root,'.ua-history-');if($tmp===false)throw new RuntimeException('History storage unavailable');
    try{
        if(!chmod($tmp,0600))throw new RuntimeException('History permissions unavailable');
        $h=fopen($tmp,'wb');if(!$h)throw new RuntimeException('History file unavailable');
        try{if(fwrite($h,$body)!==strlen($body)||!fflush($h)||(function_exists('fsync')&&!fsync($h)))throw new RuntimeException('History write failed');}finally{fclose($h);}
        if(!rename($tmp,$root.'/telegram-production-content-history.json'))throw new RuntimeException('History commit failed');
    }finally{if(is_file($tmp))@unlink($tmp);}
}
function uaProductionPublishNext(string $root,int $chat,string $day,string $kind,array $eligible,callable $deliver): string {
    if(!preg_match('/^-100[0-9]{6,12}$/D',(string)$chat)||!uaProductionHistoryDate($day)||!in_array($kind,['fact','opportunity'],true))throw new InvalidArgumentException('Invalid publication request');
    $lock=fopen($root.'/telegram-production-content-history.lock','c+');if(!$lock)throw new RuntimeException('History lock unavailable');
    try{
        if(!flock($lock,LOCK_EX))throw new RuntimeException('History lock failed');
        $s=uaProductionHistoryRead($root);$key=(string)$chat;$new=!isset($s['groups'][$key]);$g=$s['groups'][$key]??uaProductionHistorySeed($root,$chat);
        if($new){$s['groups'][$key]=$g;uaProductionHistoryWrite($root,$s);}
        if(($g['daily'][$kind]??'')>=$day)return 'already_attempted';
        $valid=array_values(array_filter($eligible,static fn($x)=>uaProductionHistoryId($x['id']??null)&&uaProductionHistoryDate($x['until']??null)&&$x['until']>=$day&&uaProductionHistoryDate($x['checked']??null)&&$x['checked']<=$day));
        if(!$valid)return 'no_valid_fact';
        $unused=array_values(array_filter($valid,static fn($x)=>!isset($g['seen'][$x['id']])));
        if(!$unused)return 'inventory_exhausted';
        $last=$g['last_category'][$kind]??'';
        usort($unused,static fn($a,$b)=>strcmp($a['until'],$b['until'])?:((($a['category']??'')===$last?1:0)<=>(($b['category']??'')===$last?1:0))?:strcmp($b['checked'],$a['checked'])?:strcmp($a['id'],$b['id']));
        $x=$unused[0];$g['seen'][$x['id']]=$day;$g['daily'][$kind]=$day;
        if(uaProductionHistoryId($x['category']??null))$g['last_category'][$kind]=$x['category'];
        $s['groups'][$key]=$g;uaProductionHistoryWrite($root,$s);
        // Commit before network send: an uncertain delivery is not retried automatically.
        $deliver($x);return 'sent';
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
