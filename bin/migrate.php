<?php

declare(strict_types=1);

use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Core\Database\DatabaseScriptException;
use WorldGraph\Core\Database\MigrationRunner;

if (PHP_SAPI !== 'cli' || !in_array(array_slice($argv, 1), [[], ['--status']], true)) {
    fwrite(STDERR, "Usage: php bin/migrate.php [--status]\n");
    exit(1);
}

try {
    $root = dirname(__DIR__);
    require $root . '/vendor/autoload.php';
    $pdo = (new ConnectionProvider(DatabaseConfig::fromEnvironment()))->getConnection();
    $runner = new MigrationRunner($pdo, $root . '/database/migrations');

    if (isset($argv[1])) {
        $status = $runner->status();
        foreach ($status as $name => $state) {
            echo "$state $name\n";
        }
        if ($status === []) {
            echo "No migrations.\n";
        }
    } else {
        $applied = $runner->migrate();
        foreach ($applied as $name) {
            echo "applied $name\n";
        }
        echo count($applied) . " migration(s) applied.\n";
    }
} catch (Throwable $error) {
    $reason = $error instanceof DatabaseScriptException ? $error->getMessage() : 'Check configuration and database access.';
    fwrite(STDERR, "Migration failed. $reason\n");
    exit(1);
}
