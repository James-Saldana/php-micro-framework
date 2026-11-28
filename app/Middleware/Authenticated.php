<?php

declare(strict_types=1);

namespace App\Middleware;

use Glow\Auth\Authenticator;
use Glow\Http\MiddlewareInterface;
use Glow\Http\Request;
use Glow\Http\Response;

class Authenticated implements MiddlewareInterface
{
    public function __construct(protected Authenticator $auth)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($this->auth->guest()) {
            return Response::json(['error' => 'Unauthenticated'], 401);
        }

        return $next($request);
    }
}
