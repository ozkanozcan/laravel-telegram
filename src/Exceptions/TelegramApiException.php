<?php

namespace OzcanTeknoloji\LaravelTelegram\Exceptions;

use RuntimeException;

class TelegramApiException extends RuntimeException
{
    protected int $telegramErrorCode;

    protected string $telegramDescription;

    public function __construct(
        string $description,
        int $errorCode = 0,
        ?\Throwable $previous = null
    ) {
        $this->telegramErrorCode   = $errorCode;
        $this->telegramDescription = $description;

        parent::__construct(
            sprintf('Telegram API Error [%d]: %s', $errorCode, $description),
            $errorCode,
            $previous
        );
    }

    public function getTelegramErrorCode(): int
    {
        return $this->telegramErrorCode;
    }

    public function getTelegramDescription(): string
    {
        return $this->telegramDescription;
    }

    public function isRateLimit(): bool
    {
        return $this->telegramErrorCode === 429;
    }

    public function isBotBlocked(): bool
    {
        return $this->telegramErrorCode === 403;
    }

    public function isBadRequest(): bool
    {
        return $this->telegramErrorCode === 400;
    }
}
