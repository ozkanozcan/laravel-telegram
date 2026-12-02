<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * A piece of special text, such as a bot command. Offset and length are in UTF-16 code units.
 */
final readonly class MessageEntity
{
    public function __construct(
        public string $type,
        public int $offset,
        public int $length,
        public ?string $url = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type:   (string) ($data['type'] ?? ''),
            offset: (int) ($data['offset'] ?? 0),
            length: (int) ($data['length'] ?? 0),
            url:    isset($data['url']) ? (string) $data['url'] : null,
        );
    }
}
