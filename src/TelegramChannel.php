<?php

namespace OzkanOzcan\LaravelTelegram;

use OzkanOzcan\LaravelTelegram\Exceptions\TelegramChannelException;

class TelegramChannel
{
    public function __construct(protected TelegramBot $bot) {}

    /**
     * Send the given notification via Telegram.
     *
     * @param  mixed  $notifiable
     * @param  \Illuminate\Notifications\Notification|mixed  $notification
     * @return array<string, mixed>|null
     *
     * @throws TelegramChannelException
     */
    public function send(mixed $notifiable, mixed $notification): ?array
    {
        if (! method_exists($notification, 'toTelegram')) {
            throw TelegramChannelException::invalidNotifiable(get_class($notification));
        }

        /** @var TelegramMessage $message */
        $message = $notification->toTelegram($notifiable);

        // Resolve chat_id: message override → routeNotificationForTelegram() → config default.
        // Empty values count as "not set" so that, for example, an empty route falls back to the config default.
        $chatId = null;

        foreach ([
            fn () => $message->getChatId(),
            fn () => $notifiable->routeNotificationFor('telegram', $notification),
            fn () => config('telegram.chat_id'),
        ] as $candidate) {
            $value = $candidate();

            if (! empty($value)) {
                $chatId = $value;

                break;
            }
        }

        if ($chatId === null) {
            throw TelegramChannelException::missingChatId();
        }

        return $this->bot->sendMessage($chatId, $message);
    }
}
