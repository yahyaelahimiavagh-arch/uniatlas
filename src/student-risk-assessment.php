<?php
declare(strict_types=1);
require_once __DIR__.'/student-google.php';

// Offline foundation only. Not included in the deployed authentication path.
// A risk score is not authorization and cannot create a session.
function ua_student_risk_score(array $assessment,string $expectedAction,int $now):?float{
    if($now<0||!preg_match('/^[A-Za-z0-9_]{1,64}$/D',$expectedAction))return null;
    $token=$assessment['tokenProperties']??null;
    $risk=$assessment['riskAnalysis']??null;
    if(!is_array($token)||!is_array($risk)||($token['valid']??null)!==true
        ||($token['hostname']??null)!==UA_STUDENT_GOOGLE_HOST
        ||($token['action']??null)!==$expectedAction)return null;
    $createdAt=$token['createTime']??null;
    if(!is_string($createdAt)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,9})?Z$/D',$createdAt))return null;
    $created=strtotime($createdAt);
    if($created===false||$created>$now+10||$now-$created>120)return null;
    $score=$risk['score']??null;
    if((!is_float($score)&&!is_int($score))||!is_finite((float)$score)||$score<0||$score>1)return null;
    return (float)$score;
}
