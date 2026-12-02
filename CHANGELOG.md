# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-02

### Added
- Webhook support. `Route::telegramWebhook($uri = 'telegram/webhook')` registers a `POST` route named `telegram.webhook` (CSRF excluded, secret token verified). The package never registers a route by itself.
- `TelegramBot::setWebhook()`, `deleteWebhook()`, `getWebhookInfo()` and `answerCallbackQuery()`, also on the facade. `setWebhook()` falls back to the configured secret and validates the URL and the secret token (1 to 256 characters of `A-Z a-z 0-9 _ -`) before any request.
- `webhook.secret` config key (`TELEGRAM_WEBHOOK_SECRET`). The webhook refuses every request with `500` while it is empty: updates are never accepted unverified.
- `VerifyTelegramWebhook` middleware and `WebhookVerifier::verify()` (constant-time check of the `X-Telegram-Bot-Api-Secret-Token` header).
- `TelegramUpdateReceived` event, dispatched by the webhook controller for every valid update. Bodies over 1 MiB get `413`, invalid updates `400`; a listener exception becomes `500` so Telegram redelivers.
- Typed update objects in `OzkanOzcan\LaravelTelegram\Webhook`: `Update` (with `kind()`, `chatId()`, `raw`, `fromArray()`, `fromJson()`), `UpdateKind`, `IncomingMessage`, `User`, `Chat`, `MessageEntity`, `PhotoSize`, `Document`, `CallbackQuery`, `ChatMemberUpdated`, `ChatMember`.
- `TelegramWebhookException` for webhook validation errors.
- `php artisan telegram:webhook {set|delete|info}` with `--url`, `--allowed`, `--max-connections` and `--drop-pending`.
- `fixtures/webhook-updates.json`, shared with the Rust crate `laravel-telegram`: update kind and chat id for every supported update type.

## [1.0.5] - 2026-12-02

### Added
- `fixtures/telegram.json`, shared with the Rust crate `laravel-telegram`: request URLs, message payloads, media payloads, missing-token errors, error and retry behavior, chat id resolution and message serialization, run by `tests/FixturesTest.php`.

### Fixed
- `TelegramBot::request()` threw a `TypeError` for methods whose result is not an array (for example `deleteMessage` answers `true`). It now returns `mixed`.
- The rate limit fallback wait (`retry.sleep_ms`) was truncated to whole seconds, so values below 1000 ms did not wait at all. It now waits the configured milliseconds; `retry_after` from Telegram is still honored in seconds.
- An empty chat id from the message override or from `routeNotificationForTelegram()` now falls back to the next source (route, then `TELEGRAM_CHAT_ID`) instead of throwing `missingChatId`.

## [1.0.4] - 2026-12-02

### Fixed
- Request URL was built as `.../bot/<token>/<method>` with the default `api_url`, which Telegram answers with 404. It is now always `<server>/bot<TOKEN>/<method>`. `api_url` accepts `https://api.telegram.org`, `https://api.telegram.org/`, the legacy `https://api.telegram.org/bot` and custom Bot API servers. The config default is now `https://api.telegram.org`.
- The missing-token check now applies to every API method (`sendPhoto`, `sendDocument`, `getMe`, `request()`), throwing `TelegramChannelException` before any HTTP call.
- Explicit `false` for `disablePreview()` / `silent()` now overrides a `true` config default (message flags are tri-state: unset, true, false).
- The bot token is redacted from exception messages; transport errors are rethrown as `TelegramApiException` (code 0) without chaining the original exception.

## [1.0.3] — 2026-08-11

### Fixed
- CI pipeline failing due to Composer 2.10 blocking `laravel/framework` versions with security advisories. Added `config.policy.advisories.block: false` to `composer.json` so the package's own CI can resolve all supported Laravel versions without being blocked by advisories that are irrelevant to a test-only context.
- CI matrix rewritten to use `include` with explicit `laravel` + `testbench` version pairs, preventing `orchestra/testbench` version conflicts between Laravel 11/12/13.
- Dropped **Laravel 10** support (EOL, all versions blocked by multiple CVEs). Supported range is now Laravel 11–13.

### Changed
- `composer.json` — updated `require` to `^11.0|^12.0|^13.0` (dropped `^10.0`).
- `composer.json` — updated `require-dev` testbench to `^9.0|^10.0|^11.0` (dropped `^8.0`).
- `composer.json` description updated to "Laravel 11-13".



### Fixed
- `TelegramBot::request()` — replaced `do-while` loop with a `for` loop to fix an off-by-one error where rate-limit retries could execute one extra attempt beyond `retry.times`.
- `TelegramBot::request()` — corrected API URL construction to include a `/` separator between the base URL and the bot token (`apiUrl/{token}/{method}`).
- `TelegramChannel::send()` — added `method_exists` check before calling `toTelegram()` on the notification. Missing method now throws a descriptive `TelegramChannelException::invalidNotifiable()` instead of a fatal PHP error.

### Changed
- `composer.json` — set `minimum-stability` from `dev` to `stable` (safer default for a published library).
- CI matrix — added `Laravel 13.*` to the GitHub Actions test matrix to match the supported version range advertised in the README and `composer.json`.

## [1.0.1] — 2024-12-01

### Fixed
- GitHub Actions workflow: updated branch targets and test matrix.
- Added `Tests` badge pointing to the correct branch.

## [1.0.0] — 2024-11-30

### Added
- Initial release.
- `TelegramBot` — HTTP client wrapping the Telegram Bot API with retry support.
- `TelegramChannel` — Laravel notification channel integration.
- `TelegramMessage` — fluent message builder (parse modes, inline keyboards, silent send).
- `TelegramFacade` — `Telegram::` facade.
- `TelegramTestCommand` — `php artisan telegram:test` Artisan command.
- `TelegramApiException` / `TelegramChannelException` — typed exception hierarchy.
- `en` and `tr` language files.
- Full PHPUnit test suite with Orchestra Testbench.
