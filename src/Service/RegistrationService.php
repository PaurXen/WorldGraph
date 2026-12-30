<?php

declare(strict_types=1);

namespace WorldGraph\Service;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use SensitiveParameter;
use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Domain\User\AccountToken;
use WorldGraph\Domain\User\EmailAlreadyUsed;
use WorldGraph\Domain\User\PasswordPolicy;
use WorldGraph\Domain\User\User;
use WorldGraph\Repository\AccountTokenRepository;
use WorldGraph\Repository\UserRepository;

final readonly class RegistrationService
{
    public function __construct(
        private ConnectionProvider $database,
        private EmailVerificationService $verification,
    ) {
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
        $token = AccountToken::generate();
        try {
            $this->database->transaction(static function (PDO $pdo) use ($email, $displayName, $hash, $token): void {
                $user = (new UserRepository($pdo))->create($email, $displayName, $hash);
                if (!(new AccountTokenRepository($pdo))->issue($user->id, $token->digest())) {
                    throw new RuntimeException('Cannot issue initial verification token.');
                }
            });
        } catch (EmailAlreadyUsed) {
            // Do not reveal whether the address was already registered.
            return [];
        }
        $this->verification->deliver($email, $token);
        return [];
    }
}
