<?php

declare(strict_types=1);

namespace WorldGraph\Security;

use SensitiveParameter;

final class CsrfToken
{
    public static function current(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function matches(#[SensitiveParameter] mixed $submitted): bool
    {
        return is_string($submitted) && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $submitted);
    }
}
