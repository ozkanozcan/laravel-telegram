# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.2] — 2026-08-11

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
