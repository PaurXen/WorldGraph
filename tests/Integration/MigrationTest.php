<?php

declare(strict_types=1);

use WorldGraph\Core\Database\DatabaseScriptException;
use WorldGraph\Core\Database\MigrationRunner;
use WorldGraph\Core\Database\SeedRunner;

require __DIR__ . '/DatabaseTestSupport.php';

inTestSchema('Migration tests', static function (PDO $pdo, string $schema): void {
    $directory = dirname(__DIR__, 2) . '/storage/cache/' . $schema;
    checkDatabaseResult(mkdir($directory, 0700), 'fixture directory');
    $runner = new MigrationRunner($pdo, $directory);
    $reject = static function (string $expected) use ($runner): void {
        try {
            $runner->migrate();
            throw new LogicException("Expected rejection - $expected");
        } catch (DatabaseScriptException $error) {
            checkDatabaseResult(str_contains($error->getMessage(), $expected), "Wrong rejection - $expected");
        }
    };
    $exists = static function (string $name) use ($pdo): bool {
        $statement = $pdo->prepare('SELECT to_regclass(:name)');
        $statement->execute(['name' => $name]);
        return $statement->fetchColumn() !== null;
    };

    try {
        $one = "$directory/0001_initial.sql";
        $two = "$directory/0002_add_label.sql";
        $three = "$directory/0003_more.sql";
        checkDatabaseResult($runner->status() === [] && $runner->migrate() === [] && !$exists('schema_migrations'), 'empty directory');
        checkDatabaseResult((new SeedRunner($pdo, $directory, $directory))->run() === [], 'empty seed directory');
        file_put_contents($one, 'CREATE TABLE sample (id int); SELECT 1 / 0;');
        $reject('0001_initial.sql - Transaction failed');
        checkDatabaseResult(!$exists('sample') && !$exists('schema_migrations'), 'rollback first migration and registry');

        $sql = "CREATE TABLE sample (id int); INSERT INTO sample VALUES (42);";
        file_put_contents($one, $sql);
        file_put_contents($three, 'CREATE TABLE later (id int);');
        $reject('missing script number at 0003_more.sql');
        checkDatabaseResult(!$exists('sample'), 'preflight before first write');
        file_put_contents($two, 'ALTER TABLE sample ADD COLUMN label text; SELECT 1 / 0;');
        file_put_contents("$directory/0001_duplicate.sql", 'SELECT 1;');
        $reject('Duplicate or missing script number at 0001_initial.sql');
        unlink("$directory/0001_duplicate.sql");
        file_put_contents("$directory/invalid.sql", 'SELECT 1;');
        $reject('Invalid script entry');
        unlink("$directory/invalid.sql");

        $reject('0002_add_label.sql - Transaction failed');
        checkDatabaseResult($pdo->query('SELECT * FROM sample')->fetch() === ['id' => 42], 'first commit preserved and second reverted');
        checkDatabaseResult(!$exists('later') && $pdo->query('SELECT count(*) FROM schema_migrations')->fetchColumn() === 1, 'stop on failure');
        file_put_contents($two, 'ALTER TABLE sample ADD COLUMN label text; COMMIT;');
        $reject('0002_add_label.sql - Transaction failed');
        checkDatabaseResult($pdo->query('SELECT * FROM sample')->fetch() === ['id' => 42], 'transaction control escaped');
        file_put_contents($two, "ALTER TABLE sample ADD COLUMN label text DEFAULT 'A;B';");
        file_put_contents($one, $sql . ' -- changed');
        $reject('Applied migration changed: 0001_initial.sql');
        checkDatabaseResult(!$exists('later'), 'checksum mismatch blocks pending changes');
        file_put_contents($one, $sql);
        rename($one, "$directory/0001_renamed.sql");
        $reject('Applied migration changed: 0001_renamed.sql');
        rename("$directory/0001_renamed.sql", $one);
        checkDatabaseResult($runner->migrate() === [basename($two), basename($three)], 'resume in order');
        checkDatabaseResult($pdo->query('SELECT * FROM sample')->fetch() === ['id' => 42, 'label' => 'A;B'], 'data preserved');
        checkDatabaseResult($runner->migrate() === [], 'second run without changes');
        foreach ([$one, $two, $three] as $path) {
            unlink($path);
        }
        $reject('Missing migration or inconsistent history');
    } finally {
        foreach (glob($directory . '/*.sql') as $path) {
            unlink($path);
        }
        rmdir($directory);
    }
});
