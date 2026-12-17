<?php
declare(strict_types=1);
require __DIR__.'/../src/notice-snapshot-policy.php';
$today = '2026-12-17';
// Stub the existing editorial validator to isolate snapshot selection behavior.
$valid = static fn(array $x, string $d, string $t): bool => ($x['approved'] ?? false) === true;
$row = ['id'=>'example','url'=>'https://www.osym.gov.tr/example','published'=>'2026-12-15','until'=>'2026-12-20','approved'=>true];
$old = ['checked'=>'2026-12-16','items'=>[$row]];
$new = ['checked'=>$today,'items'=>[array_replace($row,['text'=>'corrected'])]];
$select = static fn($a,$b) => uaSnapshotSelect($a,$b,$today,$valid);
$cases = [
    'correction same ID' => $select($new,$old)['items'][0]['text'] === 'corrected',
    'explicit empty clears feed' => $select(['checked'=>$today,'items'=>[]],$old)['items'] === [],
    'malformed fallback' => $select(['checked'=>$today,'items'=>'bad'],$old)['checked'] === '2026-12-16',
    'older candidate rejected' => $select(['checked'=>'2026-12-15','items'=>[]],$old)['checked'] === '2026-12-16',
    'duplicate rejected' => $select(['checked'=>$today,'items'=>[$row,$row]],$old)['checked'] === '2026-12-16',
    'expired filtered' => $select(['checked'=>$today,'items'=>[array_replace($row,['until'=>'2026-12-16'])]],$old)['items'] === [],
    'expiry today inclusive' => count($select(['checked'=>$today,'items'=>[array_replace($row,['until'=>$today])]],$old)['items']) === 1,
    'stale fallback fails closed' => $select(null,['checked'=>'2026-12-14','items'=>[$row]]) === ['checked'=>null,'items'=>[]],
    'stale item not renewed' => $select(['checked'=>$today,'items'=>[array_replace($row,['published'=>'2026-12-10','checked'=>'2026-12-14'])]],$old)['items'] === [],
    'future candidate rejected' => $select(['checked'=>'2026-12-18','items'=>[]],$old)['checked'] === '2026-12-16',
    'validator rejection fallback' => $select(['checked'=>$today,'items'=>[array_replace($row,['approved'=>false])]],$old)['checked'] === '2026-12-16',
    'impossible calendar date' => !uaSnapshotDay('2026-02-30'),
    'explicit null evidence rejected' => $select(['checked'=>$today,'items'=>[array_replace($row,['checked'=>null])]],$old)['checked'] === '2026-12-16',
];
foreach ($cases as $name=>$ok) {
    if (!$ok) { fwrite(STDERR,"FAIL: $name\n"); exit(1); }
    echo "PASS: $name\n";
}
echo count($cases)." checks passed\n";
