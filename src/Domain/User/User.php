<?php

declare(strict_types=1);

namespace WorldGraph\Domain\User;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class User
{
    public string $email;
    public string $displayName;

    public function __construct(
        public int $id,
        string $email,
        string $displayName,
        public DateTimeImmutable $createdAt,
        public int $sessionVersion,
        public ?DateTimeImmutable $emailVerifiedAt = null,
        public bool $isDemo = false,
    ) {
        if ($id < 1) {
            throw new InvalidArgumentException('Invalid user ID.');
        }
        if ($sessionVersion < 1) {
            throw new InvalidArgumentException('Invalid session version.');
        }

        $this->email = self::validateEmail($email);
        $this->displayName = self::validateDisplayName($displayName);
    }

    public function canSignIn(): bool
    {
        return $this->isDemo || $this->emailVerifiedAt !== null;
    }

    public static function validateEmail(string $email): string
    {
        $email = trim($email, " \t\r\n");
        if (strlen($email) > 254 || preg_match('/\A[!-~]+\z/', $email) !== 1
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new InvalidArgumentException('Invalid email.');
        }

        return $email;
    }

    public static function validateDisplayName(string $name): string
    {
        $name = preg_replace('/\A\s+|\s+\z/u', '', $name);
        if ($name === null || preg_match('/\A[^\p{Cc}]{1,100}\z/u', $name) !== 1) {
            throw new InvalidArgumentException('Invalid display name.');
        }

        return $name;
    }
}
