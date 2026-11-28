<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Events\Dispatcher;

class EventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Dispatcher::class);

        $this->app->alias(Dispatcher::class, 'events');
    }

    public function boot(): void
    {
        $events = $this->app->make(Dispatcher::class);

        $listenersFile = $this->app->basePath('app/listeners.php');

        if (is_file($listenersFile)) {
            require $listenersFile;
        }
    }
}
