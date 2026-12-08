<?php
declare(strict_types=1);
require_once __DIR__.'/student-sessions.php';
require_once __DIR__.'/student-academic-directory.php';
require_once __DIR__.'/student-google-identity.php';

// Isolated optional profile schema. No HTTP handler or automatic DDL.
function ua_student_academic_sql():string{
    return "CREATE TABLE IF NOT EXISTS ua_student_academic_profiles (
        account_id BINARY(16) NOT NULL,
        university_id VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NULL,
        program_name VARCHAR(120) NULL,
        degree_level VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NULL,
        preferred_locale VARCHAR(2) CHARACTER SET ascii COLLATE ascii_bin NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(account_id),
        CONSTRAINT fk_ua_academic_account FOREIGN KEY(account_id) REFERENCES ua_student_accounts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
}
function ua_student_academic_state(PDO $db):string{
    $q=$db->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND TABLE_TYPE='BASE TABLE'");
    $q->execute(['ua_student_academic_profiles']);$engine=$q->fetchColumn();$q->closeCursor();
    if($engine===false)return 'missing';
    if(strtolower((string)$engine)!=='innodb')return 'mismatch';
    $q=$db->prepare("SELECT COLUMN_NAME,DATA_TYPE,CHARACTER_MAXIMUM_LENGTH,IS_NULLABLE,COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION");
    $q->execute(['ua_student_academic_profiles']);$actual=[];
    foreach($q->fetchAll(PDO::FETCH_NUM) as $row){$actual[]=[$row[0],$row[1],$row[2]===null?null:(int)$row[2],$row[3],$row[4]];}$q->closeCursor();
    if($actual!==[
        ['account_id','binary',16,'NO','PRI'],['university_id','varchar',60,'YES',''],
        ['program_name','varchar',120,'YES',''],['degree_level','varchar',20,'YES',''],
        ['preferred_locale','varchar',2,'YES',''],['updated_at','datetime',null,'NO','']
    ])return 'mismatch';
    $q=$db->prepare("SELECT k.COLUMN_NAME,k.REFERENCED_TABLE_SCHEMA,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME=? AND k.REFERENCED_TABLE_NAME IS NOT NULL");
    $q->execute(['ua_student_academic_profiles']);$fk=$q->fetchAll(PDO::FETCH_NUM);$q->closeCursor();
    $database=(string)$db->query('SELECT DATABASE()')->fetchColumn();
    return $fk===[['account_id',$database,'ua_student_accounts','id','CASCADE']]?'present':'mismatch';
}
function ua_student_academic_apply(PDO $db):string{
    $lock='ua_student_academic_'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,32);
    $q=$db->prepare('SELECT GET_LOCK(?,5)');$q->execute([$lock]);$ok=(int)$q->fetchColumn()===1;$q->closeCursor();
    if(!$ok)throw new RuntimeException('academic_schema_lock');
    try{
        $base=ua_student_schema_state($db);
        if(count($base)!==4||in_array('missing',$base,true)||in_array('mismatch',$base,true))throw new RuntimeException('student_schema_required');
        $state=ua_student_academic_state($db);
        if($state==='mismatch')throw new RuntimeException('academic_schema_mismatch');
        if($state==='missing')$db->exec(ua_student_academic_sql());
        return ua_student_academic_state($db);
    }finally{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();}
}

