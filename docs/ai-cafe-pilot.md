# UniAtlas AI Café — isolated test pilot

Status: candidate only, not a release, not deployed, no existing webhook changes.

## Owner setup
1. Create two bots via @BotFather: display names **Atlas | UniAtlas AI** and **Nova | UniAtlas AI**. Choose available bot usernames ending in bot. Keep group privacy enabled. No admin permission needed for basic messages; enable only rights necessary to send in the test topic. Do not enable bot-to-bot receiving or disable privacy for this pilot: the scheduler coordinates both identities and rejects all inbound bot updates.
2. Create a dedicated forum topic in the existing test supergroup. Obtain its chat ID and topic ID from Telegram admin tooling or the topic message link. Never use a production group during this pilot.
3. Place the following config outside the document root, in the private directory; chmod 600. Do not put real credentials in this public repo, chat screenshots, or command-line arguments.

```php
<?php
return [
    'enabled' => false,
    'bots' => ['Atlas' => 'ATLAS_TOKEN', 'Nova' => 'NOVA_TOKEN'],
    'chat_id' => '-1000000000000',
    'topic_id' => 123,
    'site_url' => 'https://YOUR_UNIATLAS_HOST',
    'language' => 'fa', // fa, tr, en, ru
    'daily_reply_limit' => 8,
    'daily_discussion' => false,
    'reactions' => true,
    'ai_enabled' => false,
    'ai_url' => '', // full HTTPS OpenAI-compatible chat/completions endpoint
    'ai_key' => '',
    'ai_model' => '',
    'user_ai_enabled' => false,
    'provider_no_training_verified' => false,
];
```

Save as ai-cafe-config.php. Keep the script itself outside the public root. Before manually enabling anything:

```sh
php tools/ua-ai-cafe.php --self-test
php tools/ua-ai-cafe.php --check /ABSOLUTE/PRIVATE/ai-cafe-config.php
```

The two new bots must not have outgoing webhooks because this pilot uses getUpdates. Never delete or change the existing UniAtlas bot webhook. Once the test topic and config are verified, enable the pilot and invoke manually:

```sh
php tools/ua-ai-cafe.php --tick /ABSOLUTE/PRIVATE/ai-cafe-config.php
```

Then schedule that command every minute if the host permits. Replace both paths with absolute paths in cron. Set daily_discussion true only after testing interactive replies. It posts one sourced public guide and one reaction by the other bot daily between 10:00 and 21:00 Istanbul time. Failed attempts are not automatically repeated. A 15-second global reply interval and 8 daily interactive responses are conservative pilot defaults. Replies can be skipped when busy or stale; this is not a reliable message queue.

Test commands: /cafe@ACTUAL_ATLAS_USERNAME exam and /cafe@ACTUAL_NOVA_USERNAME sınav. Use the exact username. The local mode is template-based, not generative AI. It provides four languages, simple exam/empathetic/greeting behavior and emoji reactions. Ordinary messages, forwarded messages, other topics, bots and DMs are ignored. User text is not retained; private state contains only offsets, dates and aggregate counters. Remove that state at decommissioning; never log credentials or update payloads.

## AI and privacy gates
Optional generative mode uses a configurable provider; no provider has been selected or purchased. Verify pricing, data retention, no-training terms, deployment security, moderation and relevant privacy requirements before setting any AI flags. For public-guide banter, only the public article title is submitted. For user messages, do not enable user_ai_enabled until there is a clear pinned multilingual privacy notice identifying the provider, processing purpose, retention, opt-out and deletion contact, and provider terms have been checked. /cafe_ai@USERNAME displays an explanation; /cafe_ai@USERNAME YES <question> is an affirmative per-message submission, not blanket consent. It must be clear that the command sends the question externally; never send other members' content or quoted history. The basic screening is not a comprehensive PII or moderation filter; user AI must remain disabled until reviewed. Users can simply stop using the AI command. No automatic harvesting, training, user profiles or private-chat monitoring.

References: https://telegram.org/tos/bot-developers and https://telegram.org/tos/content-licensing and https://core.telegram.org/bots/api .

