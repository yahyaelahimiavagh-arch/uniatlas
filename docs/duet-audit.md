# UniAtlas DUET development audit

Baseline 3b192c3 (RC1.5), draft PR 152. The observed Telegram symptoms are owner reports. The code explains several reproducible failure modes. Host version, account quotas, production timings and the reported General delivery are unverified.

| Area | Finding and consequence | Disposition |
| --- | --- | --- |
| Scene interruption, high | Yield erased the remaining script even on “go on”. The prompt accepted a continue cue but ordinary replies never set it. | Match the last confirmed live message, keep pending turns or request the same theme through the existing limits. Reply to an older line does not resume that scene. |
| Direct responses, high | Enabling science or guides disabled the generic-filler guard even when retrieval found nothing. A suppressed clarification had already consumed energy and updated the last-reply time. | Track actual matches, suppress repeated clarification before charging. Explicit name and comma selects the responder for the question. |
| Theme selection | Substrings in English and Turkish triggered unrelated switches. Follow-up questions containing a topic keyword could replace a scene. | Match whole Latin words and give questions priority over topic switching. Remaining local intents are intentionally limited. |
| Direction and memory | The generator used the same story instructions for two and six turns. Six recent lines could be supplied for 48 hours, while the 90-day local event journal only represented scripted events. | Select beats for the requested length. Save at most twelve delivered endings for thirty days. Reuse at most one ending from the same theme, with only speaker and text in the payload. No inferred off-screen events. |
| Repetition | Existing tests rejected identical lines. | Also reject punctuation-only variants and one-word prefixes/suffixes on longer repeated lines. Paraphrases with different vocabulary still require qualitative review. |
| Scheduling | One CLI lock and bounded polling avoid another worker. Quiet mode allows three automatic turns per day. A four-turn owner scene uses a separate send budget but shares model quotas. A change near the end of the 10–17 Istanbul generation window can expire. | Reuse the current cron. Keep the same limits. Owner staging and generation now share one reservation predicate. Inspect status and time of day before attributing silence to model failure. |
| Failure handling | Update offsets and outgoing attempts persist before external effects. A crash can skip a turn. Retrying an uncertain send can duplicate it. Bad model output or a network error can block the day's AI attempts. | Conservative existing handling retained. Future improvement: distinguish rate-limit, timeout and rejected content, with a controlled test for each before relaxing any guard. |
| Knowledge and languages | Approved guide lookup checks freshness, sources and locale. Missing Arabic site material can leave a valid local fallback. Short-message language guesses and free-form questions are limited. | Evaluate generated dialogue in all five locales separately from curated local answers. No private message forwarded for classification. |
| Security and delivery | CLI-only entry, private config/state, destination allowlist, scoped admin verification and post-send topic check. The latter cannot prevent the first unexpected delivery. | Keep topic 49 only. Capture returned chat/thread and bot identity in private acceptance evidence. No conclusion about the screenshot alone. |
| Relationship and official bot | Existing mood/energy and scripted relationship events are separate from the fiction writer. | Independent character journals should contain only delivered events. Defer Silent Official integration and Piko to their existing milestones. |

## Architecture and cost decisions

Use the local scheduler to direct scenes and one model call to write several turns. Another model call for each persona would compete for the three daily requests. The default local limits are 12,000 tokens and three requests per day, 60,000 and twenty per month. A generation needs room to reserve 6,000 tokens before reconciliation. The current account's actual provider limits cannot be read from these defaults. No benchmark justifies a model or hosting change.

The PHP entry point includes transport, scheduler, content banks, moderation and CLI commands. Pure routing, memory selection and quota checks can be tested independently inside it. Moving them into separately deployed PHP files needs an atomic multi-file installer first. The highest-value next additions are a synthetic provider/Telegram transport to test failure/restart interleavings and a blind language review. Embedding search, vector storage and a second planning model add cost and privacy surface before there is a demonstrated retrieval need.

## Synthetic editorial examples

These are authored fixtures for human review. They are not transcripts or model benchmark results.

| Turn | Poster scene, Persian | Library scene, Turkish |
| --- | --- | --- |
| Atlas | رو پوستر یه فلش گذاشتم که کسی راهو گم نکنه. | Kitapları son cümlelerine göre dizdim. |
| Nova | فلشت داره می‌گه از پوستر بریم بیرون. | İyi de rafı gezerken bütün sonları öğreneceğiz. |
| Atlas | خب برش گردوندم. حالا می‌فرستتمون سر خونهٔ اول. | Haklısın. Etiketleri ters çevireyim. |
| Nova | دست نزن، همین خوبه. بالاخره واسه نمایشگاهِ «گم شدن» یه پوستر داریم. | Tamamdır. Kütüphanenin ilk sürpriz rafı hazır. |

Both scenes maintain a shared object, a consequence and a payoff. The Persian joke returns to the arrow; the Turkish scene changes the shelving rule in response to Nova. Both start with Atlas proposing a system, so this pair alone is weak evidence of varied characterization. During live review also look for Nova initiating a solution and Atlas responding emotionally. Review each language for naturalness, distinct voices, dependency on the prior turn, repetition and invented memories. Native review and model sampling remain pending.

## Isolated acceptance

Record the installed file hash and current status before an atomic single-file update. In the designated test topic, observe a normal scheduled scene, reply to its last delivered turn with “ادامه بده” during the queue, then try a completed scene when capacity permits. Compare queue, request and token counts. A queued continuation uses zero additional calls. Check “نوا، مبحث چی؟” on a study-related Atlas message, a factual question, a stale reply, restart, and independent pause. Verify the actual thread for every delivered message. Do not clear usage or replay ambiguous sends to produce a passing result.
