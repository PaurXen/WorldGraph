<?php

declare(strict_types=1);

namespace WorldGraph\Core\Mail;

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use RuntimeException;
use SensitiveParameter;

final class PhpMailerTransport implements MailTransport
{
    public function send(#[SensitiveParameter] MailMessage $message): void
    {
        $config = SmtpConfig::fromEnvironment();
        // The local inbox uses unauthenticated SMTP within the Compose network.
        if ($config->host !== 'mailpit' || $config->username() !== null) {
            throw new RuntimeException('Local mail transport unavailable.');
        }

        // A fresh instance keeps recipients and alternative bodies local to this delivery.
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $config->host;
        $mailer->Port = $config->port;
        $mailer->Timeout = $config->timeout;
        $mailer->getSMTPInstance()->Timelimit = $config->timeout;
        $mailer->SMTPDebug = SMTP::DEBUG_OFF;
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->Encoding = PHPMailer::ENCODING_BASE64;

        try {
            $mailer->setFrom($config->fromAddress, $config->fromName);
            $mailer->addAddress($message->recipient);
            $mailer->Subject = $message->subject;
            $mailer->isHTML($message->html !== null);
            $mailer->Body = $message->html ?? $message->text;
            if ($message->html !== null) {
                $mailer->AltBody = $message->text;
            }
            if ($mailer->send()) {
                return;
            }
        } catch (MailerException) {
            // SMTP responses may contain addresses and other private details.
        }

        throw new RuntimeException('Mail submission failed.');
    }
}
