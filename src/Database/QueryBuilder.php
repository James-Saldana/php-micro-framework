<?php

declare(strict_types=1);

namespace Glow\Database;

class QueryBuilder
{
    protected array $wheres = [];
    protected array $bindings = [];
    protected ?int $limit = null;
    protected ?string $orderBy = null;

    public function __construct(
        protected Connection $connection,
        protected string $table,
    ) {
    }

    public function where(string $column, mixed $operator = '=', mixed $value = null): static
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = "{$column} {$operator} ?";
        $this->bindings[] = $value;

        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $this->orderBy = "{$column} " . strtoupper($direction);

        return $this;
    }

    public function limit(int $limit): static
    {
        $this->limit = $limit;

        return $this;
    }

    public function get(): array
    {
        return $this->connection->select($this->toSql(), $this->bindings);
    }

    public function first(): ?array
    {
        $results = $this->connection->select(
            $this->limit(1)->toSql(),
            $this->bindings
        );

        return $results[0] ?? null;
    }

    public function insert(array $data): bool
    {
        $columns = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->table,
            implode(', ', $columns),
            $placeholders,
        );

        return $this->connection->insert($sql, array_values($data));
    }

    public function update(array $data): int
    {
        $sets = [];
        $bindings = [];

        foreach ($data as $column => $value) {
            $sets[] = "{$column} = ?";
            $bindings[] = $value;
        }

        $sql = sprintf(
            'UPDATE %s SET %s%s',
            $this->table,
            implode(', ', $sets),
            $this->compileWheres(),
        );

        return $this->connection->update($sql, array_merge($bindings, $this->bindings));
    }

    public function delete(): int
    {
        return $this->connection->delete(
            sprintf('DELETE FROM %s%s', $this->table, $this->compileWheres()),
            $this->bindings,
        );
    }

    public function toSql(): string
    {
        $sql = "SELECT * FROM {$this->table}";

        $sql .= $this->compileWheres();

        if ($this->orderBy !== null) {
            $sql .= " ORDER BY {$this->orderBy}";
        }

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        return $sql;
    }

    protected function compileWheres(): string
    {
        return $this->wheres === [] ? '' : ' WHERE ' . implode(' AND ', $this->wheres);
    }
}
