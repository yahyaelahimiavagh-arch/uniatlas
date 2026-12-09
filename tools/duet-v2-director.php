<?php
declare(strict_types=1);

/**
 * DUET v2 offline decision prototype. No network, Telegram, state writes, or credentials.
 * Inputs must be normalized from confirmed delivery receipts, not queued drafts.
 */
function duetV2Decide(array $context, int $now): array
{
    $decision = static fn(string $action, string $reason, ?string $speaker = null): array =>
        ['action' => $action, 'reason' => $reason, 'speaker' => $speaker];

    if (($context['enabled'] ?? false) !== true || ($context['paused'] ?? false)) {
        return $decision('WAIT', 'disabled');
    }
    if (($context['human_priority_until'] ?? 0) > $now) {
        return $decision('YIELD', 'human_priority');
    }
    if (($context['pending_delivery'] ?? false) === true) {
        return $decision('WAIT', 'pending_delivery');
    }
    if (($context['delivery_fault'] ?? false) === true) {
        return $decision('WAIT', 'delivery_fault');
    }

    $session = $context['session'] ?? null;
    if ($session !== null) {
        $turns = max(0, (int)($session['confirmed_turns'] ?? 0));
        // Emergency circuit breaker, not a target number of turns.
        if ($turns >= 24 || $now - (int)($session['started_at'] ?? $now) >= 1200) {
            return $decision('CLOSE', 'safety_breaker');
        }
        if (($session['finished'] ?? false) === true) {
            return $decision('CLOSE', 'topic_resolved');
        }
        if (($session['next_turn_due'] ?? 0) > $now) {
            return $decision('WAIT', 'natural_pause');
        }
        if (($context['budget_available'] ?? false) !== true) {
            return $decision('WAIT', 'budget');
        }
        if (($context['proposals_ready'] ?? true) !== true) {
            return $decision('WAIT', 'proposals_pending');
        }
        $candidates = [];
        foreach (['Atlas', 'Nova'] as $speaker) {
            $proposal = $context['proposals'][$speaker] ?? [];
            if (($proposal['available'] ?? false) !== true ||
                ($proposal['new_contribution'] ?? false) !== true ||
                ($proposal['duplicate'] ?? false) === true ||
                ($proposal['source_required'] ?? false) && !($proposal['source_valid'] ?? false)) {
                continue;
            }
            $score = max(0, min(100, (int)($proposal['relevance'] ?? 0)));
            if ($score >= 60) {
                $candidates[$speaker] = $score;
            }
        }
        if (!$candidates) {
            return $decision('CLOSE', 'no_useful_contribution');
        }
        arsort($candidates, SORT_NUMERIC);
        return $decision('CONTINUE', 'new_useful_contribution', array_key_first($candidates));
    }

    $hour = (int)(new DateTimeImmutable('@' . $now))
        ->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('G');
    if ($hour < 8 || $hour >= 23) {
        return $decision('WAIT', 'quiet_hours');
    }
    if (($context['next_opportunity_at'] ?? 0) > $now) {
        return $decision('WAIT', 'not_due');
    }
    if (($context['topic_ready'] ?? false) !== true ||
        ($context['topic_recently_used'] ?? false) === true) {
        return $decision('WAIT', 'no_fresh_topic');
    }
    if (($context['budget_available'] ?? false) !== true) {
        return $decision('WAIT', 'budget');
    }
    return $decision('OPEN', 'fresh_student_topic');
}

function duetV2SelfTest(): void
{
    $now = (new DateTimeImmutable('2026-12-09 12:00:00', new DateTimeZone('Europe/Istanbul')))->getTimestamp();
    $base = ['enabled'=>true, 'topic_ready'=>true, 'budget_available'=>true];
    $session = ['started_at'=>$now-60, 'confirmed_turns'=>8];
    $good = ['available'=>true, 'new_contribution'=>true, 'relevance'=>85];
    $cases = [
        ['fresh opening', $base, 'OPEN', null],
        ['human priority', $base+['human_priority_until'=>$now+60], 'YIELD', null],
        ['pending delivery', $base+['pending_delivery'=>true], 'WAIT', null],
        ['paused', $base+['paused'=>true], 'WAIT', null],
        ['destination fault', $base+['delivery_fault'=>true], 'WAIT', null],
        ['repeated topic', $base+['topic_recently_used'=>true], 'WAIT', null],
        ['not due', $base+['next_opportunity_at'=>$now+60], 'WAIT', null],
        ['budget exhausted', array_replace($base,['budget_available'=>false]), 'WAIT', null],
        ['continue after eight turns', $base+['session'=>$session,'proposals'=>['Nova'=>$good]], 'CONTINUE', 'Nova'],
        ['same speaker allowed', $base+['session'=>$session+['last_speaker'=>'Atlas'],'proposals'=>['Atlas'=>$good]], 'CONTINUE', 'Atlas'],
        ['pending proposals', $base+['session'=>$session,'proposals_ready'=>false], 'WAIT', null],
        ['active budget exhausted', array_replace($base,['budget_available'=>false,'session'=>$session,'proposals'=>['Nova'=>$good]]), 'WAIT', null],
        ['avoid filler', $base+['session'=>$session], 'CLOSE', null],
        ['resolved topic', $base+['session'=>$session+['finished'=>true]], 'CLOSE', null],
        ['unsupported source', $base+['session'=>$session,'proposals'=>['Nova'=>$good+['source_required'=>true]]], 'CLOSE', null],
        ['duplicate response', $base+['session'=>$session,'proposals'=>['Nova'=>$good+['duplicate'=>true]]], 'CLOSE', null],
        ['select higher relevance', $base+['session'=>$session,'proposals'=>['Atlas'=>array_replace($good,['relevance'=>70]),'Nova'=>$good]], 'CONTINUE', 'Nova'],
        ['safety breaker', $base+['session'=>array_replace($session,['confirmed_turns'=>24]),'proposals'=>['Nova'=>$good]], 'CLOSE', null],
        ['natural pause', $base+['session'=>$session+['next_turn_due'=>$now+5],'proposals'=>['Nova'=>$good]], 'WAIT', null],
    ];
    foreach ($cases as [$label,$input,$action,$speaker]) {
        $actual=duetV2Decide($input,$now);
        if ($actual['action'] !== $action || $actual['speaker'] !== $speaker) {
            throw new RuntimeException('FAIL: '.$label);
        }
        echo 'PASS: '.$label.PHP_EOL;
    }
    echo count($cases).' offline scenarios passed.'.PHP_EOL;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (($argv[1] ?? '') !== '--self-test') {
        fwrite(STDERR, "Offline prototype only. Use --self-test.\n");
        exit(2);
    }
    duetV2SelfTest();
}
