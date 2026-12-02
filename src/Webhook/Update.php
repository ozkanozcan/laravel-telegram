<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

use OzkanOzcan\LaravelTelegram\Exceptions\TelegramWebhookException;

/**
 * One incoming update. Exactly one optional field is normally set; use kind()
 * to find out which. Fields Telegram sends that are not modeled are ignored
 * here but stay available in $raw.
 */
final readonly class Update
{
    /**
     * @param  array<string, mixed>  $raw  The full decoded update
     */
    public function __construct(
        public int $updateId,
        public ?IncomingMessage $message = null,
        public ?IncomingMessage $editedMessage = null,
        public ?IncomingMessage $channelPost = null,
        public ?IncomingMessage $editedChannelPost = null,
        public ?CallbackQuery $callbackQuery = null,
        public ?ChatMemberUpdated $myChatMember = null,
        public array $raw = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws TelegramWebhookException
     */
    public static function fromArray(array $data): self
    {
        $updateId = $data['update_id'] ?? null;

        if (! is_int($updateId) || $updateId === 0) {
            throw TelegramWebhookException::invalidUpdate('missing update_id');
        }

        return new self(
            updateId:          $updateId,
            message:           is_array($data['message'] ?? null) ? IncomingMessage::fromArray($data['message']) : null,
            editedMessage:     is_array($data['edited_message'] ?? null) ? IncomingMessage::fromArray($data['edited_message']) : null,
            channelPost:       is_array($data['channel_post'] ?? null) ? IncomingMessage::fromArray($data['channel_post']) : null,
            editedChannelPost: is_array($data['edited_channel_post'] ?? null) ? IncomingMessage::fromArray($data['edited_channel_post']) : null,
            callbackQuery:     is_array($data['callback_query'] ?? null) ? CallbackQuery::fromArray($data['callback_query']) : null,
            myChatMember:      is_array($data['my_chat_member'] ?? null) ? ChatMemberUpdated::fromArray($data['my_chat_member']) : null,
            raw:               $data,
        );
    }

    /**
     * Decode a JSON request body into an Update.
     *
     * @throws TelegramWebhookException
     */
    public static function fromJson(string $json): self
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw TelegramWebhookException::invalidUpdate($e->getMessage());
        }

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw TelegramWebhookException::invalidUpdate('not a JSON object');
        }

        return self::fromArray($data);
    }

    /**
     * Which field of the update is set.
     */
    public function kind(): UpdateKind
    {
        return match (true) {
            $this->message !== null           => UpdateKind::Message,
            $this->editedMessage !== null     => UpdateKind::EditedMessage,
            $this->channelPost !== null       => UpdateKind::ChannelPost,
            $this->editedChannelPost !== null => UpdateKind::EditedChannelPost,
            $this->callbackQuery !== null     => UpdateKind::CallbackQuery,
            $this->myChatMember !== null      => UpdateKind::MyChatMember,
            default                           => UpdateKind::Unknown,
        };
    }

    /**
     * The id of the chat the update belongs to, or null when it has none (an
     * unknown kind, or a callback from an inline message).
     */
    public function chatId(): ?int
    {
        $chat = match (true) {
            $this->message !== null           => $this->message->chat,
            $this->editedMessage !== null     => $this->editedMessage->chat,
            $this->channelPost !== null       => $this->channelPost->chat,
            $this->editedChannelPost !== null => $this->editedChannelPost->chat,
            $this->callbackQuery !== null     => $this->callbackQuery->message?->chat,
            $this->myChatMember !== null      => $this->myChatMember->chat,
            default                           => null,
        };

        return $chat?->id;
    }
}
