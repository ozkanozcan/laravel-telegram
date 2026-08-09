<?php

namespace OzcanTeknoloji\LaravelTelegram\Tests;

use Mockery;
use OzcanTeknoloji\LaravelTelegram\TelegramBot;
use OzcanTeknoloji\LaravelTelegram\TelegramChannel;
use OzcanTeknoloji\LaravelTelegram\TelegramMessage;
use OzcanTeknoloji\LaravelTelegram\TelegramServiceProvider;
use OzcanTeknoloji\LaravelTelegram\Exceptions\TelegramChannelException;
use Orchestra\Testbench\TestCase;

class TelegramChannelTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('telegram.token', 'test_token_123');
        $app['config']->set('telegram.chat_id', '');
        $app['config']->set('telegram.parse_mode', 'HTML');
        $app['config']->set('telegram.disable_web_page_preview', false);
        $app['config']->set('telegram.disable_notification', false);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function makeNotifiable(string|int|null $chatId = null): object
    {
        return new class ($chatId) {
            public function __construct(private readonly string|int|null $id) {}

            public function routeNotificationFor(string $channel, $notification = null): string|int|null
            {
                return $this->id;
            }
        };
    }

    private function makeNotification(TelegramMessage $message): object
    {
        return new class ($message) {
            public function __construct(private readonly TelegramMessage $msg) {}

            public function toTelegram($notifiable): TelegramMessage
            {
                return $this->msg;
            }
        };
    }

    public function test_channel_sends_to_notifiable_chat_id(): void
    {
        $message      = TelegramMessage::create('Hello');
        $notifiable   = $this->makeNotifiable(987654321);
        $notification = $this->makeNotification($message);

        $bot = Mockery::mock(TelegramBot::class);
        $bot->shouldReceive('sendMessage')
            ->once()
            ->with(987654321, $message)
            ->andReturn(['message_id' => 1]);

        $channel = new TelegramChannel($bot);
        $result  = $channel->send($notifiable, $notification);

        $this->assertSame(['message_id' => 1], $result);
    }

    public function test_channel_uses_message_chat_id_override(): void
    {
        $message      = TelegramMessage::create('Hello')->to(111111111);
        $notifiable   = $this->makeNotifiable(987654321);
        $notification = $this->makeNotification($message);

        $bot = Mockery::mock(TelegramBot::class);
        $bot->shouldReceive('sendMessage')
            ->once()
            ->with(111111111, $message)
            ->andReturn(['message_id' => 2]);

        $channel = new TelegramChannel($bot);
        $result  = $channel->send($notifiable, $notification);

        // message_id override was used
        $this->assertSame(['message_id' => 2], $result);
    }

    public function test_channel_throws_when_no_chat_id(): void
    {
        $this->expectException(TelegramChannelException::class);
        $this->expectExceptionMessageMatches('/chat_id/');

        // Set default chat_id to empty in config
        config(['telegram.chat_id' => '']);

        $message      = TelegramMessage::create('Hello');
        $notifiable   = $this->makeNotifiable(null);
        $notification = $this->makeNotification($message);

        $bot = Mockery::mock(TelegramBot::class);
        $bot->shouldNotReceive('sendMessage');

        $channel = new TelegramChannel($bot);
        $channel->send($notifiable, $notification);
    }
}
