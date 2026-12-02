<?php

namespace OzkanOzcan\LaravelTelegram;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use OzkanOzcan\LaravelTelegram\Http\Controllers\TelegramWebhookController;
use OzkanOzcan\LaravelTelegram\Http\Middleware\VerifyTelegramWebhook;

class TelegramServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/telegram.php',
            'telegram'
        );

        $this->app->singleton(TelegramBot::class, function ($app) {
            return new TelegramBot($app['config']['telegram']);
        });

        $this->app->singleton(TelegramChannel::class, function ($app) {
            return new TelegramChannel($app->make(TelegramBot::class));
        });

        // Allow resolving via alias
        $this->app->alias(TelegramBot::class, 'telegram');
    }

    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/../config/telegram.php' => config_path('telegram.php'),
        ], 'telegram-config');

        // Publish language files
        $this->publishes([
            __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/telegram'),
        ], 'telegram-lang');

        // Load package translations (vendor override supported)
        $this->loadTranslationsFrom(
            __DIR__ . '/../resources/lang',
            'telegram'
        );

        // Route::telegramWebhook() macro. Only a macro is registered here; the
        // package never registers a route itself, the application opts in.
        if ($this->app->bound('router') && ! Router::hasMacro('telegramWebhook')) {
            Router::macro('telegramWebhook', function (string $uri = 'telegram/webhook'): Route {
                /** @var Router $this */
                return $this->post($uri, TelegramWebhookController::class)
                    ->middleware(VerifyTelegramWebhook::class)
                    ->withoutMiddleware([
                        // Class names differ across Laravel versions; unknown names are harmless
                        'Illuminate\Foundation\Http\Middleware\PreventRequestForgery',
                        'Illuminate\Foundation\Http\Middleware\ValidateCsrfToken',
                        'Illuminate\Foundation\Http\Middleware\VerifyCsrfToken',
                    ])
                    ->name('telegram.webhook');
            });
        }

        // Register Artisan command
        if ($this->app->runningInConsole()) {
            $this->commands([
                TelegramTestCommand::class,
                TelegramWebhookCommand::class,
            ]);
        }
    }
}
