<?php

declare(strict_types=1);

use WorldGraph\Core\Database\DatabaseScriptException;
use WorldGraph\Domain\User\EmailAlreadyUsed;
use WorldGraph\Repository\UserRepository;

return static function (PDO $pdo): int {
    $users = new UserRepository($pdo);
    $records = [
        'ada' => ['ada@example.invalid', 'Ada Demo'],
        'jan' => ['jan@example.invalid', 'Jan Demo'],
    ];
    $lookup = $pdo->prepare(
        'SELECT user_id FROM demo_seed_records WHERE seed_name = :seed AND record_key = :key'
    );
    $mark = $pdo->prepare(
        'INSERT INTO demo_seed_records (seed_name, record_key, user_id) VALUES (:seed, :key, :id)'
    );
    $created = 0;
    foreach ($records as $key => [$email, $name]) {
        $identity = ['seed' => 'demo_users', 'key' => $key];
        $lookup->execute($identity);
        if ($lookup->fetchColumn() !== false) {
            continue;
        }

        $password = getenv('WORLDGRAPH_DEMO_PASSWORD');
        if ($password === false || trim($password) === '') {
            throw new DatabaseScriptException('Set WORLDGRAPH_DEMO_PASSWORD for new demo accounts.');
        }
        try {
            $user = $users->create($email, $name, password_hash($password, PASSWORD_ARGON2ID));
        } catch (EmailAlreadyUsed) {
            throw new DatabaseScriptException('A demo email belongs to an unrelated account.');
        }

        $mark->execute($identity + ['id' => $user->id]);
        $created++;
    }

    return $created;
};
