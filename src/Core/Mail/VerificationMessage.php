<?php

declare(strict_types=1);

namespace WorldGraph\Core\Mail;

use SensitiveParameter;
use WorldGraph\Core\I18n\Translator;

final class VerificationMessage
{
    /** @return array{subject: string, text: string, html: string} */
    public static function compose(Translator $translator, #[SensitiveParameter] string $url): array
    {
        $subject = $translator->t('auth.verify.subject');
        $intro = $translator->t('auth.verify.mail_intro');
        $safety = $translator->t('auth.verify.mail_safety');
        $text = implode("\n\n", [$subject, $intro, $url, $safety]);

        ob_start();
        try {
            require dirname(__DIR__, 3) . '/templates/mail/verify-email.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        return ['subject' => $subject, 'text' => $text, 'html' => $html];
    }
}