const UA_ACADEMIC_FIELDS=['university_id','program_name','degree_level','preferred_locale'];
const UA_ACADEMIC_DEGREES=['associate','bachelor','master','doctorate','other'];
const UA_ACADEMIC_LOCALES=['tr','en','fa','ar','ru'];
function ua_student_academic_normalize(array $input):?array{
    $keys=array_keys($input);sort($keys);$expected=UA_ACADEMIC_FIELDS;sort($expected);
    if($keys!==$expected)return null;
    foreach($input as $key=>$value){if($value!==null&&!is_string($value))return null;if($value==='')$input[$key]=null;}
    if($input['university_id']!==null&&!in_array($input['university_id'],array_column(ua_student_academic_directory(),'id'),true))return null;
    if($input['degree_level']!==null&&!in_array($input['degree_level'],UA_ACADEMIC_DEGREES,true))return null;
    if($input['preferred_locale']!==null&&!in_array($input['preferred_locale'],UA_ACADEMIC_LOCALES,true))return null;
    if($input['program_name']!==null){
        $v=$input['program_name'];
        if(strlen($v)>480||preg_match('//u',$v)!==1)return null;
        $v=trim($v,' ');
        if($v!==''&&(preg_match_all('/./us',$v)>120||!preg_match("~^[\\p{L}\\p{M}\\p{N} .,’'&()/+\\x{200C}\\x{200D}-]+$~uD",$v)||!preg_match('/[\\p{L}\\p{N}]/u',$v)))return null;
        $input['program_name']=$v===''?null:$v;
    }
    return $input;
}
// A session-derived account ID is never accepted from the client.
function ua_student_academic_read(PDO $db,string $token,array $emails):?array{
    $digest=ua_student_session_digest_or_null($token);if($digest===null)return null;
    $q=$db->prepare("SELECT a.email,p.university_id,p.program_name,p.degree_level,p.preferred_locale FROM ua_student_sessions s JOIN ua_student_accounts a ON a.id=s.account_id LEFT JOIN ua_student_academic_profiles p ON p.account_id=a.id WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL");
    $q->execute([$digest]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
    if($row===false||!in_array($row['email'],$emails,true))return null;
    unset($row['email']);return $row;
}
function ua_student_academic_write(PDO $db,string $token,array $emails,array $input):?array{
    $digest=ua_student_session_digest_or_null($token);$profile=ua_student_academic_normalize($input);
    if($digest===null||$profile===null)return null;
    if($db->inTransaction())throw new LogicException('academic_transaction_active');
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT a.id,a.email FROM ua_student_sessions s JOIN ua_student_accounts a ON a.id=s.account_id WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$digest]);$account=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if($account===false||!in_array($account['email'],$emails,true)){$db->rollBack();return null;}
        $values=array_map(fn($k)=>$profile[$k],UA_ACADEMIC_FIELDS);
        if(count(array_filter($values,fn($v)=>$v!==null))===0){
            $q=$db->prepare('DELETE FROM ua_student_academic_profiles WHERE account_id=?');$q->execute([$account['id']]);
        }else{
            $q=$db->prepare('INSERT INTO ua_student_academic_profiles(account_id,university_id,program_name,degree_level,preferred_locale) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE university_id=?,program_name=?,degree_level=?,preferred_locale=?');
            $q->execute([$account['id'],...$values,...$values]);
        }
        $db->commit();return array_combine(UA_ACADEMIC_FIELDS,$values);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw new RuntimeException('academic_write_unavailable');}
}

