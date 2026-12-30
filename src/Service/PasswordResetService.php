<?php

declare(strict_types=1);

namespace WorldGraph\Service;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use SensitiveParameter;
use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Core\Mail\AccountLink;
use WorldGraph\Core\Mail\PasswordResetMessage;
use WorldGraph\Domain\User\AccountToken;
use WorldGraph\Domain\User\PasswordPolicy;
use WorldGraph\Domain\User\User;
use WorldGraph\Repository\AccountTokenRepository;
use WorldGraph\Repository\UserRepository;

final readonly class PasswordResetService
{
    public function __construct(
        private ConnectionProvider $database,
        private MailService $mail,
        private Translator $translator,
    ) {
    }

    /** The caller can distinguish invalid syntax only, never account or delivery status. */
    public function request(#[SensitiveParameter] string $email): bool
    {
        try {
            $email = User::validateEmail($email);
        } catch (InvalidArgumentException) {
            return false;
        }

        $token = AccountToken::generate();
        $url = AccountLink::PasswordReset->url($token, $this->translator);
        if ($url === null) {
            return true;
        }
        $recipient = $this->database->transaction(static function (PDO $pdo) use ($email, $token): ?string {
            $user = (new UserRepository($pdo))->findByEmail($email);
            if ($user === null || !(new AccountTokenRepository($pdo))->issuePasswordReset($user->id, $token->digest())) {
                return null;
            }
            return $user->email;
        });
        if ($recipient !== null) {
            $message = PasswordResetMessage::request($this->translator, $url);
            $this->mail->send($recipient, $message['subject'], $message['text'], $message['html']);
        }
        return true;
    }

    /** @return 'valid'|'expired'|'invalid' */
    public function status(#[SensitiveParameter] string $digest): string
    {
        return (new AccountTokenRepository($this->database->getConnection()))->passwordResetStatus($digest);
    }

    /** @return array<string, string>|null Field errors, an empty array on success, or null for a stale link. */
    public function reset(
        #[SensitiveParameter] string $digest,
        #[SensitiveParameter] string $password,
        #[SensitiveParameter] string $repeat,
    ): ?array {
        $pdo = $this->database->getConnection();
        $tokens = new AccountTokenRepository($pdo);
        $user = $tokens->passwordResetUser($digest);
        if ($user === null) {
            return null;
        }

        $errors = [];
        if (!PasswordPolicy::accepts($password)) {
            $errors['new_password'] = 'password';
        }
        if ($repeat === '' || $password !== $repeat) {
            $errors['password_repeat'] = 'repeat';
        }
        if ($errors !== []) {
            return $errors;
        }

        $users = new UserRepository($pdo);
        $previous = $users->passwordHashFor($user);
        if ($previous === null) {
            return null;
        }
        if (password_verify($password, $previous)) {
            return ['new_password' => 'same_password'];
        }

        // Hash before locking. Recheck the token, deadline and password version under the account lock.
        $hash = password_hash($password, PASSWORD_ARGON2ID);
        $changed = $this->database->transaction(static function () use ($tokens, $users, $digest, $user, $hash): bool {
            if (!$tokens->consumePasswordReset($digest, $user)) {
                return false;
            }
            if ($users->updatePassword($user, $hash) === null) {
                throw new RuntimeException('Password update failed.');
            }
            return true;
        });
        if (!$changed) {
            return null;
        }

        // The notification is independent of the committed credential change.
        $notice = PasswordResetMessage::changed($this->translator);
        $this->mail->send($user->email, $notice['subject'], $notice['text'], $notice['html']);
        return [];
    }
}
