<?php

declare(strict_types=1);

use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Domain\User\AccountToken;
use WorldGraph\Repository\AccountTokenRepository;
use WorldGraph\Repository\UserRepository;
use WorldGraph\Service\AccountSettingsService;

require __DIR__ . '/DatabaseTestSupport.php';

inTestSchema('Password reset repository tests', static function (PDO $pdo, string $schema): void {
    $migrations = dirname(__DIR__, 2) . '/database/migrations/';
    foreach (['0001_create_users.sql', '0002_add_session_version.sql', '0003_email_verification.sql'] as $name) {
        $pdo->exec(file_get_contents($migrations . $name));
    }

    // Upgrade a schema that already has an outstanding verification link.
    $users = new UserRepository($pdo);
    $password = bin2hex(random_bytes(16));
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $pending = $users->create('pending@example.invalid', 'Pending', $passwordHash);
    $demo = $users->create('demo@example.invalid', 'Demo', $passwordHash);
    $pdo->prepare("INSERT INTO demo_seed_records VALUES ('demo_users', 'demo', :id)")->execute(['id' => $demo->id]);
    $pdo->prepare('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE id = :id')->execute(['id' => $demo->id]);
    $verification = AccountToken::generate()->digest();
    $pdo->prepare("INSERT INTO account_tokens (user_id, purpose, token_hash, expires_at)
        VALUES (:id, 'email_verification', :hash, CURRENT_TIMESTAMP + interval '24 hours')")
        ->execute(['id' => $pending->id, 'hash' => $verification]);
    $pdo->exec(file_get_contents($migrations . '0004_password_reset.sql'));

    $tokens = new AccountTokenRepository($pdo);
    $first = AccountToken::generate()->digest();
    $second = AccountToken::generate()->digest();
    $pdo->beginTransaction();
    checkDatabaseResult(!$tokens->issuePasswordReset($pending->id, $first)
        && !$tokens->issuePasswordReset($demo->id, $first), 'unverified and demo accounts excluded');
    checkDatabaseResult($tokens->passwordResetStatus($verification) === 'invalid'
        && $tokens->passwordResetUser($verification) === null, 'verification link cannot reset passwords');
    checkDatabaseResult($tokens->confirm($verification), 'migration keeps previous verification link usable');
    $user = $users->findById($pending->id);
    checkDatabaseResult($tokens->issuePasswordReset($user->id, $first), 'reset has an independent cooldown');
    checkDatabaseResult(!$tokens->issuePasswordReset($user->id, $second), 'one reset per minute');
    checkDatabaseResult($tokens->status($first) === 'invalid' && !$tokens->confirm($first), 'reset cannot verify email');
    checkDatabaseResult($tokens->passwordResetStatus($first) === 'valid'
        && $tokens->passwordResetUser($first) == $user, 'active reset identifies the right account');
    $record = $pdo->query("SELECT issued_session_version, expires_at - created_at = interval '30 minutes' AS lifetime
        FROM account_tokens WHERE purpose = 'password_reset'")->fetch();
    checkDatabaseResult($record['issued_session_version'] === $user->sessionVersion && $record['lifetime'], 'version and lifetime');
    $pdo->commit();

    $pdo->beginTransaction();
    $pdo->exec("UPDATE account_tokens SET created_at = created_at - interval '31 minutes',
        expires_at = expires_at - interval '31 minutes' WHERE purpose = 'password_reset'");
    checkDatabaseResult($tokens->passwordResetStatus($first) === 'expired' && $tokens->passwordResetUser($first) === null
        && !$tokens->consumePasswordReset($first, $user), 'expired link is unusable');
    $pdo->rollBack();

    $age = "UPDATE account_tokens SET created_at = created_at - interval '61 seconds',
        expires_at = expires_at - interval '61 seconds' WHERE purpose = 'password_reset' AND used_at IS NULL";
    $pdo->beginTransaction();
    $pdo->exec($age);
    checkDatabaseResult($tokens->issuePasswordReset($user->id, $second)
        && $tokens->passwordResetStatus($first) === 'valid', 'resending preserves first link');
    for ($i = 3; $i <= 5; $i++) {
        $pdo->exec($age);
        checkDatabaseResult($tokens->issuePasswordReset($user->id, AccountToken::generate()->digest()), 'allowed reset quota');
    }
    $pdo->exec($age);
    checkDatabaseResult(!$tokens->issuePasswordReset($user->id, AccountToken::generate()->digest()), 'five resets per hour');
    $pdo->commit();

    $newPassword = bin2hex(random_bytes(16));
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    checkDatabaseResult($tokens->consumePasswordReset($first, $user)
        && $users->updatePassword($user, $newHash) === $user->sessionVersion + 1, 'reset inside transaction');
    $pdo->rollBack();
    checkDatabaseResult($tokens->passwordResetStatus($first) === 'valid'
        && $users->passwordHashFor($user) === $passwordHash, 'rollback preserves link, password and session version');

    // Two different links for one account must compete for the same lock.
    $other = (new ConnectionProvider())->getConnection();
    $other->exec("SET search_path TO $schema");
    checkDatabaseResult($other->query('SELECT current_schema()')->fetchColumn() === $schema, 'second connection isolation');
    $competing = new AccountTokenRepository($other);
    $pdo->beginTransaction();
    checkDatabaseResult($tokens->consumePasswordReset($first, $user), 'first link consumed');
    $other->beginTransaction();
    try {
        $other->exec("SET LOCAL lock_timeout = '150ms'");
        $competing->consumePasswordReset($second, $user);
        throw new LogicException('second reset did not wait for the account lock');
    } catch (PDOException $error) {
        checkDatabaseResult($error->getCode() === '55P03', 'expected a competing account lock');
    } finally {
        $other->rollBack();
    }
    checkDatabaseResult($users->updatePassword($user, $newHash) === $user->sessionVersion + 1, 'successful password change');
    $pdo->commit();

    $current = $users->findById($user->id);
    $pdo->beginTransaction();
    checkDatabaseResult(!$tokens->consumePasswordReset($first, $current)
        && !$tokens->consumePasswordReset($second, $user)
        && !$tokens->consumePasswordReset($second, $current)
        && $tokens->passwordResetStatus($second) === 'invalid'
        && $tokens->passwordResetUser($second) === null, 'all earlier links and stale callers refused');
    $pdo->exec("UPDATE account_tokens SET created_at = created_at - interval '1 hour',
        expires_at = expires_at - interval '1 hour', used_at = used_at - interval '1 hour' WHERE purpose = 'password_reset'");
    $third = AccountToken::generate()->digest();
    checkDatabaseResult($tokens->issuePasswordReset($current->id, $third), 'fresh link after quota expires');
    $pdo->commit();

    $settings = new AccountSettingsService(static fn () => $users);
    $result = $settings->changePassword($current, $newPassword, $password, $password);
    checkDatabaseResult(isset($result['sessionVersion']) && $tokens->passwordResetStatus($third) === 'invalid'
        && $tokens->passwordResetUser($third) === null, 'settings password change invalidates prior reset links');
});
