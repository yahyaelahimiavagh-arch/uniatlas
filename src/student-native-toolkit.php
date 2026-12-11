<?php
declare(strict_types=1);
require_once __DIR__.'/student-academic-profile.php';

// Share the web revision and payload without accepting a browser credential.
function ua_student_native_toolkit(PDO $db,string $token,array $pilot,array $request,callable $recheck):?array{
    $digest=ua_student_native_digest($token);
    $action=$request['action']??null;
    if($digest===null||$db->inTransaction()||!$recheck()||!in_array($action,['toolkit_get','toolkit_save'],true))return null;
    if($action==='toolkit_save'){
        if(!array_key_exists('revision',$request)||!array_key_exists('snapshot',$request))return null;
        $revision=$request['revision'];$snapshot=$request['snapshot'];
        if($revision!==null&&(!is_string($revision)||!preg_match('/^[a-f0-9]{32}$/D',$revision)))return null;
        if($snapshot!==null&&(!is_array($snapshot)||ua_student_toolkit_normalize($snapshot)===null))return null;
    }
    $account=ua_student_native_session_account($db,$token);
    if(!ua_student_native_account_allowed($account,$pilot)||ua_student_toolkit_state($db)!=='present')return null;
    $id=hex2bin($account['id']);
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT email FROM ua_student_accounts WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$email=$q->fetchColumn();$q->closeCursor();
        if(!ua_student_native_account_allowed(['email'=>$email],$pilot)||!$recheck()){$db->rollBack();return null;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$present=$q->fetchColumn();$q->closeCursor();
        if($present===false){$db->rollBack();return null;}
        $current=ua_student_toolkit_row($db,$id,true);
        if($action==='toolkit_save'){
            if($current['revision']!==$revision){$db->rollBack();return ['conflict'=>true];}
            $next=random_bytes(16);
            $payload=$snapshot===null?null:json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
            $q=$db->prepare('INSERT INTO ua_student_account_extras(account_id,revision,payload) VALUES(?,?,?) ON DUPLICATE KEY UPDATE revision=?,payload=?');
            $q->execute([$id,$next,$payload,$next,$payload]);
            $current=['revision'=>bin2hex($next),'snapshot'=>$snapshot];
        }
        if(!$recheck()){$db->rollBack();return null;}
        $db->commit();return $current;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();return null;}
}
