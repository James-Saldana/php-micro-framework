<?php

declare(strict_types=1);

use Glow\Application;
use Glow\Support\Dotenv;
use Glow\Support\ErrorHandler;

require __DIR__ . '/../src/bootstrap/autoload.php';

Dotenv::load(dirname(__DIR__) . '/.env');

$app = new Application(dirname(__DIR__));

$app->loadConfig($app->basePath('config/app.php'));

foreach ($app->config('providers', []) as $provider) {
    $app->register($provider);
}

$app->middleware((array) $app->config('middleware', []));

(new ErrorHandler(
    $app->make(\Glow\Support\Logger::class),
    (bool) $app->config('debug', false),
))->register();

$app->run();
