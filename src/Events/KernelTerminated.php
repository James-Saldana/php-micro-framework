<?php

declare(strict_types=1);

namespace Glow\Events;

use Glow\Http\Request;
use Glow\Http\Response;

class KernelTerminated
{
    public function __construct(
        public readonly Request $request,
        public readonly Response $response,
    ) {
    }
}
