<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * A Telegram user or bot.
 */
final readonly class User
{
    public function __construct(
        public int $id,
        public bool $isBot,
        public string $firstName,
        public ?string $lastName = null,
        public ?string $username = null,
        public ?string $languageCode = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id:           (int) ($data['id'] ?? 0),
            isBot:        (bool) ($data['is_bot'] ?? false),
            firstName:    (string) ($data['first_name'] ?? ''),
            lastName:     isset($data['last_name']) ? (string) $data['last_name'] : null,
            username:     isset($data['username']) ? (string) $data['username'] : null,
            languageCode: isset($data['language_code']) ? (string) $data['language_code'] : null,
        );
    }
}
