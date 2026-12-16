<?php
declare(strict_types=1);
// Copy to private ai-cafe-config.php; chmod 600. Never commit the filled copy.
return [
    'enabled'=>false,
    'chat_id'=>'-1005686736411',
    'topic_id'=>49,
    'site_url'=>'https://uniatlas.elahimiavagh.com',
    'language'=>'fa',
    'bots'=>['Atlas'=>'10001:REPLACE_ME','Nova'=>'10002:REPLACE_ME'],
    'admin_user_ids'=>[], // verified numeric Telegram user IDs, not usernames
    'daily_reply_limit'=>8,
    'social_replies'=>true,
    'adaptive_activity'=>true,
    'typing_enabled'=>true,
    'typing_tease'=>false,
    'reactions'=>true,
    // RC stage A: manual demo and addressed replies only.
    'daily_discussion'=>false,
    'science_replies_enabled'=>false,
    'knowledge_replies_enabled'=>false,
    'culture_enabled'=>false,
    'story_arcs_enabled'=>false,
    'relationship_enabled'=>false,
    'mutual_reactions_enabled'=>false,
    'welcomes_enabled'=>false,
    'warnings_enabled'=>false,
    'admin_username'=>'',
    'fun_enabled'=>false,
    'quizzes_enabled'=>false,
    'native_quizzes_enabled'=>false,
    'self_edit_enabled'=>false,
    'occasions_enabled'=>false,
    'rest_messages_enabled'=>false,
    'local_language_library'=>false,
    'approved_trivia_enabled'=>false,
    'ai_enabled'=>false,
    'public_guide_ai_enabled'=>false,
    'fiction_ai_enabled'=>false,
    'duet_paced'=>false, // Test topic: interval-based scenes, no daily message quota. AI budgets below still apply.
    'smart_timing_enabled'=>false, // opt-in bounded fast polling and staged typing for live fiction
    'fiction_ai_live'=>false, // opt-in owner-authorized automatic test-topic only, never raw member text
    'fiction_ai_demo'=>false, // true only for manually reviewed short test episodes
    'provider_no_training_verified'=>false,
    'free_account_verified'=>false,
    'provider_zdr_verified'=>false,
    'ai_verified_until'=>null,
    'ai_key'=>'',
    'ai_url'=>'https://api.groq.com/openai/v1/chat/completions',
    'ai_model'=>'openai/gpt-oss-20b',
    'ai_daily_request_budget'=>3,
    'ai_daily_token_budget'=>12000,
    'ai_month_request_budget'=>20,
    'ai_month_token_budget'=>60000,
];
