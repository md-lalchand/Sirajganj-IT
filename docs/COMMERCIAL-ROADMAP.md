# Commercial Platform Completion Roadmap

This roadmap separates implemented functionality from work that must still be built and verified before Sirajganj-IT is marketed as a fully automated commercial SaaS platform.

## Delivered on main

- Hybrid self-hosted licensing and SaaS subscription foundation.
- Hashed license keys, signed activation responses, domain binding and activation limits.
- Verified SaaS registration, workspace membership and tenant-scoped CMS product data.
- Server-validated SSLCommerz settlement and idempotent payment confirmation.
- Single Admin Control Center with customer, workspace, subscription, payment and invoice registers (PR #6).
- Tenant-authorized invoice detail and browser print-to-PDF, verified-payment receipt email, and scheduled renewal reminders (PR #7).

## Recently delivered

- **PR #9 — Customer license portal and audited Admin revocation.** Customer-owned installation visibility and deactivation, reason-required Admin revocation, and a license event history are now merged.

## Active implementation PR

- **PR #11 — Subscription cancellation lifecycle.** End-of-period cancellation, cancellation reason, scheduled expiry and safe workspace suspension are under CI review.

## Remaining implementation PRs

### 1. Subscription cancellation and lifecycle

- Add owner-only cancellation-at-period-end; do not terminate a paid period immediately.
- Show the effective cancellation date and prevent duplicate cancellation requests.
- Add a scheduled expiry transition that closes the subscription and disables workspace access only after the paid period ends.
- Test trial, active, pending-payment, already-cancelled, and cross-workspace cases.

### 2. Custom-domain ownership verification

- Add a unique, expiring verification challenge for every requested custom domain.
- Require proof of control before routing tenant traffic to the domain.
- Reject root-domain collisions, reserved platform domains, duplicate domains and unverified domains.
- Keep TLS issuance/provisioning as a separately reported operational state; never mark TLS ready merely because ownership was verified.

### 3. Tenant-aware Admin and content management

- Keep one global Admin only; do not add a second Admin panel.
- Make global records and tenant-owned records explicit in the UI and queries.
- Add tenant filters and cross-tenant authorization tests to all management screens and write operations.
- Keep customer workspace roles separate from the single global Admin role.

### 4. Tenant-specific backup and restore

- Add tenant-scoped exports for tenant database records and private uploads.
- Sign manifests, hash every file, include tenant identity and reject cross-tenant restore.
- Restore into a staging/safety snapshot first; verify counts and relationships before replacing live tenant data.
- Preserve the existing whole-platform backup/restore path.

### 5. Automated license renewal

- Add a customer-facing renewal request and secure renewal checkout.
- Extend a license only after verified payment settlement; keep activation history and license key hash stable.
- Make callbacks idempotent and prevent expiry extension from browser-only success callbacks.
- Do not store or email plaintext license keys after initial issuance.

### 6. Recurring billing

- First confirm the merchant account supports a tokenized recurring-payment contract for the target market and account.
- Store provider tokens only in the form and scope permitted by the gateway; never store card PAN/CVV.
- Add consent, mandate status, retry policy, cancellation and webhook idempotency before enabling automatic charges.
- Keep recurring billing disabled until sandbox contract tests and merchant approval are complete.

### 7. Refunds and proration

- Add a refund request and approval workflow with reason, actor, amount and audit history.
- Verify refund status with the payment provider before changing invoice/subscription balances.
- Define partial refund, full refund, tax/fee and proration rules before exposing controls.
- Reconcile gateway settlements and refunds; never let Admin manually mark a gateway transaction refunded.

### 8. Production deployment packaging

- Build a versioned release artifact with checksums, manifest, upgrade instructions and supported PHP/database matrix.
- Add preflight checks, maintenance-mode upgrade, database/file backup, migration execution and rollback guidance.
- Keep secrets and environment files out of release artifacts.
- Test clean install and upgrade from the previous supported release on a disposable environment.

### 9. Support workflow

- Add a real support-ticket model, tenant ownership, customer replies, Admin assignment/status workflow and audit trail before adding a Support screen.
- Prevent customers from reading or replying to another tenant's tickets.

## Release gates

- Composer validation, PHP lint, Pint and all PHPUnit tests must pass.
- Add tenant-isolation and authorization tests for every new route and query.
- Do not merge a PR with failing tests or unresolved review requests.
- Do not enable live payment, recurring billing, domain routing, mail or production deployment without the relevant merchant credentials and infrastructure verification.
