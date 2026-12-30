<?php

declare(strict_types=1);

namespace WorldGraph\Domain\User;

use SensitiveParameter;

final class PasswordPolicy
{
    public const int MIN_LENGTH = 15;
    public const int MAX_LENGTH = 128;

    public static function accepts(#[SensitiveParameter] string $password): bool
    {
        // Bound the work before counting Unicode code points, without trimming the password.
        if (strlen($password) > 4 * self::MAX_LENGTH) {
            return false;
        }

        $length = preg_match_all('/./us', $password);
        return $length !== false && $length >= self::MIN_LENGTH && $length <= self::MAX_LENGTH;
    }
}
