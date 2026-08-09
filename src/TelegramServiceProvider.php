<?php

namespace OzcanTeknoloji\LaravelTelegram;

use Illuminate\Support\ServiceProvider;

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

        // Register Artisan command
        if ($this->app->runningInConsole()) {
            $this->commands([
                TelegramTestCommand::class,
            ]);
        }
    }
}
