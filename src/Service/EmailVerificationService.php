<?php

declare(strict_types=1);

namespace WorldGraph\Service;

use InvalidArgumentException;
use PDO;
use SensitiveParameter;
use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Core\Mail\AccountLink;
use WorldGraph\Core\Mail\VerificationMessage;
use WorldGraph\Domain\User\AccountToken;
use WorldGraph\Domain\User\User;
use WorldGraph\Repository\AccountTokenRepository;
use WorldGraph\Repository\UserRepository;

final readonly class EmailVerificationService
{
    public function __construct(
        private ConnectionProvider $database,
        private MailService $mail,
        private Translator $translator,
    ) {
    }

    /** Only invalid syntax is a field error. Account state and SMTP results stay private. */
    public function resend(#[SensitiveParameter] string $email): bool
    {
        try {
            $email = User::validateEmail($email);
        } catch (InvalidArgumentException) {
            return false;
        }

        $token = AccountToken::generate();
        $recipient = $this->database->transaction(static function (PDO $pdo) use ($email, $token): ?string {
            $user = (new UserRepository($pdo))->findByEmail($email);
            if ($user === null || !(new AccountTokenRepository($pdo))->issue($user->id, $token->digest())) {
                return null;
            }
            return $user->email;
        });
        if ($recipient !== null) {
            $this->deliver($recipient, $token);
        }
        return true;
    }

    /** SMTP runs after commit. A failed delivery leaves the account available for another request. */
    public function deliver(#[SensitiveParameter] string $email, #[SensitiveParameter] AccountToken $token): void
    {
        $url = AccountLink::Verification->url($token, $this->translator);
        if ($url === null) {
            return;
        }
        $message = VerificationMessage::compose($this->translator, $url);
        $this->mail->send($email, $message['subject'], $message['text'], $message['html']);
    }

    /** @return 'valid'|'expired'|'invalid' */
    public function status(#[SensitiveParameter] string $digest): string
    {
        return (new AccountTokenRepository($this->database->getConnection()))->status($digest);
    }

    public function confirm(#[SensitiveParameter] string $digest): bool
    {
        return $this->database->transaction(
            static fn (PDO $pdo): bool => (new AccountTokenRepository($pdo))->confirm($digest)
        );
    }
}
