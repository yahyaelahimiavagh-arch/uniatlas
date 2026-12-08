<?php
declare(strict_types=1);
require_once __DIR__.'/student-google-identity.php';

// Private single-host pilot guard. No public endpoint. Runtime directory must be
// provisioned outside public_html, owned by the PHP user, with mode 0700.
function ua_student_guard_directory(string $root):string{
    $base=realpath($root);
    if($base===false||basename($base)!=='uniatlas_private'||str_contains($base,'/public_html/'))throw new RuntimeException('guard_unavailable');
    $dir=$base.'/student-auth-runtime';
    clearstatcache(true,$dir);
    $mode=@fileperms($dir);
    if(is_link($dir)||!is_dir($dir)||!is_writable($dir)||$mode===false||($mode&0077)!==0)throw new RuntimeException('guard_unavailable');
    return $dir;
}
// Use the actual transport peer only; never trust client-provided forwarding headers.
// If a trusted reverse proxy masks the peer, pilot limits must be reviewed before launch.
function ua_student_guard_peer(array $server):?string{
    $ip=$server['REMOTE_ADDR']??null;
    if(!is_string($ip)||!filter_var($ip,FILTER_VALIDATE_IP))return null;
    $packed=inet_pton($ip);
    if($packed===false)return null;
    if(strlen($packed)===16&&substr($packed,0,12)===str_repeat("\0",10)."\xff\xff")$packed=substr($packed,12);
    // Group IPv6 addresses by /64 to limit simple address rotation.
    return bin2hex(strlen($packed)===16?substr($packed,0,8):$packed);
}
function ua_student_guard_decision(array &$state,string $peerKey,int $now,string $scope='login'):bool{
    if(!in_array($scope,['login','account'],true))return false;
    [$peerMax,$minuteMax,$dayMax]=$scope==='account'?[30,120,3000]:[5,60,200];
    if($now<0||!preg_match('/^[a-f0-9]{64}$/D',$peerKey))return false;
    $minute=intdiv($now,60);$day=intdiv($now,86400);
    if($state===[])$state=['minute'=>$minute,'day'=>$day,'total'=>0,'daily'=>0,'peers'=>[]];
    if(!is_int($state['minute']??null)||!is_int($state['day']??null)||!is_int($state['total']??null)||!is_int($state['daily']??null)||!is_array($state['peers']??null)
        ||$state['minute']>$minute||$state['day']>$day||$state['minute']<0||$state['day']<0||$state['total']<0||$state['total']>$minuteMax||$state['daily']<0||$state['daily']>$dayMax||count($state['peers'])>$minuteMax)return false;
    foreach($state['peers'] as $k=>$n){if(!is_string($k)||!preg_match('/^[a-f0-9]{64}$/D',$k)||!is_int($n)||$n<1||$n>$peerMax)return false;}
    if(array_sum($state['peers'])!==$state['total'])return false;
    if($state['day']!==$day){$state['day']=$day;$state['daily']=0;}
    if($state['minute']!==$minute){$state['minute']=$minute;$state['total']=0;$state['peers']=[];}
    $count=$state['peers'][$peerKey]??0;
    if($count>=$peerMax||$state['total']>=$minuteMax||$state['daily']>=$dayMax)return false;
    $state['peers'][$peerKey]=$count+1;$state['total']++;$state['daily']++;
    return true;
}
// Separate budgets for expensive login attempts and ordinary account requests.
// Preserve the existing login counters and files across upgrades.
// HMAC keys are not stored; no raw IPs, credentials or tokens are recorded.
function ua_student_guard_allow(string $root,array $server,string $key,int $now,string $scope='login'):bool{
    if(!in_array($scope,['login','account'],true))return false;
    if(strlen($key)<32||($peer=ua_student_guard_peer($server))===null)return false;
    $lock=null;$tmp=null;
    try{
        $dir=ua_student_guard_directory($root);
        $prefix=$scope==='account'?'account-rate':'rate';
        $lockPath=$dir.'/'.$prefix.'.lock';$statePath=$dir.'/'.$prefix.'.json';
        if(is_link($lockPath)||is_link($statePath))return false;
        $lock=@fopen($lockPath,'c+b');
        if($lock===false||!@chmod($lockPath,0600)||!flock($lock,LOCK_EX|LOCK_NB))return false;
        clearstatcache(true,$statePath);
        if(is_link($statePath))return false;
        $state=[];
        if(file_exists($statePath)){
            $mode=@fileperms($statePath);
            if(!is_file($statePath)||$mode===false||($mode&0077)!==0)return false;
            $raw=@file_get_contents($statePath,false,null,0,16385);
            if(!is_string($raw)||$raw===''||strlen($raw)>16384)return false;
            $state=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
            if(!is_array($state)||$state===[])return false;
        }
        $peerKey=hash_hmac('sha256',($scope==='account'?'ua-student-account-peer:':'ua-student-peer:').$peer,$key);
        if(!ua_student_guard_decision($state,$peerKey,$now,$scope))return false;
        $data=json_encode($state,JSON_THROW_ON_ERROR);
        $tmp=tempnam($dir,'rate-');
        if($tmp===false||dirname($tmp)!==$dir||!chmod($tmp,0600)||file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$statePath))return false;
        $tmp=null;return true;
    }catch(Throwable $e){return false;}
    finally{if(is_string($tmp))@unlink($tmp);if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
}
function ua_student_guard_same_origin(array $server):bool{
    return ($server['REQUEST_METHOD']??null)==='POST'&&($server['HTTP_ORIGIN']??null)==='https://'.UA_STUDENT_GOOGLE_HOST;
}
// These helpers require an exclusive server-side PHP session lock around read/write.
// Caller must close and persist the session before calling Google.
function ua_student_guard_new_challenge(array &$session,int $now):array{
    $challenge=ua_student_google_challenge($now);
    $challenge['csrf']=bin2hex(random_bytes(32));
    $session['ua_google_challenge']=$challenge;
    return ['nonce'=>$challenge['nonce'],'csrf'=>$challenge['csrf']];
}
function ua_student_guard_take_challenge(array &$session,array $server,string $csrf,int $now):?string{
    if(!ua_student_guard_same_origin($server))return null;
    $stored=$session['ua_google_challenge']['csrf']??null;
    if(!is_string($stored)||!preg_match('/^[a-f0-9]{64}$/D',$csrf)||!hash_equals($stored,$csrf))return null;
    return ua_student_google_consume_challenge($session,$stored,$csrf,$now);
}
// A separate session namespace avoids collisions with Studio and student login cookies.
// Requires default PHP files handler; session_start obtains the exclusive file lock.
function ua_student_guard_open_session(string $root):bool{
    if(PHP_SAPI==='cli'||headers_sent()||session_status()!==PHP_SESSION_NONE||ini_get('session.save_handler')!=='files')return false;
    try{
        $dir=ua_student_guard_directory($root);
        foreach(['session.use_strict_mode'=>'1','session.use_only_cookies'=>'1','session.use_cookies'=>'1','session.use_trans_sid'=>'0','session.gc_maxlifetime'=>'600'] as $k=>$v){
            if(ini_set($k,$v)===false||ini_get($k)!==$v)return false;
        }
        if(session_save_path($dir)===false||session_name('UAStudentChallenge')===false)return false;
        if(!session_set_cookie_params(['lifetime'=>0,'path'=>'/','domain'=>'','secure'=>true,'httponly'=>true,'samesite'=>'Lax']))return false;
        return session_start();
    }catch(Throwable $e){return false;}
}

