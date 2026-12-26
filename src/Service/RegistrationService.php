<?php

declare(strict_types=1);

namespace WorldGraph\Service;

use Closure;
use InvalidArgumentException;
use SensitiveParameter;
use WorldGraph\Domain\User\EmailAlreadyUsed;
use WorldGraph\Domain\User\PasswordPolicy;
use WorldGraph\Domain\User\User;
use WorldGraph\Repository\UserRepository;

final readonly class RegistrationService
{
    /** @param Closure(): UserRepository $users Open the connection only after validation. */
    public function __construct(private Closure $users)
    {
    }

    /** @return array<string, string> Field errors. A duplicate and a new account have the same public outcome. */
    public function register(
        string $displayName,
        string $email,
        #[SensitiveParameter] string $password,
        #[SensitiveParameter] string $repeat,
    ): array {
        $errors = [];
        try {
            $displayName = User::validateDisplayName($displayName);
        } catch (InvalidArgumentException) {
            $errors['display_name'] = 'name';
        }
        try {
            $email = User::validateEmail($email);
        } catch (InvalidArgumentException) {
            $errors['email'] = 'email';
        }
        if (!PasswordPolicy::accepts($password)) {
            $errors['password'] = 'password';
        }
        if ($repeat === '' || $password !== $repeat) {
            $errors['password_repeat'] = 'repeat';
        }
        if ($errors !== []) {
            return $errors;
        }

        $hash = password_hash($password, PASSWORD_ARGON2ID);
        try {
            ($this->users)()->create($email, $displayName, $hash);
        } catch (EmailAlreadyUsed) {
            // Do not reveal whether the address was already registered.
        }
        return [];
    }
}
