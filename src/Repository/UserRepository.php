<?php

declare(strict_types=1);

namespace WorldGraph\Repository;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use SensitiveParameter;
use WorldGraph\Domain\User\EmailAlreadyUsed;
use WorldGraph\Domain\User\User;

final readonly class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(string $email, string $displayName, #[SensitiveParameter] string $passwordHash): User
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (email, display_name, password_hash)
             VALUES (:email, :name, :hash)
             ON CONFLICT (lower(email)) DO NOTHING
             RETURNING id, email, display_name, created_at, session_version'
        );
        $statement->execute([
            'email' => User::validateEmail($email),
            'name' => User::validateDisplayName($displayName),
            'hash' => self::validateHash($passwordHash),
        ]);

        $row = $statement->fetch();
        if ($row === false) {
            throw new EmailAlreadyUsed('Email already in use.');
        }

        return self::map($row);
    }

    public function findById(int $id): ?User
    {
        $statement = $this->pdo->prepare('SELECT id, email, display_name, created_at, session_version FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : self::map($row);
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, display_name, created_at, session_version FROM users WHERE lower(email) = lower(:email COLLATE "C")'
        );
        $statement->execute(['email' => User::validateEmail($email)]);
        $row = $statement->fetch();

        return $row === false ? null : self::map($row);
    }

    /** @return array{id: int, password_hash: string, session_version: int}|null */
    public function findCredentialsByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, password_hash, session_version FROM users WHERE lower(email) = lower(:email COLLATE "C")'
        );
        $statement->execute(['email' => User::validateEmail($email)]);
        $row = $statement->fetch();

        return $row === false ? null : [
            'id' => (int) $row['id'],
            'password_hash' => $row['password_hash'],
            'session_version' => (int) $row['session_version'],
        ];
    }

    public function updateDisplayName(User $user, string $displayName): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET display_name = :name WHERE id = :id AND session_version = :version'
        );
        $statement->execute([
            'id' => $user->id,
            'version' => $user->sessionVersion,
            'name' => User::validateDisplayName($displayName),
        ]);
        return $statement->rowCount() === 1;
    }

    public function passwordHashFor(User $user): ?string
    {
        $statement = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id AND session_version = :version');
        $statement->execute(['id' => $user->id, 'version' => $user->sessionVersion]);
        $hash = $statement->fetchColumn();
        return $hash === false ? null : $hash;
    }

    /** Only one concurrent password change can use the verified session version. */
    public function updatePassword(User $user, #[SensitiveParameter] string $passwordHash): ?int
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET password_hash = :hash, session_version = session_version + 1
             WHERE id = :id AND session_version = :version
             RETURNING session_version'
        );
        $statement->execute([
            'id' => $user->id,
            'version' => $user->sessionVersion,
            'hash' => self::validateHash($passwordHash),
        ]);
        $version = $statement->fetchColumn();
        return $version === false ? null : (int) $version;
    }

    private static function validateHash(#[SensitiveParameter] string $hash): string
    {
        if (password_get_info($hash)['algo'] === null) {
            throw new InvalidArgumentException('Expected a password hash.');
        }
        return $hash;
    }

    private static function map(array $row): User
    {
        return new User(
            (int) $row['id'],
            $row['email'],
            $row['display_name'],
            (new DateTimeImmutable($row['created_at']))->setTimezone(new DateTimeZone('UTC')),
            (int) $row['session_version'],
        );
    }
}