## Next milestones
- Host pilot acceptance: verify both bot identities, correct topic, reaction permissions, wrong-topic rejection, cron behavior and daily guide links.
- Add robust multilingual consent UX and output moderation before real user AI, provider-independent generation and retrieval over verified published content, short-lived bot-only conversation memory, mood state and bounded multi-turn dialogue.
- Consider opt-in reply/mention interaction and local reaction rules without recording unrelated chat. Add administrator stop and quota controls; no production group until explicit owner acceptance.
- Keep existing main bot, deployment manifest and website release unchanged. This is a standalone pilot; deployment through the main release mechanism requires a separate promotion review.

## Owner-approved social engine roadmap — 2026-12-09
Planning only; host pilot has demonstrated local command replies and reactions from both bots in the test topic, not generative AI or full isolation testing.

- Separate local reflexes, behavior/mood/energy decisions and optional AI. Default ordinary chat response probability zero; selectively engage direct replies/mentions. Keep local greetings, thanks, reactions, welcome templates, quiet hours, playful bot-to-bot teasing, reconciliation, multilingual persona styles and appropriate serious-topic behavior. All role-play clearly identified as AI.
- Generate a bounded structured dialogue from verified public UniAtlas material in one optional model request, validate it, then queue individual turns with irregular daytime spacing. Cancel stale, expired, interrupted or inappropriate turns. Keep short-lived bot-only memory; no invented facts or personal experiences presented as real.
- Delayed, probabilistic welcome messages (including next-day welcomes) only for actual membership events; avoid retaining unnecessary identifiers, check membership before sending and avoid duplicate welcomes. No external AI for routine welcomes.
- Local contextual profanity signals, conservative warnings and expiry of minimal per-user counters. After two warnings, a further qualifying incident may tag the configured admin once, without repeating offensive text. No ban, deletion or restriction powers exercised. Owner can disable, adjust thresholds and review false positives. No sensitive inference or mass monitoring beyond required local event filtering.
- Track provider usage against configured safe budgets, use local fallback, bounded retries and a playful rest message once when exhausted. Never auto-upgrade or switch to paid usage. Verify provider limits and privacy before enabling external user AI.
- Typing Engine: use Bot API sendChatAction(action=typing, chat_id, message_thread_id) only for pending responses, especially noticeable waits. Status expires within five seconds; refresh at most every four seconds during bounded waits, stop on send/cancel/error. Use message length/persona to choose delay, generally 1–8 seconds, occasional longer delay capped at 15 seconds, avoid unnecessary API calls, no LLM tokens consumed. Keep jobs bounded and prevent overlapping workers; scheduled inter-message gaps must not hold a PHP worker or show typing for hours.
- Shared internal typing state lets Nova tease Atlas (e.g. "داری مشق می‌نویسی بدبخت؟") when Atlas is genuinely processing a queued response, and vice versa. Keep this rare, local, and limited to fictional bots. Standard HTTP Bot API Update does not expose real users' typing events; do not claim to detect them or introduce user-account scraping/MTProto monitoring. Optional playful response to an already-sent long message instead.
- Acceptance: test topic only, verify typing indicator visibility, disappearance, short/long delays, cancellation, send failures, no overlapping ticks, no extra model calls, bounded queue, quiet hours, quota fallback, no production delivery. Preserve existing main bot and keep production disabled until owner approves separately.

## Social pilot 02 — executable candidate

New standalone tools/ua-ai-cafe-social.php. Keep the first pilot as rollback; never schedule/run both versions together. Shares the same private lock and state as pilot 01. Hard-pinned to the owner-provided test supergroup -1005686736411, topic 49. No production destination can be used by this candidate. Do not commit the private config.

Run PHP lint, --self-test, and --check against the existing private config before any live message. With enabled=true, --demo queues four local fictional dialogue turns, due at 0/60/120/180 seconds. --tick delivers at most one due turn per invocation after handling interactive replies; a 15-second shared cooldown applies. --status reports queue length and aggregate interactive count. --clear-queue cancels pending turns. Do not enable cron until manual tests succeed. Demo may send one extra typing joke on the third turn. The test script defaults to local probabilistic direct replies (85%) and mentions (70%), optional typing and optional bot-to-bot typing joke; these can be disabled with social_replies, typing_enabled and typing_tease config flags. Commands remain supported. No ordinary-message response. No user message is saved or transmitted to an AI provider; AI is disabled in this version even if old flags are true.

