<?php

declare(strict_types=1);

namespace WorldGraph\Service;

use Closure;
use InvalidArgumentException;
use SensitiveParameter;
use WorldGraph\Domain\User\PasswordPolicy;
use WorldGraph\Domain\User\User;
use WorldGraph\Repository\UserRepository;

final readonly class AccountSettingsService
{
    /** @param Closure(): UserRepository $users */
    public function __construct(private Closure $users)
    {
    }

    /** @return array{}|array{errors: array<string, string>}|null Null means the session lost access during the request. */
    public function changeDisplayName(User $user, string $displayName): ?array
    {
        try {
            $displayName = User::validateDisplayName($displayName);
        } catch (InvalidArgumentException) {
            return ['errors' => ['display_name' => 'name']];
        }

        return ($this->users)()->updateDisplayName($user, $displayName) ? [] : null;
    }

    /** @return array{sessionVersion: int}|array{errors: array<string, string>}|null Null means the session lost access. */
    public function changePassword(
        User $user,
        #[SensitiveParameter] string $current,
        #[SensitiveParameter] string $new,
        #[SensitiveParameter] string $repeat,
    ): ?array {
        $errors = [];
        if ($current === '') {
            $errors['current_password'] = 'required_password';
        }
        if (!PasswordPolicy::accepts($new)) {
            $errors['new_password'] = 'password';
        }
        if ($repeat === '' || $new !== $repeat) {
            $errors['password_repeat'] = 'repeat';
        }
        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $users = ($this->users)();
        $hash = $users->passwordHashFor($user);
        if ($hash === null) {
            return null;
        }
        if (!password_verify($current, $hash)) {
            return ['errors' => ['current_password' => 'current_password']];
        }
        if ($current === $new) {
            return ['errors' => ['new_password' => 'same_password']];
        }

        $version = $users->updatePassword($user, password_hash($new, PASSWORD_ARGON2ID));
        return $version === null ? null : ['sessionVersion' => $version];
    }
}
