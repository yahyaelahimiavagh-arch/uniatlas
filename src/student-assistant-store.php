<?php
declare(strict_types=1);
require_once __DIR__.'/student-assistant-contract.php';
require_once __DIR__.'/student-sessions.php';

// Separate release gate; cannot be enabled by request or client preferences.
const UA_ASSISTANT_HTTP_READY=false;

// Staged repository: HTTP dispatch gated OFF; no production migration entrypoint.
// Catalog is server controlled; CI checks equality with current content IDs.
function ua_assistant_catalog():array {
    return ['items'=>['address-appointment','address-card','address-dorm-proof','address-other-proof','address-passport','address-rental-proof','address-student','address-utility-proof','first-residence-dorm-proof','first-residence-fee','first-residence-fingerprint','first-residence-insurance','first-residence-online-application','first-residence-other-proof','first-residence-passport','first-residence-photos','first-residence-rental-proof','first-residence-signed-form','first-residence-student-status','first-residence-university-extra','first-residence-utility-proof','post-address','post-bank','post-card','post-edevlet','post-health','post-istanbulkart','post-ptt','post-sim','post-tax','renewal-address','renewal-card','renewal-uets','residence-renewal-dorm-proof','residence-renewal-fee','residence-renewal-fingerprint','residence-renewal-insurance','residence-renewal-online-application','residence-renewal-other-proof','residence-renewal-passport','residence-renewal-photos','residence-renewal-rental-proof','residence-renewal-signed-form','residence-renewal-student-status','residence-renewal-university-extra','residence-renewal-utility-proof'],'sources'=>['edevlet','goc','gsb','ibb','istanbulkart','metro','osym','uni-29-mayis','uni-acibadem','uni-adiguzel','uni-altinbas','uni-arel','uni-atlas','uni-aydin','uni-bahcesehir','uni-beykoz','uni-bezmialem','uni-bogazici','uni-dogus','uni-esenyurt','uni-fenerbahce','uni-fsm','uni-galata','uni-galatasaray','uni-gedik','uni-gelisim','uni-halic','uni-ibn-haldun','uni-isik','uni-issb','uni-istanbul','uni-istanbul-medeniyet','uni-istinye','uni-istun','uni-itu','uni-izu','uni-kadir-has','uni-kent','uni-maltepe','uni-medipol','uni-mef','uni-msgsu','uni-msu','uni-nisantasi','uni-okan','uni-ozyegin','uni-piri-reis','uni-sbu','uni-sisli','uni-tibu','uni-ticaret','uni-tju','uni-topkapi','uni-uskudar','uni-yeditepe','uni-yeni-yuzyil','uni-ytu','yok']];
}
function ua_assistant_snapshot(mixed $raw):?array {
    $c=ua_assistant_catalog();
    return ua_assistant_normalize($raw,$c['items'],$c['sources']);
}
function ua_assistant_schema_state(PDO $db):string {
    $q=$db->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND TABLE_TYPE='BASE TABLE'");
    $q->execute(['ua_student_assistant']);$engine=$q->fetchColumn();$q->closeCursor();
    if($engine===false)return 'missing';
    if(strtolower((string)$engine)!=='innodb')return 'mismatch';
    $q=$db->prepare("SELECT COLUMN_NAME,DATA_TYPE,CHARACTER_MAXIMUM_LENGTH,IS_NULLABLE,COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION");
    $q->execute(['ua_student_assistant']);$cols=[];
    foreach($q->fetchAll(PDO::FETCH_NUM) as $row)$cols[]=[$row[0],$row[1],$row[2]===null?null:(int)$row[2],$row[3],$row[4]];
    $q->closeCursor();
    if(count($cols)!==4||$cols[0]!==['account_id','binary',16,'NO','PRI']||$cols[1]!==['revision','binary',16,'NO','']||$cols[2][0]!=='payload'||$cols[2][1]!=='mediumtext'||$cols[2][3]!=='NO'||$cols[2][4]!==''||$cols[3]!==['updated_at','datetime',null,'NO',''])return 'mismatch';
    $q=$db->prepare("SELECT k.COLUMN_NAME,k.REFERENCED_TABLE_SCHEMA,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME=? AND k.REFERENCED_TABLE_NAME IS NOT NULL");
    $q->execute(['ua_student_assistant']);$fk=$q->fetchAll(PDO::FETCH_NUM);$q->closeCursor();
    return $fk===[['account_id',(string)$db->query('SELECT DATABASE()')->fetchColumn(),'ua_student_accounts','id','CASCADE']]?'present':'mismatch';
}
// Only the disposable CI database may be initialized in this slice.
function ua_assistant_schema_ci_apply(PDO $db):string {
    if($db->inTransaction()||$db->query('SELECT DATABASE()')->fetchColumn()!=='ua_student_ci_fixture')throw new LogicException('assistant_disposable_database_required');
    $base=ua_student_schema_state($db);
    if(count($base)!==4||count(array_filter($base,fn($v)=>$v==='present'))!==4)throw new RuntimeException('student_schema_required');
    $state=ua_assistant_schema_state($db);
    if($state==='mismatch')throw new RuntimeException('assistant_schema_mismatch');
    if($state==='missing')$db->exec("CREATE TABLE IF NOT EXISTS ua_student_assistant (
        account_id BINARY(16) NOT NULL PRIMARY KEY,
        revision BINARY(16) NOT NULL,
        payload MEDIUMTEXT NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_ua_assistant_account FOREIGN KEY(account_id) REFERENCES ua_student_accounts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    return ua_assistant_schema_state($db);
}
/** Internal row reader. Only call in a transaction after actor authentication. */
function ua_assistant_row(PDO $db,string $id,bool $lock=false):array {
    if(!$db->inTransaction()||strlen($id)!==16)throw new LogicException('assistant_transaction_required');
    $q=$db->prepare('SELECT revision,payload FROM ua_student_assistant WHERE account_id=?'.($lock?' FOR UPDATE':''));
    $q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
    if($r===false)return ['revision'=>null,'snapshot'=>null];
    if(strlen($r['payload'])>25000)throw new RuntimeException('assistant_payload_invalid');
    $snapshot=ua_assistant_snapshot(json_decode($r['payload'],true,8,JSON_THROW_ON_ERROR));
    if($snapshot===null)throw new RuntimeException('assistant_payload_invalid');
    return ['revision'=>bin2hex($r['revision']),'snapshot'=>$snapshot];
}
/** Server-internal candidate repository; callers must supply the live auth policy
 * recheck and server-derived scope. Neither account id nor scope comes from JSON.
 */
function ua_assistant_access(PDO $db,string $token,array $emails,bool $native,array $request,callable $recheck):?array {
    $keys=array_keys($request);sort($keys);
    $action=$request['action']??null;
    if($action==='assistant_get'&&$keys===['action']){$write=false;}
    elseif($action==='assistant_save'&&$keys===['action','revision','snapshot']){$write=true;}
    else return null;
    $digest=$native?ua_student_native_digest($token):ua_student_session_digest_or_null($token);
    if($digest===null||$emails===[]||$db->inTransaction()||!$recheck()||ua_assistant_schema_state($db)!=='present')return null;
    $snapshot=null;$revision=null;
    if($write){
        $revision=$request['revision'];$snapshot=ua_assistant_snapshot($request['snapshot']);
        if(!ua_assistant_revision_valid($revision)||$snapshot===null)return null;
    }
    $account=$native?ua_student_native_session_account($db,$token):ua_student_session_account($db,$token);
    if($account===null||!in_array($account['email'],$emails,true))return null;
    $id=hex2bin($account['id']);
    $db->beginTransaction();
    try{
        // Serialize even first writes, before locking the possibly absent row.
        $q=$db->prepare("SELECT email FROM ua_student_accounts WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute([$id]);$email=$q->fetchColumn();$q->closeCursor();
        if(!is_string($email)||$email!==$account['email']||!in_array($email,$emails,true)||!$recheck()){$db->rollBack();return null;}
        $q=$db->prepare("SELECT digest FROM ua_student_sessions WHERE digest=? AND account_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
        $q->execute([$digest,$id]);$valid=$q->fetchColumn();$q->closeCursor();
        if($valid===false){$db->rollBack();return null;}
        $current=ua_assistant_row($db,$id,true);
        if($write){
            if(!ua_assistant_revision_matches($revision,$current['revision'])){$db->rollBack();return ['conflict'=>true];}
            $next=random_bytes(16);$payload=json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
            $q=$db->prepare('INSERT INTO ua_student_assistant(account_id,revision,payload) VALUES(?,?,?) ON DUPLICATE KEY UPDATE revision=?,payload=?');
            $q->execute([$id,$next,$payload,$next,$payload]);
            $current=['revision'=>bin2hex($next),'snapshot'=>$snapshot];
        }
        if(!$recheck()){$db->rollBack();return null;}
        $db->commit();return $current;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();return null;}
}

function ua_assistant_export_projection(PDO $db,string $id):array {
    $state=ua_assistant_schema_state($db);
    if($state==='missing')return [];
    if($state!=='present')throw new RuntimeException('assistant_export_schema_mismatch');
    return ['student_assistant'=>ua_assistant_row($db,$id)['snapshot']];
}
function ua_assistant_http_result(PDO $db,string $token,array $emails,bool $native,array $request,callable $recheck):array {
    if(!UA_ASSISTANT_HTTP_READY||ua_assistant_schema_state($db)!=='present')return [503,['error'=>'unavailable']];
    $result=ua_assistant_access($db,$token,$emails,$native,$request,$recheck);
    if($result===null)return [403,['error'=>'request_denied']];
    if(($result['conflict']??false)===true)return [409,['error'=>'revision_conflict']];
    return [200,$result];
}
