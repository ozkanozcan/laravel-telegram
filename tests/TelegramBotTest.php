<?php

namespace OzcanTeknoloji\LaravelTelegram\Tests;

use OzcanTeknoloji\LaravelTelegram\Exceptions\TelegramApiException;
use OzcanTeknoloji\LaravelTelegram\Exceptions\TelegramChannelException;
use OzcanTeknoloji\LaravelTelegram\TelegramBot;
use OzcanTeknoloji\LaravelTelegram\TelegramMessage;
use OzcanTeknoloji\LaravelTelegram\TelegramServiceProvider;
use Orchestra\Testbench\TestCase;

class TelegramBotTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('telegram.token', 'test_token_123');
        $app['config']->set('telegram.chat_id', '');
        $app['config']->set('telegram.api_url', 'https://api.telegram.org/bot');
        $app['config']->set('telegram.timeout', 30);
        $app['config']->set('telegram.connect_timeout', 10);
        $app['config']->set('telegram.retry.times', 0);
        $app['config']->set('telegram.retry.sleep_ms', 0);
        $app['config']->set('telegram.proxy', null);
        $app['config']->set('telegram.logging', false);
    }

    public function test_missing_token_throws_exception(): void
    {
        $this->expectException(TelegramChannelException::class);

        $bot = new TelegramBot(['token' => '']);
        $bot->sendMessage(123, TelegramMessage::create('Hello'));
    }

    public function test_exception_error_code_helpers(): void
    {
        $e429 = new TelegramApiException('Too Many Requests', 429);
        $e403 = new TelegramApiException('Forbidden', 403);
        $e400 = new TelegramApiException('Bad Request', 400);

        $this->assertTrue($e429->isRateLimit());
        $this->assertFalse($e429->isBotBlocked());

        $this->assertTrue($e403->isBotBlocked());
        $this->assertFalse($e403->isRateLimit());

        $this->assertTrue($e400->isBadRequest());
        $this->assertSame('Too Many Requests', $e429->getTelegramDescription());
        $this->assertSame(429, $e429->getTelegramErrorCode());
    }

    public function test_channel_exception_factory_methods(): void
    {
        $e1 = TelegramChannelException::missingChatId();
        $e2 = TelegramChannelException::missingToken();
        $e3 = TelegramChannelException::invalidNotifiable('App\\Models\\User');

        $this->assertStringContainsString('chat_id', $e1->getMessage());
        $this->assertStringContainsString('TELEGRAM_BOT_TOKEN', $e2->getMessage());
        $this->assertStringContainsString('App\\Models\\User', $e3->getMessage());
    }

    public function test_bot_is_resolved_from_container(): void
    {
        $bot = $this->app->make(TelegramBot::class);

        $this->assertInstanceOf(TelegramBot::class, $bot);
    }

    public function test_bot_singleton_is_same_instance(): void
    {
        $bot1 = $this->app->make(TelegramBot::class);
        $bot2 = $this->app->make(TelegramBot::class);

        $this->assertSame($bot1, $bot2);
    }
}
