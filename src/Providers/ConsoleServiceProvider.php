<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Console\Console;
use Glow\Console\MigrateCommand;
use Glow\Console\MigrateRollbackCommand;
use Glow\Console\MigrateStatusCommand;
use Glow\Console\RoutesCommand;
use Glow\Database\Migrator;

class ConsoleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Migrator::class, function ($app) {
            return new Migrator(
                $app->make(\Glow\Database\Connection::class),
                (string) $app->config('database.migrations', $app->basePath('database/migrations')),
            );
        });

        $this->app->singleton(Console::class, function ($app) {
            $console = new Console($app);

            $console->add(MigrateCommand::class);
            $console->add(MigrateRollbackCommand::class);
            $console->add(MigrateStatusCommand::class);
            $console->add(RoutesCommand::class);

            return $console;
        });

        $this->app->alias(Console::class, 'console');
    }
}
