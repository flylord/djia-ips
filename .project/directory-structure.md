# Directory structure

| Path | Role |
|---|---|
| `djia-ips.php` | Plugin header, dependency check, bootstraps `MainDjiaIps` |
| `djia-ips-config.php` | Container registry (`djia_ips_config()`) |
| `uninstall.php` | Per site (and per multisite blog) `PluginService::uninstall()` |
| `update-info.json` | Update metadata (version, requires, empty sha256 and changelog) |
| `src/MainDjiaIps.php` | Hook wiring, migrations, activation |
| `src/System/` | `Container`, `ContainerNotCreatedException` (verbatim from `djia-bex`), `ClassFinder` |
| `src/Gateways/` | `IpsGateway` |
| `src/Services/` | Config, payment, status, scheduler, token, confirmation, order hooks, migrations runner, plugin install |
| `src/Controllers/` | `ReturnController`, `CallbackController` |
| `src/Api/` | `IpsApi`, `IpsRequestClient` |
| `src/Repositories/` | `AttemptRepository`, `ApiRequestRepository` |
| `src/Migrations/` | Four invokable migrations |
| `src/Helpers/` | `Amount`, `ValueObjects/*` |
| `src/Enums/` | `AttemptStatus`, `ReturnResult` |
| `src/Exceptions/` | `IpsRequestException` |
| `src/Crons/` | `ReconcileAction`, `ApiLogCleanupAction` |
| `src/Admin/`, `src/Templates/` | Metabox, transactions page, AJAX, refund notice, HTML templates |
| `src/Commands/` | `IpsCommand` |
| `src/Ajax/` | Only `index.php`, empty |
| `public/` | Admin CSS and JS, gateway icon `images/ips-skeniraj.png` |
| `languages/` | Only `index.php`, no translation files |
| `docs/` | Payten spec transcription |
| `index.php` files | Directory listing guards |

Dependency direction: Controllers, Admin, Commands and Crons call Services and Repositories; Services call Api and Repositories; only Repositories (plus `PluginService` and migrations) touch `$wpdb`.
