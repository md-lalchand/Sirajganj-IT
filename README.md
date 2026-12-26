# Sirajganj IT CMS

Laravel CMS for website development services and software sales. The public website, catalog models, migrations, routes and views are delivered by the reusable `sirajganj/cms-addons` Composer package under `packages/sirajganj/cms-addons`.

> **Runtime note:** The committed `composer.lock` currently resolves Symfony 8.2 packages that require PHP 8.4.1 or newer. Use PHP 8.4.1+ for `composer install` and deployment with this lock file. The root `composer.json` still declares PHP `^8.3`; PHP 8.3 support requires regenerating and testing the lock file on PHP 8.3 before deployment.

## Run locally

1. Copy `.env.example` to `.env`; set `APP_KEY`, `ADMIN_NAME`, `ADMIN_EMAIL` and a strong `ADMIN_PASSWORD`.
2. Set bKash/Nagad/Rocket/Bank display details. For SSLCommerz sandbox checkout, set `SSLCOMMERZ_STORE_ID` and `SSLCOMMERZ_STORE_PASSWORD`; keep `SSLCOMMERZ_MODE=sandbox` until verified.
3. Run `composer install`, `php artisan key:generate`, `php artisan migrate --seed`, then `php artisan serve`.
4. Visit `/` for the storefront and `/admin/login` for the CMS dashboard.

The admin account is created only when both `ADMIN_EMAIL` and `ADMIN_PASSWORD` are set. No default credentials are included. Add-on installation stays disabled until `CMS_ADDON_PUBLIC_KEY` contains the trusted publisher's RSA public key.

## Add-on modules

`CMS_ADDON_WEBSITE_SERVICES`, `CMS_ADDON_SOFTWARE_STORE` and `CMS_ADDON_SSLCOMMERZ_ENABLED` set the initial module availability. Admins can update the site name, tagline/contact details, manual bKash/Nagad/Rocket/Bank instructions, and service/store/SSLCommerz toggles from **Admin → Site & payment settings**. SSLCommerz merchant credentials remain in `.env`; the page shows only whether they are configured and the current mode. The package uses prefixed database tables to reduce collisions with host Laravel applications and auto-registers its provider through Composer package discovery.

To reuse the add-on in another Laravel 11, 12 or 13 project, copy `packages/sirajganj/cms-addons` into that project's `packages/sirajganj/cms-addons` directory, then add this repository to its `composer.json`:

```json
{
  "type": "path",
  "url": "packages/sirajganj/cms-addons",
  "options": { "symlink": true }
}
```

Add it under the `repositories` array and require `sirajganj/cms-addons:^1.0`; then run `composer update` and `php artisan migrate`. The package auto-registers its provider. Configure the two module flags and payment display values in that project's environment. Set `CMS_ADDONS_ROUTE_PREFIX=services` if `/` is already used by the host app; links and forms will follow the prefix.

## Admin add-on installation

Open `/admin/addons` and upload a trusted signed ZIP (up to 10 MB). The archive must contain root-level `addon.json`, base64 `addon.sig`, and every file listed in the manifest's `files` SHA-256 map. The signature is an RSA-SHA256 signature of the exact `addon.json` bytes. The manifest declares `name`, `slug`, `version`, `provider`, `autoload.psr-4` and `files`; the provider's PHP file must be inside the mapped source directory.

Generate and protect a publisher key pair outside the web server:

```sh
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:3072 -out addon-private.pem
openssl pkey -in addon-private.pem -pubout -out addon-public.pem
```

Set the public PEM in `CMS_ADDON_PUBLIC_KEY` (newlines may be written as `\n`). Keep `addon-private.pem` offline and never upload it. After signing the exact manifest, include it and its base64 signature in the ZIP alongside the files whose hashes it lists. The installer rejects unsigned/modified archives, extra files, duplicate paths, symbolic links, path traversal, and packages over its file/expanded-size limits. Installed code is stored outside the public directory and becomes executable on the next application boot; restart long-lived workers if applicable.

Example manifest shape:

```json
{
  "name": "Example Feature",
  "slug": "example-feature",
  "version": "1.0.0",
  "provider": "Acme\\ExampleFeature\\ExampleFeatureServiceProvider",
  "autoload": { "psr-4": { "Acme\\ExampleFeature\\": "src/" } },
  "files": { "src/ExampleFeatureServiceProvider.php": "64-character-lowercase-sha256" }
}
```

For each packaged file, put its SHA-256 digest in `files`. Sign the final, exact `addon.json` bytes and create the ZIP:

```sh
openssl dgst -sha256 -sign addon-private.pem -out addon.sig.bin addon.json
base64 < addon.sig.bin | tr -d '\n' > addon.sig
zip -r addon.zip addon.json addon.sig src/
```

Composer dependencies are not installed from an uploaded ZIP; add-ons must use host-installed dependencies. From **Admin → Add-on install**, upload a newer signed version to update an installed add-on, choose a retained version to roll back, or uninstall after typing its slug to confirm. Updates keep old code versions for rollback. Uninstall deactivates the package and moves its code into private storage for recovery; it intentionally leaves database tables/data untouched. Add-on migrations are not run or reversed automatically—review signed releases and run the required `php artisan migrate --force` yourself. Restart long-running workers after changing active add-on code.

