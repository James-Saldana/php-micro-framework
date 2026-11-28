# Glow

A lightweight PHP micro framework built with modern practices: a reflection-based DI container, service
providers, middleware-driven routing, a PDO database layer, session authentication, an event system and
a simple PHP-native view engine.

## Requirements

- PHP >= 8.1
- PDO (sqlite/mysql/pgsql)

## Directory layout

```
src/
  Container/            IoC container (bind, singleton, instance, call, extend)
  Http/                 Request, Response, MiddlewareInterface, MiddlewarePipeline
  Routing/              Router (groups, named routes, parameter constraints), Route
  Providers/            ServiceProvider + core service providers
  Database/             PDO Connection + fluent QueryBuilder
  Auth/                 Session-based Authenticator
  Session/              Session store with flash support
  Events/               Event dispatcher (wildcards) + KernelTerminated
  View/                 PHP template renderer with shared data
  Support/helpers.php   app(), config(), url(), view(), db(), auth(), session(), events(), e()
app/                    Demo controllers and middleware
routes/web.php          Demo route definitions
resources/views/        Demo templates
config/app.php          Configuration and provider list
public/index.php        Front controller
tests/smoke.php        Runnable smoke test suite
```

## Installation

Composer (PSR-4 `Glow\` => `src/`, `App\` => `app/`):

```bash
composer install
```

Or use the built-in autoloader (`src/bootstrap/autoload.php`) with no dependencies at all.

## Quick start

```php
use Glow\Application;

require __DIR__ . '/../src/bootstrap/autoload.php';

$app = new Application(dirname(__DIR__));

$app->loadConfig($app->basePath('config/app.php'));

foreach ($app->config('providers', []) as $provider) {
    $app->register($provider);
}

$app->middleware([\App\Middleware\RequestLogging::class]);

$app->run();
```

### Routes

Routes live in `routes/web.php` and are registered on the router (`$this` is bound to the `Router`):

```php
$this->get('/users/{id:\d+}', [UserController::class, 'show'])->name('users.show');

$this->group(['prefix' => '/dashboard', 'middleware' => [Authenticated::class]], function ($router): void {
    $router->get('/profile', [UserController::class, 'profile']);
});
```

Named route URLs are generated with `url('users.show', ['id' => 5])`.

### Middleware

Implement `Glow\Http\MiddlewareInterface`:

```php
class Authenticated implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if (auth()->guest()) {
            return Response::json(['error' => 'Unauthenticated'], 401);
        }

        return $next($request);
    }
}
```

Register globally with `$app->middleware([...])` or per-route/group with `->middleware([...])`.

### Database

```php
db()->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, password TEXT)');

$user = db()->table('users')->where('email', '=', 'demo@example.com')->first();

db()->transaction(function (Connection $connection): void {
    $connection->table('users')->insert([...]);
});
```

Connection is configured under `config('database')` (sqlite, mysql, pgsql).

### Authentication

```php
if (auth()->attempt($email, $password)) {
    // session established
}

auth()->user();
auth()->check();
auth()->logout();
```

Credentials are verified with `password_verify` against the configured table/identifier/password column.

### Events

```php
events()->listen('user.*', function (array $payload): void { ... });
events()->dispatch('user.registered', ['id' => 1]);
```

Listeners registered in `app/listeners.php` are loaded automatically by the `EventServiceProvider`.

### Views

```php
return Response::html(view('home', ['name' => 'Glow']));
```

Templates are plain PHP files in `resources/views`; escape output with `e()`.

### Validation

```php
try {
    $data = validator()->validate($request->input(), [
        'email' => 'required|email|unique:users',
        'password' => 'required|min:8|confirmed',
    ]);
} catch (ValidationException $exception) {
    // $exception->errors() => ['email' => ['The email has already been taken.'], ...]
}
```

Rules: `required`, `nullable`, `email`, `numeric`, `integer`, `min`, `max`, `in`, `confirmed`,
`alpha_dash`, `unique:table[,column]`.

### CSRF protection

Add `CsrfMiddleware` to routes handling form POSTs:

```php
$this->post('/login', [UserController::class, 'login'])->middleware([CsrfMiddleware::class]);
```

```html
<input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
```

Invalid or missing tokens are rejected with `419`. Tokens can also be sent via the `X-CSRF-Token` header.

### Migrations

Migrations live in `database/migrations` and return an anonymous object with `up()`/`down()`:

```php
return new class () {
    public function up(\Glow\Database\Connection $connection): void
    {
        $connection->statement('CREATE TABLE posts (id INTEGER PRIMARY KEY, title TEXT)');
    }

    public function down(\Glow\Database\Connection $connection): void
    {
        $connection->statement('DROP TABLE posts');
    }
};
```

```bash
./glow migrate
./glow migrate:rollback 2
./glow migrate:status
```

### Caching

```php
cache()->put('posts.index.1', $posts, 60);   // ArrayCache or FileCache via CACHE_DRIVER
$posts = cache()->get('posts.index.1');
cache()->increment('hits');
```

### Logging

```php
logger()->info('user logged in', ['id' => 1]);
logger()->error('something broke');
```

Entries are written to `storage/logs/app-YYYY-MM-DD.log`. Unhandled exceptions are logged automatically
by `ErrorHandler` (set `APP_DEBUG=true` for a detailed error page).

### Environment variables

Copy `.env.example` to `.env`; values are loaded via `Dotenv` and consumed in `config/app.php`
(`APP_DEBUG`, `DB_*`, `CACHE_DRIVER`).

## Tests

```bash
php tests/smoke.php
```

Or via composer: `composer test`.

## License

MIT
