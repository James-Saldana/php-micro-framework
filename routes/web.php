<?php

declare(strict_types=1);

/** @var \Glow\Routing\Router $this */

use App\Controllers\HelloController;
use App\Controllers\HomeController;
use App\Controllers\PostController;
use App\Controllers\UserController;
use App\Middleware\Authenticated;
use Glow\Http\CsrfMiddleware;

$this->get('/', [HomeController::class, 'index'])->name('home');

$this->get('/hello/{name}', [HelloController::class, 'json'])->name('hello');

$this->get('/users/{id:\d+}', [UserController::class, 'show'])->name('users.show');

$this->group(['prefix' => '/dashboard', 'middleware' => [Authenticated::class]], function ($router): void {
    $router->get('/profile', [UserController::class, 'profile'])->name('dashboard.profile');
});

$this->get('/login', [UserController::class, 'loginForm'])->name('login');
$this->post('/login', [UserController::class, 'login'])->middleware([CsrfMiddleware::class])->name('login.attempt');
$this->post('/logout', [UserController::class, 'logout'])->middleware([CsrfMiddleware::class])->name('logout');

$this->get('/posts', [PostController::class, 'index'])->name('posts.index');
$this->group(['prefix' => '/posts', 'middleware' => [Authenticated::class, CsrfMiddleware::class]], function ($router): void {
    $router->post('/', [PostController::class, 'store'])->name('posts.store');
});
