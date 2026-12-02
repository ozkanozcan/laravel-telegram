<?php

namespace OzkanOzcan\LaravelTelegram\Tests;

use OzkanOzcan\LaravelTelegram\TelegramMessage;
use PHPUnit\Framework\TestCase;

class TelegramMessageTest extends TestCase
{
    public function test_create_with_text(): void
    {
        $msg = TelegramMessage::create('Hello World');

        $this->assertSame('Hello World', $msg->getText());
    }

    public function test_to_array_contains_text(): void
    {
        $msg     = TelegramMessage::create('Hello');
        $payload = $msg->toArray();

        $this->assertArrayHasKey('text', $payload);
        $this->assertSame('Hello', $payload['text']);
    }

    public function test_parse_mode_html(): void
    {
        $msg     = TelegramMessage::create('Hello')->html();
        $payload = $msg->toArray();

        $this->assertSame('HTML', $payload['parse_mode']);
    }

    public function test_parse_mode_markdown(): void
    {
        $msg     = TelegramMessage::create('Hello')->markdown();
        $payload = $msg->toArray();

        $this->assertSame('Markdown', $payload['parse_mode']);
    }

    public function test_disable_preview(): void
    {
        $msg     = TelegramMessage::create('Hello')->disablePreview();
        $payload = $msg->toArray();

        $this->assertTrue($payload['disable_web_page_preview']);
    }

    public function test_silent_message(): void
    {
        $msg     = TelegramMessage::create('Hello')->silent();
        $payload = $msg->toArray();

        $this->assertTrue($payload['disable_notification']);
    }

    public function test_inline_button(): void
    {
        $msg     = TelegramMessage::create('Hello')->button('Click me', 'https://example.com');
        $payload = $msg->toArray();

        $this->assertArrayHasKey('reply_markup', $payload);
        $keyboard = $payload['reply_markup']['inline_keyboard'];
        $this->assertCount(1, $keyboard);
        $this->assertSame('Click me', $keyboard[0][0]['text']);
        $this->assertSame('https://example.com', $keyboard[0][0]['url']);
    }

    public function test_multiple_buttons_separate_rows(): void
    {
        $msg = TelegramMessage::create('Hello')
            ->button('Button 1', 'https://one.com')
            ->button('Button 2', 'https://two.com');

        $keyboard = $msg->toArray()['reply_markup']['inline_keyboard'];

        $this->assertCount(2, $keyboard);
    }

    public function test_button_row(): void
    {
        $msg = TelegramMessage::create('Hello')->buttonRow([
            ['text' => 'A', 'url' => 'https://a.com'],
            ['text' => 'B', 'url' => 'https://b.com'],
        ]);

        $keyboard = $msg->toArray()['reply_markup']['inline_keyboard'];

        $this->assertCount(1, $keyboard);
        $this->assertCount(2, $keyboard[0]);
    }

    public function test_chat_id_override(): void
    {
        $msg = TelegramMessage::create('Hello')->to(123456789);

        $this->assertSame(123456789, $msg->getChatId());
    }

    public function test_no_parse_mode_by_default(): void
    {
        $payload = TelegramMessage::create('Hello')->toArray();

        $this->assertArrayNotHasKey('parse_mode', $payload);
    }

    public function test_content_alias(): void
    {
        $msg = TelegramMessage::create()->content('Test content');

        $this->assertSame('Test content', $msg->getText());
    }

    public function test_flags_are_omitted_when_unset_and_explicit_false_is_kept(): void
    {
        $this->assertArrayNotHasKey('disable_web_page_preview', TelegramMessage::create('x')->toArray());
        $this->assertArrayNotHasKey('disable_notification', TelegramMessage::create('x')->toArray());

        $payload = TelegramMessage::create('x')->disablePreview(false)->silent(false)->toArray();
        $this->assertFalse($payload['disable_web_page_preview']);
        $this->assertFalse($payload['disable_notification']);
    }
}
