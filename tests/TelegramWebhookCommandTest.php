<?php

namespace OzkanOzcan\LaravelTelegram\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;
use OzkanOzcan\LaravelTelegram\TelegramServiceProvider;

class TelegramWebhookCommandTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('telegram.token', 'test_token_123');
        $app['config']->set('telegram.api_url', 'https://api.telegram.org');
        $app['config']->set('telegram.retry.times', 0);
        $app['config']->set('telegram.retry.sleep_ms', 0);
        $app['config']->set('telegram.webhook.secret', 'cmd_secret_123');
    }

    private function fakeOk(mixed $result = true): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'result' => $result], 200)]);
    }

    private function assertRequest(string $method, array $payload): void
    {
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->url() === "https://api.telegram.org/bottest_token_123/{$method}"
            && $r->data() === $payload);
    }

    public function test_set_with_url_option(): void
    {
        $this->fakeOk();

        $this->artisan('telegram:webhook', ['action' => 'set', '--url' => 'https://example.com/hook'])
            ->expectsOutputToContain('Webhook set to [https://example.com/hook]')
            ->assertExitCode(0);

        $this->assertRequest('setWebhook', ['url' => 'https://example.com/hook', 'secret_token' => 'cmd_secret_123']);
    }

    public function test_set_with_all_options(): void
    {
        $this->fakeOk();

        $this->artisan('telegram:webhook', [
            'action'            => 'set',
            '--url'             => 'https://example.com/hook',
            '--allowed'         => ['message', 'callback_query'],
            '--max-connections' => '10',
            '--drop-pending'    => true,
        ])->assertExitCode(0);

        $this->assertRequest('setWebhook', [
            'url'                  => 'https://example.com/hook',
            'secret_token'         => 'cmd_secret_123',
            'allowed_updates'      => ['message', 'callback_query'],
            'max_connections'      => 10,
            'drop_pending_updates' => true,
        ]);
    }

    public function test_set_uses_the_named_route_by_default(): void
    {
        $this->fakeOk();
        Route::telegramWebhook('api/telegram/webhook');
        app('router')->getRoutes()->refreshNameLookups();

        $this->artisan('telegram:webhook', ['action' => 'set'])->assertExitCode(0);

        $this->assertRequest('setWebhook', ['url' => 'http://localhost/api/telegram/webhook', 'secret_token' => 'cmd_secret_123']);
    }

    public function test_set_refuses_without_a_secret(): void
    {
        config()->set('telegram.webhook.secret', '');
        Http::fake();

        $this->artisan('telegram:webhook', ['action' => 'set', '--url' => 'https://example.com/hook'])
            ->expectsOutputToContain('TELEGRAM_WEBHOOK_SECRET')
            ->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_set_without_url_and_route_fails(): void
    {
        Http::fake();

        $this->artisan('telegram:webhook', ['action' => 'set'])
            ->expectsOutputToContain('No webhook URL')
            ->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_set_never_prints_the_secret(): void
    {
        $this->fakeOk();

        $this->artisan('telegram:webhook', ['action' => 'set', '--url' => 'https://example.com/hook'])
            ->doesntExpectOutputToContain('cmd_secret_123')
            ->assertExitCode(0);
    }

    public function test_set_reports_api_errors(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: HTTPS url must be provided'], 400)]);

        $this->artisan('telegram:webhook', ['action' => 'set', '--url' => 'http://example.com/hook'])
            ->expectsOutputToContain('HTTPS url must be provided')
            ->assertExitCode(1);
    }

    public function test_set_reports_an_invalid_configured_secret(): void
    {
        config()->set('telegram.webhook.secret', 'not valid!');
        Http::fake();

        $this->artisan('telegram:webhook', ['action' => 'set', '--url' => 'https://example.com/hook'])
            ->expectsOutputToContain('1 to 256 characters')
            ->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_delete(): void
    {
        $this->fakeOk();

        $this->artisan('telegram:webhook', ['action' => 'delete'])
            ->expectsOutputToContain('Webhook deleted')
            ->assertExitCode(0);

        $this->assertRequest('deleteWebhook', ['drop_pending_updates' => false]);
    }

    public function test_delete_with_drop_pending(): void
    {
        $this->fakeOk();

        $this->artisan('telegram:webhook', ['action' => 'delete', '--drop-pending' => true])->assertExitCode(0);

        $this->assertRequest('deleteWebhook', ['drop_pending_updates' => true]);
    }

    public function test_info(): void
    {
        $this->fakeOk([
            'url'                  => 'https://example.com/hook',
            'pending_update_count' => 4,
            'last_error_message'   => 'Connection timed out',
            'max_connections'      => 40,
            'allowed_updates'      => ['message', 'callback_query'],
        ]);

        $this->artisan('telegram:webhook', ['action' => 'info'])
            ->expectsOutputToContain('https://example.com/hook')
            ->expectsOutputToContain('Connection timed out')
            ->expectsOutputToContain('message, callback_query')
            ->assertExitCode(0);

        $this->assertRequest('getWebhookInfo', []);
    }

    public function test_info_without_a_webhook(): void
    {
        $this->fakeOk(['url' => '', 'pending_update_count' => 0]);

        $this->artisan('telegram:webhook', ['action' => 'info'])
            ->expectsOutputToContain('not set')
            ->assertExitCode(0);
    }

    public function test_info_reports_api_errors(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'error_code' => 401, 'description' => 'Unauthorized'], 401)]);

        $this->artisan('telegram:webhook', ['action' => 'info'])
            ->expectsOutputToContain('Unauthorized')
            ->assertExitCode(1);
    }

    public function test_unknown_action(): void
    {
        Http::fake();

        $this->artisan('telegram:webhook', ['action' => 'bogus'])
            ->expectsOutputToContain('Unknown action [bogus]')
            ->assertExitCode(1);

        Http::assertNothingSent();
    }
}
