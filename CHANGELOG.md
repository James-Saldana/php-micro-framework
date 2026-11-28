# Changelog

## 0.2.0

### Added

- Validation subsystem (`Validator`, `ValidationException`) with `required`, `nullable`, `email`,
  `numeric`, `integer`, `min`, `max`, `in`, `confirmed`, `alpha_dash` and DB-backed `unique` rules.
- CSRF protection (`CsrfMiddleware`, `csrf_token()` helper, `419` on token mismatch).
- Migration runner (`Migrator`) with `migrate`, `migrate:rollback`, `migrate:status` console commands
  and a `./glow` console entry point.
- Caching (`CacheInterface`, `ArrayCache`, `FileCache`) with TTL expiry and increment support.
- Logging (`Logger`) with daily rotating files and structured context.
- Error handling (`ErrorHandler`) with exception conversion, debug error pages and automatic logging.
- Dotenv loading (`Dotenv`, `.env.example`) driving `config/app.php`.
- New service providers: Logger, Cache, Validation, Console.
- Demo: posts CRUD with validation + cache invalidation, CSRF-protected login flow.
- Smoke test suite expanded to 32 tests.

## 0.1.0

- Initial release: DI container, routing with middleware, service providers, PDO database layer
  with query builder, session authentication, middleware pipeline, event dispatcher, and a
  PHP-native view engine.
