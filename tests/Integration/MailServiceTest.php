<?php

declare(strict_types=1);

use WorldGraph\Core\Mail\PhpMailerTransport;
use WorldGraph\Core\Mail\SmtpConfig;
use WorldGraph\Service\MailService;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require __DIR__ . '/HttpTestSupport.php';

$expect = static function (bool $condition, string $scenario): void {
    if (!$condition) {
        throw new LogicException($scenario);
    }
};
$mailpit = static function (string $path) use ($expect): array {
    $response = requestHttp('http://mailpit:8025', 'GET', '/api/v1/' . $path);
    $expect($response['status'] === 200, 'Mailpit API unavailable');
    return json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
};

try {
    $config = SmtpConfig::fromEnvironment();
    $expect($config->host === 'mailpit' && $config->port === 1025 && $config->username() === null,
        'requires local mailpit:1025 without credentials');
    $service = new MailService(new PhpMailerTransport());
    $tag = bin2hex(random_bytes(12));
    $plain = ['first@example.invalid', "Pierwsza wiadomość $tag", 'Łódź i Żywiec.'];
    $rich = ['second@example.invalid', "Druga wiadomość $tag", 'Wersja tekstowa.', '<p>Treść <strong>HTML</strong>.</p>'];

    // Both failures are local to this process. Leave the shared inbox running.
    $port = getenv('SMTP_PORT');
    ob_start();
    try {
        $expect(putenv('SMTP_PORT=invalid'), 'could not set an invalid SMTP port');
        $expect(!$service->send(...$plain), 'invalid configuration appeared to accept a message');
        $expect(putenv('SMTP_PORT=1'), 'could not set temporary SMTP port');
        $expect(!$service->send(...$plain), 'unavailable SMTP listener appeared to accept a message');
        $expect(ob_get_contents() === '', 'transport failure produced output');
    } finally {
        ob_end_clean();
        $expect(putenv('SMTP_PORT=' . $port), 'could not restore SMTP port');
    }

    $expect($service->send(...$plain), 'explicit retry failed');
    $expect($service->send(...$rich), 'multipart delivery failed');

    $deadline = microtime(true) + 3;
    do {
        $matches = $mailpit('search?query=' . rawurlencode('subject:' . $tag))['messages'];
        if (count($matches) >= 2) {
            break;
        }
        usleep(100000);
    } while (microtime(true) < $deadline);
    $expect(count($matches) === 2, 'expected exactly two deliveries for this run');
    $ids = array_column($matches, 'ID', 'Subject');
    foreach ([$plain, $rich] as $expected) {
        [$recipient, $subject, $text] = $expected;
        $expect(isset($ids[$subject]), 'incorrect UTF-8 subject');
        $message = $mailpit('message/' . rawurlencode($ids[$subject]));
        $expect($message['From']['Address'] === $config->fromAddress && $message['From']['Name'] === $config->fromName,
            'incorrect sender');
        $expect(array_column($message['To'], 'Address') === [$recipient] && empty($message['Cc']) && empty($message['Bcc']),
            'unexpected recipient');
        $expect(trim($message['Text']) === $text && trim($message['HTML'] ?? '') === ($expected[3] ?? ''),
            'incorrect text or HTML content');
    }
} catch (Throwable $error) {
    $reason = $error::class === LogicException::class ? $error->getMessage() : $error::class;
    fwrite(STDERR, "Mail service integration tests failed - $reason\n");
    exit(1);
}
echo "Mail service integration tests passed.\n";
