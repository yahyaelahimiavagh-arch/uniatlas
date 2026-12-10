<?php
declare(strict_types=1);
// Offline Open Trivia DB adapter. Drafts only; never publishes or calls Telegram.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function uaTriviaDrafts(array $input): array {
    if(($input['response_code']??null)!==0||!is_array($input['results']??null))throw new RuntimeException('Invalid OpenTDB response');
    $out=[];$seen=[];
    foreach(array_slice($input['results'],0,100) as $row){
        if(!is_array($row)||($row['type']??'')!=='multiple'||!in_array($row['difficulty']??'',['easy','medium','hard'],true)||!is_array($row['incorrect_answers']??null)||count($row['incorrect_answers'])!==3)continue;
        if(!in_array($row['category']??'',['Science & Nature','Science: Computers','Science: Mathematics','Geography','General Knowledge'],true))continue;
        $raw=array_merge([$row['question']??null,$row['correct_answer']??null],$row['incorrect_answers']);
        $decoded=[];foreach($raw as $v){
            if(!is_string($v)){continue 2;}
            $v=trim(html_entity_decode($v,ENT_QUOTES|ENT_HTML5,'UTF-8'));
            if($v===''||!preg_match('//u',$v)||preg_match('/[\p{Cc}<>]|https?:\/\/|@/u',$v)){continue 2;}
            $decoded[]=$v;
        }
        $question=array_shift($decoded);if(preg_match_all('/./us',$question)>250||count(array_unique($decoded))!==4)continue;
        foreach($decoded as $v)if(preg_match_all('/./us',$v)>100)continue 2;
        $id=hash('sha256',$question);if(isset($seen[$id]))continue;$seen[$id]=true;
        $out[]=['id'=>$id,'language'=>'en','question'=>$question,'options'=>$decoded,'correct'=>0,'category'=>$row['category'],'difficulty'=>$row['difficulty'],'approved'=>false,'verification_url'=>'','explanation'=>'','attribution'=>'Open Trivia Database (opentdb.com)','license'=>'CC-BY-SA-4.0','source'=>'https://opentdb.com/','license_url'=>'https://creativecommons.org/licenses/by-sa/4.0/'];
    }
    return $out;
}
function uaTriviaSelfTest(): void {
    $item=['type'=>'multiple','difficulty'=>'easy','category'=>'Science & Nature','question'=>'What is 2 &amp; 2 added?','correct_answer'=>'4','incorrect_answers'=>['3','5','6']];
    $d=uaTriviaDrafts(['response_code'=>0,'results'=>[$item,$item,array_replace($item,['question'=>'<script>'])]]);
    if(count($d)!==1||$d[0]['approved']!==false||$d[0]['question']!=='What is 2 & 2 added?'||$d[0]['license']!=='CC-BY-SA-4.0')throw new RuntimeException('Draft test failed');
    echo "OpenTDB offline adapter self-test passed.\n";
}
try{
    if(($argv[1]??'')==='--self-test'){uaTriviaSelfTest();exit;}
    if(count($argv)!==2||!is_file($argv[1])||filesize($argv[1])>1000000)throw new RuntimeException('Usage: php ai-cafe-trivia-import.php INPUT.json > drafts.json');
    $raw=file_get_contents($argv[1]);if($raw===false)throw new RuntimeException('Unreadable input');
    $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
    echo json_encode(uaTriviaDrafts($data),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
}catch(Throwable $e){fwrite(STDERR,"Trivia import failed; no drafts published.\n");exit(1);}
