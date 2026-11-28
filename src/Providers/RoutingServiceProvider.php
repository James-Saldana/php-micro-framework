<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Http\MiddlewarePipeline;
use Glow\Routing\Router;

class RoutingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Router::class);

        $this->app->singleton(MiddlewarePipeline::class);

        $this->app->alias(Router::class, 'router');
        $this->app->alias(MiddlewarePipeline::class, 'pipeline');
    }

    public function boot(): void
    {
        $routesFile = $this->app->basePath('routes/web.php');

        if (is_file($routesFile)) {
            $router = $this->app->make(Router::class);
            $loader = static function () use ($routesFile): void {
                require $routesFile;
            };
            $loader->call($router);
        }
    }
}
