<?php

declare(strict_types=1);

namespace WorldGraph\Core\Mail;

use SensitiveParameter;

interface MailTransport
{
    /**
     * @throws \InvalidArgumentException if transport settings are invalid.
     * @throws \RuntimeException if the transport cannot confirm acceptance.
     */
    public function send(#[SensitiveParameter] MailMessage $message): void;
}
