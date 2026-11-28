<?php

declare(strict_types=1);

namespace Glow\Console;

use Glow\Database\Migrator;

class MigrateRollbackCommand extends Command
{
    protected string $signature = 'migrate:rollback [steps]';

    protected string $description = 'Roll back the last migration batch (or N steps)';

    public function __construct(protected Migrator $migrator)
    {
    }

    public function handle(array $arguments): int
    {
        $steps = (int) ($arguments[0] ?? 1);

        $rolledBack = $this->migrator->rollback($steps);

        if ($rolledBack === []) {
            $this->info('Nothing to roll back.');

            return 0;
        }

        foreach ($rolledBack as $migration) {
            $this->info("Rolled back: {$migration}");
        }

        return 0;
    }
}
