<?php

namespace OzkanOzcan\LaravelTelegram;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramApiException;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramChannelException;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramWebhookException;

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

    protected string $webhookSecret;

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
        $this->webhookSecret  = (string) ($config['webhook']['secret'] ?? '');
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
     * Tell Telegram to post updates to the given HTTPS URL (setWebhook).
     *
     * A null $secretToken falls back to the configured "webhook.secret"; an
     * empty secret is omitted from the request. Telegram sends the secret back
     * in the X-Telegram-Bot-Api-Secret-Token header of every update.
     *
     * @param  string  $url  HTTPS endpoint Telegram posts updates to
     * @param  string|null  $secretToken  1 to 256 characters of A-Z a-z 0-9 _ -
     * @param  array<int, string>  $allowedUpdates  Update types to receive, e.g. ["message", "callback_query"]
     * @param  int|null  $maxConnections  Maximum simultaneous connections, 1 to 100
     * @param  bool  $dropPendingUpdates  Discard the updates queued so far
     * @param  string|null  $ipAddress  Fixed IP for Telegram to use instead of resolving the host
     *
     * @throws TelegramChannelException
     * @throws TelegramWebhookException
     * @throws TelegramApiException
     */
    public function setWebhook(
        string $url,
        ?string $secretToken = null,
        array $allowedUpdates = [],
        ?int $maxConnections = null,
        bool $dropPendingUpdates = false,
        ?string $ipAddress = null
    ): bool {
        $this->ensureToken();

        if (trim($url) === '') {
            throw TelegramWebhookException::missingUrl();
        }

        $secret = $secretToken ?? $this->webhookSecret;

        if ($secret !== '' && ! preg_match('/\A[A-Za-z0-9_-]{1,256}\z/', $secret)) {
            throw TelegramWebhookException::invalidSecret();
        }

        $payload = ['url' => $url];

        if ($secret !== '') {
            $payload['secret_token'] = $secret;
        }

        if ($allowedUpdates !== []) {
            $payload['allowed_updates'] = array_values($allowedUpdates);
        }

        if ($maxConnections !== null) {
            $payload['max_connections'] = $maxConnections;
        }

        if ($dropPendingUpdates) {
            $payload['drop_pending_updates'] = true;
        }

        if ($ipAddress !== null && $ipAddress !== '') {
            $payload['ip_address'] = $ipAddress;
        }

        $this->request('setWebhook', $payload);

        return true;
    }

    /**
     * Remove the webhook (deleteWebhook), for example to go back to long polling.
     *
     * @throws TelegramApiException
     */
    public function deleteWebhook(bool $dropPendingUpdates = false): bool
    {
        $this->request('deleteWebhook', ['drop_pending_updates' => $dropPendingUpdates]);

        return true;
    }

    /**
     * Get the current webhook status (getWebhookInfo).
     *
     * @return array<string, mixed>
     *
     * @throws TelegramApiException
     */
    public function getWebhookInfo(): array
    {
        return $this->request('getWebhookInfo', []);
    }

    /**
     * Answer the press of an inline callback button (answerCallbackQuery).
     * Telegram shows a spinner on the button until it is answered.
     *
     * @param  string  $callbackQueryId  The id of the CallbackQuery being answered
     * @param  string|null  $text  Optional notification, up to 200 characters
     * @param  bool  $showAlert  Show $text as an alert dialog instead of a toast
     * @param  string|null  $url  Optional URL the client opens
     * @param  int|null  $cacheTime  Seconds the client may cache the answer
     *
     * @throws TelegramWebhookException
     * @throws TelegramApiException
     */
    public function answerCallbackQuery(
        string $callbackQueryId,
        ?string $text = null,
        bool $showAlert = false,
        ?string $url = null,
        ?int $cacheTime = null
    ): bool {
        if (trim($callbackQueryId) === '') {
            throw TelegramWebhookException::missingCallbackId();
        }

        $payload = ['callback_query_id' => $callbackQueryId];

        if ($text !== null) {
            $payload['text'] = $text;
        }

        if ($showAlert) {
            $payload['show_alert'] = true;
        }

        if ($url !== null) {
            $payload['url'] = $url;
        }

        if ($cacheTime !== null) {
            $payload['cache_time'] = $cacheTime;
        }

        $this->request('answerCallbackQuery', $payload);

        return true;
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
