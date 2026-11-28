<?php

declare(strict_types=1);

namespace App\Middleware;

use Glow\Http\MiddlewareInterface;
use Glow\Http\Request;
use Glow\Http\Response;

class RequestLogging implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        error_log(sprintf(
            '[glow] %s %s -> %d (%.2f ms)',
            $request->method(),
            $request->path(),
            $response->status(),
            (microtime(true) - $start) * 1000,
        ));

        return $response;
    }
}
