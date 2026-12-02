# SpendCheck — Phase 3E Production Readiness

This guide records repository-verified deployment and recovery steps. Hosting-specific values must be confirmed in the hosting control panel; no production host has been inspected.

## Deployment checklist

1. Confirm the host provides PHP 8.3 or newer (the current CLI audit used PHP 8.5.1), required PHP extensions from `composer.json`, MySQL 8 compatible with the migrations, HTTPS, and a document root that can point to this project's `public/` directory.
2. Deploy application code outside the public document root. Expose only `public/`; do not expose the project root, `.env`, `storage/`, or `vendor/` over HTTP.
3. Keep private evidence under `storage/app/private`. The `local` disk is rooted there, local temporary URL serving is disabled, and `public/storage` (if created) points only to `storage/app/public`. Continue serving evidence through the authenticated attachment routes.
4. Grant the PHP account write access to `storage/` and `bootstrap/cache/`; keep source, `.env`, and private evidence non-public. Exact ownership and mode depend on the host's PHP execution model.
5. Set production secrets and connection details through the host's protected environment/configuration mechanism. Verify `APP_ENV=production`, `APP_DEBUG=false`, a stable `APP_KEY`, HTTPS `APP_URL`, database access, and a non-debug `LOG_LEVEL`. Never copy secrets into this guide or a web-accessible file.
6. After backup and a reviewed release, install locked dependencies and build the checked-in frontend assets in CI/local tooling or the host if Node is available. The application can serve the built `public/build` assets without a persistent Node process.
7. Run `php artisan migrate:status` and inspect the output before deployment. Apply only reviewed additive migrations with `php artisan migrate --force`; never use `migrate:fresh`, `migrate:refresh`, or rollback as a deployment shortcut.
8. Run `php artisan optimize` after deployment if the host supports it. Rebuild caches after code/config changes. The current cache and session defaults use the database and do not require Redis or a worker. Verify the migrations and writable storage before enabling these defaults.
9. No scheduled job or permanent worker is required for current workflows; overdue status is calculated when pages/reports are read. A host cron is optional for future scheduled notifications only.

## Backup and recovery

Back up the MySQL database and both `storage/app/private` and `storage/app/public` (plus any host-specific user-upload paths). Treat backups as sensitive financial data, store them outside the public document root, restrict access, and define retention/encryption off-host according to organizational policy.

For MySQL, use the hosting provider's database export facility or a protected MySQL client configuration file with `mysqldump --single-transaction`. Do not put passwords in command arguments, shell history, or web-accessible files. Coordinate a brief write freeze/maintenance window when a consistent snapshot of database records and attachment files is required. Record the application release and backup timestamp together.

Before relying on a backup, restore it into a newly created, isolated test database and a separate test directory. Do not overwrite the source or an existing database. Verify table/migration counts, representative record counts, and SHA-256 hashes for restored sample attachments; then exercise login, authorized attachment download, and a read-only financial report against the restored test copy. Keep production recovery credentials separate from test credentials. Do not run destructive restore commands against the live database.

The Phase 3E local restore rehearsal used `spendcheck_testing`, restored to the new isolated database `spendcheck_p3e_restore_20261124_213134_testing`, matched row counts for all 36 tables (18 migration records), and matched a generated private-file sample SHA-256. Temporary dump and client-credential files were removed. The restored test database is retained for inspection. This validates the local database and file-copy procedure only; it is not a production backup, off-host recovery, or hosting-provider restore test.

## Verified repository behavior and remaining operational checks

- Authentication routes use the web middleware stack and CSRF protection; attachment/report routes require authentication and backend permissions.
- Private transaction and advance evidence is downloaded through authorized routes with `nosniff` and private/no-store response headers. Upload validation limits files to 10 MB and the configured image/PDF/HEIC types. Original names are stored as metadata; generated storage paths are used.
- Local log rotation now defaults to the `daily` channel with 14 files. If deployment explicitly sets `LOG_STACK=single`, logs will not rotate; confirm the host's environment and available disk monitoring.
- Dashboard/report views paginate detail rows and aggregate through SQL. XLSX/PDF export materializes filtered rows in memory; test representative maximum date ranges on the target hosting plan before enabling very large exports.
- No production server, TLS certificate, PHP-FPM/Apache configuration, storage quota, database backup schedule, off-host retention, restore permissions, or hosting cron has been verified. These are deployment blockers to close with the hosting operator; repository checks cannot establish them.
