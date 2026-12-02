<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * A chat: private, group, supergroup or channel. Groups and channels have negative ids.
 */
final readonly class Chat
{
    public function __construct(
        public int $id,
        public string $type,
        public ?string $title = null,
        public ?string $username = null,
        public ?string $firstName = null,
        public ?string $lastName = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id:        (int) ($data['id'] ?? 0),
            type:      (string) ($data['type'] ?? ''),
            title:     isset($data['title']) ? (string) $data['title'] : null,
            username:  isset($data['username']) ? (string) $data['username'] : null,
            firstName: isset($data['first_name']) ? (string) $data['first_name'] : null,
            lastName:  isset($data['last_name']) ? (string) $data['last_name'] : null,
        );
    }
}
