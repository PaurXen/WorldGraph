<?php

declare(strict_types=1);

namespace WorldGraph\Core\Database;

use Closure;
use PDO;

final readonly class SeedRunner
{
    public function __construct(private PDO $pdo, private string $directory, private string $migrations)
    {
    }

    /** @return array<string, int> Number of new records per seed. */
    public function run(): array
    {
        return DatabaseScripts::exclusively($this->pdo, function (): array {
            $files = DatabaseScripts::files($this->directory, 'php');
            $status = (new MigrationRunner($this->pdo, $this->migrations))->status();
            if ($files !== [] && ($status === [] || in_array('pending', $status, true))) {
                throw new DatabaseScriptException('Apply migrations before loading demo data.');
            }

            $results = [];
            foreach ($files as $name) {
                DatabaseScripts::transaction($this->pdo, $name, function () use ($name, &$results): void {
                    $seed = require $this->directory . '/' . $name;
                    if (!$seed instanceof Closure) {
                        throw new DatabaseScriptException('Invalid seed script.');
                    }
                    $results[$name] = $seed($this->pdo);
                });
            }

            return $results;
        });
    }
}
