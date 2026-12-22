<?php

declare(strict_types=1);

namespace WorldGraph\Core\Database;

use Closure;
use PDO;
use Throwable;

final class DatabaseScripts
{
    /** @return array<int, string> Ordered script names, indexed from 1. */
    public static function files(string $directory, string $extension): array
    {
        $names = @scandir($directory);
        if ($names === false) {
            throw new DatabaseScriptException('Cannot read the script directory.');
        }

        $files = [];
        foreach ($names as $name) {
            if (in_array($name, ['.', '..', '.gitkeep'], true)) {
                continue;
            }

            $path = $directory . '/' . $name;
            if (!is_file($path) || is_link($path)
                || preg_match('/\A([0-9]{4})_[a-z][a-z0-9]*(?:_[a-z0-9]+)*\.(sql|php)\z/', $name, $parts) !== 1
                || $parts[2] !== $extension
            ) {
                throw new DatabaseScriptException('Invalid script entry. Expected NNNN_snake_case.' . $extension);
            }

            $number = (int) $parts[1];
            if ($number !== count($files) + 1) {
                throw new DatabaseScriptException("Duplicate or missing script number at $name.");
            }
            $files[$number] = $name;
        }

        return $files;
    }

    /** Hold the same session lock across all transactions of either writer. */
    public static function exclusively(PDO $pdo, Closure $operation): array
    {
        if ($pdo->inTransaction()) {
            throw new DatabaseScriptException('Scripts require a connection outside a transaction.');
        }

        $locked = $pdo->query("SELECT pg_try_advisory_lock(hashtextextended('worldgraph:database-scripts', 0))::int");
        if ((int) $locked->fetchColumn() !== 1) {
            throw new DatabaseScriptException('Another database script is running.');
        }

        try {
            return $operation();
        } finally {
            $pdo->query("SELECT pg_advisory_unlock(hashtextextended('worldgraph:database-scripts', 0))");
        }
    }

    public static function transaction(PDO $pdo, string $name, Closure $operation): void
    {
        $pdo->beginTransaction();
        try {
            $operation();
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $reason = $error instanceof DatabaseScriptException ? $error->getMessage() : 'Transaction failed.';
            throw new DatabaseScriptException("$name - $reason");
        }
    }
}
