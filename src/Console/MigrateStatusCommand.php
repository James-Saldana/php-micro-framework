<?php

declare(strict_types=1);

namespace Glow\Console;

use Glow\Database\Migrator;

class MigrateStatusCommand extends Command
{
    protected string $signature = 'migrate:status';

    protected string $description = 'List migration status';

    public function __construct(protected Migrator $migrator)
    {
    }

    public function handle(array $arguments): int
    {
        $ran = $this->migrator->ran();
        $pending = $this->migrator->pending();

        foreach ($ran as $migration) {
            $this->info("  [ran]      {$migration}");
        }

        foreach ($pending as $migration) {
            $this->info("  [pending]  {$migration}");
        }

        return 0;
    }
}
