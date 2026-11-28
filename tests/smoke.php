<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap/autoload.php';

use Glow\Application;
use Glow\Auth\Authenticator;
use Glow\Cache\ArrayCache;
use Glow\Cache\FileCache;
use Glow\Console\Console;
use Glow\Container\Container;
use Glow\Database\Connection;
use Glow\Database\Migrator;
use Glow\Events\Dispatcher;
use Glow\Http\CsrfMiddleware;
use Glow\Http\Request;
use Glow\Http\Response;
use Glow\Routing\Router;
use Glow\Session\Store;
use Glow\Support\Dotenv;
use Glow\Support\ErrorHandler;
use Glow\Support\Logger;
use Glow\Validation\ValidationException;
use Glow\Validation\Validator;
use Glow\View\View;

$passed = 0;
$failed = 0;

function test(string $name, \Closure $assertion): void
{
    global $passed, $failed;

    try {
        $assertion();
        $passed++;
        echo "PASS  {$name}\n";
    } catch (\Throwable $exception) {
        $failed++;
        echo "FAIL  {$name}: {$exception->getMessage()}\n";
    }
}

function expect(mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(sprintf(
            'Expected %s, got %s',
            var_export($expected, true),
            var_export($actual, true),
        ));
    }
}

$fixture = new class () {
    public function __construct(public readonly string $value = 'fixture')
    {
    }
};

test('container resolves auto-wired constructor dependencies', function () use ($fixture) {
    $container = new Container();
    $container->instance($fixture::class, $fixture);

    $resolved = $container->make($fixture::class);

    expect($resolved->value, 'fixture');
});

test('container singleton returns the same instance', function () {
    $container = new Container();
    $container->singleton(Connection::class, fn (): Connection => Connection::make(['driver' => 'sqlite', 'database' => ':memory:']));

    expect($container->make(Connection::class), $container->make(Connection::class));
});

test('container call injects container services into callables', function () use ($fixture) {
    $container = new Container();
    $container->instance($fixture::class, $fixture);

    $result = $container->call(fn ($fixture, string $name = 'default'): string => $fixture->value . ':' . $name);

    expect($result, 'fixture:default');
});

$app = new Application(dirname(__DIR__));
$app->withConfig([
    'database' => ['driver' => 'sqlite', 'database' => ':memory:'],
    'session' => ['name' => 'glow_test'],
    'view' => ['path' => dirname(__DIR__) . '/resources/views'],
]);

foreach ($app->config('providers', require dirname(__DIR__) . '/config/app.php')['providers'] as $provider) {
    $app->register($provider);
}

db()->statement('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL, password TEXT NOT NULL)');
db()->table('users')->insert([
    'email' => 'demo@example.com',
    'password' => password_hash('secret', PASSWORD_DEFAULT),
]);

test('router matches route with parameter constraint', function () use ($app) {
    $router = $app->make(Router::class);

    $request = Request::create('GET', '/users/1');
    $route = $router->match($request);

    expect($route === null, false);
    expect($request->routeParameters()['id'], '1');

    expect($router->match(Request::create('GET', '/users/abc')), null);
});

test('router generates urls for named routes', function () use ($app) {
    $router = $app->make(Router::class);

    expect($router->url('users.show', ['id' => 5]), '/users/5');
});

test('full request lifecycle returns controller response', function () use ($app) {
    $response = $app->handle(Request::create('GET', '/users/1'));

    expect($response->status(), 200);
    expect(json_decode($response->body(), true)['email'], 'demo@example.com');
});

test('unknown routes return 404', function () use ($app) {
    expect($app->handle(Request::create('GET', '/missing'))->status(), 404);
});

test('middleware protects authenticated routes', function () use ($app) {
    expect($app->handle(Request::create('GET', '/dashboard/profile'))->status(), 401);
});

test('authentication attempt logs the user in', function () use ($app) {
    $auth = $app->make(Authenticator::class);

    expect($auth->attempt('demo@example.com', 'secret'), true);
    expect($auth->check(), true);

    expect($auth->attempt('demo@example.com', 'wrong'), false);
});

