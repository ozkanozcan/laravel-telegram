<?php

namespace OzcanTeknoloji\LaravelTelegram;

use Illuminate\Console\Command;

class TelegramTestCommand extends Command
{
    protected $signature = 'telegram:test
                            {--chat_id= : Override the chat_id from config}
                            {--message= : Custom test message}';

    protected $description = 'Send a test message to verify your Telegram bot configuration';

    public function handle(TelegramBot $bot): int
    {
        $this->info('Testing Telegram bot connection...');

        // Step 1: verify token with getMe
        try {
            $me = $bot->getMe();
            $this->line('');
            $this->components->twoColumnDetail('Bot Username', '@' . ($me['username'] ?? 'unknown'));
            $this->components->twoColumnDetail('Bot Name', $me['first_name'] ?? 'unknown');
            $this->components->twoColumnDetail('Bot ID', (string) ($me['id'] ?? 'unknown'));
            $this->line('');
        } catch (\Throwable $e) {
            $this->components->error('Could not connect to Telegram API: ' . $e->getMessage());

            return self::FAILURE;
        }

        // Step 2: send test message
        $chatId  = $this->option('chat_id') ?: config('telegram.chat_id');
        $msgText = $this->option('message')
            ?: '✅ <b>Laravel Telegram Notifier</b>' . PHP_EOL .
               'Your bot is configured correctly and ready to send notifications.';

        if (empty($chatId)) {
            $this->components->warn(
                'No chat_id provided. ' .
                'Set TELEGRAM_CHAT_ID in your .env or pass --chat_id option. ' .
                'Skipping message send.'
            );

            return self::SUCCESS;
        }

        try {
            $message = TelegramMessage::create($msgText)->html();
            $bot->sendMessage($chatId, $message);
            $this->components->info("Test message sent to chat_id [{$chatId}] successfully!");
        } catch (\Throwable $e) {
            $this->components->error('Failed to send test message: ' . $e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
