<?php

declare(strict_types=1);

namespace Glow\Database;

use RuntimeException;

class Migrator
{
    public function __construct(
        protected Connection $connection,
        protected string $migrationsPath,
        protected string $table = 'migrations',
    ) {
    }

    public function migrate(): array
    {
        $this->ensureMigrationsTable();

        $ran = $this->ran();
        $migrated = [];

        foreach ($this->files() as $file) {
            $name = basename($file, '.php');

            if (in_array($name, $ran, true)) {
                continue;
            }

            $migration = require $file;

            if (!is_object($migration) || !method_exists($migration, 'up')) {
                throw new RuntimeException("Migrator: migration [{$name}] must return an object with up()/down().");
            }

            $this->connection->transaction(fn (): mixed => $migration->up($this->connection));

            $this->connection->insert(
                "INSERT INTO {$this->table} (migration, ran_at) VALUES (?, ?)",
                [$name, date('Y-m-d H:i:s')],
            );

            $migrated[] = $name;
        }

        return $migrated;
    }

    public function rollback(int $steps = 1): array
    {
        $this->ensureMigrationsTable();

        $rows = $this->connection->select(
            "SELECT migration FROM {$this->table} ORDER BY ran_at DESC, id DESC",
        );

        $rolledBack = [];

        foreach (array_slice($rows, 0, $steps) as $row) {
            $name = (string) $row['migration'];
            $file = $this->migrationsPath . '/' . $name . '.php';

            if (is_file($file)) {
                $migration = require $file;

                if (is_object($migration) && method_exists($migration, 'down')) {
                    $this->connection->transaction(fn (): mixed => $migration->down($this->connection));
                }
            }

            $this->connection->delete(
                "DELETE FROM {$this->table} WHERE migration = ?",
                [$name],
            );

            $rolledBack[] = $name;
        }

        return $rolledBack;
    }

    public function ran(): array
    {
        $this->ensureMigrationsTable();

        return array_map(
            static fn (array $row): string => (string) $row['migration'],
            $this->connection->select("SELECT migration FROM {$this->table} ORDER BY migration"),
        );
    }

    public function pending(): array
    {
        $ran = $this->ran();

        return array_values(array_filter(
            array_map(static fn (string $file): string => basename($file, '.php'), $this->files()),
            fn (string $name): bool => !in_array($name, $ran, true),
        ));
    }

    protected function files(): array
    {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }

        $files = glob(rtrim($this->migrationsPath, '/') . '/*.php') ?: [];
        sort($files);

        return $files;
    }

    protected function ensureMigrationsTable(): void
    {
        $this->connection->statement(
            "CREATE TABLE IF NOT EXISTS {$this->table} (id INTEGER PRIMARY KEY AUTOINCREMENT, migration TEXT NOT NULL, ran_at TEXT)",
        );
    }
}
