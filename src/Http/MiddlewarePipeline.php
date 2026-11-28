<?php

declare(strict_types=1);

namespace Glow\Http;

use Glow\Container\Container;
use RuntimeException;

class MiddlewarePipeline
{
    public function __construct(protected Container $container)
    {
    }

    public function send(Request $request, array $middleware, callable $destination): Response
    {
        $pipeline = array_reduce(
            array_reverse($middleware),
            $this->carry(),
            fn (Request $request): Response => $destination($request)
        );

        return $pipeline($request);
    }

    protected function carry(): \Closure
    {
        return function (\Closure $next, string|object $middleware) {
            return function (Request $request) use ($next, $middleware): Response {
                $resolved = is_string($middleware) ? $this->container->make($middleware) : $middleware;

                if (!$resolved instanceof MiddlewareInterface) {
                    throw new RuntimeException(sprintf(
                        'Middleware [%s] must implement MiddlewareInterface.',
                        is_string($middleware) ? $middleware : get_class($resolved)
                    ));
                }

                return $resolved->handle($request, $next);
            };
        };
    }
}
