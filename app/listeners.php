<?php

declare(strict_types=1);

/** @var \Glow\Application $app */

use Glow\Events\Dispatcher;

$events = $app->make(Dispatcher::class);

$events->listen('user.logged_in', function (array $user): void {
    error_log(sprintf('[glow] user logged in: %s', $user['email'] ?? 'unknown'));
});
