<?php

namespace OzkanOzcan\LaravelTelegram;

/**
 * Fluent builder for a Telegram sendMessage payload.
 *
 * Usage:
 *   TelegramMessage::create('Hello <b>World</b>')
 *       ->parseMode('HTML')
 *       ->button('Visit Site', 'https://example.com')
 *       ->disablePreview();
 */
class TelegramMessage
{
    /** @var string|null */
    protected ?string $text = null;

    /** @var string|null HTML | Markdown | MarkdownV2 */
    protected ?string $parseMode = null;

    /** @var bool|null null = not set (config default applies) */
    protected ?bool $disableWebPagePreview = null;

    /** @var bool|null null = not set (config default applies) */
    protected ?bool $disableNotification = null;

    /** @var string|int|null */
    protected string|int|null $chatId = null;

    /** @var array<int, array<int, array{text: string, url?: string, callback_data?: string}>> */
    protected array $inlineKeyboard = [];

    /**
     * Create a new TelegramMessage instance.
     */
    public static function create(string $text = ''): self
    {
        return (new self())->text($text);
    }

    /**
     * Set the message text.
     */
    public function text(string $text): self
    {
        $this->text = $text;

        return $this;
    }

    /**
     * Set the message text (alias).
     */
    public function content(string $text): self
    {
        return $this->text($text);
    }

    /**
     * Set parse mode. Options: HTML, Markdown, MarkdownV2
     */
    public function parseMode(string $mode): self
    {
        $this->parseMode = $mode;

        return $this;
    }

    /**
     * Use HTML parse mode.
     */
    public function html(): self
    {
        return $this->parseMode('HTML');
    }

    /**
     * Use Markdown parse mode.
     */
    public function markdown(): self
    {
        return $this->parseMode('Markdown');
    }

    /**
     * Use MarkdownV2 parse mode.
     */
    public function markdownV2(): self
    {
        return $this->parseMode('MarkdownV2');
    }

    /**
     * Disable link previews in this message.
     */
    public function disablePreview(bool $disable = true): self
    {
        $this->disableWebPagePreview = $disable;

        return $this;
    }

    /**
     * Send this message silently (no notification sound).
     */
    public function silent(bool $silent = true): self
    {
        $this->disableNotification = $silent;

        return $this;
    }

    /**
     * Override the recipient chat ID for this message.
     *
     * @param  string|int  $chatId
     */
    public function to(string|int $chatId): self
    {
        $this->chatId = $chatId;

        return $this;
    }

    /**
     * Add a URL inline button in a new row.
     */
    public function button(string $text, string $url): self
    {
        $this->inlineKeyboard[] = [['text' => $text, 'url' => $url]];

        return $this;
    }

    /**
     * Add a callback data inline button in a new row.
     */
    public function callbackButton(string $text, string $callbackData): self
    {
        $this->inlineKeyboard[] = [['text' => $text, 'callback_data' => $callbackData]];

        return $this;
    }

    /**
     * Add multiple buttons in a single row.
     *
     * @param  array<array{text: string, url?: string, callback_data?: string}>  $buttons
     */
    public function buttonRow(array $buttons): self
    {
        $this->inlineKeyboard[] = $buttons;

        return $this;
    }

    /**
     * Get the chat_id override (null = use default).
     */
    public function getChatId(): string|int|null
    {
        return $this->chatId;
    }

    /**
     * Build the Telegram API payload array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'text' => $this->text ?? '',
        ];

        if ($this->parseMode !== null) {
            $payload['parse_mode'] = $this->parseMode;
        }

        if ($this->disableWebPagePreview !== null) {
            $payload['disable_web_page_preview'] = $this->disableWebPagePreview;
        }

        if ($this->disableNotification !== null) {
            $payload['disable_notification'] = $this->disableNotification;
        }

        if (! empty($this->inlineKeyboard)) {
            $payload['reply_markup'] = [
                'inline_keyboard' => $this->inlineKeyboard,
            ];
        }

        return $payload;
    }

    /**
     * Get the message text.
     */
    public function getText(): ?string
    {
        return $this->text;
    }
}
