<?php
declare(strict_types=1);
require_once __DIR__.'/notice-snapshot-store.php';

// Called only after Studio owner authentication and CSRF verification.
// A full snapshot must be reviewed as a unit, including explicit withdrawals.
function uaSnapshotStudioCandidate(array $bundle,string $today,callable $validate): array {
    $next=uaSnapshotNormalize($bundle,$today,$validate);
    if($next===null||count($next['items'])!==count($bundle['items']))throw new InvalidArgumentException('Review the entire current snapshot before publication.');
    return $next;
}
function uaSnapshotStudioToken(array $bundle,?string $revision): string {
    return hash('sha256',json_encode([$revision,$bundle],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
}
// The candidate comes from a private server-side review queue, not form fields.
function uaSnapshotStudioPreview(string $root,array $candidate,string $today,callable $validate): array {
    $bundle=uaSnapshotStudioCandidate($candidate,$today,$validate);
    $current=uaSnapshotStoreRead($root);
    if($current['bundle']!==null&&$bundle['checked']<$current['bundle']['checked'])throw new InvalidArgumentException('Older review snapshot.');
    $ids=array_column($bundle['items'],'id');
    $withdrawn=[];
    foreach($current['bundle']['items']??[] as $row){if(!is_array($row)||!is_string($row['id']??null))throw new RuntimeException('Invalid previous snapshot');if(!in_array($row['id'],$ids,true))$withdrawn[]=$row['id'];}
    return ['bundle'=>$bundle,'revision'=>$current['revision'],'token'=>uaSnapshotStudioToken($bundle,$current['revision']),'withdrawn'=>$withdrawn];
}
function uaSnapshotStudioApprove(string $root,array $candidate,string $token,bool $confirmed,string $today,callable $validate): string {
    if(!$confirmed||!preg_match('/^[a-f0-9]{64}$/D',$token))throw new InvalidArgumentException('Confirm the full reviewed snapshot.');
    $preview=uaSnapshotStudioPreview($root,$candidate,$today,$validate);
    if(!hash_equals($preview['token'],$token))throw new InvalidArgumentException('Review changed. Preview again.');
    return uaSnapshotStorePublish($root,$preview['bundle'],$preview['revision'],$today,$validate);
}
