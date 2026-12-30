<?php

declare(strict_types=1);

namespace WorldGraph\Core\Mail;

use SensitiveParameter;
use WorldGraph\Core\I18n\Translator;

final class PasswordResetMessage
{
    /** @return array{subject: string, text: string, html: string} */
    public static function request(Translator $translator, #[SensitiveParameter] string $url): array
    {
        return self::compose($translator, $url);
    }

    /** @return array{subject: string, text: string, html: string} */
    public static function changed(Translator $translator): array
    {
        return self::compose($translator, null);
    }

    /** @return array{subject: string, text: string, html: string} */
    private static function compose(Translator $translator, #[SensitiveParameter] ?string $url): array
    {
        $subject = $translator->t($url === null ? 'auth.reset.changed_subject' : 'auth.reset.subject');
        $intro = $translator->t($url === null ? 'auth.reset.changed_intro' : 'auth.reset.mail_intro');
        $safety = $translator->t($url === null ? 'auth.reset.changed_safety' : 'auth.reset.mail_safety');
        $text = implode("\n\n", array_filter([$subject, $intro, $url, $safety]));

        ob_start();
        try {
            require dirname(__DIR__, 3) . '/templates/mail/reset-password.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        return ['subject' => $subject, 'text' => $text, 'html' => $html];
    }
}
