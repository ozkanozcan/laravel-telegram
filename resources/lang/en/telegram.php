<?php

return [
    'missing_token'    => 'Telegram bot token is not configured. Set TELEGRAM_BOT_TOKEN in your .env file.',
    'missing_chat_id'  => 'No Telegram chat_id provided. Implement routeNotificationForTelegram() on your notifiable model or set TELEGRAM_CHAT_ID in your .env file.',
    'api_error'        => 'Telegram API Error [:code]: :description',
    'rate_limited'     => 'Telegram rate limit reached. Retrying after :seconds second(s).',
    'max_retries'      => 'Max retry attempts reached while calling Telegram API.',
    'send_success'     => 'Message sent to chat_id [:chat_id] successfully.',
    'bot_blocked'      => 'The bot has been blocked by the user.',
];
