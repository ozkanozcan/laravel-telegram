<?php

namespace OzkanOzcan\LaravelTelegram\Http\Controllers;

use Illuminate\Http\Request;
use OzkanOzcan\LaravelTelegram\Events\TelegramUpdateReceived;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramWebhookException;
use OzkanOzcan\LaravelTelegram\Webhook\Update;

class TelegramWebhookController
{
    /** The largest accepted update body in bytes (1 MiB; real updates are a few KiB). */
    public const MAX_BODY_BYTES = 1048576;

    /**
     * Parse the update and dispatch TelegramUpdateReceived. An exception thrown
     * by a listener is not caught: it becomes a 500, so Telegram redelivers the update.
     */
    public function __invoke(Request $request): mixed
    {
        $body = $request->getContent();

        if (strlen($body) > self::MAX_BODY_BYTES) {
            return response('payload too large', 413);
        }

        try {
            $update = Update::fromJson($body);
        } catch (TelegramWebhookException) {
            return response('bad request', 400);
        }

        event(new TelegramUpdateReceived($update));

        return response('', 200);
    }
}
