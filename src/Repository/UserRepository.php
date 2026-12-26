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
        if (password_get_info($passwordHash)['algo'] === null) {
            throw new InvalidArgumentException('Expected a password hash.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO users (email, display_name, password_hash)
             VALUES (:email, :name, :hash)
             ON CONFLICT (lower(email)) DO NOTHING
             RETURNING id, email, display_name, created_at'
        );
        $statement->execute([
            'email' => User::validateEmail($email),
            'name' => User::validateDisplayName($displayName),
            'hash' => $passwordHash,
        ]);

        $row = $statement->fetch();
        if ($row === false) {
            throw new EmailAlreadyUsed('Email already in use.');
        }

        return self::map($row);
    }

    public function findById(int $id): ?User
    {
        $statement = $this->pdo->prepare('SELECT id, email, display_name, created_at FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : self::map($row);
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, display_name, created_at FROM users WHERE lower(email) = lower(:email COLLATE "C")'
        );
        $statement->execute(['email' => User::validateEmail($email)]);
        $row = $statement->fetch();

        return $row === false ? null : self::map($row);
    }

    /** @return array{id: int, password_hash: string}|null */
    public function findCredentialsByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, password_hash FROM users WHERE lower(email) = lower(:email COLLATE "C")'
        );
        $statement->execute(['email' => User::validateEmail($email)]);
        $row = $statement->fetch();

        return $row === false ? null : ['id' => (int) $row['id'], 'password_hash' => $row['password_hash']];
    }

    private static function map(array $row): User
    {
        return new User(
            (int) $row['id'],
            $row['email'],
            $row['display_name'],
            (new DateTimeImmutable($row['created_at']))->setTimezone(new DateTimeZone('UTC')),
        );
    }
}
