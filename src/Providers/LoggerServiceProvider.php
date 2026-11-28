<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Support\Logger;

class LoggerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Logger::class, function ($app) {
            return new Logger(
                (string) $app->config('log.path', $app->basePath('storage/logs')),
                (string) $app->config('log.channel', 'glow'),
            );
        });

        $this->app->alias(Logger::class, 'logger');
    }
}
