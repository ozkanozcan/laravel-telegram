<?php

namespace OzkanOzcan\LaravelTelegram\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramApiException;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramChannelException;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramWebhookException;
use OzkanOzcan\LaravelTelegram\TelegramBot;
use OzkanOzcan\LaravelTelegram\TelegramServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;

class TelegramWebhookApiTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }

    private function bot(array $overrides = []): TelegramBot
    {
        return new TelegramBot(array_merge([
            'token'   => 'test_token_123',
            'api_url' => 'https://api.telegram.org',
            'retry'   => ['times' => 0, 'sleep_ms' => 0],
        ], $overrides));
    }

    private function fakeOk(mixed $result = true): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'result' => $result], 200)]);
    }

    private function assertSent(string $method, array $payload): void
    {
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($method, $payload) {
            return $request->url() === "https://api.telegram.org/bottest_token_123/{$method}"
                && $request->data() === $payload;
        });
    }

    public function test_set_webhook_sends_only_the_url_by_default(): void
    {
        $this->fakeOk();

        $this->assertTrue($this->bot()->setWebhook('https://example.com/hook'));
        $this->assertSent('setWebhook', ['url' => 'https://example.com/hook']);
    }

    public function test_set_webhook_sends_all_optional_keys(): void
    {
        $this->fakeOk();

        $result = $this->bot()->setWebhook(
            'https://example.com/hook',
            'abc_DEF-123',
            ['message', 'callback_query'],
            40,
            true,
            '203.0.113.7'
        );

        $this->assertTrue($result);
        $this->assertSent('setWebhook', [
            'url'                  => 'https://example.com/hook',
            'secret_token'         => 'abc_DEF-123',
            'allowed_updates'      => ['message', 'callback_query'],
            'max_connections'      => 40,
            'drop_pending_updates' => true,
            'ip_address'           => '203.0.113.7',
        ]);
    }

    public function test_set_webhook_falls_back_to_the_configured_secret(): void
    {
        $this->fakeOk();

        $this->bot(['webhook' => ['secret' => 'configured_secret']])->setWebhook('https://example.com/hook');

        $this->assertSent('setWebhook', ['url' => 'https://example.com/hook', 'secret_token' => 'configured_secret']);
    }

    public function test_explicit_secret_overrides_the_configured_one(): void
    {
        $this->fakeOk();

        $this->bot(['webhook' => ['secret' => 'configured_secret']])
            ->setWebhook('https://example.com/hook', 'explicit_secret');

        $this->assertSent('setWebhook', ['url' => 'https://example.com/hook', 'secret_token' => 'explicit_secret']);
    }

    public function test_explicit_empty_secret_omits_the_secret(): void
    {
        $this->fakeOk();

        $this->bot(['webhook' => ['secret' => 'configured_secret']])->setWebhook('https://example.com/hook', '');

        $this->assertSent('setWebhook', ['url' => 'https://example.com/hook']);
    }

    public function test_set_webhook_sends_max_connections_but_not_false_or_empty_flags(): void
    {
        $this->fakeOk();

        $this->bot()->setWebhook('https://example.com/hook', null, [], 1, false, '');

        $this->assertSent('setWebhook', ['url' => 'https://example.com/hook', 'max_connections' => 1]);
    }

    #[DataProvider('invalidSetWebhookArguments')]
    public function test_set_webhook_validation_fails_before_any_request(array $arguments, string $message): void
    {
        Http::fake();

        try {
            $this->bot()->setWebhook(...$arguments);
            $this->fail('Expected TelegramWebhookException');
        } catch (TelegramWebhookException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public static function invalidSetWebhookArguments(): array
    {
        return [
            'empty url'          => [['url' => ''], 'needs an HTTPS URL'],
            'blank url'          => [['url' => "  \t"], 'needs an HTTPS URL'],
            'secret with space'  => [['url' => 'https://e.com', 'secretToken' => 'bad secret'], '1 to 256 characters'],
            'secret with dot'    => [['url' => 'https://e.com', 'secretToken' => 'bad.secret'], '1 to 256 characters'],
            'secret too long'    => [['url' => 'https://e.com', 'secretToken' => str_repeat('a', 257)], '1 to 256 characters'],
            'secret with newline' => [['url' => 'https://e.com', 'secretToken' => "abc\n"], '1 to 256 characters'],
        ];
    }

    public function test_an_invalid_configured_secret_is_rejected_too(): void
    {
        Http::fake();

        $this->expectException(TelegramWebhookException::class);

        try {
            $this->bot(['webhook' => ['secret' => 'not valid!']])->setWebhook('https://example.com/hook');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_a_256_character_secret_is_accepted(): void
    {
        $this->fakeOk();
        $secret = str_repeat('a', 256);

        $this->bot()->setWebhook('https://example.com/hook', $secret);

        $this->assertSent('setWebhook', ['url' => 'https://example.com/hook', 'secret_token' => $secret]);
    }

    public function test_set_webhook_without_token_throws_channel_exception(): void
    {
        Http::fake();

        $this->expectException(TelegramChannelException::class);

        try {
            $this->bot(['token' => ''])->setWebhook('');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_set_webhook_surfaces_api_errors(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: bad webhook'], 400)]);

        $this->expectException(TelegramApiException::class);

        $this->bot()->setWebhook('http://example.com/hook');
    }

    public function test_delete_webhook_sends_the_drop_flag(): void
    {
        $this->fakeOk();

        $this->assertTrue($this->bot()->deleteWebhook());
        $this->assertSent('deleteWebhook', ['drop_pending_updates' => false]);
    }

    public function test_delete_webhook_can_drop_pending_updates(): void
    {
        $this->fakeOk();

        $this->assertTrue($this->bot()->deleteWebhook(true));
        $this->assertSent('deleteWebhook', ['drop_pending_updates' => true]);
    }

    public function test_delete_webhook_without_token_throws(): void
    {
        Http::fake();

        $this->expectException(TelegramChannelException::class);

        $this->bot(['token' => ''])->deleteWebhook();
    }

    public function test_get_webhook_info_returns_the_result(): void
    {
        $info = [
            'url'                  => 'https://example.com/hook',
            'has_custom_certificate' => false,
            'pending_update_count' => 3,
            'max_connections'      => 40,
            'allowed_updates'      => ['message'],
        ];
        $this->fakeOk($info);

        $this->assertSame($info, $this->bot()->getWebhookInfo());
        $this->assertSent('getWebhookInfo', []);
    }

    public function test_get_webhook_info_without_token_throws(): void
    {
        Http::fake();

        $this->expectException(TelegramChannelException::class);

        $this->bot(['token' => ''])->getWebhookInfo();
    }

    public function test_answer_callback_query_sends_only_the_id_by_default(): void
    {
        $this->fakeOk();

        $this->assertTrue($this->bot()->answerCallbackQuery('cb-1'));
        $this->assertSent('answerCallbackQuery', ['callback_query_id' => 'cb-1']);
    }

    public function test_answer_callback_query_sends_all_optional_keys(): void
    {
        $this->fakeOk();

        $result = $this->bot()->answerCallbackQuery('cb-1', 'Done', true, 'https://example.com', 30);

        $this->assertTrue($result);
        $this->assertSent('answerCallbackQuery', [
            'callback_query_id' => 'cb-1',
            'text'              => 'Done',
            'show_alert'        => true,
            'url'               => 'https://example.com',
            'cache_time'        => 30,
        ]);
    }

    public function test_answer_callback_query_omits_show_alert_when_false(): void
    {
        $this->fakeOk();

        $this->bot()->answerCallbackQuery('cb-1', 'Done', false, null, 0);

        $this->assertSent('answerCallbackQuery', ['callback_query_id' => 'cb-1', 'text' => 'Done', 'cache_time' => 0]);
    }

    public function test_answer_callback_query_rejects_a_blank_id_without_a_request(): void
    {
        Http::fake();

        try {
            $this->bot()->answerCallbackQuery('  ');
            $this->fail('Expected TelegramWebhookException');
        } catch (TelegramWebhookException $e) {
            $this->assertStringContainsString('callback query id', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_answer_callback_query_without_token_throws(): void
    {
        Http::fake();

        $this->expectException(TelegramChannelException::class);

        $this->bot(['token' => ''])->answerCallbackQuery('cb-1');
    }
}
