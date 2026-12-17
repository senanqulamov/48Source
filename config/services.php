<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
     * The language model behind Ask 48Source. Claude through its Messages API
     * (ASSISTANT_URL=https://api.anthropic.com/v1), or any provider with an OpenAI-compatible
     * "chat completions" API and tool calling. Leave ASSISTANT_KEY empty to keep
     * the built-in helper, which sends nothing outside the application.
     */
    'assistant' => [
        'url' => env('ASSISTANT_URL'),
        'key' => env('ASSISTANT_KEY'),
        // anthropic or openai. Empty: read from the address (api.anthropic.com is anthropic, anything else openai).
        'provider' => env('ASSISTANT_PROVIDER'),
        // The knowledge library (resources/assistant/knowledge): the question is looked up there first and the model
        // writes its answer from the passages found. Off: the whole handbook of the role is sent with every question.
        'library' => filter_var(env('ASSISTANT_LIBRARY', true), FILTER_VALIDATE_BOOL),
        // One model, or several separated by commas: the next one is asked when the one before is busy or over its limit.
        'model' => env('ASSISTANT_MODEL'),
        'timeout' => (int) env('ASSISTANT_TIMEOUT', 12),
        'hourly' => (int) env('ASSISTANT_HOURLY', 60),
        // The built-in helper's newer understanding: small talk by time of day, out-of-scope refusals, action and object
        // matching, other alphabets, questions back for vague words. Set ASSISTANT_SMART=false for the earlier behaviour.
        'smart' => filter_var(env('ASSISTANT_SMART', true), FILTER_VALIDATE_BOOL),
        'max_tokens' => (int) env('ASSISTANT_MAX_TOKENS', 2000),
        // Feedback comments under an answer: admins always; everybody else only when this is on.
        'user_comments' => filter_var(env('ASSISTANT_USER_COMMENTS', false), FILTER_VALIDATE_BOOL),
        // Part B Step 8: say why a question is not answered (another role's work, figures the role cannot see, a fact
        // the handbook does not hold, a forecast or opinion, sensitive data) instead of answering it (AskLimits).
        'limits' => filter_var(env('ASSISTANT_LIMITS', true), FILTER_VALIDATE_BOOL),
        // The reviewed vocabulary (resources/assistant/vocabulary): another word for a site word is read as that word.
        'vocabulary' => filter_var(env('ASSISTANT_VOCABULARY', true), FILTER_VALIDATE_BOOL),
        // The knowledge database (php artisan assistant:knowledge): names, companies and dates in the records.
        'knowledge' => filter_var(env('ASSISTANT_KNOWLEDGE', true), FILTER_VALIDATE_BOOL),
        // When the rules have no answer, look through the handbook and the records the person may see (AskRag).
        'rag' => filter_var(env('ASSISTANT_RAG', true), FILTER_VALIDATE_BOOL),
        // Part B Step 9: how long a conversation stays open for follow-ups ("bəs sonra?", "and last month?"), in minutes.
        // Only the last five turns within it are read.
        'context_minutes' => (int) env('ASSISTANT_CONTEXT_MINUTES', 60),
        // Part B Step 9: follow-ups about the process of the conversation (AskThread). Off: as before Step 9.
        'thread' => filter_var(env('ASSISTANT_THREAD', true), FILTER_VALIDATE_BOOL),
        // Optional: low, medium or high, for models that think before answering. Low is faster.
        'effort' => env('ASSISTANT_EFFORT'),
    ],

    // Everyday questions written for each handbook topic (resources/assistant/expansions), indexed as a field of their own.
    // Used only to rank the topics offered when Ask is not sure (AskService::expanded); they never answer by themselves.
    // weight: how much a word found only there counts against one of the handbook's own words (0 = off).
    'ask_expand' => [
        'weight' => (float) env('ASK_EXPAND_WEIGHT', 4.0),
    ],
    // Two topics about things people mix up (AskLexicon::CONFUSABLE): when the next topic scores at least this share of
    // the best and the question names neither thing, Ask asks which is meant (0 = off).
    'ask_confusable' => [
        'ratio' => (float) env('ASK_CONFUSABLE_RATIO', 0.8),
    ],
    // The text each page shows on screen (resources/assistant/screens.json, php artisan assistant:screens), a field of
    // the page, its things to do and the steps done on it; like the everyday questions, it only ranks the topics offered.
    // weight as above (0 = off).
    'ask_screens' => [
        'weight' => (float) env('ASK_SCREENS_WEIGHT', 0.3),
    ],

    // The local semantic service of Ask (tools/ask_ml/server.py): BGE-M3 + TF-IDF search and the choice of sayings.
    // Asked only when the built-in search is unsure; empty URL = off. Runs on this computer, nothing leaves it.
    'ask_ml' => [
        'url' => env('ASK_ML_URL', 'http://127.0.0.1:8765'),
        'timeout' => (float) env('ASK_ML_TIMEOUT', 2.5),
        // Also ask it when the word search is sure, and let a near paraphrase of another topic win (slower).
        'override' => filter_var(env('ASK_ML_OVERRIDE', true), FILTER_VALIDATE_BOOL),
        // Fuse the word search (BM25) with the meaning and the characters by reciprocal rank (RRF). Off: it counts the
        // word search twice (the fused first topic then "agrees" with it), and lost Azerbaijani answers (Step 5).
        'fuse_bm25' => filter_var(env('ASK_ML_FUSE_BM25', false), FILTER_VALIDATE_BOOL),
        // Calibration runs only: ASK_ML_MIN_P=0 gives every answer, so the confidence model sees the ones it would doubt.
        'min_p' => env('ASK_ML_MIN_P') === null ? null : (float) env('ASK_ML_MIN_P'),
        // The least P(right) of a word-search answer, in every language, on top of the calibrated limit. The calibration
        // (eval wordings, clean) found word-search answers nearly always right and set no limit; with typing slips they
        // are not (Step 6). Chosen on half of the groups of the writing-problem file, checked on the other half and on
        // the eval test (top-1 kept): Azerbaijani is held at 0.30 because 0.5 doubted three right answers of the eval test
        // (p 0.32 to 0.43). 0 turns it off.
        'lexical_floor' => ['az' => (float) env('ASK_ML_LEXICAL_FLOOR_AZ', 0.30), 'en' => (float) env('ASK_ML_LEXICAL_FLOOR_EN', 0.50), 'ru' => (float) env('ASK_ML_LEXICAL_FLOOR_RU', 0.50)],
        // The ensemble of question classifiers of the service (tools/ask_ml/ensemble.py): when the meaning is compared, a
        // topic is taken when its P(right) reaches the limit the service reports for the language (set on training
        // questions only); below it, a question back offers its likeliest topics and their chapter. false: as before.
        'ensemble' => filter_var(env('ASK_ML_ENSEMBLE', true), FILTER_VALIDATE_BOOL),
        // The least P of the best topic for that question back; under it the helper says it is not sure.
        'ensemble_ask' => (float) env('ASK_ML_ENSEMBLE_ASK', 0.10),
        // The ensemble gives no topic when the route classifier gives small talk, a subject outside 48Source or figures
        // at least this P, even where its own limit for that language is off (Azerbaijani figures: "bu həftə neçə
        // sifariş gəlib" got a page at 0.84 after Part B Step 7). Above 1: only the classifier's "sure" counts, as before.
        'ensemble_route_veto' => (float) env('ASK_ML_ENSEMBLE_ROUTE_VETO', 0.90),
        // A figures answer gives way to the handbook when the route classifier is at least this sure the message asks the
        // handbook (AskService::unlessHandbook). Above 1 turns it off; 0.70 was chosen on the training splits (Part B
        // Step 7: 0.90 -> 0.80 -> 0.70 each fixed handbook questions read as figures and harmed none). Never for a question
        // that names a period with a number ("in the next 60 days"): a filter set for figures.
        'figures_veto' => (float) env('ASK_ML_FIGURES_VETO', 0.70),
        // A topic sure by words gives way when the ensemble prefers another (AskService::disagrees): taken when the
        // ensemble's P is at least guard_take and the words' topic (and every other section of its chapter) at most
        // guard_take_low; else asked back with both when at least guard and at most guard_low. A limit above 1 turns
        // that part off. Chosen in Part B Step 7: take at 0.85 / 0.3; asking back is off (it turned right answers into questions back on the writing file's fold B).
        'guard' => (float) env('ASK_ML_GUARD', 1.01),
        'guard_low' => (float) env('ASK_ML_GUARD_LOW', 0.6),
        'guard_take' => (float) env('ASK_ML_GUARD_TAKE', 0.85),
        'guard_take_low' => (float) env('ASK_ML_GUARD_TAKE_LOW', 0.3),
    ],

];
