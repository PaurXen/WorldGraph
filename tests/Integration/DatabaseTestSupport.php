<?php

declare(strict_types=1);

use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

function checkDatabaseResult(bool $condition, string $scenario): void
{
    if (!$condition) {
        throw new LogicException($scenario);
    }
}

function inTestSchema(string $suite, Closure $test): void
{
    try {
        $pdo = (new ConnectionProvider(DatabaseConfig::fromEnvironment()))->getConnection();
        $schema = 'wg_test_' . bin2hex(random_bytes(12));
        $pdo->exec("CREATE SCHEMA $schema");
        try {
            // Exclude public entirely, including when a table is missing from this schema.
            $pdo->exec("SET search_path TO $schema");
            checkDatabaseResult($pdo->query('SELECT current_schema()')->fetchColumn() === $schema, 'schema isolation');
            $test($pdo, $schema);
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pdo->exec("DROP SCHEMA $schema CASCADE");
        }
    } catch (Throwable $error) {
        $message = $error::class === LogicException::class ? $error->getMessage() : $error::class;
        fwrite(STDERR, "$suite failed - $message\n");
        exit(1);
    }
    echo "$suite passed.\n";
}
