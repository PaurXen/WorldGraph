<?php

declare(strict_types=1);

namespace WorldGraph\Core\Database;

use Closure;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class ConnectionProvider
{
    private ?PDO $connection = null;

    public function __construct(private readonly ?DatabaseConfig $config = null)
    {
    }

    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $config = $this->config ?? DatabaseConfig::fromEnvironment();
            try {
                $this->connection = new PDO(
                    $config->dsn(),
                    $config->username(),
                    $config->password(),
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::ATTR_PERSISTENT => false,
                        PDO::ATTR_TIMEOUT => 5,
                    ],
                );
            } catch (PDOException) {
                throw new RuntimeException('Database connection failed.');
            }
        }

        return $this->connection;
    }

    /** @param Closure(PDO): mixed $operation */
    public function transaction(Closure $operation): mixed
    {
        $pdo = $this->getConnection();
        $pdo->beginTransaction();
        try {
            $result = $operation($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }
}
