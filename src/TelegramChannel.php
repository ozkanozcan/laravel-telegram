<?php

namespace OzcanTeknoloji\LaravelTelegram;

use OzcanTeknoloji\LaravelTelegram\Exceptions\TelegramChannelException;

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
        /** @var TelegramMessage $message */
        $message = $notification->toTelegram($notifiable);

        // Resolve chat_id: message override → routeNotificationForTelegram() → config default
        $chatId = $message->getChatId()
            ?? $notifiable->routeNotificationFor('telegram', $notification)
            ?? config('telegram.chat_id');

        if (empty($chatId)) {
            throw TelegramChannelException::missingChatId();
        }

        return $this->bot->sendMessage($chatId, $message);
    }
}
