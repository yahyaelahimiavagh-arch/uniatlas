<?php
declare(strict_types=1);
require_once __DIR__.'/notice-snapshot-policy.php';

// Private directory only. Caller MUST enforce authentication, CSRF and explicit
// editorial approval. No HTTP routes, remote downloads or production hooks.
function uaSnapshotStoreRead(string $root): array {
    $path = $root.'/official-notices-snapshot.json';
    if (is_link($path)) throw new RuntimeException('Invalid snapshot path');
    if (!file_exists($path)) return ['revision'=>null, 'bundle'=>null];
    $raw = file_get_contents($path, false, null, 0, 1048577);
    if (!is_string($raw) || strlen($raw)>1048576) throw new RuntimeException('Snapshot unavailable');
    $bundle = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($bundle) || !uaSnapshotDay($bundle['checked']??null) || !is_array($bundle['items']??null)
        || !array_is_list($bundle['items']) || count($bundle['items'])>100) throw new RuntimeException('Invalid stored snapshot');
    return ['revision'=>hash('sha256',$raw), 'bundle'=>$bundle];
}

function uaSnapshotStoreEffective(string $root, string $today, callable $validate): array {
    // Do not resurrect withdrawn items from an older embedded feed.
    try { return uaSnapshotNormalize(uaSnapshotStoreRead($root)['bundle'], $today, $validate) ?? ['checked'=>null,'items'=>[]]; }
    catch (Throwable $e) { return ['checked'=>null,'items'=>[]]; }
}

function uaSnapshotStorePublish(string $root, array $candidate, ?string $expectedRevision, string $today, callable $validate): string {
    if (!is_dir($root) || is_link($root)) throw new RuntimeException('Private storage unavailable');
    $lockPath = $root.'/notice-snapshot.lock';
    if (is_link($lockPath)) throw new RuntimeException('Invalid lock path');
    $lock = fopen($lockPath,'c');
    if (!$lock) throw new RuntimeException('Lock unavailable');
    try {
        if (!flock($lock,LOCK_EX)) throw new RuntimeException('Lock unavailable');
        $old = uaSnapshotStoreRead($root);
        if ($old['revision'] !== $expectedRevision) throw new InvalidArgumentException('Snapshot changed; review again');
        $next = uaSnapshotNormalize($candidate,$today,$validate);
        if ($next === null || ($old['bundle'] !== null && $next['checked'] < $old['bundle']['checked'])) throw new InvalidArgumentException('Invalid or older snapshot');
        $raw = json_encode($next,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
        if (strlen($raw)>1048576) throw new RuntimeException('Snapshot too large');
        $tmp = tempnam($root,'ua-snapshot-');
        if ($tmp===false) throw new RuntimeException('Temporary file unavailable');
        try {
            if (realpath(dirname($tmp))!==realpath($root) || !chmod($tmp,0600) || file_put_contents($tmp,$raw)!==strlen($raw)
                || !rename($tmp,$root.'/official-notices-snapshot.json')) throw new RuntimeException('Snapshot write failed');
        } finally { if (is_file($tmp)) unlink($tmp); }
        return hash('sha256',$raw);
    } finally { flock($lock,LOCK_UN); fclose($lock); }
}
