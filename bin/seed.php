<?php

declare(strict_types=1);

use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Core\Database\DatabaseScriptException;
use WorldGraph\Core\Database\SeedRunner;

if (PHP_SAPI !== 'cli' || $argc !== 1) {
    fwrite(STDERR, "Usage: php bin/seed.php\n");
    exit(1);
}

try {
    $root = dirname(__DIR__);
    require $root . '/vendor/autoload.php';
    $pdo = (new ConnectionProvider(DatabaseConfig::fromEnvironment()))->getConnection();
    $runner = new SeedRunner($pdo, $root . '/database/seeds', $root . '/database/migrations');
    $results = $runner->run();
    foreach ($results as $name => $count) {
        echo "$name - $count added\n";
    }
    if ($results === []) {
        echo "No seeds.\n";
    }
} catch (Throwable $error) {
    $reason = $error instanceof DatabaseScriptException ? $error->getMessage() : 'Check configuration and database access.';
    fwrite(STDERR, "Seed failed. $reason\n");
    exit(1);
}
