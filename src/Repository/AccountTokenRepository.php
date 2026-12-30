<?php

declare(strict_types=1);

namespace WorldGraph\Repository;

use LogicException;
use PDO;
use SensitiveParameter;
use WorldGraph\Domain\User\User;

final readonly class AccountTokenRepository
{
    private const string ORDINARY = "NOT EXISTS (
        SELECT 1 FROM demo_seed_records WHERE user_id = u.id AND seed_name = 'demo_users'
    )";
    private const string PENDING = 'u.email_verified_at IS NULL AND ' . self::ORDINARY;
    private const string VERIFIED = 'u.email_verified_at IS NOT NULL AND ' . self::ORDINARY;
    private const string RESET = "t.purpose = 'password_reset' AND t.used_at IS NULL
        AND t.issued_session_version = u.session_version AND " . self::VERIFIED;

    public function __construct(private PDO $pdo)
    {
    }

    public function issue(int $userId, #[SensitiveParameter] string $hash): bool
    {
        return $this->issueFor($userId, $hash, 'email_verification');
    }

    public function issuePasswordReset(int $userId, #[SensitiveParameter] string $hash): bool
    {
        return $this->issueFor($userId, $hash, 'password_reset');
    }

    private function issueFor(int $userId, #[SensitiveParameter] string $hash, string $purpose): bool
    {
        $this->requireTransaction();
        $reset = $purpose === 'password_reset';
        // Lock first, then count in a new statement so a concurrent send is visible.
        $version = $this->lockAccount($userId, $reset);
        if ($version === null) {
            return false;
        }

        $insert = $this->pdo->prepare(
            "INSERT INTO account_tokens (user_id, purpose, token_hash, expires_at, issued_session_version)
             SELECT :id, :purpose, :hash, statement_timestamp() + CAST(:lifetime AS interval), :version
             FROM account_tokens
             WHERE user_id = :account AND purpose = :limit_purpose
                 AND created_at > statement_timestamp() - interval '1 hour'
             HAVING count(*) < 5
                 AND count(*) FILTER (WHERE created_at > statement_timestamp() - interval '60 seconds') = 0"
        );
        $insert->execute([
            'id' => $userId,
            'purpose' => $purpose,
            'hash' => $hash,
            'lifetime' => $reset ? '30 minutes' : '24 hours',
            'version' => $reset ? $version : null,
            'account' => $userId,
            'limit_purpose' => $purpose,
        ]);
        return $insert->rowCount() === 1;
    }

    private function lockAccount(int $userId, bool $reset): ?int
    {
        $eligibility = $reset ? self::VERIFIED : self::PENDING;
        $lock = $this->pdo->prepare(
            'SELECT u.session_version FROM users u WHERE u.id = :id AND ' . $eligibility . ' FOR UPDATE'
        );
        $lock->execute(['id' => $userId]);
        $version = $lock->fetchColumn();
        return $version === false ? null : (int) $version;
    }

    /** @return 'valid'|'expired'|'invalid' */
    public function status(#[SensitiveParameter] string $hash): string
    {
        $read = $this->pdo->prepare(
            "SELECT CASE WHEN t.expires_at > statement_timestamp() THEN 'valid' ELSE 'expired' END
             FROM account_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :hash AND t.purpose = 'email_verification' AND t.used_at IS NULL
                 AND " . self::PENDING
        );
        $read->execute(['hash' => $hash]);
        return $read->fetchColumn() ?: 'invalid';
    }

    public function confirm(#[SensitiveParameter] string $hash): bool
    {
        $this->requireTransaction();
        // Different valid links for one account must compete for the same lock.
        $lock = $this->pdo->prepare(
            "SELECT t.id FROM account_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :hash AND t.purpose = 'email_verification' AND t.used_at IS NULL
                 AND " . self::PENDING . ' FOR UPDATE OF u'
        );
        $lock->execute(['hash' => $hash]);
        $tokenId = $lock->fetchColumn();
        if ($tokenId === false) {
            return false;
        }

        // Check the deadline again after waiting for the account lock.
        $confirm = $this->pdo->prepare(
            'WITH consumed AS (
                UPDATE account_tokens SET used_at = statement_timestamp()
                WHERE id = :id AND used_at IS NULL AND expires_at > statement_timestamp()
                RETURNING user_id, used_at
             )
             UPDATE users SET email_verified_at = consumed.used_at FROM consumed WHERE users.id = consumed.user_id'
        );
        $confirm->execute(['id' => $tokenId]);
        return $confirm->rowCount() === 1;
    }

    /** @return 'valid'|'expired'|'invalid' */
    public function passwordResetStatus(#[SensitiveParameter] string $hash): string
    {
        return $this->resetLink($hash)['status'] ?? 'invalid';
    }

    public function passwordResetUser(#[SensitiveParameter] string $hash): ?User
    {
        $link = $this->resetLink($hash);
        if ($link === null || $link['status'] !== 'valid') {
            return null;
        }
        $user = (new UserRepository($this->pdo))->findById((int) $link['user_id']);
        // A password change between the two reads must not bind an old link to a new version.
        return $user !== null && $user->sessionVersion === (int) $link['issued_session_version']
            && !$user->isDemo && $user->emailVerifiedAt !== null ? $user : null;
    }

    /** @return array{user_id: int, issued_session_version: int, status: 'valid'|'expired'}|null */
    private function resetLink(#[SensitiveParameter] string $hash): ?array
    {
        $read = $this->pdo->prepare(
            "SELECT t.user_id, t.issued_session_version,
                    CASE WHEN t.expires_at > statement_timestamp() THEN 'valid' ELSE 'expired' END AS status
             FROM account_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :hash AND " . self::RESET
        );
        $read->execute(['hash' => $hash]);
        return $read->fetch() ?: null;
    }

    /** The caller must update the password and advance the session version in the same transaction. */
    public function consumePasswordReset(#[SensitiveParameter] string $hash, User $user): bool
    {
        $this->requireTransaction();
        if ($this->lockAccount($user->id, reset: true) !== $user->sessionVersion) {
            return false;
        }
        // Check the deadline after waiting for any concurrent change of this account.
        $consume = $this->pdo->prepare(
            "UPDATE account_tokens SET used_at = statement_timestamp()
             WHERE token_hash = :hash AND user_id = :id AND purpose = 'password_reset'
                 AND issued_session_version = :version AND used_at IS NULL AND expires_at > statement_timestamp()"
        );
        $consume->execute(['hash' => $hash, 'id' => $user->id, 'version' => $user->sessionVersion]);
        return $consume->rowCount() === 1;
    }

    private function requireTransaction(): void
    {
        if (!$this->pdo->inTransaction()) {
            throw new LogicException('Account token writes require a transaction.');
        }
    }
}