The daily_discussion flag remains off by default. When enabled, one four-turn local public-guide discussion is queued per day, with irregular delays spanning roughly 75–100 minutes. Source availability is rechecked before delivery; expired jobs are dropped. Queue persistence is JSON, not a database, and sends are at-most-once attempts. No sleeping between scheduled turns; bounded typing waits only. Welcome events, abuse warnings, durable mood/energy, generated dialogue batches, moderation/consent and true AI responses remain future work. Host tests and CI not yet verified.

## Social pilot 03–05 — candidate, supersedes pilot 02 behavior

The owner requested finishing development before installing. No host configuration changes or installation are required at this checkpoint. Existing test-only hard pin stays intact. Do not run the old pilot or merge/promote the candidate until review.

New optional private flags (all off if omitted unless stated):
- welcomes_enabled: membership updates from Atlas only; 35% selection, delay 5 minutes to 24 hours, at most two generic welcomes per day, check actual membership at delivery. Group membership events are not topic-specific; all messages are sent only to the test topic. Short-lived IDs retained up to 30 hours (cleaned on ticks), maximum 20 records; no names or profiles retained.
- warnings_enabled: only exact narrow direct insults in replies to other human users in the test topic; first and second warning, third qualifying incident may tag admin_username (e.g. @YahyaElahi), 60-second per-user cooldown and six warnings per day total. Pseudonymous HMAC counts expire in 24 hours; no raw messages retained. Not a comprehensive moderation tool; false positives possible. No ban/delete/restrict APIs. Remove unnecessary bot admin rights.
- Social replies use daily mood/style and different quiet hours (Atlas 08–23, Nova 10–01 local time), an energy counter, probabilities and direct-reply priority; deliberate /cafe commands bypass sleep. A direct accepted reply cancels pending dialogue. Local greetings, thanks, serious-message reflexes and limited playful variants in FA/TR/EN/RU. Relationship tension counters are preliminary; not yet full quarrel/reconciliation or long-term memory. No real user typing detection.
- daily_discussion: one public guide with four queued turns over up to four hours, between 10:00 and roughly 21:00. Article availability rechecked; turns dropped after expiry. First turn is sourced link; other turns are general comments/questions, not verified factual summaries.
- ai_enabled, public_guide_ai_enabled, provider_no_training_verified and free_account_verified must all be true for optional Groq generation, after operator verification. ai_url exactly https://api.groq.com/openai/v1/chat/completions, ai_model allowlist openai/gpt-oss-20b or openai/gpt-oss-120b, private ai_key. One request generates three follow-up turns as validated JSON, max_completion_tokens 700; only the public guide title is shared, never group messages. Invalid output or provider failure falls back to templates and blocks further calls that day. Local checks are not comprehensive semantic safety verification; review generated messages in test group before enabling unattended use.
- ai_daily_token_budget default 12000 (maximum 30000), ai_daily_request_budget default 3 (maximum 10). Conservative reservation of 3000 tokens per attempt; reconcile reported usage, block if above reservation, never retry or switch to a paid provider. This is local budget accounting, not a guarantee of provider billing or account plan. Verify the provider's actual free account settings separately. rest_messages_enabled sends at most one playful rest notice per day on provider circuit-breaker activation.
- External user AI is deliberately disabled pending privacy/consent, moderation and safe factual retrieval acceptance. The /cafe_ai command is informational only. Replies and reactions remain local.
- Status gives aggregate queue/energy/warning/welcome/AI usage diagnostics. State and lock remain private JSON shared with earlier pilot; do not run both simultaneously.

Acceptance remains outstanding: PHP lint and self-tests on candidate, deterministic test harness for mocked Telegram and AI, live test topic isolation, quiet hours, welcome events, false positive review, usage accounting, scheduled queue, provider free-tier/no-training verification, and production rollout approval. Future work: safe user opt-in AI replies, Arabic support, longer fictional relationship memory, richer behavioral variety and actual quota/energy integration, robust moderation and admin controls. 

