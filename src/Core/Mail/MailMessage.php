<?php

declare(strict_types=1);

namespace WorldGraph\Core\Mail;

use InvalidArgumentException;
use SensitiveParameter;

final readonly class MailMessage
{
    public function __construct(
        #[SensitiveParameter] public string $recipient,
        #[SensitiveParameter] public string $subject,
        #[SensitiveParameter] public string $text,
        #[SensitiveParameter] public ?string $html = null,
    ) {
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
            || preg_match('~\p{Cc}~u', $recipient) !== 0
            || trim($subject) === '' || preg_match('~\p{Cc}~u', $subject) !== 0
        ) {
            throw new InvalidArgumentException('Invalid mail headers.');
        }

        foreach ([$text, $html] as $body) {
            if ($body !== null && (trim($body) === '' || str_contains($body, "\0") || preg_match('//u', $body) !== 1)) {
                throw new InvalidArgumentException('Invalid mail content.');
            }
        }
    }

    public function __debugInfo(): array
    {
        return ['hasHtml' => $this->html !== null];
    }
}
