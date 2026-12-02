<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * The press of an inline callback button. Answer it with Telegram::answerCallbackQuery($id).
 * The message is null for buttons attached to inline messages.
 */
final readonly class CallbackQuery
{
    public function __construct(
        public string $id,
        public ?User $from = null,
        public ?IncomingMessage $message = null,
        public ?string $data = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id:      (string) ($data['id'] ?? ''),
            from:    is_array($data['from'] ?? null) ? User::fromArray($data['from']) : null,
            message: is_array($data['message'] ?? null) ? IncomingMessage::fromArray($data['message']) : null,
            data:    isset($data['data']) ? (string) $data['data'] : null,
        );
    }
}
