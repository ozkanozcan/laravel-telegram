<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Telegram Bot Token
    |--------------------------------------------------------------------------
    |
    | The bot token you received from @BotFather.
    | Go to https://t.me/BotFather and run /newbot to create a token.
    |
    */
    'token' => env('TELEGRAM_BOT_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Default Chat ID
    |--------------------------------------------------------------------------
    |
    | The default recipient's chat_id.
    | Can be a personal chat, group, or channel ID.
    | For channels you can also use "@channelname" format.
    |
    */
    'chat_id' => env('TELEGRAM_CHAT_ID', ''),

    /*
    |--------------------------------------------------------------------------
    | Parse Mode
    |--------------------------------------------------------------------------
    |
    | Message formatting mode. Options: "HTML", "Markdown", "MarkdownV2"
    | Default: "HTML" (easiest to work with)
    |
    */
    'parse_mode' => env('TELEGRAM_PARSE_MODE', 'HTML'),

    /*
    |--------------------------------------------------------------------------
    | Disable Web Page Preview
    |--------------------------------------------------------------------------
    |
    | Set to true to disable link previews in messages.
    |
    */
    'disable_web_page_preview' => env('TELEGRAM_DISABLE_PREVIEW', false),

    /*
    |--------------------------------------------------------------------------
    | Disable Notification
    |--------------------------------------------------------------------------
    |
    | Set to true to send a silent notification.
    | The recipient's phone will not ring.
    |
    */
    'disable_notification' => env('TELEGRAM_DISABLE_NOTIFICATION', false),

    /*
    |--------------------------------------------------------------------------
    | Telegram API Base URL
    |--------------------------------------------------------------------------
    |
    | Server root only, e.g. "https://api.telegram.org" (the default). The
    | package appends "/bot<TOKEN>/<method>" itself. For a self-hosted Bot API
    | server use e.g. "http://localhost:8081". A trailing slash or a trailing
    | "/bot" (legacy value) is accepted and normalized. Set via TELEGRAM_API_URL.
    |
    */
    'api_url' => env('TELEGRAM_API_URL', 'https://api.telegram.org'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeout (seconds)
    |--------------------------------------------------------------------------
    |
    | Connection and read timeout for HTTP requests to the Telegram API.
    |
    */
    'timeout' => env('TELEGRAM_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | HTTP Connect Timeout (seconds)
    |--------------------------------------------------------------------------
    */
    'connect_timeout' => env('TELEGRAM_CONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Rate Limit Retry
    |--------------------------------------------------------------------------
    |
    | How many times to retry on HTTP 429 (rate limit) errors,
    | and the delay between retries in milliseconds.
    |
    */
    'retry' => [
        'times'    => env('TELEGRAM_RETRY_TIMES', 3),
        'sleep_ms' => env('TELEGRAM_RETRY_SLEEP_MS', 1000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Proxy (optional)
    |--------------------------------------------------------------------------
    |
    | Fill this if you need to reach Telegram through a proxy.
    | Example: 'http://proxy.example.com:8080'
    |
    */
    'proxy' => env('TELEGRAM_PROXY', null),

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Set to true to write every sent message to the Laravel log.
    | Useful during development.
    |
    */
    'logging' => env('TELEGRAM_LOGGING', false),

    /*
    |--------------------------------------------------------------------------
    | Webhook
    |--------------------------------------------------------------------------
    |
    | "secret" is the secret token given to setWebhook and checked on every
    | incoming update (X-Telegram-Bot-Api-Secret-Token header). 1 to 256
    | characters of A-Z a-z 0-9 _ -. Required to serve the webhook: requests
    | are never accepted without it. Generate one with e.g. `openssl rand -hex 32`
    | and set TELEGRAM_WEBHOOK_SECRET.
    |
    */
    'webhook' => [
        'secret' => env('TELEGRAM_WEBHOOK_SECRET', ''),
    ],
];
