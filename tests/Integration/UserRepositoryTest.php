<?php

declare(strict_types=1);

use WorldGraph\Core\Database\MigrationRunner;
use WorldGraph\Domain\User\EmailAlreadyUsed;
use WorldGraph\Repository\UserRepository;

require __DIR__ . '/DatabaseTestSupport.php';

inTestSchema('User repository tests', static function (PDO $pdo): void {
    (new MigrationRunner($pdo, dirname(__DIR__, 2) . '/database/migrations'))->migrate();
    $users = new UserRepository($pdo);
    $hash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    $name = "Łucja O'Connor";
    $user = $users->create(' Ada@Example.invalid ', " $name ", $hash);
    checkDatabaseResult($user->id > 0 && $user->displayName === $name && $user->email === 'Ada@Example.invalid', 'create');
    checkDatabaseResult($user->createdAt->getOffset() === 0, 'UTC timestamp');
    checkDatabaseResult(!$user->isDemo && $user->emailVerifiedAt === null && !$user->canSignIn(), 'new account awaits verification');
    checkDatabaseResult($users->findById($user->id) == $user, 'read by ID');
    checkDatabaseResult($users->findByEmail(' ada@example.INVALID ') == $user, 'case-insensitive lookup');
    checkDatabaseResult(!str_contains(serialize($user), $hash), 'no password hash in account data');
    $credentials = $users->findCredentialsByEmail(' ada@example.INVALID ');
    checkDatabaseResult($credentials['user'] == $user && $credentials['password_hash'] === $hash, 'versioned credentials lookup');
    checkDatabaseResult($users->findCredentialsByEmail('missing@example.invalid') === null, 'missing credentials');
    checkDatabaseResult($users->findById(-1) === null && $users->findByEmail('missing@example.invalid') === null, 'missing account');
    $other = $users->create('another@example.invalid', $name, $hash);
    checkDatabaseResult($other->id !== $user->id, 'same display name for different users');
    checkDatabaseResult($users->passwordHashFor($user) === $hash, 'current password by authenticated account');
    $newName = 'Łucja O\'Neill & "Żaneta"';
    checkDatabaseResult($users->updateDisplayName($user, " $newName ")
        && $users->findById($user->id)->displayName === $newName
        && $users->findById($other->id) == $other, 'rename preserves punctuation and only changes the selected account');
    try {
        $users->updatePassword($user, bin2hex(random_bytes(24)));
        throw new LogicException('unhashed replacement accepted');
    } catch (InvalidArgumentException) {
        checkDatabaseResult($users->passwordHashFor($user) === $hash, 'invalid replacement leaves credentials unchanged');
    }
    $nextHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    checkDatabaseResult($users->updatePassword($user, $nextHash) === 2, 'password and version changed together');
    checkDatabaseResult($users->updatePassword($user, $hash) === null && !$users->updateDisplayName($user, 'Stale')
        && $users->passwordHashFor($user) === null, 'a concurrent request cannot use a revoked version');
    $updated = $users->findById($user->id);
    checkDatabaseResult($updated->displayName === $newName && $users->passwordHashFor($updated) === $nextHash
        && $users->findById($other->id) == $other, 'first password change wins, other account intact');

    try {
        $users->create('ADA@EXAMPLE.INVALID', 'Duplicate', $hash);
        throw new LogicException('duplicate email accepted');
    } catch (EmailAlreadyUsed $error) {
        checkDatabaseResult($error->getPrevious() === null, 'driver exception leaked');
    }
    try {
        $pdo->exec("INSERT INTO users (email, display_name, password_hash)
                    SELECT lower(email), display_name, password_hash FROM users");
        throw new LogicException('direct duplicate accepted by PostgreSQL');
    } catch (PDOException $error) {
        checkDatabaseResult($error->getCode() === '23505', 'expected a PostgreSQL uniqueness violation');
    }

    try {
        $users->create('bad@example.invalid', 'Invalid', bin2hex(random_bytes(24)));
        throw new LogicException('unhashed credential accepted');
    } catch (InvalidArgumentException) {
        checkDatabaseResult($users->findByEmail('bad@example.invalid') === null, 'unhashed credential persisted');
    }
    $pdo->beginTransaction();
    $users->create('temporary@example.invalid', 'Temporary', $hash);
    $pdo->rollBack();
    checkDatabaseResult($users->findByEmail('temporary@example.invalid') === null, 'caller controls transaction');
});
