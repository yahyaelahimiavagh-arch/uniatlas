<?php
declare(strict_types=1);

// Pure selection policy. Caller must authenticate the editorial publisher and
// supply the existing full notice validator; this is not an HTTP endpoint.
function uaSnapshotDay(mixed $day): bool {
    if (!is_string($day) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)) return false;
    [$y, $m, $d] = array_map('intval', explode('-', $day));
    return checkdate($m, $d, $y);
}

function uaSnapshotFresh(mixed $day, string $today): bool {
    return uaSnapshotDay($day) && uaSnapshotDay($today) && $day <= $today
        && strtotime($today.'T00:00:00Z') - strtotime($day.'T00:00:00Z') <= 172800;
}

// Return null for an invalid/stale snapshot, not for a valid empty snapshot.
function uaSnapshotNormalize(mixed $bundle, string $today, callable $validate): ?array {
    if (!is_array($bundle) || !uaSnapshotFresh($bundle['checked'] ?? null, $today)) return null;
    $rows = $bundle['items'] ?? null;
    if (!is_array($rows) || !array_is_list($rows) || count($rows) > 100) return null;
    $checked = $bundle['checked'];
    $ids = $urls = $items = [];
    foreach ($rows as $row) {
        if (!is_array($row) || !is_string($row['id'] ?? null) || !is_string($row['url'] ?? null)) return null;
        $id = $row['id'];
        $url = strtolower(rtrim(explode('#', $row['url'], 2)[0], '/'));
        if (!preg_match('/^[a-z0-9-]{1,100}$/D', $id) || $url === '' || isset($ids[$id]) || isset($urls[$url])) return null;
        $ids[$id] = $urls[$url] = true;
        $day = array_key_exists('checked', $row) ? $row['checked'] : $checked;
        if (!uaSnapshotDay($day) || $day > $checked || !uaSnapshotDay($row['published'] ?? null)
            || !uaSnapshotDay($row['until'] ?? null) || $row['published'] > $day || $row['until'] < $row['published']) return null;
        // Never renew per-item evidence merely by refreshing the snapshot date.
        if ($row['until'] < $today || !uaSnapshotFresh($day, $today)) continue;
        if (!$validate($row, $day, $today)) return null;
        $row['checked'] = $day;
        $items[] = $row;
    }
    return ['checked' => $checked, 'items' => $items];
}

// Full replacement permits corrections/re-review of existing IDs. Empty is
// authoritative; malformed or older candidates cannot overwrite a good feed.
function uaSnapshotSelect(mixed $candidate, mixed $previous, string $today, callable $validate): array {
    $old = uaSnapshotNormalize($previous, $today, $validate);
    $new = uaSnapshotNormalize($candidate, $today, $validate);
    if ($new !== null && ($old === null || $new['checked'] >= $old['checked'])) return $new;
    return $old ?? ['checked' => null, 'items' => []];
}
