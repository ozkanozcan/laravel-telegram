<?php

namespace OzcanTeknoloji\LaravelTelegram\Exceptions;

use RuntimeException;

class TelegramChannelException extends RuntimeException
{
    public static function invalidNotifiable(string $class): self
    {
        return new self(
            sprintf(
                'Notifiable [%s] does not have a routeNotificationForTelegram() method.',
                $class
            )
        );
    }

    public static function missingChatId(): self
    {
        return new self(
            'No Telegram chat_id provided. ' .
            'Implement routeNotificationForTelegram() on your notifiable model ' .
            'or set TELEGRAM_CHAT_ID in your .env file.'
        );
    }

    public static function missingToken(): self
    {
        return new self(
            'Telegram bot token is not configured. ' .
            'Set TELEGRAM_BOT_TOKEN in your .env file.'
        );
    }
}