## Hybrid Commercial Edition

Sirajganj-IT now includes the first commercial-platform foundation for both deployment models:

- **Self-hosted licensing:** customer/license/plan records, hashed license-key storage, first-activation domain binding, activation limits, revocation-ready status fields, signed RSA-SHA256 activation payloads, and a throttled activation API.
- **Self-hosted activation client:** configure the license server URL and public verification key, then run `php artisan commercial:license:activate YOUR-LICENSE-KEY`. The client stores its installation UUID and signed license response under private local storage and verifies the signature, domain, instance ID, deployment type, status, expiry and offline validation window. Set `COMMERCIAL_LICENSE_ENFORCED=true` on customer installations to fail closed on web/API routes when no valid signed license is present; leave it false on the central commercial server.
- **SaaS foundation:** verified customer registration, trial workspace creation, plan/subscription/invoice records, workspace membership, host/path-based tenant resolution, and a member-authorized product catalog manager with owner/admin/editor write roles. CMS products, orders and service inquiries receive tenant IDs and are scoped to the active tenant; use a tenant subdomain or a tenant custom domain to resolve the public storefront.
- **Commercial admin:** open **Admin → Commercial** to issue self-hosted licenses. A generated key is displayed once; only its SHA-256 hash is retained in the database.

### Commercial server key setup

Generate an RSA key pair on a secure machine. Keep the private key only on the central commercial/license server and distribute the public key to self-hosted customer installations:

```sh
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:3072 -out commercial-license-private.pem
openssl pkey -in commercial-license-private.pem -pubout -out commercial-license-public.pem
```

Configure the central server with `COMMERCIAL_LICENSE_PRIVATE_KEY`. Configure customer installations with `COMMERCIAL_LICENSE_SERVER_URL` and `COMMERCIAL_LICENSE_PUBLIC_KEY`; never copy the private key to a customer server. The central server exposes `POST /api/v1/commercial/licenses/activate` and `POST /api/v1/commercial/licenses/deactivate`.

### SaaS host setup

Set `COMMERCIAL_SAAS_ENABLED=true` only after production setup is complete. Then set `COMMERCIAL_SAAS_ROOT_DOMAIN` to the actual SaaS root domain and configure wildcard DNS/TLS for tenant subdomains, or assign a tenant's `custom_domain` after verifying domain ownership. Customers register at `/register`, sign in at `/login`, verify their email, then create a workspace at `/saas/workspaces/create`. The Starter trial enforces its configured workspace limit. The initial trial plans have zero placeholder prices; set approved commercial pricing before accepting payments.

### SaaS billing setup

The workspace **Billing & invoices** page supports monthly/yearly plan checkout through SSLCommerz. The platform operator can set each plan's BDT price and availability under **Admin → Commercial → Commercial plan pricing**; plans seeded at `0.00` remain unavailable for checkout until a real price is configured. Checkout requires the customer's billing phone number and a configured SSLCommerz sandbox/live merchant account. Payment activation occurs only after the server calls the SSLCommerz validation API and verifies transaction ID, amount, currency, merchant, status and risk level. Repeated success/IPN callbacks are idempotent; browser fail/cancel callbacks never mark a payment failed. Expired trial owners can still reach billing to renew.

Monthly/yearly plans currently charge one period per customer-initiated checkout. Scheduled renewal reminders, tenant-authorized invoice print-to-PDF and verified payment receipt emails are implemented in PR #7. Customer license portal and audited license revocation are implemented in merged PR #9. Safe end-of-period SaaS cancellation is implemented in merged PR #11. Scheduled renewal invoice generation and customer-initiated self-hosted license renewal are implemented. DNS TXT ownership verification, audited tenant-scoped Admin product management, tenant-specific CMS backup/restore, release ZIP packaging and deployment guidance, and the customer support ticket workflow with Admin audit history are also implemented. Tokenized automatic recurring charges, refunds/proration, full release-upgrade verification, and production infrastructure validation remain outstanding. DNS/TLS provisioning, live merchant credentials, mail delivery and production backup restoration still require operator-controlled infrastructure. See `docs/COMMERCIAL-ROADMAP.md` for the current delivered scope and remaining launch blockers. The enforcement middleware checks the cached signed license and seven-day offline window; customer installations must be configured with the correct public key and enforcement flag. Do not launch paid SaaS until production DNS/TLS, mail, merchant credentials, tenant isolation, backup and operational controls have been verified. Live email, DNS, TLS, merchant payment and license-server key operations require production credentials and infrastructure.

## Payment verification

Customers can pay through SSLCommerz online, or select bKash, Nagad, Rocket or Bank for manual online-reference/offline-deposit verification. SSLCommerz defaults to sandbox; set `SSLCOMMERZ_MODE=live` only with live merchant credentials. Orders remain pending until the gateway validation API verifies the transaction ID, amount, currency and merchant. Manual channels are confirmed by an admin. SSLCommerz callbacks alone never confirm an order.

