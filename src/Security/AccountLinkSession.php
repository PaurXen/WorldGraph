<?php

declare(strict_types=1);

namespace WorldGraph\Security;

use SensitiveParameter;
use WorldGraph\Domain\User\AccountToken;

/** Separate handles let multiple tabs submit different links without reposting the email secret. */
enum AccountLinkSession: string
{
    case Verification = 'verification_links';
    case PasswordReset = 'password_reset_links';

    public function remember(#[SensitiveParameter] mixed $value): string
    {
        $handle = bin2hex(random_bytes(16));
        $token = AccountToken::fromLink($value);
        if ($token !== null && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $links = $_SESSION[$this->value] ?? [];
            $links[$handle] = $token->digest();
            $_SESSION[$this->value] = array_slice($links, -8, null, true);
        }
        return $handle;
    }

    public function handle(mixed $value): string
    {
        return is_string($value) && isset($_SESSION[$this->value][$value]) ? $value : '';
    }

    public function digest(string $handle): ?string
    {
        return $_SESSION[$this->value][$handle] ?? null;
    }

    public function forget(string $handle): void
    {
        unset($_SESSION[$this->value][$handle]);
    }
}
