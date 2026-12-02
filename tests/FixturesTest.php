<?php

namespace OzkanOzcan\LaravelTelegram\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramApiException;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramChannelException;
use OzkanOzcan\LaravelTelegram\TelegramBot;
use OzkanOzcan\LaravelTelegram\TelegramChannel;
use OzkanOzcan\LaravelTelegram\TelegramMessage;
use OzkanOzcan\LaravelTelegram\TelegramServiceProvider;

/**
 * Request URLs, payloads, errors and retries, driven by fixtures/telegram.json,
 * which the Rust crate (laravel-telegram) runs too.
 */
class FixturesTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }

    private function fixture(): array
    {
        return json_decode(file_get_contents(__DIR__ . '/../fixtures/telegram.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    private function cases(string $name): array
    {
        return $this->fixture()[$name];
    }

    /** Recursively sort object keys so JSON comparison ignores key order but keeps types and list order. */
    private function canonical(mixed $value): string
    {
        $sort = function (mixed $v) use (&$sort) {
            if (! is_array($v)) {
                return $v;
            }

            $v = array_map($sort, $v);

            if (! array_is_list($v)) {
                ksort($v);
            }

            return $v;
        };

        return json_encode($sort($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function bot(array $overrides = []): TelegramBot
    {
        return new TelegramBot(array_merge([
            'token' => $this->fixture()['token'],
            'api_url' => 'https://api.telegram.org',
            'retry' => ['times' => 0, 'sleep_ms' => 0],
        ], $overrides));
    }

    private function message(array $ops): TelegramMessage
    {
        $message = TelegramMessage::create('');

        foreach ($ops as $op) {
            $message = match ($op['op']) {
                'text' => $message->text($op['value']),
                'content' => $message->content($op['value']),
                'html' => $message->html(),
                'markdown' => $message->markdown(),
                'markdown_v2' => $message->markdownV2(),
                'parse_mode' => $message->parseMode($op['value']),
                'disable_preview' => $message->disablePreview($op['value'] ?? true),
                'silent' => $message->silent($op['value'] ?? true),
                'to' => $message->to($op['value']),
                'button' => $message->button($op['text'], $op['url']),
                'callback_button' => $message->callbackButton($op['text'], $op['data']),
                'button_row' => $message->buttonRow($op['buttons']),
            };
        }

        return $message;
    }

    /** @return list<Request> */
    private function sent(): array
    {
        return Http::recorded()->map(fn ($pair) => $pair[0])->values()->all();
    }

    public function test_request_urls(): void
    {
        foreach ($this->cases('request_urls') as $case) {
            Http::fake(['*' => Http::response(['ok' => true, 'result' => []])]);

            $overrides = ['token' => $case['token']];

            if ($case['api_url'] !== null) {
                $overrides['api_url'] = $case['api_url'];
            } else {
                unset($overrides['api_url']);
            }

            $bot = new TelegramBot(array_merge(['retry' => ['times' => 0, 'sleep_ms' => 0]], $overrides));
            $bot->request($case['method'], []);

            $requests = $this->sent();

            $this->assertCount(1, $requests, $case['id']);
            $this->assertSame($case['expected_url'], $requests[0]->url(), $case['id']);
            $this->assertSame('POST', $requests[0]->method(), $case['id']);

            Http::swap(new \Illuminate\Http\Client\Factory());
        }
    }

    public function test_message_serialization(): void
    {
        foreach ($this->cases('message_serialization') as $case) {
            $message = $this->message($case['ops']);

            $this->assertSame($this->canonical($case['expected_payload']), $this->canonical($message->toArray()), $case['id']);

            $expectedChat = $case['expected_chat_id'];

            $this->assertSame(
                $expectedChat === null ? null : (string) $expectedChat,
                $message->getChatId() === null ? null : (string) $message->getChatId(),
                $case['id']
            );
        }
    }

    public function test_send_message_payloads(): void
    {
        foreach ($this->cases('send_message') as $case) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

            config([
                'telegram.parse_mode' => $case['config']['parse_mode'],
                'telegram.disable_web_page_preview' => $case['config']['disable_web_page_preview'],
                'telegram.disable_notification' => $case['config']['disable_notification'],
            ]);

            $message = is_string($case['message']) ? $case['message'] : $this->message($case['message']['ops']);

            $this->bot()->sendMessage($case['chat_id'], $message);

            $requests = $this->sent();

            $this->assertCount(1, $requests, $case['id']);
            $this->assertSame(
                $this->canonical($case['expected_body']),
                $this->canonical(json_decode($requests[0]->body(), true)),
                $case['id']
            );
        }
    }

    public function test_media_payloads(): void
    {
        foreach ($this->cases('media') as $case) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

            $defaults = $case['config'] ?? [];

            config([
                'telegram.parse_mode' => $defaults['parse_mode'] ?? null,
                'telegram.disable_web_page_preview' => $defaults['disable_web_page_preview'] ?? false,
                'telegram.disable_notification' => $defaults['disable_notification'] ?? false,
            ]);

            $bot = $this->bot();

            match ($case['method']) {
                'sendPhoto' => $bot->sendPhoto($case['chat_id'], $case['media'], $case['extras']),
                'sendDocument' => $bot->sendDocument($case['chat_id'], $case['media'], $case['extras']),
            };

            $requests = $this->sent();

            $this->assertCount(1, $requests, $case['id']);
            $this->assertSame(
                'https://api.telegram.org/bot' . $this->fixture()['token'] . '/' . $case['method'],
                $requests[0]->url(),
                $case['id']
            );
            $this->assertSame(
                $this->canonical($case['expected_body']),
                $this->canonical(json_decode($requests[0]->body(), true)),
                $case['id']
            );
        }
    }

    public function test_missing_token_errors(): void
    {
        foreach ($this->cases('missing_token') as $case) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake();

            $bot = $this->bot(['token' => '']);

            try {
                match ($case['call']) {
                    'send_message' => $bot->sendMessage(1, TelegramMessage::create('x')),
                    'send_message_plain' => $bot->sendMessage(1, 'x'),
                    'send_photo' => $bot->sendPhoto(1, 'p'),
                    'send_document' => $bot->sendDocument(1, 'd'),
                    'get_me' => $bot->getMe(),
                    'request' => $bot->request('getUpdates', []),
                };

                $this->fail($case['id'] . ' should throw');
            } catch (TelegramChannelException $e) {
                $this->assertStringContainsString($case['expected_message_contains'], $e->getMessage(), $case['id']);
            }

            $this->assertCount($case['expected_requests'], $this->sent(), $case['id']);
        }
    }

    public function test_responses_errors_and_retries(): void
    {
        foreach ($this->cases('responses') as $case) {
            Http::swap(new \Illuminate\Http\Client\Factory());

            $sequence = Http::sequence();

            foreach ($case['sequence'] as $step) {
                $sequence->push($step['body'], $step['status']);
            }

            Http::fake(['*' => $sequence]);

            $bot = $this->bot(['retry' => ['times' => $case['retry_times'], 'sleep_ms' => 0]]);
            $expected = $case['expected'];

            try {
                $result = $bot->request('sendMessage', ['chat_id' => 1, 'text' => 'x']);

                $this->assertTrue($expected['ok'] ?? false, $case['id'] . ' should fail');
                $this->assertSame($this->canonical($expected['result']), $this->canonical($result), $case['id']);
            } catch (TelegramApiException $e) {
                $this->assertArrayHasKey('error', $expected, $case['id'] . ' should succeed');

                $error = $expected['error'];

                $this->assertSame($error['code'], $e->getTelegramErrorCode(), $case['id']);
                $this->assertSame($error['description'], $e->getTelegramDescription(), $case['id']);
                $this->assertSame($error['message'], $e->getMessage(), $case['id']);
                $this->assertSame($error['rate_limit'], $e->isRateLimit(), $case['id']);
                $this->assertSame($error['bot_blocked'], $e->isBotBlocked(), $case['id']);
                $this->assertSame($error['bad_request'], $e->isBadRequest(), $case['id']);
            }

            $this->assertCount($case['expected_requests'], $this->sent(), $case['id']);
        }
    }

    public function test_chat_id_resolution(): void
    {
        foreach ($this->cases('chat_id_resolution') as $case) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

            config([
                'telegram.chat_id' => $case['config_chat_id'] ?? '',
                'telegram.parse_mode' => null,
            ]);

            $message = TelegramMessage::create('x');

            if ($case['message_to'] !== null) {
                $message->to($case['message_to']);
            }

            $notifiable = new class ($case['route']) {
                public function __construct(private readonly string|int|null $route) {}

                public function routeNotificationFor(string $channel, $notification = null): string|int|null
                {
                    return $this->route;
                }
            };
            $notification = new class ($message) {
                public function __construct(private readonly TelegramMessage $message) {}

                public function toTelegram($notifiable): TelegramMessage
                {
                    return $this->message;
                }
            };

            $channel = new TelegramChannel($this->bot());

            if ($case['expected_error'] === 'missing_chat_id') {
                try {
                    $channel->send($notifiable, $notification);
                    $this->fail($case['id'] . ' should throw');
                } catch (TelegramChannelException $e) {
                    $this->assertStringContainsString('chat_id', $e->getMessage(), $case['id']);
                }

                $this->assertCount(0, $this->sent(), $case['id']);

                continue;
            }

            $channel->send($notifiable, $notification);

            $requests = $this->sent();

            $this->assertCount(1, $requests, $case['id']);
            $this->assertSame($case['expected_chat_id'], (string) json_decode($requests[0]->body(), true)['chat_id'], $case['id']);
        }
    }
}
