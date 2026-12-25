# Commercial Platform Completion Roadmap

This document tracks implemented product capabilities separately from the external operations and commercial integrations that still block a fully automated SaaS launch.

## Delivered on main

- **PR #2 / #3 — Hybrid commercial foundation and verified SaaS billing:** self-hosted licensing, SaaS plans/workspaces, hashed license keys, signed activation responses, SSLCommerz server-side validation and idempotent settlement.
- **PR #5 / #6 — Public, customer and single-Admin experience:** redesigned public homepage, customer workspace, one Admin Control Center, customer/workspace/subscription/payment/invoice registers and detail pages.
- **PR #7 / #16 — Invoice and renewal lifecycle:** tenant-authorized invoice detail/print-to-PDF, verified-payment receipts, scheduled renewal reminders, scheduled SaaS renewal invoice generation and customer-initiated invoice checkout.
- **PR #9 / #17 — Self-hosted license operations:** customer license portal, installation deactivation, audited Admin revocation and customer-initiated renewal checkout. License expiry extends only after verified gateway settlement.
- **PR #11 — Subscription cancellation:** owner-authorized cancellation at period end, reason tracking, scheduled expiry and safe workspace suspension.
- **PR #12 — Custom-domain ownership:** expiring DNS TXT challenge and verified-only tenant routing. DNS records and TLS certificate provisioning remain hosting-operator responsibilities.
- **PR #13 / #22 — Tenant-aware Admin content management:** single-Admin tenant content explorer, tenant-restricted product editing, before/after audit events and cross-tenant authorization tests.
- **PR #14 — Tenant backup/restore:** tenant-specific signed backup manifests, file hashes, ownership checks and restore safeguards for CMS products, service inquiries, orders and referenced private downloads. Global platform settings, users and billing/subscription records are outside this tenant backup scope.
- **PR #15 — Release packaging:** versioned ZIP, release manifest, SHA-256 checksum and deployment/upgrade/rollback guide. This does not deploy or provision a server.
- **PR #19 / #21 — Customer support workflow and audit history:** customer ticket creation/replies, tenant/license association, Admin queue, status/priority/assignment controls, private internal notes and append-only actor/event history.

## Remaining implementation

### 1. Tokenized recurring billing

- Confirm the merchant account and local market support an approved tokenized recurring-payment contract.
- Add explicit customer consent, mandate lifecycle, token vaulting rules, retry/dunning policy, cancellation and idempotent webhook handling.
- Never store card PAN/CVV. Keep automatic charges disabled until merchant approval and sandbox contract tests pass.

### 2. Refunds, proration and reconciliation

- Define full/partial refund, fee/tax, credit-note and proration rules before exposing financial controls.
- Add reason-required request/approval, actor attribution and immutable financial audit history.
- Verify refund completion with the payment provider before changing invoice/subscription balances.
- Reconcile gateway settlements, refunds and internal payment records. Admin must never manually mark a gateway payment as refunded or paid.

### 3. Release and upgrade verification

- Run the release builder end-to-end in CI and verify the produced archive, checksum, manifest and excluded secret/private files.
- Exercise clean installation and previous-version upgrade on disposable MySQL/PostgreSQL environments.
- Test backup restoration and rollback with representative data before declaring a release production-verified.

### 4. Production operations

- Configure and verify the actual production host, supported PHP version, database, HTTPS, mail, scheduler, queue workers, private storage and remote backup bucket.
- Verify DNS and TLS for every custom domain at the hosting layer; DNS ownership verification alone is not TLS readiness.
- Obtain and validate SSLCommerz merchant credentials and callback configuration in sandbox before enabling live payments.
- Test live email, payments, license-server signing keys, backups and restore on operator-controlled infrastructure. These actions require credentials and infrastructure not stored in this repository.

## Release gates

- Composer validation, PHP lint, Pint and all PHPUnit tests must pass.
- Add tenant-isolation and authorization tests for every new route and query.
- Do not merge failing checks, unresolved review requests or unreviewed destructive financial actions.
- Do not advertise automatic recurring charges, refunds/proration, live domain TLS or production deployment as operational until their corresponding external integrations and end-to-end tests are complete.
