<?php
declare(strict_types=1);
require_once __DIR__.'/student-accounts.php';

// Private account/session persistence. Call only after server-side verification of Google identity.
// No HTTP endpoints. Account linking, email changes and third-party email proof are intentionally separate.
const UA_STUDENT_SESSION_COOKIE='__Host-ua_student';
const UA_STUDENT_SESSION_TTL=604800;
function ua_student_session_cookie_options(int $expires):array{
    return ['expires'=>$expires,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax'];
}
function ua_student_session_digest_or_null(string $token):?string{
    return preg_match('/^[a-f0-9]{64}$/D',$token)?ua_student_digest($token):null;
}
function ua_student_google_account_session(PDO $db,array $identity,string $previousToken=''):?array{
    $subject=$identity['subject']??null;$email=$identity['email']??null;
    if(($identity['provider']??null)!=='google'||!is_string($subject)||!preg_match('/^[\x21-\x7e]{1,255}$/D',$subject)
        ||!is_string($email)||ua_student_email($email)!==$email||($identity['email_authoritative']??null)!==true)return null;
    if($db->inTransaction())throw new LogicException('student_transaction_already_active');
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT a.id,a.email,a.status,a.email_verified_at FROM ua_student_identities i JOIN ua_student_accounts a ON a.id=i.account_id WHERE i.provider='google' AND i.subject=? FOR UPDATE");
        $q->execute([$subject]);$account=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if($account!==false){
            // Do not silently mutate or reassign an email, even on a stable Google subject.
            if($account['status']!=='active'||$account['email_verified_at']===null||$account['email']!==$email){
                $db->rollBack();return null;
            }
            $id=$account['id'];
        }else{
            $q=$db->prepare('SELECT id FROM ua_student_accounts WHERE email=? FOR UPDATE');
            $q->execute([$email]);$existing=$q->fetchColumn();$q->closeCursor();
            // An existing email is NOT permission to link a new Google identity.
            if($existing!==false){$db->rollBack();return null;}
            $id=random_bytes(16);
            $q=$db->prepare("INSERT INTO ua_student_accounts(id,email,email_verified_at,status) VALUES(?,?,UTC_TIMESTAMP(),'active')");
            $q->execute([$id,$email]);
            $q=$db->prepare("INSERT INTO ua_student_identities(provider,subject,account_id) VALUES('google',?,?)");
            $q->execute([$subject,$id]);
        }
        $token=ua_student_secret();
        $q=$db->prepare('INSERT INTO ua_student_sessions(digest,account_id,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY))');
        $q->execute([ua_student_digest($token),$id]);
        // Rotate the prior browser session only if the presented secret is valid.
        $old=ua_student_session_digest_or_null($previousToken);
        if($old!==null){$q=$db->prepare('DELETE FROM ua_student_sessions WHERE digest=?');$q->execute([$old]);}
        $db->commit();
        return ['token'=>$token,'expires_in'=>UA_STUDENT_SESSION_TTL];
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        // A concurrent duplicate or lock conflict is a denied attempt, never an implicit link.
        if($e instanceof PDOException&&in_array((string)$e->getCode(),['23000','40001'],true))return null;
        throw new RuntimeException('student_session_unavailable');
    }
}
function ua_student_session_account(PDO $db,string $token):?array{
    $digest=ua_student_session_digest_or_null($token);if($digest===null)return null;
    $q=$db->prepare("SELECT a.id,a.email,a.display_name FROM ua_student_sessions s JOIN ua_student_accounts a ON a.id=s.account_id WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL");
    $q->execute([$digest]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
    if($row===false)return null;
    return ['id'=>bin2hex($row['id']),'email'=>$row['email'],'display_name'=>$row['display_name']];
}
function ua_student_session_revoke(PDO $db,string $token):void{
    $digest=ua_student_session_digest_or_null($token);if($digest===null)return;
    $q=$db->prepare('DELETE FROM ua_student_sessions WHERE digest=?');$q->execute([$digest]);
}

 // Optional display name; no provider claim, role or verified identity changes.
function ua_student_display_name(string $name):?string{
    if(strlen($name)>480||preg_match('//u',$name)!==1)return null;
    $name=trim($name,' ');
    if($name==='')return '';
    if(preg_match_all('/./us',$name)>120||!preg_match("/^[\\p{L}\\p{M}\\p{N} .’'\\x{200C}\\x{200D}-]+$/uD",$name)||!preg_match('/[\\p{L}\\p{N}]/u',$name))return null;
    return $name;
}
function ua_student_profile_csrf(string $token):?string{
    return ua_student_session_digest_or_null($token)===null?null:hash_hmac('sha256','ua-student-profile-v1',$token);
}
function ua_student_profile_name_update(PDO $db,string $token,array $allowedEmails,string $name):?array{
    $digest=ua_student_session_digest_or_null($token);$normalized=ua_student_display_name($name);
    if($digest===null||$normalized===null)return null;
    $account=ua_student_session_account($db,$token);
    if($account===null||!in_array($account['email'],$allowedEmails,true))return null;
    // Check the live session and authorized email again in the write itself.
    $q=$db->prepare("UPDATE ua_student_accounts a JOIN ua_student_sessions s ON s.account_id=a.id SET a.display_name=? WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL AND a.email=? AND a.id=?");
    $q->execute([$normalized,$digest,$account['email'],hex2bin($account['id'])]);
    $current=ua_student_session_account($db,$token);
    return $current!==null&&in_array($current['email'],$allowedEmails,true)?$current:null;
}