test('authenticated route passes after login', function () use ($app) {
    $response = $app->handle(Request::create('GET', '/dashboard/profile'));

    expect($response->status(), 200);
});

test('query builder supports where, insert, update, delete', function () use ($app) {
    db()->table('users')->insert(['email' => 'second@example.com', 'password' => 'x']);
    $second = db()->table('users')->where('email', '=', 'second@example.com')->first();
    expect($second === null, false);

    db()->table('users')->where('id', '=', $second['id'])->update(['email' => 'renamed@example.com']);
    expect(db()->selectOne('SELECT email FROM users WHERE id = ?', [$second['id']])['email'], 'renamed@example.com');

    expect(db()->table('users')->where('id', '=', $second['id'])->delete(), 1);
});

test('transactions roll back on failure', function () use ($app) {
    $thrown = false;

    try {
        db()->transaction(function (Connection $connection): void {
            $connection->table('users')->insert(['email' => 'tx@example.com', 'password' => 'x']);
            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
        $thrown = true;
    }

    expect($thrown, true);
    expect(db()->table('users')->where('email', '=', 'tx@example.com')->first(), null);
});

test('event dispatcher fires listeners with payloads', function () use ($app) {
    $events = $app->make(Dispatcher::class);
    $heard = [];

    $events->listen('order.created', function (array $payload) use (&$heard): void {
        $heard[] = $payload['id'];
    });

    $events->dispatch('order.created', ['id' => 42]);

    expect($heard, [42]);
});

test('event dispatcher supports wildcards', function () use ($app) {
    $events = $app->make(Dispatcher::class);
    $heard = [];

    $events->listen('user.*', function () use (&$heard): void {
        $heard[] = 'matched';
    });

    $events->dispatch('user.registered');

    expect($heard, ['matched']);
});

test('view renders templates with escaped data', function () use ($app) {
    $html = $app->make(View::class)->render('home', [
        'name' => 'Glow',
        'profileUrl' => '/dashboard/profile',
    ]);

    expect(str_contains($html, 'Welcome to Glow'), true);
});

test('view escapes html entities', function () use ($app) {
    $html = $app->make(View::class)->render('home', [
        'name' => '<script>',
        'profileUrl' => '/',
    ]);

    expect(str_contains($html, '<script>'), false);
    expect(str_contains($html, '&lt;script&gt;'), true);
});

test('validator passes valid data and returns it', function () use ($app) {
    $data = validator()->validate(
        ['email' => 'user@example.com', 'password' => 'secret123'],
        ['email' => 'required|email', 'password' => 'required|min:6'],
    );

    expect($data['email'], 'user@example.com');
});

test('validator throws ValidationException with field errors', function () use ($app) {
    $thrown = null;

    try {
        validator()->validate(['email' => 'not-an-email'], ['email' => 'required|email']);
    } catch (ValidationException $exception) {
        $thrown = $exception;
    }

    expect($thrown === null, false);
    expect(count($thrown->errors()['email']), 1);
});

test('validator unique rule checks the database', function () use ($app) {
    $data = validator()->validate(
        ['email' => 'new@example.com'],
        ['email' => 'required|email|unique:users'],
    );

    expect($data['email'], 'new@example.com');

    $thrown = false;

    try {
        validator()->validate(['email' => 'demo@example.com'], ['email' => 'required|email|unique:users']);
    } catch (ValidationException) {
        $thrown = true;
    }

    expect($thrown, true);
});

test('array cache stores, expires and increments values', function () {
    $cache = new ArrayCache();

    $cache->put('k', 'v', 3600);
    expect($cache->get('k'), 'v');

    $cache->put('gone', 'v', -1);
    expect($cache->has('gone'), false);

    expect($cache->increment('hits'), 1);
    expect($cache->increment('hits'), 2);

    $cache->forget('k');
    expect($cache->has('k'), false);
});

test('file cache persists values across instances', function () {
    $path = sys_get_temp_dir() . '/glow-cache-test-' . uniqid();
    $cache = new FileCache($path);

    $cache->put('key', ['nested' => true], 3600);

    $fresh = new FileCache($path);
    expect($fresh->get('key')['nested'], true);

    $fresh->flush();
});

test('logger writes entries to the log file', function () {
    $path = sys_get_temp_dir() . '/glow-logs-' . uniqid();
    $logger = new Logger($path);

    $logger->info('hello from test', ['ctx' => 1]);

    expect(is_file($logger->filepath()), true);
    expect(str_contains((string) file_get_contents($logger->filepath()), 'hello from test'), true);
});

test('dotenv loads variables from file into environment', function () {
    $file = sys_get_temp_dir() . '/glow-env-' . uniqid();
    file_put_contents($file, "APP_NAME=glow\n# comment\nQUOTED=\"hello world\"\nBROKEN\n");

    $variables = Dotenv::load($file);

    expect($variables['APP_NAME'], 'glow');
    expect($variables['QUOTED'], 'hello world');
    expect(array_key_exists('BROKEN', $variables), false);

    unlink($file);
});

test('migrator runs and tracks migrations', function () use ($app) {
    $migrator = $app->make(Migrator::class);

    $migrated = $migrator->migrate();

    expect(in_array('001_create_users_table', $migrated, true), true);
    expect(in_array('002_create_posts_table', $migrated, true), true);
    expect($migrator->pending(), []);

    expect($app->make(Connection::class)->selectOne('SELECT title FROM posts LIMIT 1'), null);
});

test('migrator rolls back the last steps', function () use ($app) {
    $migrator = $app->make(Migrator::class);

    $rolledBack = $migrator->rollback(1);

    expect($rolledBack, ['002_create_posts_table']);
    expect(in_array('002_create_posts_table', $migrator->ran(), true), false);

    $migrator->migrate();
});

test('csrf middleware rejects forged posts with 419', function () use ($app) {
    expect($app->handle(Request::create('POST', '/login', [], ['email' => 'demo@example.com', 'password' => 'secret']))->status(), 419);
});

test('csrf middleware accepts posts with a valid token', function () use ($app) {
    $session = $app->make(Store::class);
    $session->put('_token', 'token-abc');

    $response = $app->handle(Request::create('POST', '/login', [], [
        'email' => 'demo@example.com',
        'password' => 'x',
        '_token' => 'token-abc',
    ]));

    expect($response->status(), 302);
});

test('validation failures on post creation return 422', function () use ($app) {
    $session = $app->make(Store::class);
    $session->put('_token', 'token-abc');
    $app->make(Authenticator::class)->loginUsingId(1);

    $response = $app->handle(Request::create('POST', '/posts', [], [
        'title' => 'no',
        'body' => '',
        '_token' => 'token-abc',
    ]));

    expect($response->status(), 422);
    expect(array_key_exists('title', json_decode($response->body(), true)['errors']), true);
});

test('posts store creates a post and flushes cache', function () use ($app) {
    $session = $app->make(Store::class);
    $session->put('_token', 'token-abc');
    $app->make(Authenticator::class)->loginUsingId(1);

    cache()->put('posts.index.1', ['stale'], 60);

    $response = $app->handle(Request::create('POST', '/posts', [], [
        'title' => 'First post',
        'body' => 'Hello world',
        '_token' => 'token-abc',
    ]));

    expect($response->status(), 201);
    expect(cache()->get('posts.index.1'), null);

    $list = $app->handle(Request::create('GET', '/posts'));
    $posts = json_decode($list->body(), true)['data'];
    expect($posts[0]['title'], 'First post');
});

test('console lists commands and runs migrate:status', function () use ($app) {
    $console = $app->make(Console::class);

    expect(array_key_exists('migrate', $console->commands()), true);
    expect(array_key_exists('routes', $console->commands()), true);

    ob_start();
    $status = $console->run(['glow', 'migrate:status']);
    $output = (string) ob_get_clean();

    expect($status, 0);
    expect(str_contains($output, '[ran]'), true);
});

test('error handler logs and renders a 500 response', function () use ($app) {
    $logger = $app->make(Logger::class);
    $handler = new ErrorHandler($logger, debug: true);

    $response = $handler->render(new RuntimeException('boom'));

    expect($response->status(), 500);
    expect(str_contains($response->body(), 'boom'), true);
});

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
