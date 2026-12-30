<?php

declare(strict_types=1);

use WorldGraph\Core\Mail\MailMessage;
use WorldGraph\Core\Mail\MailTransport;
use WorldGraph\Service\MailService;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

final class RecordingMailTransport implements MailTransport
{
    /** @var list<MailMessage> */
    public array $attempts = [];
    public bool $unavailable = false;

    public function send(MailMessage $message): void
    {
        $this->attempts[] = $message;
        if ($this->unavailable) {
            throw new RuntimeException('SMTP fixture: private-diagnostic-marker ' . $message->recipient);
        }
    }
}

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$tests = [
    'HTML and plain text messages keep separate recipients and UTF-8 content' => static function () use ($expect): void {
        $transport = new RecordingMailTransport();
        $service = new MailService($transport);
        $expect($service->send('ada@example.invalid', 'Twój świat', 'Witaj, Łucjo!', '<p>Witaj, Łucjo!</p>'), 'HTML delivery failed.');
        $expect($service->send('jan@example.invalid', 'Podróż', "Łódź\nGdańsk"), 'Plain text delivery failed.');
        $expect(count($transport->attempts) === 2, 'Unexpected number of deliveries.');
        [$first, $second] = $transport->attempts;
        $expect($first->recipient === 'ada@example.invalid' && $first->subject === 'Twój świat'
            && $first->text === 'Witaj, Łucjo!' && $first->html === '<p>Witaj, Łucjo!</p>', 'Multipart message changed.');
        $expect($second->recipient === 'jan@example.invalid' && $second->subject === 'Podróż'
            && $second->text === "Łódź\nGdańsk" && $second->html === null, 'Plain text message changed.');
    },
    'invalid headers never reach the transport' => static function () use ($expect): void {
        $transport = new RecordingMailTransport();
        $service = new MailService($transport);
        foreach (['', 'invalid', 'a@example.invalid,b@example.invalid', "ada@example.invalid\r\n"] as $recipient) {
            $expect(!$service->send($recipient, 'Subject', 'Body'), 'Invalid recipient accepted.');
        }
        foreach (['', '   ', "Bad\rsubject", "Bad\nsubject", "Bad\0subject", "Bad\x7fsubject", "Bad\xff"] as $subject) {
            $expect(!$service->send('ada@example.invalid', $subject, 'Body'), 'Invalid subject accepted.');
        }
        $expect($transport->attempts === [], 'Transport called for invalid headers.');
    },
    'valid plain text is required with or without HTML' => static function () use ($expect): void {
        $transport = new RecordingMailTransport();
        $service = new MailService($transport);
        foreach (['', " \r\n ", "Bad\0body", "Bad\xff"] as $body) {
            $expect(!$service->send('ada@example.invalid', 'Test', $body), 'Invalid plain text accepted.');
            $expect(!$service->send('ada@example.invalid', 'Test', $body, '<p>Test</p>'), 'Invalid text alternative accepted.');
            $expect(!$service->send('ada@example.invalid', 'Test', 'Test', $body), 'Invalid HTML body accepted.');
        }
        $expect($transport->attempts === [], 'Transport called for invalid content.');
    },
    'transport failure is private and a retry is explicit' => static function () use ($expect): void {
        $transport = new RecordingMailTransport();
        $service = new MailService($transport);
        $transport->unavailable = true;
        $message = ['ada@example.invalid', 'Test', 'private-body-marker'];
        ob_start();
        try {
            $result = $service->send(...$message);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $expect($result === false && $output === '', 'Failure leaked details or reported success.');
        $expect(count($transport->attempts) === 1, 'Expected one attempt without automatic retries.');
        $debug = print_r($transport->attempts[0], true);
        foreach ($message as $privateValue) {
            $expect(!str_contains($debug, $privateValue), 'Message diagnostics exposed private data.');
        }
        $transport->unavailable = false;
        $expect($service->send(...$message) && count($transport->attempts) === 2, 'Explicit retry failed.');
    },
];

$failures = [];
foreach ($tests as $name => $test) {
    try {
        $test();
    } catch (Throwable $error) {
        $failures[] = $name . ': ' . $error::class . ' (details omitted).';
    }
}
if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL);
    exit(1);
}
printf("Mail service tests: %d scenarios passed.\n", count($tests));
