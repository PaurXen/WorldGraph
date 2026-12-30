<?php

declare(strict_types=1);

namespace WorldGraph\Service;

use Closure;
use InvalidArgumentException;
use SensitiveParameter;
use WorldGraph\Domain\User\User;
use WorldGraph\Repository\UserRepository;

final readonly class LoginService
{
    // Verify a random, unrelated hash even for unknown addresses to avoid a fast failure.
    private const string DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$L2hLRFguUXpVQ3QzTnpFTA$fWdNHsU6F0d3le5QY++/htnvx8NzOxXRwvIaMvcgpOA';

    /** @param Closure(): UserRepository $users */
    public function __construct(private Closure $users)
    {
    }

    /** @return array{userId: int, sessionVersion: int}|array{message: string, errors: array<string, string>} */
    public function authenticate(string $email, #[SensitiveParameter] string $password): array
    {
        $errors = [];
        try {
            $email = User::validateEmail($email);
        } catch (InvalidArgumentException) {
            $errors['email'] = 'email';
        }
        // Existing passwords, including demo passwords, need not match new account rules.
        if ($password === '') {
            $errors['password'] = 'required_password';
        }
        if ($errors !== []) {
            return ['message' => 'auth.error.form', 'errors' => $errors];
        }

        $credentials = ($this->users)()->findCredentialsByEmail($email);
        $valid = password_verify($password, $credentials['password_hash'] ?? self::DUMMY_HASH);
        if (!$valid || $credentials === null) {
            return ['message' => 'auth.error.credentials', 'errors' => []];
        }
        $user = $credentials['user'];
        if (!$user->canSignIn()) {
            return ['message' => 'auth.error.unverified', 'errors' => []];
        }
        return ['userId' => $user->id, 'sessionVersion' => $user->sessionVersion];
    }
}