## Social pilot 06 — relationship, entertainment, operator controls
Candidate only. No installation or merge requested yet.
- relationship_enabled (default false): persistent fictional relationship counters across days, tension after planned typing teasing, simulated quarrel for 20–60 minutes, suppression of further typing teasing during quarrel, delayed reconciliation messages. This is bot-only state; not user profiles or literal emotions. Relationship events use the same scheduler and cooldown; no extra AI calls.
- fun_enabled (default false): 30% chance of one entertainment message per day (15:00–20:00 Istanbul), when no queued dialogue and at least 15 minutes since last outgoing response. Rotating small four-language joke/riddle bank. Riddles currently include their answers; interactive quizzes and holiday content remain pending.
- Private CLI --pause clears dialogue queue and stops subsequent ticks; --resume reopens processing, --status includes pause state, --clear-queue remains available. These operate under the shared lock; no Telegram admin commands yet. Membership/warning records expire under normal processing, and pause does not delete them. Existing configuration enabled=false remains the primary emergency stop. A tick already running cannot be canceled by another process holding the same lock.
- Added isolated .github/workflows/ai-cafe-pilot.yml for PHP lint and offline self-tests, with read-only permissions and no credentials passed to PHP. A successful CI run has not yet been observed.
Still pending: Arabic content, richer bank and non-repetition, optional harmless self-editing, interactive quiz scheduling, contextual opt-in user AI (disabled), semantic output moderation, mock HTTP integration tests, successful CI/host acceptance and production approval.

## Social pilot 07 — multilingual Telegram administrator controls
Candidate only, no production or host changes. Atlas alone processes bang commands and acknowledges in the command's language. Both bots ignore unauthorized bang commands and legacy slash commands; direct ordinary replies/mentions remain public. This supersedes the pilot 02–06 public /cafe behavior. The older installed pilot is unchanged until replaced.

Private config: add 'admin_user_ids' => ['YOUR_NUMERIC_TELEGRAM_USER_ID'], using the actual positive numeric Telegram user ID, not a username or group ID. Empty or missing allowlist disables remote commands. Each command also requires a live successful getChatMember result showing that exact user as an administrator or creator in the pinned test supergroup; fail closed on lookup error. Anonymous admins, forwarded, via-bot, stale, wrong-topic and bot-origin commands are ignored. No arbitrary text execution or admin rights granted by these commands. Only Atlas handles management, with persisted message-ID deduplication.

English: !start !stop !status !demo !clear !sleep !wake !help
Persian: !استارت !توقف !وضعیت !تست !پاکسازی !خواب !بیدار !راهنما
Turkish: !başlat !durdur !durum !test !temizle !uyu !uyan !yardım
Russian: !старт !стоп !статус !тест !очистить !сон !проснись !помощь
Arabic: !ابدأ !توقف !الحالة !اختبار !مسح !نوم !استيقظ !مساعدة

Start resumes both bots and clears forced sleep; stop pauses and clears dialogue queue; sleep pauses ordinary behavior for eight hours and clears dialogue queue; wake ends forced sleep without overriding an explicit stop; status exposes only aggregate queue/AI token counts and activity; demo queues existing four-turn local test; clear cancels queued dialogue; help shows commands. Unknown commands and unauthorized commands receive no response. Remote start requires enabled=true and a running tick/cron; enabled=false remains a host-side emergency stop. Paused/sleeping ticks still poll for admin commands but skip other behavior. Old events consumed while paused are not replayed. CLI controls remain available under the private host account. User-facing Arabic conversational content is not yet implemented; Arabic admin aliases and responses are supported.

Added offline parser, sender allowlist and state transition self-tests; live getChatMember, paused/resume reception, authorization bypass attempts and real Telegram delivery still require acceptance. No secrets or user IDs should be committed.