/** Independent fixed 15-minute per-peer attempt count. Counts credential submissions, not claimed identities.
 * Returns 0..15 on success, null on invalid state/lock/storage. No raw IP is stored.
 * Resetting a challenge cookie does not reset this counter. Existing minute/day guard still applies.
 */
function ua_student_smart_peer_attempt(string $root,array $server,string $key,int $now):?int{
    if($now<0||strlen($key)<32||($peer=ua_student_guard_peer($server))===null)return null;
    $lock=null;$tmp=null;
    try{
        $dir=ua_student_guard_directory($root);$path=$dir.'/smart-peer.json';$lockPath=$dir.'/smart-peer.lock';
        if(is_link($path)||is_link($lockPath))return null;
        $lock=@fopen($lockPath,'c+b');
        if($lock===false||!chmod($lockPath,0600)||!flock($lock,LOCK_EX|LOCK_NB))return null;
        clearstatcache(true,$path);if(is_link($path))return null;
        $window=intdiv($now,900);$state=['window'=>$window,'peers'=>[]];
        if(file_exists($path)){
            $mode=@fileperms($path);
            if(!is_file($path)||$mode===false||($mode&0077)!==0)return null;
            $raw=file_get_contents($path,false,null,0,32769);
            if(!is_string($raw)||strlen($raw)>32768)return null;
            $state=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        }
        $peerKey=hash_hmac('sha256','ua-student-smart-peer:'.$peer,$key);
        $count=ua_student_smart_peer_decision($state,$peerKey,$window);
        if($count===null)return null;
        $data=json_encode($state,JSON_THROW_ON_ERROR);
        $tmp=tempnam($dir,'smart-');
        if($tmp===false||dirname($tmp)!==$dir||!chmod($tmp,0600)||file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$path))return null;
        $tmp=null;return $count;
    }catch(Throwable $e){return null;}
    finally{if(is_string($tmp))@unlink($tmp);if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
}
function ua_student_smart_peer_decision(array &$state,string $peerKey,int $window):?int{
    if($window<0||!preg_match('/^[a-f0-9]{64}$/D',$peerKey)||count($state)!==2||!is_int($state['window']??null)||$state['window']<0||$state['window']>$window||!is_array($state['peers']??null)||count($state['peers'])>200)return null;
    foreach($state['peers'] as $k=>$n)if(!is_string($k)||!preg_match('/^[a-f0-9]{64}$/D',$k)||!is_int($n)||$n<1||$n>15)return null;
    if($state['window']!==$window)$state=['window'=>$window,'peers'=>[]];
    if(!isset($state['peers'][$peerKey])&&count($state['peers'])>=200)return null;
    return $state['peers'][$peerKey]=min(15,($state['peers'][$peerKey]??0)+1);
}
