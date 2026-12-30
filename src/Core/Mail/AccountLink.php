<?php

declare(strict_types=1);

namespace WorldGraph\Core\Mail;

use SensitiveParameter;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Domain\User\AccountToken;

enum AccountLink: string
{
    case Verification = '/verify-email';
    case PasswordReset = '/reset-password';

    public function url(#[SensitiveParameter] AccountToken $token, Translator $translator): ?string
    {
        // Account links must never depend on the Host header of the requesting browser.
        $origin = rtrim((string) getenv('APP_URL'), '/');
        if (!filter_var($origin, FILTER_VALIDATE_URL)
            || !preg_match('~\A(?:https://[a-zA-Z0-9.-]+|http://(?:localhost|127\.0\.0\.1))(?::[0-9]{1,5})?\z~', $origin)
        ) {
            return null;
        }
        return $origin . $this->value . '?token=' . $token->linkValue() . '&lang=' . $translator->locale();
    }
}
