<?php
declare(strict_types=1);
function uaExtraState(string $root,string $kind,callable $fn): mixed {
    if(!in_array($kind,['reminders','topics','metrics','share-rate','locale'],true))throw new InvalidArgumentException('Invalid state');
    $path=$root.'/telegram-extra-'.$kind.'.json';
    $lock=fopen($path.'.lock','c+');if(!$lock)throw new RuntimeException('State lock unavailable');
    try{
        if(!flock($lock,LOCK_EX))throw new RuntimeException('State lock failed');
        $d=[];
        if(is_file($path)){
            $raw=file_get_contents($path,false,null,0,1048577);
            if(!is_string($raw)||strlen($raw)>1048576)throw new RuntimeException('State too large');
            $d=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
            if(!is_array($d))throw new RuntimeException('Invalid state');
        }
        $before=$d;$result=$fn($d);
        if($d!==$before){
            $body=json_encode($d,JSON_THROW_ON_ERROR);
            if(strlen($body)>1048576)throw new RuntimeException('State capacity reached');
            $tmp=tempnam($root,'.ua-extra-');if($tmp===false)throw new RuntimeException('State unavailable');
            try{if(!chmod($tmp,0600)||file_put_contents($tmp,$body,LOCK_EX)!==strlen($body)||!rename($tmp,$path))throw new RuntimeException('State write failed');}
            finally{if(is_file($tmp))@unlink($tmp);}
        }
        return $result;
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
function uaExtraDate(string $date): bool {
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date))return false;
    [$y,$m,$d]=array_map('intval',explode('-',$date));return checkdate($m,$d,$y);
}
function uaExtraRemind(string $root,int $chat,string $day,string $locale,DateTimeImmutable $now): string {
    if($chat<=0||!uaExtraDate($day)||$day<=$now->format('Y-m-d')||$day>$now->modify('+365 days')->format('Y-m-d'))return 'invalid_date';
    return uaExtraState($root,'reminders',static function(array &$d)use($chat,$day,$locale){
        $items=$d[$chat]??[];
        if(!is_array($items))throw new RuntimeException('Invalid reminders');
        if(isset($items[$day]))return 'exists';
        if(count($items)>=5||(!isset($d[$chat])&&count($d)>=2000))return 'limit';
        $items[$day]=uaNativeLocale($locale);$d[$chat]=$items;return 'saved';
    });
}
function uaExtraReminders(string $root,int $chat,bool $clear=false): array {
    return uaExtraState($root,'reminders',static function(array &$d)use($chat,$clear){
        $items=$d[$chat]??[];if(!is_array($items))throw new RuntimeException('Invalid reminders');
        if($clear)unset($d[$chat]);$dates=array_keys($items);sort($dates);return $dates;
    });
}
function uaExtraReminderTake(string $root,DateTimeImmutable $now): ?array {
    $day=$now->format('Y-m-d');if($now->format('H:i')<'09:00')return null;
    return uaExtraState($root,'reminders',static function(array &$d)use($day){
        $due=null;
        foreach($d as $chat=>$items){
            if(!is_int($chat)||$chat<=0||!is_array($items))throw new RuntimeException('Invalid reminder state');
            foreach($items as $date=>$locale){
                if(!is_string($date)||!uaExtraDate($date)||!in_array($locale,['fa','tr','en','ar','ru'],true))throw new RuntimeException('Invalid reminder record');
                if($date<$day)unset($d[$chat][$date]);
                elseif($date===$day&&$due===null){$due=[$chat,$date,$locale];unset($d[$chat][$date]);}
            }
            if(!$d[$chat])unset($d[$chat]);
        }
        return $due;
    });
}
function uaExtraReminderText(string $locale,string $day): string {
    return ['fa'=>'🔔 یادآوری شخصی UniAtlas برای امروز: ','tr'=>'🔔 UniAtlas kişisel hatırlatmanız: ','en'=>'🔔 Your UniAtlas personal reminder: ','ru'=>'🔔 Ваше личное напоминание UniAtlas: ','ar'=>'🔔 تذكير UniAtlas الشخصي: '][uaNativeLocale($locale)].$day;
}
function uaExtraTopics(): array {return ['study'=>'🎓 Study · دانشگاه','living'=>'🏙 Istanbul · زندگی','notices'=>'📢 Notices · اطلاعیه‌ها','tools'=>'🧰 Tools · ابزارها','support'=>'💬 Support · پشتیبانی'];}
function uaExtraTopic(string $root,int $chat,string $kind,callable $create): ?int {
    if($chat<=0||!isset(uaExtraTopics()[$kind]))throw new InvalidArgumentException('Invalid topic');
    $stored=uaExtraState($root,'topics',static function(array &$d)use($chat,$kind){
        if(isset($d[$chat][$kind]))return $d[$chat][$kind];
        if(!isset($d[$chat])&&count($d)>=2000)throw new RuntimeException('Topic capacity reached');
        $d[$chat][$kind]=0;return null;
    });
    if($stored!==null){if(!is_int($stored)||$stored<0)throw new RuntimeException('Invalid topic state');return $stored?:null;}
    // Reserve before network call; do not retry an ambiguous create automatically.
    try{$r=$create(uaExtraTopics()[$kind]);}
    catch(UaNativeApiError $e){
        if(in_array($e->getCode(),[400,403,404],true))uaExtraState($root,'topics',static function(array &$d)use($chat,$kind){unset($d[$chat][$kind]);if(!$d[$chat])unset($d[$chat]);});
        throw $e;
    }
    $id=$r['message_thread_id']??null;if(!is_int($id)||$id<1)throw new RuntimeException('Topic response invalid');
    uaExtraState($root,'topics',static function(array &$d)use($chat,$kind,$id){$d[$chat][$kind]=$id;});
    return $id;
}
function uaExtraThread(array $m): ?int {
    return ($m['chat']['type']??null)==='private'&&is_int($m['message_thread_id']??null)&&$m['message_thread_id']>0?$m['message_thread_id']:null;
}
function uaExtraMetric(string $root,string $kind,string $day): void {
    if(!in_array($kind,['start','guides','budget','rich','inline','guest','poll','quiz','reminder','topic','share'],true)||!uaExtraDate($day))return;
    try{uaExtraState($root,'metrics',static function(array &$d)use($kind,$day){
        $cut=(new DateTimeImmutable($day))->modify('-29 days')->format('Y-m-d');
        foreach($d as $k=>$v)if(!uaExtraDate((string)$k)||$k<$cut)unset($d[$k]);
        $d[$day][$kind]=min(1000000,(int)($d[$day][$kind]??0)+1);
    });}catch(Throwable $e){error_log('UniAtlas aggregate metrics unavailable');}
}
function uaExtraMetrics(string $root,string $day): array {
    return uaExtraState($root,'metrics',static function(array &$d)use($day){
        $sum=[];$cut=(new DateTimeImmutable($day))->modify('-6 days')->format('Y-m-d');
        foreach($d as $date=>$items)if($date>=$cut&&$date<=$day&&is_array($items))foreach($items as $k=>$v)$sum[$k]=($sum[$k]??0)+(int)$v;
        ksort($sum);return $sum;
    });
}
function uaExtraInitUser(string $raw,string $token,int $now): ?int {
    if(strlen($raw)>16384||$raw===''||$token==='')return null;
    $fields=[];
    foreach(explode('&',$raw) as $pair){
        $p=explode('=',$pair,2);if(count($p)!==2)return null;
        $k=urldecode($p[0]);$v=urldecode($p[1]);
        if(!preg_match('/^[a-zA-Z0-9_]+$/D',$k)||array_key_exists($k,$fields))return null;
        $fields[$k]=$v;
    }
    $hash=$fields['hash']??'';unset($fields['hash']);
    if(!preg_match('/^[a-f0-9]{64}$/D',$hash)||!preg_match('/^[0-9]{1,12}$/D',$fields['auth_date']??''))return null;
    $date=(int)$fields['auth_date'];if($date>$now+30||$date<$now-3600)return null;
    ksort($fields,SORT_STRING);$lines=[];foreach($fields as $k=>$v)$lines[]=$k.'='.$v;
    $secret=hash_hmac('sha256',$token,'WebAppData',true);
    if(!hash_equals($hash,hash_hmac('sha256',implode("\n",$lines),$secret)))return null;
    $u=json_decode($fields['user']??'',true);$id=$u['id']??null;
    return is_int($id)&&$id>0&&$id<=4503599627370495&&!($u['is_bot']??false)?$id:null;
}
function uaExtraShareRate(string $root,int $user,string $token,int $now): bool {
    $key=hash_hmac('sha256',(string)$user,$token);
    return uaExtraState($root,'share-rate',static function(array &$d)use($key,$now){
        foreach($d as $k=>$t)if(!is_int($t)||$t<$now-60)unset($d[$k]);
        if(isset($d[$key])&&$d[$key]>$now-5)return false;
        if(count($d)>=2000&&!isset($d[$key]))return false;
        $d[$key]=$now;return true;
    });
}

