<?php
declare(strict_types=1);
require_once __DIR__.'/student-accounts.php';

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
