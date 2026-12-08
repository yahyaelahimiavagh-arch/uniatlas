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
