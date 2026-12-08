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

// Session overview exposes only dates and current-session flag, never a token or digest.
function ua_student_sessions_list(PDO $db,string $token,array $emails):?array{
    $digest=ua_student_session_digest_or_null($token);
    if($digest===null)return null;
    $q=$db->prepare("SELECT a.email,s.created_at,s.expires_at,(s.digest=c.digest) AS is_current FROM ua_student_sessions c JOIN ua_student_accounts a ON a.id=c.account_id JOIN ua_student_sessions s ON s.account_id=a.id WHERE c.digest=? AND c.expires_at>UTC_TIMESTAMP() AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL ORDER BY is_current DESC,s.created_at DESC,s.digest LIMIT 101");
    $q->execute([$digest]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();
    if(!$rows||!in_array($rows[0]['email'],$emails,true))return null;
    $truncated=count($rows)>100;
    $items=[];
    foreach(array_slice($rows,0,100) as $row){
        $items[]=['created_at'=>str_replace(' ','T',$row['created_at']).'Z','expires_at'=>str_replace(' ','T',$row['expires_at']).'Z','current'=>(bool)$row['is_current']];
    }
    return ['sessions'=>$items,'truncated'=>$truncated];
}
// Revalidate the acting session after obtaining the account lock used by sign-in.
// Revoke sessions existing at this transaction, not future sign-ins.
function ua_student_sessions_revoke_group(PDO $db,string $token,array $emails,bool $includeCurrent):bool{
    $digest=ua_student_session_digest_or_null($token);
    if($digest===null)return false;
    $account=ua_student_session_account($db,$token);
    if($account===null||!in_array($account['email'],$emails,true))return false;
    $id=hex2bin($account['id']);
    if($db->inTransaction())throw new LogicException('student_transaction_already_active');
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT email FROM ua_student_accounts WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$email=$q->fetchColumn();$q->closeCursor();
        if(!is_string($email)||!in_array($email,$emails,true)){$db->rollBack();return false;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$present=$q->fetchColumn();$q->closeCursor();
        if($present===false){$db->rollBack();return false;}
        $q=$db->prepare($includeCurrent?'DELETE FROM ua_student_sessions WHERE account_id=?':'DELETE FROM ua_student_sessions WHERE account_id=? AND digest<>?');
        $q->execute($includeCurrent?[$id]:[$id,$digest]);
        $db->commit();return true;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw new RuntimeException('student_session_group_unavailable');}
}

// Fresh signed Google identity must match the current account's linked subject AND email.
function ua_student_delete_verified(PDO $db,string $token,array $emails,array $identity,string $expectedAccount):bool{
    $digest=ua_student_session_digest_or_null($token);
    if($digest===null||!preg_match('/^[a-f0-9]{32}$/D',$expectedAccount)
        ||($identity['provider']??null)!=='google'||($identity['email_authoritative']??null)!==true
        ||!is_string($identity['email']??null)||!in_array($identity['email'],$emails,true)
        ||!is_string($identity['subject']??null))return false;
    if($db->inTransaction())throw new LogicException('student_transaction_already_active');
    $id=hex2bin($expectedAccount);
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT a.email,i.subject FROM ua_student_accounts a JOIN ua_student_identities i ON i.account_id=a.id AND i.provider='google' WHERE a.id=? AND a.status='active' AND a.email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$a=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if(!$a||$a['email']!==$identity['email']||!hash_equals($a['subject'],$identity['subject'])){$db->rollBack();return false;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$valid=$q->fetchColumn();$q->closeCursor();
        if($valid===false){$db->rollBack();return false;}
        // Foreign keys cascade to identity, email actions, sessions and installed optional profile tables.
        $q=$db->prepare("DELETE FROM ua_student_accounts WHERE id=?");
        $q->execute([$id]);
        if($q->rowCount()!==1){$db->rollBack();return false;}
        $db->commit();return true;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw new RuntimeException('student_delete_unavailable');}
}
// Separate one-use deletion challenge. It cannot be used for sign-in.
function ua_student_delete_challenge(array &$state,string $token,string $account,int $now,string $purpose='delete'):?string{
    if(!in_array($purpose,['delete','avatar'],true))return null;
    if(ua_student_session_digest_or_null($token)===null||!preg_match('/^[a-f0-9]{32}$/D',$account))return null;
    $nonce=bin2hex(random_bytes(32));
    $state['ua_'.$purpose.'_challenge']=['nonce'=>$nonce,'binding'=>ua_student_profile_csrf($token),'account'=>$account,'issued'=>$now];
    return $nonce;
}
function ua_student_delete_take(array &$state,string $token,int $now,string $purpose='delete'):?array{
    if(!in_array($purpose,['delete','avatar'],true))return null;
    $key='ua_'.$purpose.'_challenge';$c=$state[$key]??null;unset($state[$key]);
    $binding=ua_student_profile_csrf($token);
    if($binding===null||!is_array($c)||!is_string($c['binding']??null)||!hash_equals($c['binding'],$binding)
        ||!is_int($c['issued']??null)||$c['issued']>$now||$c['issued']<$now-180
        ||!is_string($c['nonce']??null)||!preg_match('/^[a-f0-9]{64}$/D',$c['nonce'])
        ||!is_string($c['account']??null)||!preg_match('/^[a-f0-9]{32}$/D',$c['account']))return null;
    return $c;
}

// Short-lived browser-bound receipt for an issuance racing with logout.
// Only digests are retained, never a usable session secret.
function ua_student_issuance_remember(array &$state,string $newToken,string $previousToken,int $now):void{
    $new=ua_student_session_digest_or_null($newToken);
    if($new===null)throw new LogicException('invalid_issued_session');
    $old=ua_student_session_digest_or_null($previousToken);
    $state['ua_student_issuance']=['digest'=>bin2hex($new),'previous'=>$old===null?null:bin2hex($old),'issued'=>$now];
}
function ua_student_issuance_take(array &$state,string $presented,int $now):?string{
    $r=$state['ua_student_issuance']??null;
    unset($state['ua_student_issuance']);
    if(!is_array($r)||!is_int($r['issued']??null)||$r['issued']>$now||$now-$r['issued']>60
        ||!is_string($r['digest']??null)||!preg_match('/^[a-f0-9]{64}$/D',$r['digest'])
        ||!array_key_exists('previous',$r))return null;
    $old=ua_student_session_digest_or_null($presented);
    $hex=$old===null?null:bin2hex($old);
    if($hex!==$r['previous']&&$hex!==$r['digest'])return null;
    return hex2bin($r['digest']);
}
function ua_student_revoke_issuance(PDO $db,string $digest):void{
    if(strlen($digest)!==32)throw new LogicException('invalid_digest');
    $q=$db->prepare('DELETE FROM ua_student_sessions WHERE digest=?');$q->execute([$digest]);
}
