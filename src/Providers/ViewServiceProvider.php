<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\View\View;

class ViewServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(View::class, function ($app) {
            return new View((string) $app->config('view.path', $app->basePath('resources/views')));
        });

        $this->app->alias(View::class, 'view');
    }

    public function boot(): void
    {
        $this->app->make(View::class)->share('app', $this->app);
    }
}
