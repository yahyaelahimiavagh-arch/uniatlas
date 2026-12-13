<?php
declare(strict_types=1);
require_once __DIR__.'/student-academic-profile.php';
require_once __DIR__.'/student-assistant-store.php';
require_once __DIR__.'/student-sessions.php';

// Read-only snapshot of the acting account, never a client-selected account.
// Excludes session digests, password hashes, action secrets, revision tokens and unrelated service data.
function ua_student_account_export(PDO $db,string $token,array $emails):?array{
    $digest=ua_student_session_digest_or_null($token);
    if($digest===null||$emails===[]||$db->inTransaction())return null;
    $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT a.id,a.email,a.display_name,a.status,a.email_verified_at,a.created_at,a.updated_at FROM ua_student_sessions s JOIN ua_student_accounts a ON a.id=s.account_id WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL");
        $q->execute([$digest]);$account=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if(!$account||!in_array($account['email'],$emails,true)){$db->rollBack();return null;}
        $id=$account['id'];unset($account['id']);
        $utc=static fn(string $v):string=>str_replace(' ','T',$v).'Z';
        foreach(['email_verified_at','created_at','updated_at'] as $k)$account[$k]=$utc($account[$k]);
        $q=$db->prepare('SELECT provider,subject,created_at FROM ua_student_identities WHERE account_id=? ORDER BY provider LIMIT 11');
        $q->execute([$id]);$identities=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();
        if(count($identities)>10)throw new RuntimeException('export_identity_limit');
        foreach($identities as &$identity)$identity['created_at']=$utc($identity['created_at']);unset($identity);
        $academicState=ua_student_academic_state($db);$extrasState=ua_student_toolkit_state($db);
        if(!in_array($academicState,['present','missing'],true)||!in_array($extrasState,['present','missing'],true))throw new RuntimeException('export_schema_mismatch');
        $academic=$academicState==='present'?ua_student_academic_read($db,$token,[$account['email']]):null;
        if($academicState==='present'&&$academic===null){$db->rollBack();return null;}
        $snapshot=null;$avatar=null;
        if($extrasState==='present'){
            $toolkit=ua_student_toolkit_read($db,$token,[$account['email']]);
            if($toolkit===null){$db->rollBack();return null;}
            $snapshot=$toolkit['snapshot'];$avatar=ua_student_avatar_read($db,$token,[$account['email']]);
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
        // Recheck live session after snapshot, including deletion/revocation during the export.
        $current=ua_student_session_account($db,$token);
        if($current===null||$current['id']!==bin2hex($id)||$current['email']!==$account['email'])return null;
        return $result;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw new RuntimeException('student_export_unavailable');}
}
