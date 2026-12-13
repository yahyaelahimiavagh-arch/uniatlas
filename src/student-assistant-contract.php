<?php
declare(strict_types=1);

/** Candidate v1 assistant snapshot, not a public or authenticated endpoint.
 * Exact keys; no free-text identity, dates, address, document or bank fields.
 * The caller supplies the server-controlled catalog of allowed stable IDs.
 */
function ua_assistant_ids(mixed $raw,array $allowed):?array {
    if(!is_array($raw)||!array_is_list($raw)||count($raw)>128)return null;
    $seen=[];
    foreach($raw as $id){
        if(!is_string($id)||!preg_match('/^[a-z0-9-]{1,80}$/D',$id)||!in_array($id,$allowed,true)||isset($seen[$id]))return null;
        $seen[$id]=true;
    }
    $ids=array_keys($seen);sort($ids,SORT_STRING);return $ids;
}
function ua_assistant_normalize(mixed $raw,array $items,array $sources):?array {
    if(!is_array($raw)||count($raw)!==4||($raw['version']??null)!==1||!is_bool($raw['preferred_only']??null))return null;
    $done=ua_assistant_ids($raw['completed']??null,$items);
    $follow=ua_assistant_ids($raw['preferred']??null,$sources);
    if($done===null||$follow===null)return null;
    return ['version'=>1,'completed'=>$done,'preferred'=>$follow,'preferred_only'=>$raw['preferred_only']];
}
/** Compare-and-swap must run inside the eventual authenticated transaction.
 * This pure check never authorizes writes and never silently resolves conflicts.
 */
function ua_assistant_revision_valid(mixed $revision):bool {
    return $revision===null||(is_string($revision)&&preg_match('/^[a-f0-9]{32}$/D',$revision)===1);
}
function ua_assistant_revision_matches(mixed $expected,mixed $current):bool {
    return ua_assistant_revision_valid($expected)&&ua_assistant_revision_valid($current)&&$expected===$current;
}
