<?php
declare(strict_types=1);
// Private foundation only. No HTTP handlers, registration, session issuance or OAuth yet.
function ua_student_email(string $email):?string{
    $email=trim($email);
    if(strlen($email)>254||!preg_match('/^[\x21-\x7e]+$/D',$email)||!filter_var($email,FILTER_VALIDATE_EMAIL))return null;
    // Explicit case-insensitive account policy; proof of email ownership remains mandatory.
    return strtolower($email);
}
function ua_student_password_valid(string $value):bool{
    return strlen($value)<=1024&&!str_contains($value,"\0")&&preg_match('//u',$value)===1&&preg_match_all('/./us',$value)>=15;
}
function ua_student_password_hash(string $value):string{
    if(!ua_student_password_valid($value))throw new InvalidArgumentException('invalid_password');
    if(!defined('PASSWORD_ARGON2ID'))throw new RuntimeException('argon2id_unavailable');
    return password_hash($value,PASSWORD_ARGON2ID,['memory_cost'=>19456,'time_cost'=>2,'threads'=>1]);
}
function ua_student_secret():string{return bin2hex(random_bytes(32));}
function ua_student_digest(string $value):string{
    if(!preg_match('/^[a-f0-9]{64}$/D',$value))throw new InvalidArgumentException('invalid_secret_format');
    return hash('sha256',$value,true);
}
function ua_student_db(string $root):PDO{
    $file=$root.'/db-config.php';
    if(!is_file($file)||is_link($file)||!is_readable($file))throw new RuntimeException('private_database_settings_missing');
    $cfg=require $file;
    if(!is_array($cfg)||($cfg['host']??'')!=='localhost'||!is_string($cfg['database']??null)||!preg_match('/^[a-zA-Z0-9_]+_uniatlas$/D',$cfg['database'])||!is_string($cfg['username']??null)||!is_string($cfg['password']??null))throw new RuntimeException('invalid_database_settings');
    $db=new PDO('mysql:host=localhost;dbname='.$cfg['database'].';charset=utf8mb4',$cfg['username'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_TIMEOUT=>5]);
    $db->exec("SET time_zone = '+00:00'");
    if($db->query("SELECT version FROM ua_migrations WHERE version='001-foundation'")->fetchColumn()===false)throw new RuntimeException('existing_foundation_missing');
    return $db;
}
function ua_student_schema():array{
    return [
        'ua_student_accounts'=>[
            'columns'=>['id','email','display_name','password_hash','email_verified_at','status','created_at','updated_at'],
            'sql'=>"CREATE TABLE IF NOT EXISTS ua_student_accounts (
                id BINARY(16) NOT NULL,
                email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                display_name VARCHAR(120) NOT NULL DEFAULT '',
                password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NULL,
                email_verified_at DATETIME NULL,
                status VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id), UNIQUE KEY uq_ua_student_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        'ua_student_identities'=>[
            'columns'=>['provider','subject','account_id','created_at'],
            'sql'=>"CREATE TABLE IF NOT EXISTS ua_student_identities (
                provider VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                account_id BINARY(16) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (provider,subject), UNIQUE KEY uq_ua_student_account_provider (account_id,provider),
                CONSTRAINT fk_ua_student_identity_account FOREIGN KEY (account_id) REFERENCES ua_student_accounts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        'ua_student_sessions'=>[
            'columns'=>['digest','account_id','created_at','expires_at'],
            'sql'=>"CREATE TABLE IF NOT EXISTS ua_student_sessions (
                digest BINARY(32) NOT NULL,
                account_id BINARY(16) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME NOT NULL,
                PRIMARY KEY (digest), KEY ix_ua_student_session_account (account_id), KEY ix_ua_student_session_expiry (expires_at),
                CONSTRAINT fk_ua_student_session_account FOREIGN KEY (account_id) REFERENCES ua_student_accounts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        'ua_student_email_actions'=>[
            'columns'=>['digest','account_id','purpose','created_at','expires_at','used_at'],
            'sql'=>"CREATE TABLE IF NOT EXISTS ua_student_email_actions (
                digest BINARY(32) NOT NULL,
                account_id BINARY(16) NOT NULL,
                purpose VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                PRIMARY KEY (digest), KEY ix_ua_student_action_account (account_id,purpose), KEY ix_ua_student_action_expiry (expires_at),
                CONSTRAINT fk_ua_student_action_account FOREIGN KEY (account_id) REFERENCES ua_student_accounts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ]
    ];
}
// This checks table presence, engine and column names only. Full constraints must
// be verified in database integration tests before any public authentication.
function ua_student_schema_state(PDO $db):array{
    $tables=$db->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND TABLE_TYPE=?');
    $cols=$db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');
    $state=[];
    foreach(ua_student_schema() as $name=>$spec){
        $tables->execute([$name,'BASE TABLE']);$engine=$tables->fetchColumn();$tables->closeCursor();
        if($engine===false){$state[$name]='missing';continue;}
        $cols->execute([$name]);$actual=$cols->fetchAll(PDO::FETCH_COLUMN);$cols->closeCursor();
        $state[$name]=strtolower((string)$engine)==='innodb'&&$actual===$spec['columns']?'present':'mismatch';
    }
    return $state;
}
function ua_student_schema_apply(PDO $db):array{
    // DDL on MySQL may auto-commit. Never claim transactional rollback.
    $lock='ua_student_schema_'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,32);
    $q=$db->prepare('SELECT GET_LOCK(?,5)');$q->execute([$lock]);$locked=(int)$q->fetchColumn()===1;$q->closeCursor();
    if(!$locked)throw new RuntimeException('schema_lock_unavailable');
    try{
        $state=ua_student_schema_state($db);
        if(in_array('mismatch',$state,true))throw new RuntimeException('existing_student_table_mismatch');
        foreach(ua_student_schema() as $name=>$spec){if($state[$name]==='missing')$db->exec($spec['sql']);}
        return ua_student_schema_state($db);
    }finally{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();}
}
