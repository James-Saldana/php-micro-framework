<?php

declare(strict_types=1);

namespace Glow\Console;

use Glow\Routing\Router;

class RoutesCommand extends Command
{
    protected string $signature = 'routes';

    protected string $description = 'List registered routes';

    public function __construct(protected Router $router)
    {
    }

    public function handle(array $arguments): int
    {
        foreach ($this->router->routes() as $route) {
            $name = $route->getName() !== '' ? " ({$route->getName()})" : '';
            $middleware = $route->middlewareStack() !== [] ? ' +' . count($route->middlewareStack()) . 'mw' : '';

            $this->info(sprintf(
                '%-7s %-35s%s%s',
                $route->method(),
                $route->pattern(),
                $name,
                $middleware,
            ));
        }

        return 0;
    }
}
