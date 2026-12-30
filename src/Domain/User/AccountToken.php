<?php

declare(strict_types=1);

namespace WorldGraph\Domain\User;

use SensitiveParameter;

final readonly class AccountToken
{
    private function __construct(#[SensitiveParameter] private string $value)
    {
    }

    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(32)));
    }

    public static function fromLink(#[SensitiveParameter] mixed $value): ?self
    {
        return is_string($value) && preg_match('/\A[0-9a-f]{64}\z/', $value) === 1
            ? new self($value)
            : null;
    }

    public function digest(): string
    {
        return hash('sha256', $this->value);
    }

    public function linkValue(): string
    {
        return $this->value;
    }

    public function __debugInfo(): array
    {
        return [];
    }
}