// Optional manual toolkit transfer. No automatic DDL, uploads or local overwrites.
function ua_student_toolkit_sql():string{
    return "CREATE TABLE IF NOT EXISTS ua_student_account_extras (
        account_id BINARY(16) NOT NULL,
        revision BINARY(16) NOT NULL,
        payload MEDIUMTEXT NULL,
        avatar_url VARCHAR(1024) CHARACTER SET ascii COLLATE ascii_bin NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(account_id),
        CONSTRAINT fk_ua_toolkit_account FOREIGN KEY (account_id) REFERENCES ua_student_accounts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
}
function ua_student_toolkit_state(PDO $db):string{
    $q=$db->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND TABLE_TYPE='BASE TABLE'");
    $q->execute(['ua_student_account_extras']);$engine=$q->fetchColumn();$q->closeCursor();
    if($engine===false)return 'missing';
    if(strtolower((string)$engine)!=='innodb')return 'mismatch';
    $q=$db->prepare("SELECT COLUMN_NAME,DATA_TYPE,CHARACTER_MAXIMUM_LENGTH,IS_NULLABLE,COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION");
    $q->execute(['ua_student_account_extras']);$actual=[];
    foreach($q->fetchAll(PDO::FETCH_NUM) as $row)$actual[]=[$row[0],$row[1],$row[2]===null?null:(int)$row[2],$row[3],$row[4]];
    $q->closeCursor();
    // MEDIUMTEXT character limit depends on charset/engine; require the type and nullability.
    if(count($actual)!==5||$actual[0]!==['account_id','binary',16,'NO','PRI']||$actual[1]!==['revision','binary',16,'NO','']||$actual[2][0]!=='payload'||$actual[2][1]!=='mediumtext'||$actual[2][3]!=='YES'||$actual[2][4]!==''||$actual[3]!==['avatar_url','varchar',1024,'YES','']||$actual[4]!==['updated_at','datetime',null,'NO',''])return 'mismatch';
    $q=$db->prepare("SELECT k.COLUMN_NAME,k.REFERENCED_TABLE_SCHEMA,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME=? AND k.REFERENCED_TABLE_NAME IS NOT NULL");
    $q->execute(['ua_student_account_extras']);$fk=$q->fetchAll(PDO::FETCH_NUM);$q->closeCursor();
    return $fk===[['account_id',(string)$db->query('SELECT DATABASE()')->fetchColumn(),'ua_student_accounts','id','CASCADE']]?'present':'mismatch';
}
function ua_student_toolkit_apply(PDO $db):string{
    $lock='ua_student_toolkit_'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,32);
    $q=$db->prepare('SELECT GET_LOCK(?,5)');$q->execute([$lock]);$ok=(int)$q->fetchColumn()===1;$q->closeCursor();
    if(!$ok)throw new RuntimeException('toolkit_schema_lock');
    try{
        $base=ua_student_schema_state($db);
        if(count($base)!==4||in_array('missing',$base,true)||in_array('mismatch',$base,true))throw new RuntimeException('student_schema_required');
        $state=ua_student_toolkit_state($db);
        if($state==='mismatch')throw new RuntimeException('toolkit_schema_mismatch');
        if($state==='missing')$db->exec(ua_student_toolkit_sql());
        return ua_student_toolkit_state($db);
    }finally{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();}
}
function ua_student_toolkit_title($v,int $max):bool{
    return is_string($v)&&strlen($v)<=4*$max&&trim($v)!==''&&preg_match('//u',$v)===1&&preg_match_all('/./us',$v)<=$max&&!preg_match('/[\x00-\x1f\x7f]/',$v);
}
function ua_student_toolkit_normalize(array $p):?array{
    $keys=array_keys($p);sort($keys);
    if($keys!==['budget','check','dates','saved'])return null;
    foreach($p as $v)if(!is_array($v)||!array_is_list($v))return null;
    if(count($p['check'])>9||count($p['budget'])!==7||count($p['saved'])>100||count($p['dates'])>100)return null;
    foreach($p['check'] as $v)if(!is_int($v)||$v<0||$v>8)return null;
    if(count(array_unique($p['check']))!==count($p['check']))return null;
    foreach($p['budget'] as $v)if(!is_int($v)||$v<0||$v>10000000000)return null;
    $seen=[];
    foreach($p['saved'] as $v){
        if(!is_array($v)||count($v)!==2||!is_string($v['path']??null)||!preg_match('~^(article/[a-z0-9-]{1,100}|university/[a-z0-9-]{1,60})$~D',$v['path'])||isset($seen[$v['path']])||!ua_student_toolkit_title($v['title']??null,250))return null;
        $seen[$v['path']]=true;
    }
    $seen=[];
    foreach($p['dates'] as $v){
        if(!is_array($v)||count($v)!==3||!is_string($v['id']??null)||!preg_match('/^[a-z0-9-]{1,80}$/D',$v['id'])||isset($seen[$v['id']])||!ua_student_toolkit_title($v['title']??null,100)||!is_string($v['date']??null)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v['date'],$m)||((int)$m[1]<2000||(int)$m[1]>2100)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1]))return null;
        $seen[$v['id']]=true;
    }
    return strlen(json_encode($p,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))<=20000?$p:null;
}
function ua_student_toolkit_row(PDO $db,string $id,bool $lock=false):array{
    $q=$db->prepare('SELECT revision,payload FROM ua_student_account_extras WHERE account_id=?'.($lock?' FOR UPDATE':''));
    $q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
    if($r===false)return ['revision'=>null,'snapshot'=>null];
    $p=$r['payload']===null?null:ua_student_toolkit_normalize(json_decode($r['payload'],true,12,JSON_THROW_ON_ERROR));
    if($r['payload']!==null&&$p===null)throw new RuntimeException('invalid_toolkit_snapshot');
    return ['revision'=>bin2hex($r['revision']),'snapshot'=>$p];
}
function ua_student_toolkit_read(PDO $db,string $token,array $emails):?array{
    // Single statement binds the snapshot to the current live session.
    $digest=ua_student_session_digest_or_null($token);if($digest===null)return null;
    $q=$db->prepare("SELECT a.email,t.revision,t.payload FROM ua_student_sessions s JOIN ua_student_accounts a ON a.id=s.account_id LEFT JOIN ua_student_account_extras t ON t.account_id=a.id WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL");
    $q->execute([$digest]);$r=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
    if(!$r||!in_array($r['email'],$emails,true))return null;
    $p=$r['payload']===null?null:ua_student_toolkit_normalize(json_decode($r['payload'],true,12,JSON_THROW_ON_ERROR));
    if($r['payload']!==null&&$p===null)throw new RuntimeException('invalid_toolkit_snapshot');
    return ['revision'=>$r['revision']===null?null:bin2hex($r['revision']),'snapshot'=>$p];
}
function ua_student_toolkit_write(PDO $db,string $token,array $emails,?string $revision,?array $snapshot):?array{
    if($revision!==null&&!preg_match('/^[a-f0-9]{32}$/D',$revision))return null;
    if($snapshot!==null&&ua_student_toolkit_normalize($snapshot)===null)return null;
    $digest=ua_student_session_digest_or_null($token);
    $a=ua_student_session_account($db,$token);
    if($digest===null||$a===null||!in_array($a['email'],$emails,true))return null;
    if($db->inTransaction())throw new LogicException('student_transaction_already_active');
    $id=hex2bin($a['id']);
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT email FROM ua_student_accounts WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$email=$q->fetchColumn();$q->closeCursor();
        if(!is_string($email)||!in_array($email,$emails,true)){$db->rollBack();return null;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$valid=$q->fetchColumn();$q->closeCursor();
        if($valid===false){$db->rollBack();return null;}
        $current=ua_student_toolkit_row($db,$id,true);
        if($current['revision']!==$revision){$db->rollBack();return ['conflict'=>true];}
        $next=random_bytes(16);$payload=$snapshot===null?null:json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $q=$db->prepare('INSERT INTO ua_student_account_extras(account_id,revision,payload) VALUES(?,?,?) ON DUPLICATE KEY UPDATE revision=?,payload=?');
        $q->execute([$id,$next,$payload,$next,$payload]);
        $db->commit();return ['revision'=>bin2hex($next),'snapshot'=>$snapshot];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw new RuntimeException('toolkit_write_unavailable');}
}

