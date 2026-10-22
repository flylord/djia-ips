# Deployment

## Install

`composer install` in the plugin directory (builds `vendor/autoload.php`, which `djia-ips-config.php` requires). Activate in WordPress with WooCommerce active. Activation runs `PluginService::install()` (dbDelta of both tables); the migrations also run on every load.

## Container

Commands run in the `alteo-wordpress` container, never on the host (`CLAUDE.md`). The container definition is not in this repo. `Dockerfile` at the root is a PHP 8.4 CLI image with Composer.

## Cron and workers

Action Scheduler (from WooCommerce) runs all jobs, group `djia-ips`: per attempt checks and expiry, hourly `djia_ips_reconcile`, daily `djia_ips_api_log_cleanup`. Deactivation unschedules everything in the group. Recurring actions are re-registered on `init` priority 20 if missing.

## Uninstall

Deleting the plugin runs `uninstall.php` for each site: drops both tables and deletes `djia_ips_%` options and transients.

## Release

`update-info.json` holds update metadata with an empty `sha256` and `changelog`. The deploy script mentioned in `djia-ips.php` and the update server are not in the repo. Not verified. Rollback procedure: Not verified.
