<?php

namespace OzkanOzcan\LaravelTelegram\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramApiException;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramChannelException;
use OzkanOzcan\LaravelTelegram\TelegramBot;
use OzkanOzcan\LaravelTelegram\TelegramMessage;
use OzkanOzcan\LaravelTelegram\TelegramServiceProvider;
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

    public static function apiUrlProvider(): array
    {
        return [
            'root'            => ['https://api.telegram.org'],
            'root slash'      => ['https://api.telegram.org/'],
            'legacy /bot'     => ['https://api.telegram.org/bot'],
            'legacy /bot/'    => ['https://api.telegram.org/bot/'],
            'default (empty)' => [''],
        ];
    }

    #[DataProvider('apiUrlProvider')]
    public function test_request_url_is_exact_for_all_api_url_forms(string $apiUrl): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'result' => ['id' => 1]])]);

        $bot = new TelegramBot(['token' => '123:ABC', 'api_url' => $apiUrl, 'retry' => ['times' => 0]]);
        $bot->getMe();

        Http::assertSent(fn ($r) => $r->url() === 'https://api.telegram.org/bot123:ABC/getMe');
    }

    public function test_custom_api_server_url(): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'result' => []])]);

        $bot = new TelegramBot(['token' => '123:ABC', 'api_url' => 'http://localhost:8081/']);
        $bot->sendMessage(1, 'hi');

        Http::assertSent(fn ($r) => $r->url() === 'http://localhost:8081/bot123:ABC/sendMessage');
    }

    public static function methodProvider(): array
    {
        return [
            'sendMessage'  => [fn (TelegramBot $b) => $b->sendMessage(1, 'x')],
            'sendPhoto'    => [fn (TelegramBot $b) => $b->sendPhoto(1, 'p')],
            'sendDocument' => [fn (TelegramBot $b) => $b->sendDocument(1, 'd')],
            'getMe'        => [fn (TelegramBot $b) => $b->getMe()],
            'request'      => [fn (TelegramBot $b) => $b->request('anything', [])],
        ];
    }

    #[DataProvider('methodProvider')]
    public function test_empty_token_fails_for_every_method_without_http_call(\Closure $call): void
    {
        Http::fake();

        try {
            $call(new TelegramBot(['token' => '']));
            $this->fail('Expected TelegramChannelException');
        } catch (TelegramChannelException $e) {
            $this->assertStringContainsString('TELEGRAM_BOT_TOKEN', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_explicit_false_overrides_true_config_defaults(): void
    {
        config(['telegram.disable_web_page_preview' => true, 'telegram.disable_notification' => true]);
        Http::fake(['*' => Http::response(['ok' => true, 'result' => []])]);

        $bot = new TelegramBot(['token' => 't']);
        $bot->sendMessage(1, TelegramMessage::create('x')->disablePreview(false)->silent(false));

        Http::assertSent(fn ($r) => $r['disable_web_page_preview'] === false && $r['disable_notification'] === false);
    }

    public function test_config_defaults_apply_when_message_does_not_set_flags(): void
    {
        config(['telegram.disable_web_page_preview' => true, 'telegram.disable_notification' => true]);
        Http::fake(['*' => Http::response(['ok' => true, 'result' => []])]);

        $bot = new TelegramBot(['token' => 't']);
        $bot->sendMessage(1, TelegramMessage::create('x'));

        Http::assertSent(fn ($r) => $r['disable_web_page_preview'] === true && $r['disable_notification'] === true);
    }

    public function test_token_is_redacted_from_transport_errors(): void
    {
        Http::fake(function ($request) {
            throw new ConnectionException('cURL error 6: Could not resolve host for ' . $request->url());
        });

        $bot = new TelegramBot(['token' => '123:SECRET']);

        try {
            $bot->getMe();
            $this->fail('Expected TelegramApiException');
        } catch (TelegramApiException $e) {
            $this->assertStringNotContainsString('SECRET', $e->getMessage());
            $this->assertStringContainsString('[REDACTED]', $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
    }

    public function test_token_is_redacted_from_api_error_description(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'error_code' => 404, 'description' => 'Not Found: /bot123:SECRET/getMe'], 404)]);

        try {
            (new TelegramBot(['token' => '123:SECRET']))->getMe();
            $this->fail('Expected TelegramApiException');
        } catch (TelegramApiException $e) {
            $this->assertStringNotContainsString('SECRET', $e->getMessage());
        }
    }
}
