<?php

namespace Zhylon\CaptchaPhp;

final readonly class CaptchaProxyResponse
{
    private function __construct(
        public int $status,
        public array $body,
    ) {}

    public static function fromUpstream(int $status, array $body): self
    {
        return new self($status, $body);
    }

    public static function error(int $status, string $error): self
    {
        return new self($status, ['error' => $error]);
    }

    public function isError(): bool
    {
        return $this->status < 200 || $this->status >= 300;
    }
}
