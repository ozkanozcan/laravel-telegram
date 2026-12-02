<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * A general file.
 */
final readonly class Document
{
    public function __construct(
        public string $fileId,
        public string $fileUniqueId,
        public ?string $fileName = null,
        public ?string $mimeType = null,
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
            fileName:     isset($data['file_name']) ? (string) $data['file_name'] : null,
            mimeType:     isset($data['mime_type']) ? (string) $data['mime_type'] : null,
            fileSize:     isset($data['file_size']) ? (int) $data['file_size'] : null,
        );
    }
}
