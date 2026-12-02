<?php

namespace OzkanOzcan\LaravelTelegram\Tests;

use OzkanOzcan\LaravelTelegram\Exceptions\TelegramWebhookException;
use OzkanOzcan\LaravelTelegram\Webhook\Update;
use OzkanOzcan\LaravelTelegram\Webhook\UpdateKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Update parsing, driven in part by fixtures/webhook-updates.json, which the
 * Rust crate (laravel-telegram) runs too.
 */
class TelegramUpdateTest extends TestCase
{
    public static function fixtureProvider(): array
    {
        $data = json_decode(
            file_get_contents(__DIR__ . '/../fixtures/webhook-updates.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $cases = [];
        foreach ($data as $name => $case) {
            $cases[$name] = [$case['update'], $case['kind'], $case['chat_id']];
        }

        return $cases;
    }

    #[DataProvider('fixtureProvider')]
    public function test_fixture_kind_and_chat_id(array $update, string $kind, ?int $chatId): void
    {
        $parsed = Update::fromArray($update);

        $this->assertSame(UpdateKind::from($kind), $parsed->kind());
        $this->assertSame($chatId, $parsed->chatId());
        $this->assertSame($update['update_id'], $parsed->updateId);
        $this->assertSame($update, $parsed->raw);
    }

    #[DataProvider('fixtureProvider')]
    public function test_fixture_parses_from_json(array $update, string $kind, ?int $chatId): void
    {
        $parsed = Update::fromJson(json_encode($update));

        $this->assertSame(UpdateKind::from($kind), $parsed->kind());
        $this->assertSame($chatId, $parsed->chatId());
    }

    public function test_message_field_mapping(): void
    {
        $update = Update::fromArray([
            'update_id' => 1,
            'message'   => [
                'message_id'       => 10,
                'from'             => ['id' => 5, 'is_bot' => false, 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'username' => 'ada', 'language_code' => 'tr'],
                'chat'             => ['id' => 5, 'type' => 'private', 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'username' => 'ada'],
                'date'             => 1764633600,
                'text'             => '/start https://example.com',
                'caption'          => 'cap',
                'entities'         => [
                    ['type' => 'bot_command', 'offset' => 0, 'length' => 6],
                    ['type' => 'text_link', 'offset' => 7, 'length' => 5, 'url' => 'https://example.com'],
                ],
                'photo'            => [
                    ['file_id' => 'small', 'file_unique_id' => 's1', 'width' => 90, 'height' => 60, 'file_size' => 1200],
                    ['file_id' => 'large', 'file_unique_id' => 'l1', 'width' => 1280, 'height' => 853],
                ],
                'document'         => ['file_id' => 'doc', 'file_unique_id' => 'd1', 'file_name' => 'a.pdf', 'mime_type' => 'application/pdf', 'file_size' => 99],
                'reply_to_message' => ['message_id' => 9, 'chat' => ['id' => 5, 'type' => 'private'], 'date' => 1, 'text' => 'earlier'],
            ],
        ]);

        $this->assertSame(UpdateKind::Message, $update->kind());
        $this->assertNull($update->editedMessage);

        $m = $update->message;
        $this->assertSame(10, $m->messageId);
        $this->assertSame(1764633600, $m->date);
        $this->assertSame('/start https://example.com', $m->text);
        $this->assertSame('cap', $m->caption);

        $this->assertSame(5, $m->from->id);
        $this->assertFalse($m->from->isBot);
        $this->assertSame('Ada', $m->from->firstName);
        $this->assertSame('Lovelace', $m->from->lastName);
        $this->assertSame('ada', $m->from->username);
        $this->assertSame('tr', $m->from->languageCode);

        $this->assertSame(5, $m->chat->id);
        $this->assertSame('private', $m->chat->type);
        $this->assertNull($m->chat->title);
        $this->assertSame('Ada', $m->chat->firstName);

        $this->assertCount(2, $m->entities);
        $this->assertSame('bot_command', $m->entities[0]->type);
        $this->assertSame(0, $m->entities[0]->offset);
        $this->assertSame(6, $m->entities[0]->length);
        $this->assertNull($m->entities[0]->url);
        $this->assertSame('https://example.com', $m->entities[1]->url);

        $this->assertCount(2, $m->photo);
        $this->assertSame('small', $m->photo[0]->fileId);
        $this->assertSame('s1', $m->photo[0]->fileUniqueId);
        $this->assertSame(90, $m->photo[0]->width);
        $this->assertSame(60, $m->photo[0]->height);
        $this->assertSame(1200, $m->photo[0]->fileSize);
        $this->assertNull($m->photo[1]->fileSize);

        $this->assertSame('doc', $m->document->fileId);
        $this->assertSame('d1', $m->document->fileUniqueId);
        $this->assertSame('a.pdf', $m->document->fileName);
        $this->assertSame('application/pdf', $m->document->mimeType);
        $this->assertSame(99, $m->document->fileSize);

        $this->assertSame(9, $m->replyToMessage->messageId);
        $this->assertSame('earlier', $m->replyToMessage->text);
        $this->assertNull($m->replyToMessage->replyToMessage);
    }

    public function test_message_without_optional_fields(): void
    {
        $m = Update::fromArray(['update_id' => 1, 'message' => ['message_id' => 1]])->message;

        $this->assertNull($m->from);
        $this->assertNull($m->chat);
        $this->assertNull($m->text);
        $this->assertNull($m->caption);
        $this->assertSame([], $m->entities);
        $this->assertSame([], $m->photo);
        $this->assertNull($m->document);
        $this->assertNull($m->replyToMessage);
    }

    public function test_edited_message(): void
    {
        $update = Update::fromArray([
            'update_id'      => 2,
            'edited_message' => ['message_id' => 77, 'chat' => ['id' => -42, 'type' => 'group', 'title' => 'Ops'], 'date' => 5, 'text' => 'fixed'],
        ]);

        $this->assertSame(UpdateKind::EditedMessage, $update->kind());
        $this->assertNull($update->message);
        $this->assertSame(77, $update->editedMessage->messageId);
        $this->assertSame('Ops', $update->editedMessage->chat->title);
        $this->assertSame(-42, $update->chatId());
    }

    public function test_channel_post_and_edited_channel_post(): void
    {
        $post = ['message_id' => 5, 'chat' => ['id' => -1001, 'type' => 'channel', 'title' => 'News'], 'date' => 5, 'text' => 'hi'];

        $a = Update::fromArray(['update_id' => 3, 'channel_post' => $post]);
        $b = Update::fromArray(['update_id' => 4, 'edited_channel_post' => $post]);

        $this->assertSame(UpdateKind::ChannelPost, $a->kind());
        $this->assertSame('News', $a->channelPost->chat->title);
        $this->assertNull($a->channelPost->from);
        $this->assertSame(-1001, $a->chatId());

        $this->assertSame(UpdateKind::EditedChannelPost, $b->kind());
        $this->assertSame(5, $b->editedChannelPost->messageId);
        $this->assertSame(-1001, $b->chatId());
    }

    public function test_callback_query_with_message(): void
    {
        $update = Update::fromArray([
            'update_id'      => 5,
            'callback_query' => [
                'id'      => 'cb1',
                'from'    => ['id' => 5, 'is_bot' => false, 'first_name' => 'Ada'],
                'message' => ['message_id' => 1, 'chat' => ['id' => 5, 'type' => 'private'], 'date' => 1, 'text' => 'Approve?'],
                'data'    => 'approve:7',
            ],
        ]);

        $this->assertSame(UpdateKind::CallbackQuery, $update->kind());
        $this->assertSame('cb1', $update->callbackQuery->id);
        $this->assertSame('approve:7', $update->callbackQuery->data);
        $this->assertSame(5, $update->callbackQuery->from->id);
        $this->assertSame('Approve?', $update->callbackQuery->message->text);
        $this->assertSame(5, $update->chatId());
    }

    public function test_callback_query_without_message_has_no_chat_id(): void
    {
        $update = Update::fromArray([
            'update_id'      => 6,
            'callback_query' => ['id' => 'cb2', 'from' => ['id' => 5, 'is_bot' => false, 'first_name' => 'Ada'], 'inline_message_id' => 'x'],
        ]);

        $this->assertSame(UpdateKind::CallbackQuery, $update->kind());
        $this->assertNull($update->callbackQuery->message);
        $this->assertNull($update->callbackQuery->data);
        $this->assertNull($update->chatId());
    }

    public function test_my_chat_member(): void
    {
        $update = Update::fromArray([
            'update_id'      => 7,
            'my_chat_member' => [
                'chat'            => ['id' => 5, 'type' => 'private'],
                'from'            => ['id' => 5, 'is_bot' => false, 'first_name' => 'Ada'],
                'date'            => 123,
                'old_chat_member' => ['status' => 'member', 'user' => ['id' => 9, 'is_bot' => true, 'first_name' => 'Bot']],
                'new_chat_member' => ['status' => 'kicked', 'user' => ['id' => 9, 'is_bot' => true, 'first_name' => 'Bot']],
            ],
        ]);

        $this->assertSame(UpdateKind::MyChatMember, $update->kind());
        $this->assertSame(5, $update->myChatMember->chat->id);
        $this->assertSame(5, $update->myChatMember->from->id);
        $this->assertSame(123, $update->myChatMember->date);
        $this->assertSame('member', $update->myChatMember->oldChatMember->status);
        $this->assertSame('kicked', $update->myChatMember->newChatMember->status);
        $this->assertTrue($update->myChatMember->newChatMember->user->isBot);
        $this->assertSame(5, $update->chatId());
    }

    public function test_my_chat_member_without_members(): void
    {
        $update = Update::fromArray(['update_id' => 7, 'my_chat_member' => ['date' => 1]]);

        $this->assertNull($update->myChatMember->chat);
        $this->assertNull($update->myChatMember->oldChatMember);
        $this->assertNull($update->myChatMember->newChatMember);
        $this->assertNull($update->chatId());
    }

    public function test_unknown_kind(): void
    {
        $update = Update::fromArray(['update_id' => 8, 'poll' => ['id' => '1']]);

        $this->assertSame(UpdateKind::Unknown, $update->kind());
        $this->assertSame('', $update->kind()->value);
        $this->assertNull($update->chatId());
        $this->assertSame(['id' => '1'], $update->raw['poll']);
    }

    public function test_unknown_fields_are_ignored(): void
    {
        $update = Update::fromArray([
            'update_id' => 9,
            'message'   => [
                'message_id'           => 1,
                'chat'                 => ['id' => 1, 'type' => 'private', 'is_forum' => true],
                'from'                 => ['id' => 1, 'is_bot' => false, 'first_name' => 'A', 'is_premium' => true],
                'link_preview_options' => ['is_disabled' => true],
                'sticker'              => ['file_id' => 'x'],
            ],
        ]);

        $this->assertSame(UpdateKind::Message, $update->kind());
        $this->assertSame(1, $update->message->chat->id);
    }

    public function test_non_array_nested_values_are_not_built(): void
    {
        $update = Update::fromArray(['update_id' => 1, 'message' => 'oops']);

        $this->assertNull($update->message);
        $this->assertSame(UpdateKind::Unknown, $update->kind());
    }

    public function test_first_set_field_wins(): void
    {
        $update = Update::fromArray([
            'update_id'      => 1,
            'callback_query' => ['id' => 'c'],
            'message'        => ['message_id' => 1],
        ]);

        $this->assertSame(UpdateKind::Message, $update->kind());
    }

    public function test_large_negative_chat_id(): void
    {
        $update = Update::fromJson('{"update_id":1,"message":{"message_id":1,"chat":{"id":-1001234567890,"type":"supergroup"}}}');

        $this->assertSame(-1001234567890, $update->message->chat->id);
        $this->assertSame(-1001234567890, $update->chatId());
    }

    public function test_raw_is_preserved(): void
    {
        $payload = ['update_id' => 11, 'message' => ['message_id' => 1, 'sticker' => ['file_id' => 'x']], 'extra' => [1, 2]];

        $update = Update::fromJson(json_encode($payload));

        $this->assertSame($payload, $update->raw);
    }

    #[DataProvider('invalidJsonProvider')]
    public function test_invalid_json_is_rejected(string $json): void
    {
        $this->expectException(TelegramWebhookException::class);

        Update::fromJson($json);
    }

    public static function invalidJsonProvider(): array
    {
        return [
            'not json'     => ['{nope'],
            'empty'        => [''],
            'list'         => ['[{"update_id":1}]'],
            'empty list'   => ['[]'],
            'scalar int'   => ['5'],
            'scalar string' => ['"update_id"'],
            'null'         => ['null'],
            'true'         => ['true'],
        ];
    }

    #[DataProvider('invalidUpdateIdProvider')]
    public function test_missing_or_invalid_update_id_is_rejected(array $data): void
    {
        try {
            Update::fromArray($data);
            $this->fail('Expected TelegramWebhookException');
        } catch (TelegramWebhookException $e) {
            $this->assertStringContainsString('missing update_id', $e->getMessage());
        }
    }

    public static function invalidUpdateIdProvider(): array
    {
        return [
            'missing' => [['message' => ['message_id' => 1]]],
            'zero'    => [['update_id' => 0]],
            'string'  => [['update_id' => '5']],
            'null'    => [['update_id' => null]],
            'float'   => [['update_id' => 1.5]],
        ];
    }

    public function test_missing_update_id_in_json_is_rejected(): void
    {
        $this->expectException(TelegramWebhookException::class);

        Update::fromJson('{"message":{"message_id":1}}');
    }
}
