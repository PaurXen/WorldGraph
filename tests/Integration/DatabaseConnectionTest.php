<?php

declare(strict_types=1);

use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Core\Database\ConnectionProvider;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$expectConnectionFailure = static function (ConnectionProvider $provider, array $privateValues) use ($expect): RuntimeException {
    try {
        $provider->getConnection();
    } catch (RuntimeException $error) {
        $expect(!$error instanceof PDOException, 'A raw PDO exception escaped the connection boundary.');
        $expect($error->getPrevious() === null, 'A connection error retained the driver exception.');
        foreach ($privateValues as $value) {
            $expect($value === '' || !str_contains((string) $error, $value), 'A connection error exposed private configuration.');
        }
        return $error;
    }
    $expect(false, 'An invalid connection configuration unexpectedly connected.');
};

try {
    $environment = [];
    foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $key) {
        $environment[$key] = getenv($key);
    }
    $config = DatabaseConfig::fromEnvironment();
    $provider = new ConnectionProvider($config);
} catch (Throwable $error) {
    fwrite(STDERR, 'Database connection tests: setup failed; check the runtime environment (' . $error::class . ').' . PHP_EOL);
    exit(1);
}

$tests = [
    'the configured PostgreSQL connection executes a read-only query' => static function () use ($provider, $expect): void {
        $pdo = $provider->getConnection();
        $expect($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql', 'The configured driver is not PostgreSQL.');
        $expect((int) $pdo->query('SELECT 1')->fetchColumn() === 1, 'A real PostgreSQL query failed.');
    },
    'bound text is returned verbatim rather than interpreted as SQL' => static function () use ($provider, $expect): void {
        $value = "Asteria '); SELECT 99; -- \\ Łódź\n:another_parameter";
        $statement = $provider->getConnection()->prepare('SELECT CAST(:value AS text) AS bound_value');
        $statement->execute(['value' => $value]);
        $expect($statement->fetchColumn() === $value, 'Parameter binding changed the text or its encoding.');
    },
    'default fetches use named columns without duplicate numeric keys' => static function () use ($provider, $expect): void {
        $row = $provider->getConnection()->query("SELECT 1 AS first_value, 'second' AS second_value")->fetch();
        $expect(is_array($row) && array_keys($row) === ['first_value', 'second_value'], 'Default fetching did not produce an associative row.');
    },
    'a provider returns the same PDO object for repeated requests' => static function () use ($provider, $expect): void {
        $expect($provider->getConnection() === $provider->getConnection(), 'One provider opened multiple connection objects.');
    },
    'independent providers do not share a global connection' => static function () use ($config, $provider, $expect): void {
        $other = new ConnectionProvider($config);
        $expect($provider->getConnection() !== $other->getConnection(), 'Independent providers share a global PDO object.');
        $firstBackend = $provider->getConnection()->query('SELECT pg_backend_pid()')->fetchColumn();
        $otherBackend = $other->getConnection()->query('SELECT pg_backend_pid()')->fetchColumn();
        $expect($firstBackend !== $otherBackend, 'Independent providers unexpectedly share a PostgreSQL session.');
    },
    'connections use UTF-8 native preparation and nonpersistent handles' => static function () use ($provider, $expect): void {
        $pdo = $provider->getConnection();
        $expect($pdo->query('SHOW client_encoding')->fetchColumn() === 'UTF8', 'Connection text encoding is not UTF-8.');
        $expect(!(bool) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES), 'Emulated preparation was enabled.');
        $expect(!(bool) $pdo->getAttribute(PDO::ATTR_PERSISTENT), 'Persistent connections were enabled.');
    },
    'SQL failures remain catchable by the calling operation' => static function () use ($provider, $expect): void {
        try {
            $provider->getConnection()->query('SELECT worldgraph_missing_column_for_connection_test');
        } catch (PDOException) {
            return;
        }
        $expect(false, 'A SQL error did not throw a PDO exception.');
    },
    'an unavailable database is contacted only when its connection is requested' => static function () use ($environment, $expectConnectionFailure): void {
        $missingDatabase = 'wg_missing_' . bin2hex(random_bytes(12));
        $broken = new ConnectionProvider(DatabaseConfig::fromEnvironment(array_replace($environment, ['DB_NAME' => $missingDatabase])));
        $expectConnectionFailure($broken, [$missingDatabase, $environment['DB_PASSWORD']]);
    },
    'invalid credentials produce a sanitized connection failure' => static function () use ($environment, $expectConnectionFailure): void {
        $missingUser = 'wg_missing_' . bin2hex(random_bytes(12));
        $privatePassword = 'synthetic-password-' . bin2hex(random_bytes(12));
        $broken = new ConnectionProvider(DatabaseConfig::fromEnvironment(array_replace($environment, [
            'DB_USER' => $missingUser,
            'DB_PASSWORD' => $privatePassword,
        ])));
        $expectConnectionFailure($broken, [$missingUser, $privatePassword]);
    },
    'a failed attempt is not stored as the provider connection' => static function () use ($environment, $expectConnectionFailure, $expect): void {
        $missingDatabase = 'wg_missing_' . bin2hex(random_bytes(12));
        $broken = new ConnectionProvider(DatabaseConfig::fromEnvironment(array_replace($environment, ['DB_NAME' => $missingDatabase])));
        $first = $expectConnectionFailure($broken, [$missingDatabase, $environment['DB_PASSWORD']]);
        $second = $expectConnectionFailure($broken, [$missingDatabase, $environment['DB_PASSWORD']]);
        $expect($first !== $second, 'The provider rethrew a cached failure instead of retrying.');
    },
    'the caller controls a transaction on the shared connection' => static function () use ($provider, $expect): void {
        $pdo = $provider->getConnection();
        $expect(!$pdo->inTransaction(), 'The provider started a transaction automatically.');
        try {
            $pdo->beginTransaction();
            $expect($provider->getConnection() === $pdo && $pdo->inTransaction(), 'Obtaining the connection changed the active transaction.');
            $expect((int) $pdo->query('SELECT 1')->fetchColumn() === 1, 'A read-only transaction query failed.');
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
        $expect(!$pdo->inTransaction(), 'The read-only transaction was not closed.');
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
    fprintf(STDERR, "Database connection tests: %d failures across %d scenarios.\n", count($failures), count($tests));
    exit(1);
}
printf("Database connection tests: %d scenarios passed.\n", count($tests));