// Google photo is opt-in. Only the verified claim is saved; no server-side image fetching.
function ua_student_avatar_read(PDO $db,string $token,array $emails):?string{
    $digest=ua_student_session_digest_or_null($token);if($digest===null)return null;
    $q=$db->prepare("SELECT a.email,e.avatar_url FROM ua_student_sessions s JOIN ua_student_accounts a ON a.id=s.account_id LEFT JOIN ua_student_account_extras e ON e.account_id=a.id WHERE s.digest=? AND s.expires_at>UTC_TIMESTAMP() AND a.status='active' AND a.email_verified_at IS NOT NULL");
    $q->execute([$digest]);$r=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
    return $r&&in_array($r['email'],$emails,true)?ua_student_google_picture($r['avatar_url']):null;
}
function ua_student_avatar_change(PDO $db,string $token,array $emails,?array $identity,?string $expectedAccount=null):bool{
    $digest=ua_student_session_digest_or_null($token);$a=ua_student_session_account($db,$token);
    if($digest===null||$a===null||!in_array($a['email'],$emails,true))return false;
    $picture=null;
    if($identity!==null){
        $picture=ua_student_google_picture($identity['picture']??null);
        if($picture===null||$expectedAccount!==$a['id']||($identity['provider']??null)!=='google'||($identity['email_authoritative']??null)!==true
            ||($identity['email']??null)!==$a['email']||!is_string($identity['subject']??null))return false;
    }
    if($db->inTransaction())throw new LogicException('student_transaction_already_active');
    $id=hex2bin($a['id']);$db->beginTransaction();
    try{
        $q=$db->prepare("SELECT a.email,i.subject FROM ua_student_accounts a JOIN ua_student_identities i ON i.account_id=a.id AND i.provider='google' WHERE a.id=? AND a.status='active' AND a.email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if(!$row||!in_array($row['email'],$emails,true)||($identity!==null&&($row['email']!==$identity['email']||!hash_equals($row['subject'],$identity['subject'])))){$db->rollBack();return false;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$valid=$q->fetchColumn();$q->closeCursor();
        if($valid===false){$db->rollBack();return false;}
        if($picture===null){
            $q=$db->prepare('UPDATE ua_student_account_extras SET avatar_url=NULL WHERE account_id=?');$q->execute([$id]);
        }else{
            $q=$db->prepare('INSERT INTO ua_student_account_extras(account_id,revision,payload,avatar_url) VALUES(?,?,NULL,?) ON DUPLICATE KEY UPDATE avatar_url=?');
            $q->execute([$id,random_bytes(16),$picture,$picture]);
        }
        $db->commit();return true;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw new RuntimeException('student_avatar_unavailable');}
}
