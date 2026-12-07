<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/src/student-accounts.php';
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    ini_set('display_errors','0');
    $root=realpath(dirname(__DIR__));
    if(!$root||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/')){fwrite(STDERR,"Private tools directory required\n");exit(1);}
    $args=array_slice($argv,1);
    if($args!==['--check']&&$args!==['--apply','--backup-confirmed']){echo "Use --check (read only), or --apply --backup-confirmed after independent database backup\n";exit(1);}
    try{
        $db=ua_student_db($root);
        $state=$args===['--check']?ua_student_schema_state($db):ua_student_schema_apply($db);
        foreach($state as $name=>$value)echo "$name: $value\n";
        echo "Public authentication: disabled\n";
        exit(count(array_filter($state,fn($v)=>$v==='present'))===4?0:2);
    }catch(Throwable $e){echo "Student schema check/apply failed; existing data not intentionally modified. Check for partial new tables.\n";exit(1);}
}
