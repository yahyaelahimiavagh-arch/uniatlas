# Telegram daily facts — test group only
No production group posting. The web app is the single fact source (UA_SOURCE_FACTS JSON in public/assets/app.js). No user-specific article drafts are automatically sent. Four languages, official link, review date, expiry, Istanbul-day rotation and strict audience filtering.

## Set up
1. Deploy alpha.27. Create a private test group and add the existing bot. Enable Topics if desired and create a Did you know? topic. Give the bot only the admin access necessary to reliably check membership and send; no deletion, banning or promotion needed. Disable anonymous admin for the command sender.
2. In private chat use /uafactpreview fa (tr/en/ar supported).
3. In test group or intended topic send /uatestid. The bot verifies creator/admin via getChatMember, then returns chat ID and optional topic ID. This command does not enable posting.
4. Create telegram-facts-config.php in the existing private root (uniatlas_private), never public_html or GitHub. Use real negative chat ID returned above, and exact positive topic ID or null for general. Example with intentionally invalid chat ID; replace before enabling:

    <?php
    return [
        'test_only' => true,
        'chat_id' => 0,
        'thread_id' => null,
        'locale' => 'fa',
        'audience' => 'international',
        'manual_enabled' => false,
        'daily_enabled' => false,
    ];

5. Set manual_enabled true only after checking the exact test destination. Send /uafact as a non-anonymous group admin in that destination. There is one delivery attempt per Istanbul date per destination; manual and scheduled use the same lock and state. Preview does not consume the attempt.
6. After acceptance set daily_enabled true and configure one daily Hostinger PHP CLI cron (e.g. 10:00 Europe/Istanbul, convert from server timezone if needed). Command: php /absolute/path/to/public_html/uniatlas/webhook.php --daily-fact . Substitute actual PHP binary and hosting path. Do not use a public HTTP cron URL. Verify cron logs. No cron is installed by repository deployment alone.
7. Disable both flags to stop. Never retarget automatically to a main group; explicit owner approval, production config and acceptance gate required.

## Failure behavior
No valid verified fact: skip. No config or disabled: no group fact sent. Outside exact allowed group/topic: ignore. Lock and persist private delivery attempt before network request; failure may leave an attempt without a post, preventing uncertain duplicate delivery. Inspect chat and private state before any manual recovery; never blindly retry. No facts are sent by this code change. Actual PHP/runtime/Telegram/cron acceptance required.

## Visual posts and group launcher (alpha.28)
Private /uafactpreview fa is repeatable and does not consume daily delivery. Posts use category photos from the existing website and styled inline buttons (blue/green; no custom gold color). If Telegram rejects a photo with HTTP 400, send text instead. Other failures do not retry. Enable Main Mini App in BotFather for the existing bot and set its URL to the UniAtlas homepage; getMe must report has_main_web_app. Without that, buttons use ordinary website links. In the same configured test topic send /uaapp as admin, then manually pin the returned launcher message. A group cannot have the private-chat bot menu button. No auto-pin, no group retarget, no change to existing private config. Test /uafactpreview fa and /uaapp before enabling daily cron. No need to clear daily attempt state.

## Studio controls (alpha.29)
Open admin.php#telegram-bot, authenticate, verify the displayed test destination, select language, audience and time, and save with password confirmation. The private legacy destination is immutable in this panel. Daily enablement requires an explicit checkbox and a separate Hostinger PHP CLI cron every five minutes. The panel shows the actual path; verify PHP binary. Existing daily attempt lock is unchanged. No live send on save. Other message types not yet implemented.

## Official notice digest (alpha.30)
Use the existing facts topic or another topic in the same test group. Verify with /uatestid and confirm its topic ID in admin.php#telegram-notices; confirm password and destination. Since alpha.31 the default is the existing facts topic, and shared topics are supported. Keep scheduled notices off until testing /uanoticepreview fa privately and /uanotice as admin in the intended topic. Then enable scheduled notices. Existing --daily-fact cron also runs the notice job independently; no new cron. Outputs notices_disabled, notices_not_due, no_valid_notice, no_new_notice, notice_already_attempted or notice_sent. Feed freshness is bounded to two days. Both jobs preserve separate delivery state. No real group retargeting.

## Priority notices (next release candidate)
Existing notices default to normal. Set priority to important for a verified item to order it ahead of normal items. Urgent requires priority: urgent, urgent_approved: true, urgent_approved_on equal to the current Istanbul date, and feed checked on the current Istanbul date; do not set approval unless the exact source and translation were reviewed. No real notices reclassified by this change. Enabled scheduled notices check urgent items on each existing cron invocation, before normal scheduled time. Manual /uanotice also checks urgent items. Both lanes share destination-specific ID and URL attempts (90 days) and attempt-before-send; urgent does not consume the normal daily lock. At most two unseen urgent items and two normal items per run. Test group and topic guards are unchanged. Run php -l public/webhook.php and php tests/notice-priority.php before release. Verify live delivery without creating false emergency alerts. No new cron or admin UI required.

## GitHub-first notice refresh
Edit data/official-notices.json only after opening the exact official source pages and reviewing all four translations, dates and eligibility. Retain original publication dates; advance the bundle checked date only after rechecking retained items. Do not automatically promote scraped headlines or assign urgent approval. Run node tools/ua-notice-sync.mjs --write in a checkout to regenerate the existing app.js feed and its manifest entry, then node tools/ua-notice-sync.mjs --check. Review the diff, run PHP/JS tests and refresh all other changed release hashes before deployment. Both web and bot suppress a feed checked more than two Istanbul calendar days ago. Empty verified bundles are valid; never invent updates. Source monitoring and live deployment still require an authenticated external runner or the existing owner-controlled workflow. This script does not crawl or post directly and adds no Cron.

## Official-source discovery (candidate monitoring)
The read-only GitHub Actions workflow notice-discovery.yml runs daily at 05:00 UTC (08:00 Istanbul) after it exists on the default branch; GitHub scheduling may be delayed or disabled. It can also be invoked manually. It scans the five registered official indexes in data/notice-sources.json, respects robots rules, limits responses and candidates, rejects cross-host redirects, deduplicates against the approved snapshot, and saves a short-lived unreviewed-notice-candidates artifact with per-source availability. Candidate titles are untrusted and may include old notices or navigation links; missing candidates never certify that no news exists. Open exact official pages and review date, relevance and translations before editing the approved JSON and running the generator. No raw HTML, auto-approval, auto-translation, commits, deployment or Telegram sending from the discovery job. YÖK remains pending because its current official index could not be verified. The separate existing ChatGPT daily task could not be accessed during this change. Neither monitoring job is proof of live feed refresh. Run python3 tests/notice-monitor.py and verify a real discovery artifact before considering source discovery accepted.
