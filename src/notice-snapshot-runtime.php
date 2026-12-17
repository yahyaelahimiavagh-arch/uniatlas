<?php
declare(strict_types=1);
require_once __DIR__.'/notice-review.php';
require_once __DIR__.'/notice-snapshot-studio.php';

// Reuse the actual editorial validator; reject credentials/ports and review
// timestamps newer than the individual source evidence.
function uaSnapshotRuntimeValid(array $x,string $checked,string $today): bool {
    if(!uaReviewValid($x,$checked,$today))return false;
    $u=parse_url($x['url']);
    return is_array($u)&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])
        &&$x['ru_review_date']<=$checked;
}
function uaSnapshotRuntimeCandidate(array $raw,string $today): array {
    return uaSnapshotStudioCandidate($raw,$today,'uaSnapshotRuntimeValid');
}
function uaSnapshotRuntimeEffective(string $root,string $today): array {
    return uaSnapshotStoreEffective($root,$today,'uaSnapshotRuntimeValid');
}
