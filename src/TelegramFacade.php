<?php

namespace OzcanTeknoloji\LaravelTelegram;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array sendMessage(string|int $chatId, string|TelegramMessage $message)
 * @method static array sendPhoto(string|int $chatId, string $photo, array $extras = [])
 * @method static array sendDocument(string|int $chatId, string $document, array $extras = [])
 * @method static array getMe()
 * @method static array request(string $method, array $params)
 *
 * @see \OzcanTeknoloji\LaravelTelegram\TelegramBot
 */
class TelegramFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TelegramBot::class;
    }
}
