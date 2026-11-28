# Architecture

## Request lifecycle

```
public/index.php
  -> autoload + Dotenv::load(.env)
  -> new Application(basePath)              (Application extends the DI Container)
  -> loadConfig(config/app.php)
  -> register(config.providers)             (each provider: register() now, boot() deferred)
  -> ErrorHandler registered
  -> Application::run()
       -> Request::capture()
       -> handle(Request)
            -> boot() all providers        (routes loaded, listeners loaded, view paths bound)
            -> Router::match(Request)      (404 response if nothing matches)
            -> MiddlewarePipeline::send()  (global middleware + route/group middleware, onion style)
                 -> Container::call(route handler, route params + request)
                 -> result coerced to Response (Response | array->json | string->html | null->empty)
       -> Response::send()
```

## Service providers

Every capability is wired through a `ServiceProvider`:

| Provider | Registers |
|---|---|
| `RoutingServiceProvider` | `Router`, `MiddlewarePipeline`; loads `routes/web.php` on boot |
| `EventServiceProvider` | `Events\Dispatcher`; loads `app/listeners.php` on boot |
| `DatabaseServiceProvider` | `Database\Connection` singleton from `config('database')` |
| `SessionServiceProvider` | `Session\Store` |
| `AuthServiceProvider` | `Auth\Authenticator` (connection + session + config) |
| `ViewServiceProvider` | `View\View` bound to `config('view.path')` |
| `LoggerServiceProvider` | `Support\Logger` writing under `storage/logs` |
| `CacheServiceProvider` | `Cache\CacheInterface` (array or file driver) |
| `ValidationServiceProvider` | `Validation\Validator` (optionally DB-backed) |
| `ConsoleServiceProvider` | `Database\Migrator`, `Console\Console` + built-in commands |

Adding a capability means implementing `ServiceProvider::register()` (bind into the container)
and optionally `boot()` (called after every provider is registered).

## Design decisions

- **No dependencies.** Composer PSR-4 is supported but a minimal `spl_autoload_register`
  fallback (`src/bootstrap/autoload.php`) keeps the framework runnable anywhere.
- **Application is the container.** `Application extends Container`, so `$app->make(...)`,
  helpers, and providers all share one resolution graph. Constructor auto-wiring is reflection based.
- **Middleware is an onion.** `MiddlewarePipeline::send()` folds the stack with `array_reduce`;
  each layer returns a `Response`, so layers can short-circuit (401/419) or decorate.
- **Routes own their middleware.** Global middleware merges with route/group middleware at dispatch
  time; groups support nested prefixes and stacks.
- **Handlers are container-called.** Route handlers may be `'Class@method'`, `[Class::class, 'method']`
  or a closure; route parameters are injected by name, and class-hinted parameters are auto-wired.
- **PDO everywhere.** `Connection` wraps prepared statements with array bindings; `QueryBuilder`
  uses positional placeholders; `Migrator` runs each migration inside a transaction.
- **Sessions back both auth and CSRF.** The session store offers flash and old-input helpers used by
  the validation/login demo flow.

## Extending

- **Custom middleware:** implement `Glow\Http\MiddlewareInterface`, register the class name globally
  (`$app->middleware([...])`) or on a route/group.
- **Custom commands:** extend `Glow\Console\Command` (set `$signature`/`$description`, implement
  `handle(array $arguments): int`), then `$app->make(Console::class)->add(YourCommand::class)`.
- **Custom provider:** extend `Glow\Providers\ServiceProvider` and add the class to
  `config('providers')`.
