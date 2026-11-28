<?php

declare(strict_types=1);

namespace App\Controllers;

use Glow\Http\Request;
use Glow\Http\Response;
use Glow\Support\Logger;

class HelloController
{
    public function __construct(protected Logger $logger)
    {
    }

    public function json(Request $request, string $name = 'world'): Response
    {
        $this->logger->info('hello requested', ['name' => $name]);

        return Response::json(['hello' => $name]);
    }
}
