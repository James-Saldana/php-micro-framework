<?php

declare(strict_types=1);

namespace Glow\Http;

use Glow\Session\Store;

class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(protected Store $session)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $this->ensureToken();

            return $next($request);
        }

        $token = (string) ($request->input('_token') ?? $request->header('x-csrf-token'));

        if (!hash_equals((string) $this->session->get('_token'), $token)) {
            return Response::json(['error' => 'CSRF token mismatch'], 419);
        }

        return $next($request);
    }

    public function token(): string
    {
        $this->ensureToken();

        return (string) $this->session->get('_token');
    }

    protected function ensureToken(): void
    {
        if (!$this->session->has('_token')) {
            $this->session->put('_token', bin2hex(random_bytes(20)));
        }
    }
}
