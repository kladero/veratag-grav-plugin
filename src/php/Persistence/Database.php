<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

use Closure;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;
use VeraTag\Grav\Model\PersistenceError;

final readonly class Database
{
    private PDO $connection;

    public function __construct(string $filename)
    {
        try {
            $this->connection = new PDO('sqlite:' . $filename, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            $this->connection->exec('PRAGMA foreign_keys=ON');
            $this->connection->exec('PRAGMA journal_mode=WAL');
            $this->connection->exec('PRAGMA busy_timeout=5000');
        } catch (PDOException $error) {
            throw new PersistenceError('Cannot open private database.', 0, $error);
        }
    }

    /** @param Closure(): void $operation */
    public function transaction(Closure $operation): void
    {
        if ($this->connection->inTransaction()) {
            throw new PersistenceError('Nested database transaction is forbidden.');
        }
        try {
            $this->connection->beginTransaction();
            try {
                $operation();
                $this->connection->commit();
            } catch (Throwable $error) {
                if ($this->connection->inTransaction()) {
                    $this->connection->rollBack();
                }
                throw $error;
            }
        } catch (PDOException $error) {
            throw new PersistenceError('Private database transaction failed.', 0, $error);
        }
    }

    /** @param array<string, string|int|null> $parameters */
    public function execute(string $sql, array $parameters = []): PDOStatement
    {
        try {
            $statement = $this->connection->prepare($sql);
            foreach ($parameters as $name => $value) {
                $type = match (true) {
                    is_int($value) => PDO::PARAM_INT,
                    $value === null => PDO::PARAM_NULL,
                    default => PDO::PARAM_STR,
                };
                $statement->bindValue($name, $value, $type);
            }
            $statement->execute();
            return $statement;
        } catch (PDOException $error) {
            throw new PersistenceError('Private database statement failed.', 0, $error);
        }
    }

    /** @param array<string, string|int|null> $parameters */
    public function integer(string $sql, array $parameters = []): int
    {
        $value = $this->execute($sql, $parameters)->fetchColumn();
        if (!is_int($value)) {
            throw new PersistenceError('Expected integer database result.');
        }
        return $value;
    }

    /** @param array<string, string|int|null> $parameters */
    public function optionalText(string $sql, array $parameters = []): ?string
    {
        $value = $this->execute($sql, $parameters)->fetchColumn();
        if ($value === false || $value === null) {
            return null;
        }
        if (!is_string($value)) {
            throw new PersistenceError('Expected text database result.');
        }
        return $value;
    }

    public function insertId(): int
    {
        return $this->integer('SELECT last_insert_rowid()');
    }
}
