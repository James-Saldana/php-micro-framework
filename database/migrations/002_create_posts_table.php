<?php

declare(strict_types=1);

return new class () {
    public function up(\Glow\Database\Connection $connection): void
    {
        $connection->statement(
            'CREATE TABLE IF NOT EXISTS posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                title TEXT NOT NULL,
                body TEXT NOT NULL DEFAULT "",
                created_at TEXT
            )',
        );
    }

    public function down(\Glow\Database\Connection $connection): void
    {
        $connection->statement('DROP TABLE IF EXISTS posts');
    }
};
