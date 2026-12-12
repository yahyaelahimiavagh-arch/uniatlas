<?php
declare(strict_types=1);
require_once __DIR__.'/student-academic-profile.php';
require_once __DIR__.'/student-assistant-store.php';

// Native export mirrors the web v1 data projection without accepting a browser
// credential or exposing internal revisions, session hashes, or provider tokens.
function ua_student_native_export(PDO $db,string $token,array $pilot,callable $recheck):?array{
    $digest=ua_student_native_digest($token);
    if($digest===null||$db->inTransaction()||!$recheck())return null;
    try{
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
        $db->beginTransaction();
        $q=$db->prepare("SELECT a.id,a.email,a.display_name,a.status,a.email_verified_at,a.created_at,a.updated_at FROM ua_student_sessions s JOIN ua_student_accounts a ON a.id=s.account_id WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL");
        $q->execute([$digest]);$account=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if(!$account||!ua_student_native_account_allowed($account,$pilot)){$db->rollBack();return null;}
        $id=$account['id'];unset($account['id']);
        $utc=static fn(string $v):string=>str_replace(' ','T',$v).'Z';
        foreach(['email_verified_at','created_at','updated_at'] as $k)$account[$k]=$utc($account[$k]);
        $q=$db->prepare('SELECT provider,subject,created_at FROM ua_student_identities WHERE account_id=? ORDER BY provider LIMIT 11');
        $q->execute([$id]);$identities=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();
        if(count($identities)>10)throw new RuntimeException('export_identity_limit');
        foreach($identities as &$identity)$identity['created_at']=$utc($identity['created_at']);unset($identity);
        $academicState=ua_student_academic_state($db);$extrasState=ua_student_toolkit_state($db);
        if(!in_array($academicState,['present','missing'],true)||!in_array($extrasState,['present','missing'],true))throw new RuntimeException('export_schema_mismatch');
        $academic=null;$snapshot=null;$avatar=null;
        if($academicState==='present'){
            $q=$db->prepare('SELECT university_id,program_name,degree_level,preferred_locale FROM ua_student_academic_profiles WHERE account_id=?');
            $q->execute([$id]);$profile=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
            // Match web export: preserve the stored optional fields, including nulls.
            $academic=$profile===false?array_fill_keys(UA_ACADEMIC_FIELDS,null):$profile;
        }
        if($extrasState==='present'){
            $snapshot=ua_student_toolkit_row($db,$id)['snapshot'];
            $q=$db->prepare('SELECT avatar_url FROM ua_student_account_extras WHERE account_id=?');
            $q->execute([$id]);$avatar=ua_student_google_picture($q->fetchColumn());$q->closeCursor();
        }
        $q=$db->prepare('SELECT created_at,expires_at,(digest=?) AS is_current,(expires_at>UTC_TIMESTAMP()) AS is_active FROM ua_student_sessions WHERE account_id=? ORDER BY is_current DESC,created_at DESC,digest LIMIT 101');
        $q->execute([$digest,$id]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();
        $sessions=[];foreach(array_slice($rows,0,100) as $row)$sessions[]=['created_at'=>$utc($row['created_at']),'expires_at'=>$utc($row['expires_at']),'current'=>(bool)$row['is_current'],'active'=>(bool)$row['is_active']];
        $result=['format'=>'uniatlas-account-export-v1','exported_at'=>gmdate('Y-m-d\TH:i:s\Z'),'account'=>$account,'linked_identities'=>$identities,
            'academic_profile'=>$academic,'academic_schema'=>$academicState,'cloud_toolkit'=>$snapshot,'avatar_url'=>$avatar,'extras_schema'=>$extrasState,
            'sessions'=>$sessions,'sessions_truncated'=>count($rows)>100];
        $result+=ua_assistant_export_projection($db,$id);
        if(strlen(json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))>65536)throw new RuntimeException('export_size_limit');
        $db->commit();
        $current=ua_student_native_session_account($db,$token);
        if(!$recheck()||!ua_student_native_account_allowed($current,$pilot)||$current['id']!==bin2hex($id)||$current['email']!==$account['email'])return null;
        return $result;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();return null;}
}

// Read previously consented avatar or remove it. Adding a picture requires
// a separate fresh Google identity proof; never accept an arbitrary URL.
function ua_student_native_avatar(PDO $db,string $token,array $pilot,bool $remove,callable $recheck):?array{
    $digest=ua_student_native_digest($token);
    if($digest===null||$db->inTransaction()||!$recheck())return null;
    $account=ua_student_native_session_account($db,$token);
    if(!ua_student_native_account_allowed($account,$pilot))return null;
    $id=hex2bin($account['id']);
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT email FROM ua_student_accounts WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$email=$q->fetchColumn();$q->closeCursor();
        if(!ua_student_native_account_allowed(['email'=>$email],$pilot)||!$recheck()){$db->rollBack();return null;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$present=$q->fetchColumn();$q->closeCursor();
        if($present===false){$db->rollBack();return null;}
        $state=ua_student_toolkit_state($db);
        if(!in_array($state,['present','missing'],true)){$db->rollBack();return null;}
        $avatar=null;
        if($state==='present'){
            if($remove){
                $q=$db->prepare('UPDATE ua_student_account_extras SET avatar_url=NULL WHERE account_id=?');$q->execute([$id]);
            }else{
                $q=$db->prepare('SELECT avatar_url FROM ua_student_account_extras WHERE account_id=?');
                $q->execute([$id]);$avatar=ua_student_google_picture($q->fetchColumn());$q->closeCursor();
            }
        }
        if(!$recheck()){$db->rollBack();return null;}
        $db->commit();
        return ['avatar_url'=>$avatar];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();return null;}
}
