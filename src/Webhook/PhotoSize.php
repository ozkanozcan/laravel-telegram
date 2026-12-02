<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * One size of a photo.
 */
final readonly class PhotoSize
{
    public function __construct(
        public string $fileId,
        public string $fileUniqueId,
        public int $width,
        public int $height,
        public ?int $fileSize = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            fileId:       (string) ($data['file_id'] ?? ''),
            fileUniqueId: (string) ($data['file_unique_id'] ?? ''),
            width:        (int) ($data['width'] ?? 0),
            height:       (int) ($data['height'] ?? 0),
            fileSize:     isset($data['file_size']) ? (int) $data['file_size'] : null,
        );
    }
}
