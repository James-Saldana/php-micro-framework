<?php

declare(strict_types=1);

namespace Glow\Console;

use Glow\Database\Migrator;

class MigrateCommand extends Command
{
    protected string $signature = 'migrate';

    protected string $description = 'Run outstanding database migrations';

    public function __construct(protected Migrator $migrator)
    {
    }

    public function handle(array $arguments): int
    {
        $migrated = $this->migrator->migrate();

        if ($migrated === []) {
            $this->info('Nothing to migrate.');

            return 0;
        }

        foreach ($migrated as $migration) {
            $this->info("Migrated: {$migration}");
        }

        return 0;
    }
}
