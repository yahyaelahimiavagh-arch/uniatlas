<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/src/student-academic-profile.php';
$root=realpath(dirname(__DIR__));
if($root===false||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/')){echo "Private tools directory required\n";exit(1);}
$args=array_slice($argv,1);
if($args!==['--check']&&$args!==['--apply','--backup-confirmed']&&$args!==['--toolkit-check']&&$args!==['--toolkit-apply','--backup-confirmed']){echo "Use --check, --apply --backup-confirmed, --toolkit-check or --toolkit-apply --backup-confirmed after independent backup\n";exit(1);}
try{
    $db=ua_student_db($root);
    $toolkit=str_starts_with($args[0],'--toolkit-');
    $state=$toolkit?($args===['--toolkit-check']?ua_student_toolkit_state($db):ua_student_toolkit_apply($db)):($args===['--check']?ua_student_academic_state($db):ua_student_academic_apply($db));
    echo ($toolkit?"Toolkit snapshot schema: ":"Academic profile schema: ").$state.PHP_EOL;
    echo "Academic actions require a valid schema and restricted pilot session\n";
    exit($state==='present'?0:2);
}catch(Throwable $e){echo "Academic schema check/apply failed. Existing tables were not intentionally altered. Check for a partial new table.\n";exit(1);}
