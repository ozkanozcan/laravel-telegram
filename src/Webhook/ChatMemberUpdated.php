<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * A change of a chat member's status. In my_chat_member updates it describes
 * the bot itself, for example being blocked or added to a group.
 */
final readonly class ChatMemberUpdated
{
    public function __construct(
        public ?Chat $chat = null,
        public ?User $from = null,
        public int $date = 0,
        public ?ChatMember $oldChatMember = null,
        public ?ChatMember $newChatMember = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            chat:          is_array($data['chat'] ?? null) ? Chat::fromArray($data['chat']) : null,
            from:          is_array($data['from'] ?? null) ? User::fromArray($data['from']) : null,
            date:          (int) ($data['date'] ?? 0),
            oldChatMember: is_array($data['old_chat_member'] ?? null) ? ChatMember::fromArray($data['old_chat_member']) : null,
            newChatMember: is_array($data['new_chat_member'] ?? null) ? ChatMember::fromArray($data['new_chat_member']) : null,
        );
    }
}
