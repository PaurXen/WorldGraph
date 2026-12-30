<?php

declare(strict_types=1);

use WorldGraph\Core\Database\DatabaseConfig;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$environment = [
    'DB_HOST' => 'database.test',
    'DB_PORT' => '5432',
    'DB_NAME' => 'worldgraph_test',
    'DB_USER' => 'worldgraph_reader',
    'DB_PASSWORD' => 'configuration-test-secret',
];
$expectInvalid = static function (array $values) use ($expect): InvalidArgumentException {
    try {
        DatabaseConfig::fromEnvironment($values);
    } catch (InvalidArgumentException $error) {
        return $error;
    }
    $expect(false, 'Invalid configuration was accepted.');
};

$tests = [
    'complete environment produces a PostgreSQL connection configuration' => static function () use ($environment, $expect): void {
        $config = DatabaseConfig::fromEnvironment($environment);
        $expect(str_starts_with($config->dsn(), 'pgsql:'), 'The PostgreSQL driver must be selected.');
        $expect(str_contains($config->dsn(), $environment['DB_HOST']), 'The configured host was lost.');
        $expect(str_contains($config->dsn(), $environment['DB_NAME']), 'The configured database was lost.');
        $expect($config->username() === $environment['DB_USER'], 'The configured username was changed.');
        $expect($config->password() === $environment['DB_PASSWORD'], 'The configured password was changed.');
    },
    'each connection setting is required' => static function () use ($environment, $expectInvalid): void {
        foreach (array_keys($environment) as $key) {
            $values = $environment;
            unset($values[$key]);
            $expectInvalid($values);
        }
    },
    'environment values must be strings rather than coerced input' => static function () use ($environment, $expectInvalid): void {
        foreach (array_keys($environment) as $key) {
            foreach ([null, false, true, 5432, 1.5, [], new stdClass()] as $value) {
                $expectInvalid(array_replace($environment, [$key => $value]));
            }
        }
    },
    'empty values and whitespace-only connection identities are rejected' => static function () use ($environment, $expectInvalid): void {
        foreach (array_keys($environment) as $key) {
            $expectInvalid(array_replace($environment, [$key => '']));
        }
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER'] as $key) {
            $expectInvalid(array_replace($environment, [$key => '   ']));
        }
    },
    'ports must be decimal integers in the TCP port range' => static function () use ($environment, $expectInvalid): void {
        foreach (['0', '65536', '-1', '+5432', '5432.0', '5e3', ' 5432', '5432 ', '5432;host=other', '999999999999999999999999'] as $port) {
            $expectInvalid(array_replace($environment, ['DB_PORT' => $port]));
        }
    },
    'the lowest and highest valid ports remain usable in the DSN' => static function () use ($environment, $expect): void {
        foreach (['1', '65535'] as $port) {
            $config = DatabaseConfig::fromEnvironment(array_replace($environment, ['DB_PORT' => $port]));
            $expect(preg_match('~(?:^|;)port=' . $port . '(?:;|$)~', $config->dsn()) === 1, 'A valid boundary port was not preserved.');
        }
    },
    'DSN delimiters and control characters cannot expand host or database settings' => static function () use ($environment, $expectInvalid): void {
        foreach (['DB_HOST', 'DB_NAME'] as $key) {
            foreach (["database;user=other", "database=other", "database\nuser=other", "database\rhost=other", "database\tother", "database\0other", "database\x7fother"] as $value) {
                $expectInvalid(array_replace($environment, [$key => $value]));
            }
        }
    },
    'NUL is rejected in every string connection setting' => static function () use ($environment, $expectInvalid): void {
        foreach (array_keys($environment) as $key) {
            $expectInvalid(array_replace($environment, [$key => "value\0suffix"]));
        }
    },
    'credentials are preserved separately from the DSN' => static function () use ($environment, $expect): void {
        $username = "reader'\\;=other";
        $password = "  password'\\;=value\nZażółć  ";
        $config = DatabaseConfig::fromEnvironment(array_replace($environment, ['DB_USER' => $username, 'DB_PASSWORD' => $password]));
        $expect($config->username() === $username, 'The username was modified instead of passed separately.');
        $expect($config->password() === $password, 'Whitespace or special characters in the password were modified.');
        $expect(!str_contains($config->dsn(), $username) && !str_contains($config->dsn(), $password), 'The DSN contains credentials.');
        $expect(!str_contains($config->dsn(), 'user=') && !str_contains($config->dsn(), 'password='), 'Credentials were embedded in the DSN.');
        $spaces = DatabaseConfig::fromEnvironment(array_replace($environment, ['DB_PASSWORD' => '   ']));
        $expect($spaces->password() === '   ', 'A nonempty password containing spaces was trimmed or rejected.');
    },
    'quoted host and database values cannot terminate their DSN values' => static function () use ($environment, $expect): void {
        $config = DatabaseConfig::fromEnvironment(array_replace($environment, [
            'DB_HOST' => "database' other",
            'DB_NAME' => "world\\name' other",
        ]));
        $expect(str_contains($config->dsn(), "host='database\\' other'"), 'A host quote was not escaped inside its value.');
        $expect(str_contains($config->dsn(), "dbname='world\\\\name\\' other'"), 'Database quotes or backslashes were not escaped inside its value.');
    },
    'debug output redacts the database password' => static function () use ($environment, $expect): void {
        $config = DatabaseConfig::fromEnvironment($environment);
        ob_start();
        try {
            var_dump($config);
            $debug = ob_get_contents();
            $expect(is_string($debug) && !str_contains($debug, $environment['DB_PASSWORD']), 'Debug output exposed the password.');
        } finally {
            ob_end_clean();
        }
    },
    'validation failures do not repeat rejected values or credentials' => static function () use ($environment, $expect, $expectInvalid): void {
        $marker = 'private-configuration-marker';
        foreach (['DB_HOST', 'DB_NAME'] as $key) {
            $error = $expectInvalid(array_replace($environment, [$key => $marker . ';user=other']));
            $expect(!str_contains($error->getMessage(), $marker), 'A rejected value was included in a validation error.');
            $expect(!str_contains($error->getMessage(), $environment['DB_PASSWORD']), 'A validation error exposed credentials.');
        }
    },
    'native environment loading is explicit and supplied arrays do not inherit process settings' => static function () use ($environment, $expect, $expectInvalid): void {
        $previous = [];
        foreach (array_keys($environment) as $key) {
            $previous[$key] = getenv($key);
        }
        try {
            foreach ($environment as $key => $value) {
                $expect(putenv($key . '=' . $value), 'Could not set a private process fixture.');
            }
            $native = DatabaseConfig::fromEnvironment();
            $explicit = DatabaseConfig::fromEnvironment($environment);
            $expect($native->dsn() === $explicit->dsn(), 'The process environment was not read.');
            $expect($native->username() === $explicit->username() && $native->password() === $explicit->password(), 'Process credentials were not read.');
            $incomplete = $environment;
            unset($incomplete['DB_NAME']);
            $expectInvalid($incomplete);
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
    fprintf(STDERR, "Database configuration tests: %d failures across %d scenarios.\n", count($failures), count($tests));
    exit(1);
}
printf("Database configuration tests: %d scenarios passed.\n", count($tests));
