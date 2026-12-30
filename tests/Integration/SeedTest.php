<?php

declare(strict_types=1);

use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Core\Database\DatabaseScripts;
use WorldGraph\Repository\UserRepository;

require __DIR__ . '/DatabaseTestSupport.php';

inTestSchema('Seed and CLI tests', static function (PDO $pdo, string $schema): void {
    $root = dirname(__DIR__, 2);
    $password = bin2hex(random_bytes(24));
    // The CLI uses fresh connections. Verify the isolated search path before launching either writer.
    putenv("PGOPTIONS=-c search_path=$schema");
    $probe = (new ConnectionProvider(DatabaseConfig::fromEnvironment()))->getConnection();
    checkDatabaseResult($probe->query('SELECT current_schema()')->fetchColumn() === $schema, 'CLI schema isolation');
    $cli = static function (array $args, int $code, string $expected, bool $withPassword = false) use ($root, $password): void {
        $environment = getenv();
        unset($environment['WORLDGRAPH_DEMO_PASSWORD']);
        if ($withPassword) {
            $environment['WORLDGRAPH_DEMO_PASSWORD'] = $password;
        }

        $process = proc_open([PHP_BINARY, ...$args], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $root, $environment);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $exit = proc_close($process);
        checkDatabaseResult(!str_contains($output, $password) && !str_contains($output, 'SQLSTATE'), 'unsafe CLI diagnostics');
        checkDatabaseResult($exit === $code && str_contains($output, $expected), "CLI expected $code and $expected");
    };

    $status = ['bin/migrate.php', '--status'];
    $migrate = ['bin/migrate.php'];
    $seed = ['bin/seed.php'];
    $cli(['bin/migrate.php', '--reset'], 1, 'Usage');
    $cli(['bin/seed.php', '--reset'], 1, 'Usage');
    $cli($status, 0, 'pending 0001_create_users.sql');
    $cli($seed, 1, 'Apply migrations');
    checkDatabaseResult($pdo->query("SELECT to_regclass('schema_migrations')")->fetchColumn() === null, 'read-only status');
    DatabaseScripts::exclusively($pdo, static function () use ($cli, $migrate, $seed): array {
        $cli($migrate, 1, 'Another database script');
        $cli($seed, 1, 'Another database script');
        return [];
    });

    $cli($migrate, 0, 'applied 0001_create_users.sql');
    $cli($status, 0, 'applied 0001_create_users.sql');
    $cli($migrate, 0, '0 migration(s) applied');
    $cli($seed, 1, 'WORLDGRAPH_DEMO_PASSWORD');
    $users = new UserRepository($pdo);
    $other = $users->create('JAN@example.invalid', 'Existing', password_hash($password, PASSWORD_DEFAULT));
    checkDatabaseResult(!$other->canSignIn(), 'a demo email alone cannot bypass verification');
    $cli($seed, 1, 'unrelated account', true);
    checkDatabaseResult($users->findByEmail('ada@example.invalid') === null, 'partial seed rolled back');
    checkDatabaseResult($users->findById($other->id) == $other, 'unrelated account unchanged');
    checkDatabaseResult($pdo->query('SELECT count(*) FROM demo_seed_records')->fetchColumn() === 0, 'markers rolled back');

    $pdo->exec("UPDATE users SET email = 'other@example.invalid' WHERE display_name = 'Existing'");
    $cli($seed, 0, '2 added', true);
    $demo = $users->findByEmail('ada@example.invalid');
    checkDatabaseResult($demo->canSignIn() && $demo->isDemo && $demo->emailVerifiedAt === null, 'demo exemption after seed');
    $hashes = $pdo->query('SELECT password_hash FROM users JOIN demo_seed_records ON user_id = id')->fetchAll(PDO::FETCH_COLUMN);
    checkDatabaseResult(count(array_unique($hashes)) === 2, 'distinct demo hashes');
    foreach ($hashes as $hash) {
        checkDatabaseResult(password_verify($password, $hash), 'demo hash verification');
    }
    $update = $pdo->prepare("UPDATE users SET email = 'new@example.invalid', display_name = 'Edited', password_hash = :hash
                             WHERE email = 'ada@example.invalid'");
    $update->execute(['hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT)]);
    $before = $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
    $cli($seed, 0, '0 added');
    checkDatabaseResult($users->findByEmail('new@example.invalid')->canSignIn(), 'demo identity survives email change');
    checkDatabaseResult($before === $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll(), 'seed overwrote edits or duplicated records');

    try {
        $pdo->exec('DELETE FROM users WHERE id IN (SELECT user_id FROM demo_seed_records)');
        throw new LogicException('demo mapping did not protect its reference');
    } catch (PDOException $error) {
        checkDatabaseResult($error->getCode() === '23001', 'expected ON DELETE RESTRICT');
    }
    $pdo->exec("UPDATE schema_migrations SET checksum = 'changed'");
    $cli($status, 1, 'Applied migration changed');
    $cli($seed, 1, 'Applied migration changed');
});
