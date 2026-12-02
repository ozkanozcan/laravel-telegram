<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * The minimal membership: the user and the status, for example "member",
 * "administrator", "left" or "kicked".
 */
final readonly class ChatMember
{
    public function __construct(
        public string $status,
        public ?User $user = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: (string) ($data['status'] ?? ''),
            user:   is_array($data['user'] ?? null) ? User::fromArray($data['user']) : null,
        );
    }
}
