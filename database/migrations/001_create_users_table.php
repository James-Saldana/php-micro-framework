<?php

declare(strict_types=1);

return new class () {
    public function up(\Glow\Database\Connection $connection): void
    {
        $connection->statement(
            'CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL
            )',
        );
    }

    public function down(\Glow\Database\Connection $connection): void
    {
        $connection->statement('DROP TABLE IF EXISTS users');
    }
};
