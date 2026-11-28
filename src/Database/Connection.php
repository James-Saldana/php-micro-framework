<?php

declare(strict_types=1);

namespace Glow\Database;

use PDO;
use PDOStatement;
use RuntimeException;

class Connection
{
    protected PDO $pdo;
    protected array $config;
    protected array $queryLog = [];
    protected bool $logging = false;

    public function __construct(array $config)
    {
        $defaults = [
            'driver' => 'sqlite',
            'host' => '127.0.0.1',
            'port' => null,
            'database' => ':memory:',
            'username' => null,
            'password' => null,
            'charset' => 'utf8mb4',
            'options' => [],
        ];

        $this->config = array_merge($defaults, $config);
        $this->pdo = $this->createPdo();
    }

    public static function make(array $config): static
    {
        return new static($config);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function select(string $query, array $bindings = []): array
    {
        $statement = $this->run($query, $bindings);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function selectOne(string $query, array $bindings = []): ?array
    {
        $result = $this->select($query, $bindings);

        return $result[0] ?? null;
    }

    public function scalar(string $query, array $bindings = []): mixed
    {
        $statement = $this->run($query, $bindings);

        return $statement->fetchColumn();
    }

    public function insert(string $query, array $bindings = []): bool
    {
        return $this->run($query, $bindings)->rowCount() > 0;
    }

    public function update(string $query, array $bindings = []): int
    {
        return $this->run($query, $bindings)->rowCount();
    }

    public function delete(string $query, array $bindings = []): int
    {
        return $this->run($query, $bindings)->rowCount();
    }

    public function statement(string $query, array $bindings = []): int
    {
        return $this->run($query, $bindings)->rowCount();
    }

    public function table(string $name): QueryBuilder
    {
        return new QueryBuilder($this, $name);
    }

    public function lastInsertId(): string
    {
        return (string) $this->pdo->lastInsertId();
    }

    public function transaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $result = $callback($this);
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }
    }

    public function enableQueryLog(): void
    {
        $this->logging = true;
    }

    public function getQueryLog(): array
    {
        return $this->queryLog;
    }

    protected function run(string $query, array $bindings): PDOStatement
    {
        if ($this->logging) {
            $this->queryLog[] = ['query' => $query, 'bindings' => $bindings];
        }

        $statement = $this->pdo->prepare($query);

        if (!$statement->execute(array_values($bindings))) {
            throw new RuntimeException("Database: failed to execute [{$query}].");
        }

        return $statement;
    }

    protected function createPdo(): PDO
    {
        $config = $this->config;

        $dsn = match ($config['driver']) {
            'sqlite' => "sqlite:{$config['database']}",
            'mysql' => sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'] ?? 3306,
                $config['database'],
                $config['charset'],
            ),
            'pgsql' => sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $config['host'],
                $config['port'] ?? 5432,
                $config['database'],
            ),
            default => throw new RuntimeException("Database: unsupported driver [{$config['driver']}]."),
        };

        return new PDO(
            $dsn,
            $config['username'],
            $config['password'],
            $config['options'] + [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );
    }
}
