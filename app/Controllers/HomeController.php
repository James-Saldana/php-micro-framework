<?php

declare(strict_types=1);

namespace App\Controllers;

use Glow\Http\Request;
use Glow\Http\Response;
use Glow\Routing\Router;

class HomeController
{
    public function index(Request $request, Router $router): Response
    {
        return Response::html(view('home', [
            'name' => 'Glow',
            'profileUrl' => $router->url('dashboard.profile'),
        ]));
    }
}
