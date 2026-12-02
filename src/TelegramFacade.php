<?php

namespace OzkanOzcan\LaravelTelegram;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array sendMessage(string|int $chatId, string|TelegramMessage $message)
 * @method static array sendPhoto(string|int $chatId, string $photo, array $extras = [])
 * @method static array sendDocument(string|int $chatId, string $document, array $extras = [])
 * @method static array getMe()
 * @method static array request(string $method, array $params)
 * @method static bool setWebhook(string $url, ?string $secretToken = null, array $allowedUpdates = [], ?int $maxConnections = null, bool $dropPendingUpdates = false, ?string $ipAddress = null)
 * @method static bool deleteWebhook(bool $dropPendingUpdates = false)
 * @method static array getWebhookInfo()
 * @method static bool answerCallbackQuery(string $callbackQueryId, ?string $text = null, bool $showAlert = false, ?string $url = null, ?int $cacheTime = null)
 *
 * @see \OzkanOzcan\LaravelTelegram\TelegramBot
 */
class TelegramFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TelegramBot::class;
    }
}
