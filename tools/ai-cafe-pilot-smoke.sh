#!/usr/bin/env bash
set -euo pipefail
umask 077
root="$(cd "$(dirname "$0")/.." && pwd)"
tmp="$(mktemp -d)"
trap 'rm -rf -- "$tmp"' EXIT
script="$root/tools/ua-ai-cafe-social.php"
cfg="$tmp/config.php"
cat > "$cfg" <<'PHP'
<?php
return [
    'enabled'=>true,
    'language'=>'fa',
    'chat_id'=>'-1005686736411',
    'topic_id'=>49,
    'site_url'=>'https://uniatlas.elahimiavagh.com',
    'bots'=>['Atlas'=>'10001:FAKE_OFFLINE_TEST','Nova'=>'10002:FAKE_OFFLINE_TEST'],
    'ai_enabled'=>false,
    'daily_discussion'=>false
];
PHP
run(){ php "$script" "$1" "$cfg"; }
expect_failure(){ if "$@" >"$tmp/rejected.out" 2>"$tmp/rejected.err"; then echo "Unexpected acceptance" >&2; exit 1; fi; }
run --check | grep -q 'no network requests'
run --demo | grep -q 'Four demo turns'
run --status | php -r '$s=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR); if($s["queue_count"]!==4||$s["paused"])exit(1);'
run --pause | grep -q 'paused'
run --status | php -r '$s=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR); if(!$s["paused"]||$s["queue_count"]!==0)exit(1);'
expect_failure run --demo
run --resume | grep -q 'resumed'
run --demo > /dev/null
run --clear-queue | grep -q 'Queue cleared'
run --ai-preview | grep -q 'No valid AI draft'
# Disabled fictional generation must not reserve tokens, generate or queue a draft.
run --ai-generate | grep -q 'Fiction AI unavailable'
run --ai-fiction-preview | grep -q 'No valid fictional AI draft'
run --ai-fiction-approve | grep -q 'Fiction AI approval blocked'
run --status | php -r '$s=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR); if($s["ai_requests"]!==0||$s["ai_tokens"]!==0||$s["queue_count"]!==0||$s["fiction_draft_pending"]||$s["fiction_attempt_day"]!==null||$s["fiction_last_result"]!==null)exit(1);'
# A competing process owns the same lock; no state mutation may occur.
exec 9>"$tmp/ai-cafe.lock"
flock -x 9
before="$(sha256sum "$tmp/ai-cafe-state.json")"
run --demo | grep -q 'lock busy'
after="$(sha256sum "$tmp/ai-cafe-state.json")"
test "$before" = "$after"
flock -u 9
exec 9>&-
# Wrong topic and insecure config are rejected before any network call.
sed "s/'topic_id'=>49/'topic_id'=>50/" "$cfg" > "$tmp/wrong.php"
expect_failure php "$script" --check "$tmp/wrong.php"
chmod 644 "$cfg"
expect_failure run --check
chmod 600 "$cfg"
# Corruption is never silently replaced by a blank state.
printf '{invalid' > "$tmp/ai-cafe-state.json"
before="$(sha256sum "$tmp/ai-cafe-state.json")"
expect_failure run --status
test "$before" = "$(sha256sum "$tmp/ai-cafe-state.json")"
echo "Offline CLI integration checks passed."
