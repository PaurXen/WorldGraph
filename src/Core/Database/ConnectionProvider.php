<?php

declare(strict_types=1);

namespace WorldGraph\Core\Database;

use PDO;
use PDOException;
use RuntimeException;

final class ConnectionProvider
{
    private ?PDO $connection = null;

    public function __construct(private readonly DatabaseConfig $config)
    {
    }

    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            try {
                $this->connection = new PDO(
                    $this->config->dsn(),
                    $this->config->username(),
                    $this->config->password(),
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
}
