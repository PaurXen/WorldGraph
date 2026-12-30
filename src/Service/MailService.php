<?php

declare(strict_types=1);

namespace WorldGraph\Service;

use InvalidArgumentException;
use RuntimeException;
use SensitiveParameter;
use WorldGraph\Core\Mail\MailMessage;
use WorldGraph\Core\Mail\MailTransport;

final readonly class MailService
{
    public function __construct(private MailTransport $transport)
    {
    }

    /** True means the transport accepted the message. The caller decides whether to retry. */
    public function send(
        #[SensitiveParameter] string $recipient,
        #[SensitiveParameter] string $subject,
        #[SensitiveParameter] string $text,
        #[SensitiveParameter] ?string $html = null,
    ): bool {
        try {
            $this->transport->send(new MailMessage($recipient, $subject, $text, $html));
            return true;
        } catch (InvalidArgumentException | RuntimeException) {
            return false;
        }
    }
}
