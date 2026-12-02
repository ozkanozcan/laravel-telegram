<?php

namespace OzkanOzcan\LaravelTelegram\Events;

use Illuminate\Foundation\Events\Dispatchable;
use OzkanOzcan\LaravelTelegram\Webhook\Update;

/**
 * Dispatched for every verified, valid update received on the webhook route.
 */
class TelegramUpdateReceived
{
    use Dispatchable;

    public function __construct(public readonly Update $update)
    {
    }
}