/** User-selected language only, private chat, bounded storage. No automatic collection. */
function uaExtraLocale(string $root,int $chat,string $fallback,?string $selected=null): string {
    $fallback=uaNativeLocale($fallback);
    if($chat<=0)return $fallback;
    try{return uaExtraState($root,'locale',static function(array &$d)use($chat,$fallback,$selected){
        if($selected!==null&&in_array($selected,['tr','en','fa','ar','ru'],true)){
            if(isset($d[$chat])||count($d)<2000)$d[$chat]=$selected;
            return $selected;
        }
        return is_string($d[$chat]??null)&&in_array($d[$chat],['tr','en','fa','ar','ru'],true)?$d[$chat]:$fallback;
    });}catch(Throwable $e){return $selected===null?$fallback:uaNativeLocale($selected);}
}

function uaExtraLocaleReset(string $root,int $chat): bool {
    if($chat<=0)return false;
    try{uaExtraState($root,'locale',static function(array &$d)use($chat){unset($d[$chat]);});return true;}catch(Throwable $e){return false;}
}

/** Explicit write result: never claim persistence when the state directory is unwritable or full. */
function uaExtraLocaleSet(string $root,int $chat,string $locale): bool {
    if($chat<=0||!in_array($locale,['tr','en','fa','ar','ru'],true))return false;
    try{return uaExtraState($root,'locale',static function(array &$d)use($chat,$locale){
        if(!isset($d[$chat])&&count($d)>=2000)return false;
        $d[$chat]=$locale;return true;
    });}catch(Throwable $e){error_log('UniAtlas locale write unavailable');return false;}
}
