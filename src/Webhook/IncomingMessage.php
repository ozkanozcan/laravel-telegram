<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * A message received from Telegram (the Bot API Message object). Named so to
 * keep it apart from TelegramMessage, the outgoing message builder.
 */
final readonly class IncomingMessage
{
    /**
     * @param  array<int, MessageEntity>  $entities
     * @param  array<int, PhotoSize>  $photo
     */
    public function __construct(
        public int $messageId,
        public ?User $from = null,
        public ?Chat $chat = null,
        public int $date = 0,
        public ?string $text = null,
        public ?string $caption = null,
        public array $entities = [],
        public array $photo = [],
        public ?Document $document = null,
        public ?IncomingMessage $replyToMessage = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $entities = [];
        foreach (is_array($data['entities'] ?? null) ? $data['entities'] : [] as $entity) {
            if (is_array($entity)) {
                $entities[] = MessageEntity::fromArray($entity);
            }
        }

        $photo = [];
        foreach (is_array($data['photo'] ?? null) ? $data['photo'] : [] as $size) {
            if (is_array($size)) {
                $photo[] = PhotoSize::fromArray($size);
            }
        }

        return new self(
            messageId:      (int) ($data['message_id'] ?? 0),
            from:           is_array($data['from'] ?? null) ? User::fromArray($data['from']) : null,
            chat:           is_array($data['chat'] ?? null) ? Chat::fromArray($data['chat']) : null,
            date:           (int) ($data['date'] ?? 0),
            text:           isset($data['text']) ? (string) $data['text'] : null,
            caption:        isset($data['caption']) ? (string) $data['caption'] : null,
            entities:       $entities,
            photo:          $photo,
            document:       is_array($data['document'] ?? null) ? Document::fromArray($data['document']) : null,
            replyToMessage: is_array($data['reply_to_message'] ?? null) ? self::fromArray($data['reply_to_message']) : null,
        );
    }
}
