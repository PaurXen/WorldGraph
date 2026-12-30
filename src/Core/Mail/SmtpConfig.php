<?php

declare(strict_types=1);

namespace WorldGraph\Core\Mail;

use InvalidArgumentException;
use SensitiveParameter;
use SensitiveParameterValue;

final readonly class SmtpConfig
{
    private function __construct(
        public string $host,
        public int $port,
        public int $timeout,
        public string $fromAddress,
        public string $fromName,
        private ?SensitiveParameterValue $username,
        private ?SensitiveParameterValue $password,
    ) {
    }

    public static function fromEnvironment(#[SensitiveParameter] ?array $environment = null): self
    {
        $host = self::setting($environment, 'SMTP_HOST');
        $port = self::setting($environment, 'SMTP_PORT');
        $timeout = self::setting($environment, 'SMTP_TIMEOUT', '5');
        $address = self::setting($environment, 'MAIL_FROM_ADDRESS');
        $name = self::setting($environment, 'MAIL_FROM_NAME');
        $username = self::setting($environment, 'SMTP_USERNAME');
        $password = self::setting($environment, 'SMTP_PASSWORD');

        if (filter_var($host, FILTER_VALIDATE_IP) === false
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
        ) {
            throw new InvalidArgumentException('Invalid SMTP_HOST.');
        }
        if (preg_match('~^[0-9]{1,5}$~D', $port) !== 1 || (int) $port < 1 || (int) $port > 65535) {
            throw new InvalidArgumentException('Invalid SMTP_PORT.');
        }
        if (preg_match('~^[0-9]{1,2}$~D', $timeout) !== 1 || (int) $timeout < 1 || (int) $timeout > 60) {
            throw new InvalidArgumentException('Invalid SMTP_TIMEOUT.');
        }
        if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid MAIL_FROM_ADDRESS.');
        }
        if (trim($name) === '' || preg_match('~\p{Cc}~u', $name) !== 0) {
            throw new InvalidArgumentException('Invalid MAIL_FROM_NAME.');
        }
        if (($username === '') !== ($password === '') || ($username !== '' && trim($username) === '')) {
            throw new InvalidArgumentException('Set both SMTP_USERNAME and SMTP_PASSWORD or leave both empty.');
        }

        return new self(
            $host,
            (int) $port,
            (int) $timeout,
            $address,
            $name,
            $username === '' ? null : new SensitiveParameterValue($username),
            $password === '' ? null : new SensitiveParameterValue($password),
        );
    }

    public function username(): ?string
    {
        return $this->username?->getValue();
    }

    public function password(): ?string
    {
        return $this->password?->getValue();
    }

    private static function setting(
        #[SensitiveParameter] ?array $environment,
        string $key,
        string $default = '',
    ): string {
        if ($environment === null) {
            $value = getenv($key);
            if ($value === false) {
                $value = $default;
            }
        } else {
            $value = array_key_exists($key, $environment) ? $environment[$key] : $default;
        }
        if (!is_string($value) || preg_match('~[\x00-\x1f\x7f]~', $value) === 1) {
            throw new InvalidArgumentException('Invalid SMTP setting: ' . $key . '.');
        }

        return $value;
    }
}
