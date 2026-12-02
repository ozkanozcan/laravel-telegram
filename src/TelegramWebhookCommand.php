<?php

namespace OzkanOzcan\LaravelTelegram;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

class TelegramWebhookCommand extends Command
{
    protected $signature = 'telegram:webhook
                            {action : set, delete or info}
                            {--url= : Webhook URL for "set" (default: the telegram.webhook named route, if registered)}
                            {--allowed=* : Update types to receive, e.g. --allowed=message --allowed=callback_query}
                            {--max-connections= : Maximum simultaneous connections (1-100)}
                            {--drop-pending : Drop pending updates (set and delete)}';

    protected $description = 'Set, delete or show the Telegram webhook';

    public function handle(TelegramBot $bot): int
    {
        return match ($this->argument('action')) {
            'set'    => $this->setWebhook($bot),
            'delete' => $this->deleteWebhook($bot),
            'info'   => $this->webhookInfo($bot),
            default  => $this->unknownAction(),
        };
    }

    protected function setWebhook(TelegramBot $bot): int
    {
        $secret = (string) config('telegram.webhook.secret', '');

        if ($secret === '') {
            $this->components->error(
                'The webhook secret is not configured. Set TELEGRAM_WEBHOOK_SECRET in your .env file ' .
                '(for example the output of `openssl rand -hex 32`).'
            );

            return self::FAILURE;
        }

        $url = trim((string) $this->option('url'));

        if ($url === '' && Route::has('telegram.webhook')) {
            $url = route('telegram.webhook');
        }

        if ($url === '') {
            $this->components->error(
                'No webhook URL. Pass --url=https://example.com/telegram/webhook or register ' .
                'Route::telegramWebhook() in your routes file.'
            );

            return self::FAILURE;
        }

        $maxConnections = $this->option('max-connections');

        try {
            $bot->setWebhook(
                url:                $url,
                secretToken:        $secret,
                allowedUpdates:     array_values(array_filter((array) $this->option('allowed'))),
                maxConnections:     $maxConnections !== null && $maxConnections !== '' ? (int) $maxConnections : null,
                dropPendingUpdates: (bool) $this->option('drop-pending'),
            );
            $this->components->info("Webhook set to [{$url}].");
        } catch (\Throwable $e) {
            $this->components->error('Failed to set the webhook: ' . $e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    protected function deleteWebhook(TelegramBot $bot): int
    {
        try {
            $bot->deleteWebhook((bool) $this->option('drop-pending'));
            $this->components->info('Webhook deleted.');
        } catch (\Throwable $e) {
            $this->components->error('Failed to delete the webhook: ' . $e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    protected function webhookInfo(TelegramBot $bot): int
    {
        try {
            $info = $bot->getWebhookInfo();
        } catch (\Throwable $e) {
            $this->components->error('Failed to get the webhook info: ' . $e->getMessage());

            return self::FAILURE;
        }

        $url = (string) ($info['url'] ?? '');

        $this->line('');
        $this->components->twoColumnDetail('URL', $url !== '' ? $url : 'not set');
        $this->components->twoColumnDetail('Pending updates', (string) ($info['pending_update_count'] ?? 0));
        $this->components->twoColumnDetail('Last error', (string) ($info['last_error_message'] ?? '-') ?: '-');
        $this->components->twoColumnDetail('Max connections', (string) ($info['max_connections'] ?? '-'));
        $this->components->twoColumnDetail('Allowed updates', implode(', ', (array) ($info['allowed_updates'] ?? [])) ?: 'all');
        $this->line('');

        return self::SUCCESS;
    }

    protected function unknownAction(): int
    {
        $this->components->error(
            'Unknown action [' . $this->argument('action') . ']. Use set, delete or info.'
        );

        return self::FAILURE;
    }
}
