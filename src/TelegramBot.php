<?php

namespace OzkanOzcan\LaravelTelegram;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramApiException;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramChannelException;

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
        $this->apiUrl         = self::normalizeApiUrl((string) ($config['api_url'] ?? ''));
        $this->timeout        = (int) ($config['timeout'] ?? 30);
        $this->connectTimeout = (int) ($config['connect_timeout'] ?? 10);
        $this->retryTimes     = (int) ($config['retry']['times'] ?? 3);
        $this->retrySleepMs   = (int) ($config['retry']['sleep_ms'] ?? 1000);
        $this->proxy          = $config['proxy'] ?? null;
        $this->logging        = (bool) ($config['logging'] ?? false);
    }

    /**
     * Normalize the configured base URL to the server root (no trailing slash,
     * no trailing "/bot"), so that both "https://api.telegram.org" and the legacy
     * "https://api.telegram.org/bot" produce ".../bot<TOKEN>/<method>".
     */
    protected static function normalizeApiUrl(string $url): string
    {
        $url = rtrim(trim($url), '/');

        if ($url === '') {
            return 'https://api.telegram.org';
        }

        if (str_ends_with($url, '/bot')) {
            $url = rtrim(substr($url, 0, -4), '/');
        }

        return $url;
    }

    /**
     * Remove the bot token from any string (error messages, URLs).
     */
    protected function redact(string $text): string
    {
        if ($this->token === '') {
            return $text;
        }

        return str_replace([$this->token, rawurlencode($this->token)], '[REDACTED]', $text);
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
        $this->ensureToken();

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

        // An explicit value on the message (including false) always wins over config
        if (! array_key_exists('disable_web_page_preview', $payload) && config('telegram.disable_web_page_preview')) {
            $payload['disable_web_page_preview'] = true;
        }

        if (! array_key_exists('disable_notification', $payload) && config('telegram.disable_notification')) {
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
     * @return mixed  The "result" field: an array for most methods, but a bare `true` for methods such as deleteMessage
     *
     * @throws TelegramApiException
     */
    public function request(string $method, array $params): mixed
    {
        $this->ensureToken();

        $url = "{$this->apiUrl}/bot{$this->token}/{$method}";

        for ($attempt = 0; $attempt <= $this->retryTimes; $attempt++) {
            $http = Http::timeout($this->timeout)
                ->connectTimeout($this->connectTimeout);

            if ($this->proxy) {
                $http = $http->withOptions(['proxy' => $this->proxy]);
            }

            try {
                $response = $http->post($url, $params);
            } catch (\Throwable $e) {
                // Transport errors can embed the request URL (and thus the token).
                // Do not chain the original exception for the same reason.
                throw new TelegramApiException($this->redact($e->getMessage()), 0);
            }
            $body     = $response->json();

            if ($response->successful() && ($body['ok'] ?? false)) {
                return $body['result'] ?? $body;
            }

            $errorCode   = (int) ($body['error_code'] ?? $response->status());
            $description = $this->redact((string) ($body['description'] ?? 'Unknown Telegram API error'));

            // Retry on rate limit (HTTP 429) unless we've exhausted attempts
            if ($errorCode === 429 && $attempt < $this->retryTimes) {
                // Telegram's retry_after is in seconds; the configured fallback is in milliseconds.
                $waitMs = isset($body['parameters']['retry_after'])
                    ? (int) $body['parameters']['retry_after'] * 1000
                    : $this->retrySleepMs;
                usleep($waitMs * 1000);

                continue;
            }

            throw new TelegramApiException($description, $errorCode);
        }

        throw new TelegramApiException('Max retry attempts reached.', 429);
    }

    protected function ensureToken(): void
    {
        if ($this->token === '') {
            throw TelegramChannelException::missingToken();
        }
    }
}
