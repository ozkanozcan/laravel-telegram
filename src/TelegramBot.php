<?php

namespace OzcanTeknoloji\LaravelTelegram;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use OzcanTeknoloji\LaravelTelegram\Exceptions\TelegramApiException;
use OzcanTeknoloji\LaravelTelegram\Exceptions\TelegramChannelException;

class TelegramBot
{
    protected string $token;

    protected string $apiUrl;

    protected int $timeout;

    protected int $connectTimeout;

    protected int $retryTimes;

    protected int $retrySleepMs;

    protected ?string $proxy;

    protected bool $logging;

    public function __construct(array $config = [])
    {
        $this->token          = $config['token'] ?? '';
        $this->apiUrl         = rtrim($config['api_url'] ?? 'https://api.telegram.org/bot', '/');
        $this->timeout        = (int) ($config['timeout'] ?? 30);
        $this->connectTimeout = (int) ($config['connect_timeout'] ?? 10);
        $this->retryTimes     = (int) ($config['retry']['times'] ?? 3);
        $this->retrySleepMs   = (int) ($config['retry']['sleep_ms'] ?? 1000);
        $this->proxy          = $config['proxy'] ?? null;
        $this->logging        = (bool) ($config['logging'] ?? false);
    }

    /**
     * Send a text message to the given chat.
     *
     * @param  string|int  $chatId
     * @param  string|TelegramMessage  $message
     * @return array<string, mixed>
     *
     * @throws TelegramChannelException
     * @throws TelegramApiException
     */
    public function sendMessage(string|int $chatId, string|TelegramMessage $message): array
    {
        if (empty($this->token)) {
            throw TelegramChannelException::missingToken();
        }

        $payload = $message instanceof TelegramMessage
            ? $message->toArray()
            : ['text' => $message];

        $payload['chat_id'] = $chatId;

        // Apply global defaults for keys not already set by the message builder
        if (! isset($payload['parse_mode'])) {
            $default = config('telegram.parse_mode');
            if ($default) {
                $payload['parse_mode'] = $default;
            }
        }

        if (! isset($payload['disable_web_page_preview']) && config('telegram.disable_web_page_preview')) {
            $payload['disable_web_page_preview'] = true;
        }

        if (! isset($payload['disable_notification']) && config('telegram.disable_notification')) {
            $payload['disable_notification'] = true;
        }

        if ($this->logging) {
            Log::debug('[LaravelTelegram] Sending message', [
                'chat_id' => $chatId,
                'text'    => $payload['text'] ?? '',
            ]);
        }

        return $this->request('sendMessage', $payload);
    }

    /**
     * Send a photo with an optional caption.
     *
     * @param  string|int  $chatId
     * @param  string  $photo  URL or file_id
     * @param  array<string, mixed>  $extras
     * @return array<string, mixed>
     */
    public function sendPhoto(string|int $chatId, string $photo, array $extras = []): array
    {
        return $this->request('sendPhoto', array_merge(['chat_id' => $chatId, 'photo' => $photo], $extras));
    }

    /**
     * Send a document.
     *
     * @param  string|int  $chatId
     * @param  string  $document  URL or file_id
     * @param  array<string, mixed>  $extras
     * @return array<string, mixed>
     */
    public function sendDocument(string|int $chatId, string $document, array $extras = []): array
    {
        return $this->request('sendDocument', array_merge(['chat_id' => $chatId, 'document' => $document], $extras));
    }

    /**
     * Get basic information about the bot.
     *
     * @return array<string, mixed>
     */
    public function getMe(): array
    {
        return $this->request('getMe', []);
    }

    /**
     * Make a raw request to any Telegram Bot API method.
     *
     * @param  string  $method  Telegram API method name (e.g. "sendMessage")
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     *
     * @throws TelegramApiException
     */
    public function request(string $method, array $params): array
    {
        $url     = "{$this->apiUrl}{$this->token}/{$method}";
        $attempt = 0;

        do {
            $http = Http::timeout($this->timeout)
                ->connectTimeout($this->connectTimeout);

            if ($this->proxy) {
                $http = $http->withOptions(['proxy' => $this->proxy]);
            }

            $response = $http->post($url, $params);
            $body     = $response->json();

            if ($response->successful() && ($body['ok'] ?? false)) {
                return $body['result'] ?? $body;
            }

            $errorCode   = (int) ($body['error_code'] ?? $response->status());
            $description = (string) ($body['description'] ?? 'Unknown Telegram API error');

            // Retry on rate limit (HTTP 429)
            if ($errorCode === 429 && $attempt < $this->retryTimes) {
                $retryAfter = (int) ($body['parameters']['retry_after'] ?? ($this->retrySleepMs / 1000));
                usleep($retryAfter * 1_000_000);
                $attempt++;

                continue;
            }

            throw new TelegramApiException($description, $errorCode);
        } while ($attempt <= $this->retryTimes);

        throw new TelegramApiException('Max retry attempts reached.', 429);
    }
}