## Social pilot 08 — five-language behavior, interactive quiz, edits, occasions
Candidate; owner has explicitly deferred installation and merge. Test destination remains pinned. No external user AI.
- 170 locally authored templates (34 per language, FA/TR/EN/RU/AR, eight categories: greeting, thanks, study, coffee, night, laughter, jokes, casual). Rotation per language/persona/category stores only indices; active reply routing uses six recognized reflex categories and entertainment uses the joke bank. Casual bank remains available for future routing. Exact recognized local reflexes only, not generic AI intent detection; original local fallbacks retained. Arabic added to local responses, welcome, warnings, relationship, planned dialogues, rest and entertainment. Arabic/Persian language identification is heuristic and ambiguous script falls back to configured language.
- quizzes_enabled (default false): verified allowlisted admin can start using !quiz / !مسابقه / !yarışma / !викторина / !مسابقة; optional automatic quizzes via fun_enabled. Four fixed study/math questions localized into five languages. One attempt per Istanbul calendar day, first correct A/B/C reply to the exact Nova quiz message wins a simple congratulatory reply; no prizes or leaderboard, no participant identity retained. Wrong answers are consumed silently while active. One-hour deadline and bounded expiry announcement, no external API. This is reply-based interaction, not a native Telegram poll.
- self_edit_enabled (default false): rare local entertainment message with a harmless fixed typo, then edit Nova's own message by returned message ID 60–180 seconds later on a tick; expires after ten minutes. Never edits user messages or source links. No extra AI calls.
- occasions_enabled (default false): one local message on fixed dates Jan 1, Apr 23, May 19, Oct 29 in Istanbul, in all five languages. No guessed religious dates or university deadlines; those need an independently verified calendar before expansion.
- Stop/sleep clears active quiz and pending self-edit as well as dialogue queue; CLI pause mirrors stop. All features respect existing test-group restriction. Admin-only commands remain admin-only; user quiz answers are ordinary replies, not administrative commands.
- Added offline coverage for all five languages, template rotation, quiz routing/expiry, aliases, and fixed dates. Live Telegram delivery/edit, member behavior, cron, Arabic native review, and latest CI still require acceptance.

## Pilot 09 — upstream reuse review and optional local language library

Reviewed public repositories 2026-12-09:
- https://github.com/patrickschur/language-detection (MIT, v5.3.1, PHP 7.4/8.x, ext-mbstring; 110 languages). Selected and wired as an optional local adapter. Isolated exact Composer dependency in tools/ai-cafe-deps/composer.json. No external processing or model tokens. Only longer inputs (at least 65 characters and eight words) are passed to the detector, with a provisional similarity margin; ambiguous results fall back to existing heuristics. No language profiles or user content retained. Upstream states short text is unreliable. Attribution/license retained through Composer package distribution.
- https://github.com/a16z-infra/ai-town (MIT): strong architectural reference for simulation, shared state and AI characters. JS/TS, Convex and game stack; do not transplant whole service onto PHP shared hosting.
- https://github.com/cognesy/instructor-php (MIT): structured outputs, multi-provider support including Groq, retrieval and agent SDK; candidate for future provider abstraction after PHP requirements and dependency/retry controls are verified.
- https://github.com/php-telegram-bot/core (MIT) and https://github.com/irazasyed/telegram-bot-sdk (BSD-3-Clause): established Telegram SDKs; no migration yet because direct Bot API wrappers already work and routing/security would need retesting.
- https://github.com/azuyalabs/yasumi (MIT): potential holiday provider, check PHP version compatibility. Turkey religious holiday coverage flagged by https://github.com/azuyalabs/yasumi/issues/426; do not rely on unverified religious holiday data.
- https://github.com/yiisoft/scheduler and Symfony Scheduler: recurring tasks and locks, assess when scaling beyond one Cron. Existing bounded queue is sufficient for the pilot.
- https://opentdb.com/api_config.php (CC BY-SA 4.0 question data): potential offline import with attribution/share-alike compliance, factual and translation review; not imported yet.

Optional private installation later: place the reviewed Composer manifest under the private config directory in ai-cafe-deps/; install dependencies there with no plugins/scripts, audit the resolved dependencies, retain licenses and lockfile, then set local_language_library=true only after passing local checks. No install now. CI has separate dependency install, audit and smoke-test job; latest result must be checked. No production credentials used. Without the dependency the baseline stays operational; when explicitly enabled and missing, configuration fails closed.

mutual_reactions_enabled (default false): optional 20% chance for the other awake bot to react to a successfully delivered scripted message using its returned message ID. Suppressed during quarrels; Telegram may reject bot-on-bot reactions, caught without retry. No extra AI tokens. Still requires test topic verification. 

