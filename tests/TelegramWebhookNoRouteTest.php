<?php

namespace OzkanOzcan\LaravelTelegram\Tests;

use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;
use OzkanOzcan\LaravelTelegram\TelegramServiceProvider;

/**
 * The package never registers a webhook route by itself.
 */
class TelegramWebhookNoRouteTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('telegram.webhook.secret', 'test_secret_123');
    }

    public function test_no_route_exists_unless_the_app_registers_one(): void
    {
        $this->assertFalse(Route::has('telegram.webhook'));

        foreach (Route::getRoutes() as $route) {
            $this->assertStringNotContainsString('telegram', $route->uri());
        }
    }

    public function test_webhook_uri_is_not_found(): void
    {
        $this->call('POST', '/telegram/webhook', [], [], [], [], '{"update_id":1}')->assertNotFound();
    }

    public function test_the_macro_is_available(): void
    {
        $this->assertTrue(\Illuminate\Routing\Router::hasMacro('telegramWebhook'));
    }
}
