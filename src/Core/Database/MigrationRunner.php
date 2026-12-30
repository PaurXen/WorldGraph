<?php

declare(strict_types=1);

namespace WorldGraph\Core\Database;

use PDO;

final readonly class MigrationRunner
{
    public function __construct(private PDO $pdo, private string $directory)
    {
    }

    /** @return array<string, string> Filename to applied/pending. No writes, even on a fresh database. */
    public function status(): array
    {
        $status = [];
        foreach ($this->plan() as $file) {
            $status[$file['name']] = $file['applied'] ? 'applied' : 'pending';
        }

        return $status;
    }

    /** @return list<string> Newly applied migrations. */
    public function migrate(): array
    {
        return DatabaseScripts::exclusively($this->pdo, function (): array {
            $applied = [];
            foreach ($this->plan() as $number => $file) {
                if ($file['applied']) {
                    continue;
                }

                DatabaseScripts::transaction($this->pdo, $file['name'], function () use ($number, $file): void {
                    if ($number === 1) {
                        $this->pdo->exec(
                            'CREATE TABLE IF NOT EXISTS schema_migrations (
                                version integer PRIMARY KEY CHECK (version > 0),
                                filename text NOT NULL UNIQUE,
                                checksum text NOT NULL,
                                applied_at timestamptz NOT NULL DEFAULT clock_timestamp()
                            )'
                        );
                    }

                    // PostgreSQL forbids transaction control inside this block, even in a multi-statement file.
                    $body = 'BEGIN EXECUTE ' . $this->pdo->quote($file['sql']) . '; END';
                    $this->pdo->exec('DO ' . $this->pdo->quote($body));

                    $insert = $this->pdo->prepare(
                        'INSERT INTO schema_migrations (version, filename, checksum) VALUES (:version, :name, :checksum)'
                    );
                    $insert->execute(['version' => $number, 'name' => $file['name'], 'checksum' => $file['checksum']]);
                });
                $applied[] = $file['name'];
            }

            return $applied;
        });
    }

    private function plan(): array
    {
        $files = DatabaseScripts::files($this->directory, 'sql');
        $plan = [];
        foreach ($files as $number => $name) {
            $sql = @file_get_contents($this->directory . '/' . $name);
            if ($sql === false || trim($sql) === '' || str_contains($sql, "\0") || preg_match('//u', $sql) !== 1) {
                throw new DatabaseScriptException("Unreadable, empty or invalid UTF-8 migration $name.");
            }
            $plan[$number] = ['name' => $name, 'sql' => $sql, 'checksum' => hash('sha256', $sql), 'applied' => false];
        }

        if ($this->pdo->query("SELECT to_regclass('schema_migrations')")->fetchColumn() === null) {
            return $plan;
        }

        $history = $this->pdo->query('SELECT version, filename, checksum FROM schema_migrations ORDER BY version');
        $expected = 1;
        foreach ($history as $row) {
            $number = (int) $row['version'];
            if ($number !== $expected || !isset($plan[$number])) {
                throw new DatabaseScriptException("Missing migration or inconsistent history at version $expected.");
            }
            $file = $plan[$number];
            if ($row['filename'] !== $file['name'] || $row['checksum'] !== $file['checksum']) {
                throw new DatabaseScriptException('Applied migration changed: ' . $file['name']);
            }
            $plan[$number]['applied'] = true;
            $expected++;
        }

        return $plan;
    }
}
