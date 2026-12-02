<?php

namespace OzkanOzcan\LaravelTelegram\Exceptions;

use RuntimeException;

class TelegramWebhookException extends RuntimeException
{
    public static function missingSecret(): self
    {
        return new self(
            'Telegram webhook secret token is not configured. ' .
            'Set TELEGRAM_WEBHOOK_SECRET in your .env file.'
        );
    }

    public static function invalidSecretToken(): self
    {
        return new self('Invalid Telegram webhook secret token.');
    }

    public static function invalidSecret(): self
    {
        return new self(
            'The webhook secret token must be 1 to 256 characters of A-Z, a-z, 0-9, _ and -.'
        );
    }

    public static function missingUrl(): self
    {
        return new self('The webhook needs an HTTPS URL.');
    }

    public static function missingCallbackId(): self
    {
        return new self('The callback answer needs the callback query id.');
    }

    public static function invalidUpdate(string $reason = ''): self
    {
        return new self(
            'The body is not a valid Telegram update' . ($reason !== '' ? ': ' . $reason : '.')
        );
    }
}
