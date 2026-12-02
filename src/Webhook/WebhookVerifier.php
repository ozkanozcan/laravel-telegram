<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

use OzkanOzcan\LaravelTelegram\Exceptions\TelegramWebhookException;

/**
 * Checks the secret token Telegram sends with every webhook call.
 */
final class WebhookVerifier
{
    /** The request header in which Telegram sends the secret token given to setWebhook. */
    public const SECRET_TOKEN_HEADER = 'X-Telegram-Bot-Api-Secret-Token';

    /**
     * Verify the header value against the configured secret in constant time.
     * An empty secret is an error: verification is never skipped.
     *
     * @throws TelegramWebhookException
     */
    public static function verify(?string $headerValue, string $secret): void
    {
        if ($secret === '') {
            throw TelegramWebhookException::missingSecret();
        }

        if (! hash_equals($secret, (string) $headerValue)) {
            throw TelegramWebhookException::invalidSecretToken();
        }
    }
}
