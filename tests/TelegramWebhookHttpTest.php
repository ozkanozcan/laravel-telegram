<?php

namespace OzkanOzcan\LaravelTelegram\Tests;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;
use OzkanOzcan\LaravelTelegram\Events\TelegramUpdateReceived;
use OzkanOzcan\LaravelTelegram\Exceptions\TelegramWebhookException;
use OzkanOzcan\LaravelTelegram\Http\Controllers\TelegramWebhookController;
use OzkanOzcan\LaravelTelegram\TelegramServiceProvider;
use OzkanOzcan\LaravelTelegram\Webhook\UpdateKind;
use OzkanOzcan\LaravelTelegram\Webhook\WebhookVerifier;
use PHPUnit\Framework\Attributes\DataProvider;

class TelegramWebhookHttpTest extends TestCase
{
    private const SECRET = 'test_secret_123';

    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('telegram.webhook.secret', self::SECRET);
    }

    protected function defineRoutes($router): void
    {
        Route::telegramWebhook();
        Route::telegramWebhook('custom/hook')->name('custom.hook');
    }

    private function postUpdate(string $uri, string $body, ?string $secret = self::SECRET)
    {
        $server = ['CONTENT_TYPE' => 'application/json'];

        if ($secret !== null) {
            $server['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] = $secret;
        }

        return $this->call('POST', $uri, [], [], [], $server, $body);
    }

    public static function kindProvider(): array
    {
        $data = json_decode(
            file_get_contents(__DIR__ . '/../fixtures/webhook-updates.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $cases = [];
        foreach ($data as $name => $case) {
            $cases[$name] = [$case['update'], $case['kind']];
        }

        return $cases;
    }

    #[DataProvider('kindProvider')]
    public function test_valid_update_dispatches_event(array $update, string $kind): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $response = $this->postUpdate('/telegram/webhook', json_encode($update));

        $response->assertOk();
        $this->assertSame('', $response->getContent());
        Event::assertDispatchedTimes(TelegramUpdateReceived::class, 1);
        Event::assertDispatched(
            TelegramUpdateReceived::class,
            fn (TelegramUpdateReceived $e) => $e->update->updateId === $update['update_id']
                && $e->update->kind() === UpdateKind::from($kind)
        );
    }

    public function test_listener_receives_the_parsed_update(): void
    {
        $received = null;
        Event::listen(TelegramUpdateReceived::class, function (TelegramUpdateReceived $e) use (&$received) {
            $received = $e->update;
        });

        $this->postUpdate('/telegram/webhook', '{"update_id":42,"message":{"message_id":1,"chat":{"id":7,"type":"private"},"text":"hi"}}')
            ->assertOk();

        $this->assertSame(42, $received->updateId);
        $this->assertSame('hi', $received->message->text);
        $this->assertSame(7, $received->chatId());
    }

    public function test_wrong_secret_is_unauthorized(): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $this->postUpdate('/telegram/webhook', '{"update_id":1}', 'wrong_secret')
            ->assertUnauthorized()
            ->assertSee('unauthorized', false);

        Event::assertNotDispatched(TelegramUpdateReceived::class);
    }

    public function test_missing_header_is_unauthorized(): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $this->postUpdate('/telegram/webhook', '{"update_id":1}', null)->assertUnauthorized();

        Event::assertNotDispatched(TelegramUpdateReceived::class);
    }

    public function test_empty_header_is_unauthorized(): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $this->postUpdate('/telegram/webhook', '{"update_id":1}', '')->assertUnauthorized();

        Event::assertNotDispatched(TelegramUpdateReceived::class);
    }

    public function test_secret_prefix_is_unauthorized(): void
    {
        $this->postUpdate('/telegram/webhook', '{"update_id":1}', substr(self::SECRET, 0, -1))->assertUnauthorized();
    }

    #[DataProvider('headerWithoutSecretProvider')]
    public function test_unconfigured_secret_is_never_accepted(?string $header): void
    {
        config()->set('telegram.webhook.secret', '');
        Event::fake([TelegramUpdateReceived::class]);

        $this->postUpdate('/telegram/webhook', '{"update_id":1}', $header)
            ->assertStatus(500)
            ->assertSee('webhook secret is not configured', false);

        Event::assertNotDispatched(TelegramUpdateReceived::class);
    }

    public static function headerWithoutSecretProvider(): array
    {
        return [
            'no header'    => [null],
            'empty header' => [''],
            'some header'  => ['anything'],
        ];
    }

    public function test_null_secret_config_is_never_accepted(): void
    {
        config()->set('telegram.webhook.secret', null);

        $this->postUpdate('/telegram/webhook', '{"update_id":1}', '')->assertStatus(500);
    }

    public function test_bad_json_is_a_bad_request(): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $this->postUpdate('/telegram/webhook', '{nope')->assertStatus(400)->assertSee('bad request', false);

        Event::assertNotDispatched(TelegramUpdateReceived::class);
    }

    public function test_json_list_is_a_bad_request(): void
    {
        $this->postUpdate('/telegram/webhook', '[1,2]')->assertStatus(400);
    }

    public function test_missing_update_id_is_a_bad_request(): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $this->postUpdate('/telegram/webhook', '{"message":{"message_id":1}}')->assertStatus(400);

        Event::assertNotDispatched(TelegramUpdateReceived::class);
    }

    public function test_body_over_one_mebibyte_is_too_large(): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $body = '{"update_id":1,"pad":"' . str_repeat('a', TelegramWebhookController::MAX_BODY_BYTES) . '"}';

        $this->postUpdate('/telegram/webhook', $body)
            ->assertStatus(413)
            ->assertSee('payload too large', false);

        Event::assertNotDispatched(TelegramUpdateReceived::class);
    }

    public function test_body_of_exactly_one_mebibyte_is_accepted(): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $prefix = '{"update_id":1,"pad":"';
        $suffix = '"}';
        $body   = $prefix . str_repeat('a', TelegramWebhookController::MAX_BODY_BYTES - strlen($prefix) - strlen($suffix)) . $suffix;

        $this->assertSame(TelegramWebhookController::MAX_BODY_BYTES, strlen($body));
        $this->postUpdate('/telegram/webhook', $body)->assertOk();
        Event::assertDispatchedTimes(TelegramUpdateReceived::class, 1);
    }

    public function test_the_secret_is_checked_before_the_body(): void
    {
        $body = '{"update_id":1,"pad":"' . str_repeat('a', TelegramWebhookController::MAX_BODY_BYTES) . '"}';

        $this->postUpdate('/telegram/webhook', $body, 'wrong')->assertUnauthorized();
    }

    public function test_listener_exception_is_answered_with_500(): void
    {
        Event::listen(TelegramUpdateReceived::class, function () {
            throw new \RuntimeException('listener failed');
        });

        $this->postUpdate('/telegram/webhook', '{"update_id":1}')->assertStatus(500);
    }

    public function test_custom_uri_works(): void
    {
        Event::fake([TelegramUpdateReceived::class]);

        $this->postUpdate('/custom/hook', '{"update_id":3}')->assertOk();
        $this->postUpdate('/custom/hook', '{"update_id":3}', 'wrong')->assertUnauthorized();

        Event::assertDispatchedTimes(TelegramUpdateReceived::class, 1);
    }

    public function test_route_name_and_method(): void
    {
        $route = Route::getRoutes()->getByName('telegram.webhook');

        $this->assertNotNull($route);
        $this->assertSame('telegram/webhook', $route->uri());
        $this->assertSame(['POST'], $route->methods());
        $this->assertSame('http://localhost/telegram/webhook', route('telegram.webhook'));
    }

    public function test_macro_returns_the_route_and_excludes_csrf(): void
    {
        $route = Route::telegramWebhook('another');

        $this->assertInstanceOf(\Illuminate\Routing\Route::class, $route);
        $this->assertContains('Illuminate\Foundation\Http\Middleware\ValidateCsrfToken', $route->excludedMiddleware());
        $this->assertContains('Illuminate\Foundation\Http\Middleware\VerifyCsrfToken', $route->excludedMiddleware());
    }

    #[DataProvider('otherMethodProvider')]
    public function test_other_methods_are_not_allowed(string $method): void
    {
        $this->call($method, '/telegram/webhook')->assertStatus(405);
    }

    public static function otherMethodProvider(): array
    {
        return ['GET' => ['GET'], 'PUT' => ['PUT'], 'DELETE' => ['DELETE']];
    }

    public function test_verifier_accepts_the_matching_secret(): void
    {
        WebhookVerifier::verify('abc', 'abc');

        $this->addToAssertionCount(1);
    }

    #[DataProvider('verifierFailureProvider')]
    public function test_verifier_rejects_bad_headers(?string $header): void
    {
        $this->expectException(TelegramWebhookException::class);
        $this->expectExceptionMessage('Invalid Telegram webhook secret token');

        WebhookVerifier::verify($header, 'abc');
    }

    public static function verifierFailureProvider(): array
    {
        return [
            'null'           => [null],
            'empty'          => [''],
            'wrong'          => ['abd'],
            'prefix'         => ['ab'],
            'longer'         => ['abcd'],
            'different case' => ['ABC'],
        ];
    }

    #[DataProvider('verifierEmptySecretProvider')]
    public function test_verifier_never_skips_with_an_empty_secret(?string $header): void
    {
        $this->expectException(TelegramWebhookException::class);
        $this->expectExceptionMessage('not configured');

        WebhookVerifier::verify($header, '');
    }

    public static function verifierEmptySecretProvider(): array
    {
        return ['null' => [null], 'empty' => [''], 'value' => ['abc']];
    }

    public function test_header_constant(): void
    {
        $this->assertSame('X-Telegram-Bot-Api-Secret-Token', WebhookVerifier::SECRET_TOKEN_HEADER);
    }
}