## Pilot 10 — Science Café and native interactive quizzes
Candidate only; no host installation, no merge or production activity. Existing pinned test topic, allowlisted admin controls and disabled external user AI remain.
- Added four original science questions and explanations localized to FA/TR/EN/RU/AR (eight built-in questions per language including the previous four). Scientific facts checked against NASA Earth/Mars pages and NIST SI temperature/time pages; each science item includes its reference. science_replies_enabled (default false) uses narrow exact localized question matching for four known science facts in direct interactions, with source links and a Nova-style prefix. Not general scientific Q&A; no external API.
- native_quizzes_enabled (default false; also requires quizzes_enabled): Nova sends a real anonymous Telegram quiz using current sendPoll correct_option_ids, InputPollOption objects, shuffled options, ten-minute open period, no revoting and source-backed explanations when available. No participant IDs or scores stored. Existing reply-based quiz remains selectable. No retry/fallback after ambiguous send. Stop/sleep and private CLI pause attempt stopPoll for the known quiz; if Telegram rejects that call, the ten-minute automatic deadline remains. Native quiz payload and deadline require live test. Source: https://core.telegram.org/bots/api#sendpoll .
- Open Trivia Database (https://opentdb.com/api_config.php/, CC BY-SA 4.0): tools/ai-cafe-trivia-import.php converts a manually downloaded JSON response into bounded English multiple-choice DRAFT records with attribution and license metadata. No network, scraping or Telegram side effects in importer. Review facts, wording, licensing, explanation and authoritative verification URL before marking approved=true; preserve attribution and CC BY-SA license for adapted data. With approved_trivia_enabled=true, the private file ai-cafe-trivia-reviewed.json is validated; only explicitly approved, structurally valid English records are added to the native quiz bank. The attribution appears in poll description and reference in explanation. No actual third-party question dataset has been imported or reviewed yet. Noncommercial-only alternatives were not selected to avoid future commercial licensing conflicts. No automatic external data ingestion.
- CI now includes offline importer tests, source-backed reply tests, native quiz payload tests and approval gate tests; retained dependency audit/smoke test. Live Telegram permissions, actual poll rendering/closure, cron and real conversation acceptance remain unverified. No participant tracking, artificial votes, or impersonation.

## Pilot 11 — adaptive quiet-start activity and cooperative games
The owner expects that a nominally 500-member group may initially have only one or two active participants. Optimize for genuine participation, not apparent popularity. No installation, merge, production changes or external user AI.
- adaptive_activity defaults true. Recent three-calendar-day totals of fresh human text messages observed by Atlas plus capped anonymous closed-poll turnout select quiet (<12 signals), warming (12–59), lively (60+). Counts are signals, not unique active members; do not infer who is active. Only aggregate daily counters, latest message ID for deduplication and timestamp are retained; fourteen calendar days of daily history; no new participant IDs or message contents stored. Bot messages, anonymous sender-chat and explicit commands excluded. Poll updates are accepted only for a known Nova-sent anonymous quiz ID, when closed, and deduplicated by removal of that poll record. Unknown/missing result data is never imputed. No fake votes.
- Adaptive scheduled autonomous dispatches are limited to 3/5/7 attempts per calendar day (quiet/warming/lively) and spaced at least 60/20/20 minutes apart; defer them for three minutes after a real message. These are not global limits: direct replies, verified admin commands, intentional demo turns, quiz completion and edits have separate preexisting limits. Optional extra typing jokes are disabled for adaptive automatic scheduled turns to keep volume predictable. Manual demo remains runnable with its original timing. No automatic attempts to tag inactive users or shame low participation.
- Quiet schedule: Monday, Tuesday, Thursday sourced discussions (two turns, separated by 90–180 minutes); Wednesday and Saturday quiz opportunities if configured; Friday optional local humor; Sunday rest from new autonomous content. Other modes allow more frequent existing activities. Quiet schedule can be interrupted, postponed or skipped by genuine conversation, expired jobs, existing cooldown, disabled flags or failed services. No promise of fixed daily sends. Local reply handling stays available during normal awake hours. Direct interactions no longer delete all future scripted turns in adaptive mode; stale turns still expire.
- Weekly cooperative target: five correct answers collectively, reported only on verified admin request !score / !امتیاز / !puan / !очки / !النقاط. Native quiz totals derive exclusively from final anonymous Telegram poll aggregates with valid correct-option counts; legacy reply quiz contributes one recorded correct answer on first success, no tally of individual wrong attempts. No per-person ranking, team rosters, monetary prizes, fabricated results or pressure. Zero-answer reply quizzes close silently under adaptive mode. Native polls close on Telegram; no extra empty-turnout announcement. Scores are aggregate and reset logically each Istanbul ISO week. No actual Atlas-vs-Nova team scoring yet.
- Offline tests cover startup mode, deduplication, quiet cooldown/cap, warmer mode, poll ID isolation, duplicate result rejection, actual weekly score, demo marker and multilingual command. Live integration and exact timing remain unverified.
