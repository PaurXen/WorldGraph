<?php

declare(strict_types=1);

use WorldGraph\Core\Mail\SmtpConfig;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$expectInvalid = static function (array $values): InvalidArgumentException {
    try {
        SmtpConfig::fromEnvironment($values);
    } catch (InvalidArgumentException $error) {
        return $error;
    }
    throw new RuntimeException('Invalid SMTP settings were accepted.');
};
$local = [
    'SMTP_HOST' => 'mailpit',
    'SMTP_PORT' => '1025',
    'MAIL_FROM_ADDRESS' => 'noreply@worldgraph.test',
    'MAIL_FROM_NAME' => 'Światy i opowieści',
];
$credentials = ['SMTP_USERNAME' => 'smtp-test-user', 'SMTP_PASSWORD' => '  smtp-test-secret  '];

$tests = [
    'local delivery needs no credentials' => static function () use ($local, $expect): void {
        foreach ([$local, $local + ['SMTP_USERNAME' => '', 'SMTP_PASSWORD' => '']] as $values) {
            $config = SmtpConfig::fromEnvironment($values);
            $expect($config->host === 'mailpit' && $config->port === 1025, 'Unexpected SMTP destination.');
            $expect($config->fromAddress === $local['MAIL_FROM_ADDRESS'] && $config->fromName === $local['MAIL_FROM_NAME'], 'Sender changed.');
            $expect($config->username() === null && $config->password() === null, 'Unexpected authentication.');
        }
    },
    'host, port and sender are required' => static function () use ($local, $expectInvalid): void {
        foreach (array_keys($local) as $key) {
            $missing = $local;
            unset($missing[$key]);
            $expectInvalid($missing);
            $expectInvalid([$key => ''] + $local);
            $expectInvalid([$key => '   '] + $local);
        }
    },
    'environment values must be strings' => static function () use ($local, $credentials, $expectInvalid): void {
        foreach (array_keys($local + $credentials) as $key) {
            foreach ([null, false, 1025, [], new stdClass()] as $value) {
                $expectInvalid([$key => $value] + $local + $credentials);
            }
        }
    },
    'SMTP host is a name or an IP address without a scheme or port' => static function () use ($local, $expect, $expectInvalid): void {
        foreach (['smtp.example.test', '127.0.0.1', '::1'] as $host) {
            $expect(SmtpConfig::fromEnvironment(['SMTP_HOST' => $host] + $local)->host === $host, 'Valid host rejected.');
        }
        foreach (['smtp://mailpit', 'mailpit:1025', 'mail pit', "mailpit\n", 'smtp..test'] as $host) {
            $expectInvalid(['SMTP_HOST' => $host] + $local);
        }
    },
    'only decimal ports in the TCP range are accepted' => static function () use ($local, $expect, $expectInvalid): void {
        foreach (['1', '65535'] as $port) {
            $expect(SmtpConfig::fromEnvironment(['SMTP_PORT' => $port] + $local)->port === (int) $port, 'Valid port rejected.');
        }
        foreach (['0', '65536', '-1', '+25', '25.0', '1e3', ' 25', "25\n"] as $port) {
            $expectInvalid(['SMTP_PORT' => $port] + $local);
        }
    },
    'SMTP timeout defaults to five seconds and accepts bounded whole seconds' => static function () use ($local, $expect, $expectInvalid): void {
        $expect(SmtpConfig::fromEnvironment($local)->timeout === 5, 'Unexpected default timeout.');
        foreach (['1', '60'] as $seconds) {
            $config = SmtpConfig::fromEnvironment(['SMTP_TIMEOUT' => $seconds] + $local);
            $expect($config->timeout === (int) $seconds, 'Configured timeout changed.');
        }
        foreach ([null, false, 5, '', '0', '-1', '0.5', '61', ' 5', '1e2'] as $timeout) {
            $expectInvalid(['SMTP_TIMEOUT' => $timeout] + $local);
        }
    },
    'sender fields must be suitable for mail headers' => static function () use ($local, $expectInvalid): void {
        foreach (['invalid', 'a@example.test,b@example.test', "a@example.test\r\n"] as $address) {
            $expectInvalid(['MAIL_FROM_ADDRESS' => $address] + $local);
        }
        foreach (["Line\r\nBreak", "Name\0Suffix", "Name\x7f", "Invalid\xff"] as $name) {
            $expectInvalid(['MAIL_FROM_NAME' => $name] + $local);
        }
    },
    'authentication requires a complete pair and preserves password spaces' => static function () use ($local, $credentials, $expect, $expectInvalid): void {
        $config = SmtpConfig::fromEnvironment($local + $credentials);
        $expect($config->username() === $credentials['SMTP_USERNAME'] && $config->password() === $credentials['SMTP_PASSWORD'], 'Credentials changed.');
        foreach ($credentials as $key => $value) {
            $expectInvalid([$key => $value] + $local);
            $expectInvalid([$key => ''] + $local + $credentials);
        }
    },
    'diagnostics and validation errors hide credentials' => static function () use ($local, $credentials, $expect, $expectInvalid): void {
        $config = SmtpConfig::fromEnvironment($local + $credentials);
        ob_start();
        try {
            var_dump($config);
            $diagnostics = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $diagnostics .= print_r($config, true) . json_encode($config, JSON_THROW_ON_ERROR);
        $diagnostics .= $expectInvalid(['SMTP_PORT' => '0'] + $local + $credentials)->getMessage();
        foreach ($credentials as $key => $value) {
            $diagnostics .= $expectInvalid([$key => $value] + $local)->getMessage();
        }
        foreach ($credentials as $value) {
            $expect(!str_contains($diagnostics, trim($value)), 'Credentials appeared in diagnostics.');
        }
    },
    'process settings are read only when no array is supplied' => static function () use ($local, $credentials, $expect, $expectInvalid): void {
        $previous = [];
        try {
            foreach ($local + $credentials + ['SMTP_TIMEOUT' => '3'] as $key => $value) {
                $previous[$key] = getenv($key);
                $expect(putenv($key . '=' . $value), 'Could not set a private process fixture.');
            }
            $config = SmtpConfig::fromEnvironment();
            $expect($config->host === 'mailpit' && $config->port === 1025 && $config->fromName === $local['MAIL_FROM_NAME']
                && $config->fromAddress === $local['MAIL_FROM_ADDRESS'], 'Process settings were not read.');
            $expect($config->timeout === 3 && SmtpConfig::fromEnvironment($local)->timeout === 5, 'Timeout leaked between settings sources.');
            $expect($config->username() === $credentials['SMTP_USERNAME'] && $config->password() === $credentials['SMTP_PASSWORD'], 'Process credentials missing.');
            $expect(SmtpConfig::fromEnvironment($local)->username() === null, 'Explicit settings inherited process credentials.');
            $expectInvalid([]);
        } finally {
            foreach ($previous as $key => $value) {
                putenv($value === false ? $key : $key . '=' . $value);
            }
        }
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
printf("SMTP configuration tests: %d scenarios passed.\n", count($tests));
