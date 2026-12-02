<?php

namespace OzkanOzcan\LaravelTelegram\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramWebhookException;
use OzkanOzcan\LaravelTelegram\Webhook\WebhookVerifier;

/**
 * Rejects webhook calls that do not carry the configured secret token.
 * Without a configured secret every request is refused with 500.
 */
class VerifyTelegramWebhook
{
    public function handle(Request $request, Closure $next): mixed
    {
        $secret = (string) config('telegram.webhook.secret', '');

        try {
            WebhookVerifier::verify($request->header(WebhookVerifier::SECRET_TOKEN_HEADER), $secret);
        } catch (TelegramWebhookException) {
            return $secret === ''
                ? response('webhook secret is not configured', 500)
                : response('unauthorized', 401);
        }

        return $next($request);
    }
}
