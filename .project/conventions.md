# Conventions

From `CLAUDE.md` (enforced rules) and observed code.

## Rules

- Rector must not run; `rector.php`, the dependency and its scripts stay untouched.
- Commands run inside the `alteo-wordpress` container.
- `src/System/Container.php` and `ContainerNotCreatedException.php` are verbatim copies from `djia-bex`; never edit.
- `$wpdb` only in `src/Repositories/`, plus `PluginService` (table creation, option cleanup) and migrations. Dropping a table is `deinstall()` on its repository.
- No new logging; API traffic goes to `djia_ips_api_requests`.
- User facing strings Serbian, wrapped in `__()` with the `djia-ips` text domain.
- When code changes, update `CLAUDE.md`, `README.md` and `UPDATES.md` (and these pages).

## Observed style

- `declare(strict_types=1)`, `final` and `readonly` classes, constructor injection, typed class constants.
- Tabs for indentation, one line signatures in the API layer.
- Value objects with `fromArray()` or `fromRow()`; enums for statuses.
- Service methods return typed results; `IpsRequestException` is the only API failure type and is caught at the service boundary.
- `UPDATES.md` entries: `### YYYY-MM-DD HH:MM` then `[Change]`, `[New Feature]` or `[Side Effect]` bullets.
- Each directory has an `index.php` guard.
