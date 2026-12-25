# Production deployment and upgrade guide

## Build a release artifact

Build from a clean, committed Git checkout. The release script creates a versioned ZIP and SHA-256 checksum:

```bash
bash scripts/build-release.sh 1.0.0
```

The output is written to `dist/` by default. The package includes production Composer dependencies and a release manifest. It excludes Git metadata, tests, CI files, local environment files (except `.env.example`), runtime caches, and private customer uploads.

Verify the checksum before uploading:

```bash
sha256sum -c dist/sirajganj-it-1.0.0.zip.sha256
```

The build script does not deploy the application or provision a server.

## Server requirements

- A supported PHP version matching `composer.json`, with required Laravel extensions.
- MySQL/MariaDB or PostgreSQL; SQLite is suitable for local testing only.
- Composer available for server-side installation only if you deploy from source rather than the prebuilt release.
- HTTPS, a database, private writable storage, a mail transport and a scheduler cron.
- SSLCommerz merchant credentials only if paid checkout is being enabled.
- The central license signing private key only on the license-issuing server. Customer installations receive the public key only.

## First installation

1. Create a database and a database user with only the permissions required by the application.
2. Upload and extract the release outside the public document root where possible.
3. Point the web server document root to the release's `public/` directory. Do not expose the project root, `.env`, `storage/`, `vendor/` or backup archives through the web server.
4. Copy `.env.example` to `.env` on the server and set a unique `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, database settings and mail settings.
5. Configure private local and remote backup disks. Keep the remote bucket private and restrict credentials to the required bucket.
6. Run migrations after reviewing the release notes:

   ```bash
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

7. Configure the scheduler with a once-per-minute cron entry:

   ```cron
   * * * * * cd /path/to/release && php artisan schedule:run >> /dev/null 2>&1
   ```

8. If the selected mail/queue configuration uses workers, configure a supervised queue worker and test delivery.
9. Run `php artisan cms:system:check` and the application's Production readiness page. Verify admin login, customer registration/email verification, tenant isolation, license activation, private downloads and backup creation/restoration in staging.

## Payment and domain activation

- Keep paid plans unavailable until the operator has configured and verified the correct SSLCommerz sandbox/live credentials and callback URLs.
- Never mark a payment paid from a browser success URL alone. The application must validate the transaction with the gateway.
- Custom-domain ownership verification is separate from DNS routing and TLS. Add the tenant's TXT proof, verify ownership, then configure DNS and issue/verify the HTTPS certificate at the hosting layer.
- Recurring billing, refunds and proration are not enabled by this release guide; do not advertise them as automated capabilities until their provider contracts and end-to-end tests are complete.

## Upgrade procedure

1. Put the site into maintenance mode.
2. Create and verify a signed platform backup:

   ```bash
   php artisan cms:backup:create
   ```

3. Keep the previous release directory and its matching `.env` outside the public document root.
4. Upload and extract the new version into a new release directory. Do not overwrite the currently running release in place.
5. Reuse the server's protected environment file, review release notes, then run migrations and clear/rebuild caches.
6. Switch the web root or release symlink to the new directory and run the staging smoke checks.
7. Bring the site online only after health, login, payment callback and private download checks succeed.

## Rollback

- If only application code changed and no incompatible migration ran, switch the release symlink/document root back to the previous release.
- If a migration changed data or schema, do not blindly roll back code. Restore the verified safety backup using the documented CLI restore procedure and inspect logs before bringing the site online.
- The restore command deliberately leaves the application in maintenance mode if restoration fails. Diagnose the failure and recover from the safety backup before running `php artisan up`.

## Operational boundary

This repository can build release artifacts and document deployment. Actual hosting, DNS, TLS certificates, database credentials, mail delivery, payment merchant credentials and production backup restoration must be configured and verified by the operator on the target server.
