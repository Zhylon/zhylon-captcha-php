<?php

namespace Zhylon\CaptchaPhp;

final readonly class CaptchaResult
{
    private function __construct(
        public bool $success,
        public ?string $reason = null,
        public ?string $message = null,
    ) {}

    public static function ok(): self
    {
        return new self(success: true);
    }

    public static function rejected(string $message = 'Token invalid or expired'): self
    {
        return new self(success: false, reason: 'invalid_token', message: $message);
    }

    public static function failed(string $reason, string $message): self
    {
        return new self(success: false, reason: $reason, message: $message);
    }

    public function isTechnicalFailure(): bool
    {
        return in_array($this->reason, ['network_error', 'config_error'], true);
    }
}
