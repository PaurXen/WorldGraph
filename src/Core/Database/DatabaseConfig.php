<?php

declare(strict_types=1);

namespace WorldGraph\Core\Database;

use InvalidArgumentException;
use SensitiveParameter;

final readonly class DatabaseConfig
{
    private function __construct(
        private string $host,
        private int $port,
        private string $database,
        private string $username,
        #[SensitiveParameter] private string $password,
    ) {
    }

    public static function fromEnvironment(#[SensitiveParameter] ?array $environment = null): self
    {
        $environment ??= [
            'DB_HOST' => getenv('DB_HOST'),
            'DB_PORT' => getenv('DB_PORT'),
            'DB_NAME' => getenv('DB_NAME'),
            'DB_USER' => getenv('DB_USER'),
            'DB_PASSWORD' => getenv('DB_PASSWORD'),
        ];

        $host = self::required($environment, 'DB_HOST');
        $port = self::required($environment, 'DB_PORT');
        $database = self::required($environment, 'DB_NAME');
        $username = self::required($environment, 'DB_USER');
        $password = self::required($environment, 'DB_PASSWORD');

        foreach (['DB_HOST' => $host, 'DB_NAME' => $database] as $name => $value) {
            if (preg_match('~[;=\x00-\x1f\x7f]~', $value) === 1) {
                throw new InvalidArgumentException('Invalid database setting: ' . $name . '.');
            }
        }

        if (preg_match('~^[0-9]{1,5}$~D', $port) !== 1 || (int) $port < 1 || (int) $port > 65535) {
            throw new InvalidArgumentException('Invalid database setting: DB_PORT.');
        }

        return new self($host, (int) $port, $database, $username, $password);
    }

    public function dsn(): string
    {
        return sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;client_encoding=UTF8',
            self::quote($this->host),
            $this->port,
            self::quote($this->database),
        );
    }

    public function username(): string
    {
        return $this->username;
    }

    public function password(): string
    {
        return $this->password;
    }

    public function __debugInfo(): array
    {
        return [
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => '[redacted]',
        ];
    }

    private static function required(#[SensitiveParameter] array $environment, string $name): string
    {
        $value = $environment[$name] ?? null;
        if (!is_string($value) || $value === '' || str_contains($value, "\0")
            || $name !== 'DB_PASSWORD' && trim($value) === ''
        ) {
            throw new InvalidArgumentException('Invalid or missing database setting: ' . $name . '.');
        }

        return $value;
    }

    private static function quote(string $value): string
    {
        return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
    }
}
