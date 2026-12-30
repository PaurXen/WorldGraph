<?php

declare(strict_types=1);

use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Repository\AccountTokenRepository;
use WorldGraph\Repository\UserRepository;
use WorldGraph\Service\LoginService;

require __DIR__ . '/DatabaseTestSupport.php';

inTestSchema('Email verification repository tests', static function (PDO $pdo, string $schema): void {
    // Reproduce an upgrade with existing users, including a demo account with a custom address.
    $migrations = dirname(__DIR__, 2) . '/database/migrations/';
    $pdo->exec(file_get_contents($migrations . '0001_create_users.sql'));
    $pdo->exec(file_get_contents($migrations . '0002_add_session_version.sql'));
    $password = bin2hex(random_bytes(24));
    $existing = $pdo->prepare(
        "INSERT INTO users (email, display_name, password_hash, session_version)
         VALUES (:email, 'Ada', :hash, 7) RETURNING id"
    );
    $email = 'ordinary@example.invalid';
    $demoEmail = 'custom@example.invalid';
    $existing->execute(['email' => $email, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
    $id = $existing->fetchColumn();
    $existing->execute(['email' => $demoEmail, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
    $demoId = $existing->fetchColumn();
    $pdo->prepare("INSERT INTO demo_seed_records VALUES ('demo_users', 'ada', :id)")->execute(['id' => $demoId]);
    $pdo->exec(file_get_contents($migrations . '0003_email_verification.sql'));
    $pdo->exec(file_get_contents($migrations . '0004_password_reset.sql'));

    $users = new UserRepository($pdo);
    $tokens = new AccountTokenRepository($pdo);
    $login = new LoginService(static fn () => $users);
    $account = $users->findById($id);
    checkDatabaseResult(!$account->canSignIn() && $account->sessionVersion === 8, 'old user sessions revoked');
    checkDatabaseResult($login->authenticate($email, 'incorrect')['message'] === 'auth.error.credentials', 'bad password stays neutral');
    checkDatabaseResult($login->authenticate($email, $password)['message'] === 'auth.error.unverified', 'old account awaits confirmation');
    checkDatabaseResult($login->authenticate($demoEmail, $password) === ['userId' => $demoId, 'sessionVersion' => 7], 'demo access retained');

    $first = hash('sha256', random_bytes(32));
    $second = hash('sha256', random_bytes(32));
    $pdo->beginTransaction();
    checkDatabaseResult(!$tokens->issue($demoId, $first), 'no verification for demo accounts');
    checkDatabaseResult($tokens->issue($id, $first), 'first link issued');
    checkDatabaseResult($tokens->status($first) === 'valid' && $tokens->status($second) === 'invalid', 'initial link states');
    checkDatabaseResult($pdo->query("SELECT expires_at - created_at = interval '24 hours' FROM account_tokens")->fetchColumn(), '24 hour lifetime');
    checkDatabaseResult(!$tokens->issue($id, $second), 'one-minute cooldown');
    $pdo->commit();

    $pdo->beginTransaction();
    $pdo->exec("UPDATE account_tokens SET created_at = created_at - interval '25 hours', expires_at = expires_at - interval '25 hours'");
    checkDatabaseResult($tokens->status($first) === 'expired' && !$tokens->confirm($first), 'expired link rejected');
    checkDatabaseResult(!$users->findById($id)->canSignIn(), 'expired link leaves account pending');
    $pdo->rollBack();

    $pdo->beginTransaction();
    $age = "UPDATE account_tokens SET created_at = created_at - interval '61 seconds', expires_at = expires_at - interval '61 seconds'";
    $pdo->exec($age);
    checkDatabaseResult($tokens->issue($id, $second) && $tokens->status($first) === 'valid', 'previous link survives resend');
    for ($i = 3; $i <= 5; $i++) {
        $pdo->exec($age);
        checkDatabaseResult($tokens->issue($id, hash('sha256', random_bytes(32))), 'allowed hourly delivery');
    }
    $pdo->exec($age);
    checkDatabaseResult(!$tokens->issue($id, hash('sha256', random_bytes(32))), 'five deliveries per hour');
    $pdo->exec("UPDATE account_tokens SET created_at = created_at - interval '1 hour', expires_at = expires_at - interval '1 hour'");
    checkDatabaseResult($tokens->issue($id, hash('sha256', random_bytes(32))), 'hourly quota released');
    $pdo->exec($age);
    $pdo->commit();

    $pdo->beginTransaction();
    checkDatabaseResult($tokens->confirm($first), 'confirmation before rollback');
    $pdo->rollBack();
    checkDatabaseResult($tokens->status($first) === 'valid' && !$users->findById($id)->canSignIn(), 'both writes roll back');

    // While the winning transaction remains open, a different link must wait for that account.
    $other = (new ConnectionProvider(DatabaseConfig::fromEnvironment()))->getConnection();
    $other->exec("SET search_path TO $schema");
    checkDatabaseResult($other->query('SELECT current_schema()')->fetchColumn() === $schema, 'second connection isolation');
    $otherTokens = new AccountTokenRepository($other);
    $pdo->beginTransaction();
    checkDatabaseResult($tokens->confirm($first), 'first confirmation succeeds');
    $other->beginTransaction();
    try {
        $other->exec("SET LOCAL lock_timeout = '150ms'");
        $otherTokens->confirm($second);
        throw new LogicException('second confirmation did not wait for the account lock');
    } catch (PDOException $error) {
        checkDatabaseResult($error->getCode() === '55P03', 'expected a competing account lock');
    } finally {
        $other->rollBack();
    }
    $pdo->commit();

    $other->beginTransaction();
    try {
        checkDatabaseResult(!$otherTokens->confirm($first) && !$otherTokens->confirm($second), 'replay and sibling link rejected');
        checkDatabaseResult(!$otherTokens->issue($id, hash('sha256', random_bytes(32))), 'verified account cannot receive more links');
    } finally {
        $other->rollBack();
    }
    checkDatabaseResult($tokens->status($first) === 'invalid' && $tokens->status($second) === 'invalid', 'no remaining valid links');
    checkDatabaseResult($pdo->query('SELECT count(used_at) FROM account_tokens')->fetchColumn() === 1, 'one link consumed');
    checkDatabaseResult($users->findById($id)->emailVerifiedAt?->getOffset() === 0, 'verification time in UTC');
    checkDatabaseResult($login->authenticate($email, $password) === ['userId' => $id, 'sessionVersion' => 8], 'password retained, stale session stays invalid');
});