For real checkout, set `APP_URL` to the public HTTPS address and configure SSLCommerz's success/fail/cancel and IPN callback access in the merchant account. Sandbox/live traffic was not exercised without merchant credentials.

## Production launch checklist

- Copy `.env.production.example` to the server's ignored `.env` as a starting template. Set a unique `APP_KEY`, strong admin credentials, `APP_ENV=production` and `APP_DEBUG=false`; keep `.env` and signing private keys out of web-accessible storage and source control. Never commit the filled production `.env`.
- Configure a public HTTPS `APP_URL`, production database, mail transport, session/cache/queue drivers and writable private storage. Verify a customer receives an order/license email.
- Before every deployment or add-on update, back up the database and `storage/app/private`; test restoring those backups. Review an add-on's signed code and migration changes before installing it.
- Run `php artisan migrate --force` after reviewing migrations, then verify admin login, catalog, manual-payment review, SSLCommerz callbacks and private downloads in a staging environment.
- Switch SSLCommerz to live only after sandbox and merchant-account callback checks pass. Live payments, email delivery, hosting permissions and backup restoration have not been tested from this development environment.
- In the admin dashboard open **Production readiness**, or run `php artisan cms:system:check`, to review missing server configuration without exposing credentials. Configure the actual host's TLS, firewall, database, mail, S3 bucket policy, cron and worker services separately; application code cannot create merchant accounts or hosting infrastructure.

## Automatic database and file backups

The app schedules `php artisan cms:backup:create` daily at `CMS_BACKUP_SCHEDULE_AT` (default 02:00). The command writes a signed archive containing a database snapshot and `storage/app/private` files to both a private local disk and the configured remote disk, then retains the last `CMS_BACKUP_RETENTION_DAYS` days (default 7). SQLite requires a file-based database; MySQL/MariaDB require `mysqldump` and `mysql`; PostgreSQL requires `pg_dump` and `psql`. SQL Server is not supported.

Set `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET` and, for compatible services, `AWS_ENDPOINT`/`AWS_USE_PATH_STYLE_ENDPOINT`. Install the Laravel Flysystem S3 adapter in the host app with `composer require league/flysystem-aws-s3-v3`; keep the bucket private. S3 uploads request AES-256 server-side encryption. The local backup directory is private but relies on the server's disk encryption and access controls. Keep the same `APP_KEY` safe: it authenticates backup manifests. Backups are not application-key encrypted.

Enable the Laravel scheduler with a once-per-minute cron entry:

```cron
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

Restore is deliberately CLI-only and replaces the current database. The command creates a new safety backup first, verifies the archive signature and file hashes, then enters maintenance mode:

```sh
php artisan cms:backup:restore cms-backup-YYYYMMDD-HHMMSS-xxxxxxxx.zip --force
```

Restore merges backed-up private files without deleting files created after that backup. On restore failure, the app remains in maintenance mode; inspect logs and recover using the safety backup before running `php artisan up`.

## AI Customer Engagement module

The existing Admin Control Center now has an AI Engagement monitoring page for Self-Hosted/global and SaaS channel records. SaaS workspace members can manage their own channel connection records, unified inbox, tenant-specific business knowledge and disabled-by-default follow-up rules. Channel credentials and webhook tokens are encrypted at rest.

The inbound bridge is `POST /api/v1/ai/inbound/{connection}` and currently accepts normalized `external_conversation_id`, `external_message_id` and `message` fields. Website Chat uses `X-Sirajganj-Webhook-Token`; Telegram uses `X-Telegram-Bot-Api-Secret-Token`; Messenger, Instagram and WhatsApp require a valid `X-Hub-Signature-256` HMAC computed with the connection's app secret. Message deduplication is scoped to the conversation. AI responses are saved as drafts for human review.

To enable AI drafting, configure `AI_ASSISTANT_ENABLED`, `AI_ASSISTANT_BASE_URL`, `AI_ASSISTANT_API_KEY` and `AI_ASSISTANT_MODEL` in the server environment. The API key must never be placed in browser code. Configure `AI_ASSISTANT_META_GRAPH_VERSION` for the Meta Graph API version.

An authorized workspace member can explicitly approve and send an outbound draft. The current outbound sender supports Telegram Bot API, WhatsApp Cloud API, Messenger and Instagram text replies. Messenger, Instagram and WhatsApp replies are conservatively restricted to the 24-hour customer-service window. Telegram uses the stored customer chat identifier. Website Chat outbound transport, native provider payload normalization, Meta OAuth onboarding and verification challenge handling, Telegram webhook registration, provider delivery receipts and scheduled follow-up dispatch remain unfinished. The shared inbound bridge now validates Meta X-Hub-Signature-256 HMAC signatures for Messenger/Instagram/WhatsApp and Telegram's X-Telegram-Bot-Api-Secret-Token; it still expects normalized message fields rather than raw provider event payloads. A connection must remain pending until the provider's inbound webhook is securely connected; do not mark an unverified channel active.

Follow-up rules are stored disabled. Do not enable automatic follow-up until opt-in/consent tracking, channel-specific policy checks, suppression handling, and verified outbound delivery are implemented. A generic draft or channel record is not proof of a live connection.
