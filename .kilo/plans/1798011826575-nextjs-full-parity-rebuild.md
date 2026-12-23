# Next.js full-parity rebuild — maha-core

Status: implementation plan for review
Date: 2026-12-23
Source: `C:\laragon\www\maha-core` (Laravel 12.77, PHP 8.3, 48 migrations, 454 PHPUnit tests / 14,031 assertions, Playwright E2E)

## 1. Goal and scope

Replace the Laravel application with a Next.js App Router application that preserves the current product behavior, tenant isolation, financial rules, documents, notifications and data. Deliver in phases, core first, with all 16 vertical modules eventually rebuilt.

Full parity means the current feature set, including current behavior and documented gaps. Do not silently add unrequested capabilities.

In scope:

- Core: tenancy/auth/roles/permissions, parties, items, invoices, payments, credit notes, payables, reminders, recurring invoices, reports/CSV, audit, settings/invoice themes, staff, support, error tracker, catalogue.
- Public: landing, calculators, free invoice generator, published tenant catalogues, signed customer share links.
- 16 verticals: society, pharmacy, retail, clinic, coaching, gym, events, tailor, salon, agri, dairy, transport, builder, photographer, broker, driving school.
- PDF generation/rendering, email/WhatsApp delivery, scheduled jobs, file uploads, CSV import/export, i18n (Marathi/English), security, backups/monitoring.

Out of scope unless separately approved: GST API/e-invoice/e-way bill, payment gateway, RERA flat sales, barcode scanning, resident portal, multi-doctor clinic scheduling, and any other item currently listed as “not built yet” in the README. Preserve those gaps.

## 2. Confirmed decisions

- Scope: full parity, phased, core-first.
- Migration: phased, parallel run; per-tenant cutover; Laravel remains available for rollback/archive until each wave is verified.
- Hosting: self-hosted Node (not Vercel), with a separate worker/scheduler, managed PostgreSQL/object storage, TLS reverse proxy, backups.
- PDF: re-render in Next.js; visual and print parity required, not byte-identical output.
- Known gaps: match the current app including its documented gaps; fixing gaps is a separate change.
- Non-destructive repo layout: create `C:\laragon\www\maha-core\nextjs\` and put all new Next.js, worker, domain, PDF, migration and test code there. Do not create Next.js code at the repo root, in `public/`, `resources/`, or under Laravel `app/`; do not modify, move, rename, delete or overwrite any Laravel file (`app/`, `routes/`, `resources/`, `database/`, `config/`, `tests/`, `vendor/`, `public/`, `composer.json`, etc.). Laravel remains runnable and is the behavioral oracle/reference during the parallel run. Reuse concepts, not the PHP runtime; reimplement domain logic in TypeScript. Existing Laravel tests and Playwright specs remain read-only references; new tests live under `nextjs/`. The migration tool must read Laravel and write only the new database, never alter Laravel schema/data. This plan does not delete or decommission Laravel source; any later decommission is a separate, approved operation.

## 3. Current-system inventory that the rebuild must cover

- Single database, `tenant_id` on owned tables, global tenant scope that fails closed, foreign IDs returning 404. One tenant per user; `super_admin` has no tenant. Tenants have business types, plans/trials, invoice prefixes/themes, logo/stamp/signature, bank/UPI details, WhatsApp credentials, catalogue settings.
- Roles: `super_admin`, `owner`, `staff`, `accountant`, `viewer`; role defaults plus custom per-user permissions. Ownership transfer, last-active-user/sole-owner guards, deactivation blocking sessions, trial-expiry blocking.
- Core billing: GST inclusive/exclusive, slabs, HSN/SAC, place of supply, CGST/SGST vs IGST, document types (invoice/credit note/quote/proforma), adjustments, attachments/deliveries, recurring invoices, automatic numbering per tenant/financial year, void rules, payment allocation (invoice first, then oldest), advances/refunds, payables, reminders.
- Public calculators: pure financial formulas with existing unit tests; free invoice generator with browser-local drafts/presets and server-side PDF preview/generation without server-side invoice storage.
- PDFs: mPDF currently renders invoices/themes, prescriptions, LR documents, dairy passbooks, booking confirmations, statements and receipts with Marathi support via Mukta. Re-rendering must preserve content, totals, tax, fonts, page breaks and print behavior.
- Scheduled work: recurring invoices 09:00, reminders 10:00, error pruning 03:00 Asia/Kolkata; email reminder command; queue currently `sync`.
- Vertical domain risks: pharmacy FEFO stock/batches/expiry; clinic tokens/appointments/visits/duplicate prevention; dairy effective-dated rate charts/slips/deductions; coaching pro-rata/attendance/marks/salaries; gym memberships/freezes/check-ins; events slot conflicts/holds/advances; retail fast billing/udhari/promises; transport gap-free LR numbers/trip sheets; tailor measurements/alterations/piece rates; salon job cards/loyalty/commission; agri batches/season/credit; builder budgets/expenses/attendance; photographer bookings/deliverables/crew; broker leads/pipeline/listings; driving school packages/lessons/instructor-vehicle conflicts; society flats/charges/monthly bills/complaints/notices.
- Public signed links are 7-day runtime links; old links may not be valid after replacement. Public catalogue pages are unauthenticated and may be cached/SEO-relevant.

## 4. Recommended architecture

- Next.js 16 App Router, React 19, TypeScript strict, Tailwind CSS v4. Port the existing design system/Tailwind tokens and Marathi/English strings rather than starting a new visual language.
- Monorepo inside `nextjs/` (pnpm workspaces): `nextjs/apps/web` (Next.js), `nextjs/apps/worker` (PDF/email/WhatsApp/queue), `nextjs/packages/domain` (pure business rules and services), `nextjs/packages/ui`, `nextjs/packages/integrations`, `nextjs/packages/pdf`.
- Server Components for read-heavy lists/pages; Client Components for bill entry, queues, calendars, forms and optimistic UI. Server Actions for authenticated mutations; Route Handlers for PDFs, uploads/downloads, CSV, signed public links and webhooks. Keep authorization in a shared server guard and again in data-access/repository code; do not trust client-supplied tenant/role/permission data.
- Prisma ORM with PostgreSQL 16 (recommended; MySQL 8 only if existing operations mandate it). Port the 48 migrations into a versioned schema. Preserve money as integer paise (`BigInt`/integer, never floats), Indian financial-year logic, timestamps/timezone behavior, JSON theme/config fields, and all unique/check/index constraints. Use interactive transactions and raw SQL for row locks, invoice/sequence allocation and complex reports. Serialize money/bigints as strings across JSON boundaries.
- Tenancy: session resolves the user and their single tenant; super admin stays untenant-scoped. Enforce tenant context on every request and query; cross-tenant IDs return 404; deactivation/trial expiry returns the current 403 behavior. PostgreSQL Row-Level Security is optional defense-in-depth; application-level scoping is mandatory.
- Auth: use a DB-backed auth solution (Better Auth recommended) or an equivalent custom session implementation. Preserve phone-normalized global login, optional email, password hashes (verify migrated Laravel bcrypt hashes; use bcrypt/Argon2 with dual verification if changing), revocable sessions, password reset, rate limiting, audit of login/logout/password events, and the existing authenticated-user OTP verification flow (email free; SMS/WhatsApp paid-only). Implement role/permission policy in the app, not only in the auth library.
- PDF: dedicated PDF worker using headless Chromium (Puppeteer/Playwright) and ported HTML templates, with embedded Devanagari fonts (Mukta/Noto Sans Devanagari as validated), A4/print CSS, page numbers, signatures/stamps and attachment handling. Generate on demand or via queue; store in object storage; serve only to authorized users or valid signed links. If visual parity fails for a document type, stop and fix the template; a PHP/mPDF sidecar is an exception requiring approval, not the default.
- Jobs/queue: dedicated Node worker (BullMQ/pg-boss) plus scheduler. Recurring invoice generation and reminders must be idempotent per tenant/document/period; use retries, dead-letter handling and failure alerts. Preserve schedules: recurring 09:00, reminders 10:00, prune 03:00 IST; email reminder dry-run behavior.
- Storage: S3-compatible object storage (or local disk only for a single-server deployment with backups), with public/private segregation, authorization checks and short-lived signed URLs. Migrate logos, stamps, signatures, attachments, catalogue photos and private builder/site photos.
- Integrations: WhatsApp Cloud API (`payment_reminder`, `mr`, 3 variables), SMTP/API email, paid SMS/OTP channels, optional Sentry. UPI ID/QR remains local; there is no payment gateway. Preserve click-to-chat fallback and delivery logs.
- UI/i18n: port Marathi/English strings and date/currency/number formats; keep accessible forms, keyboard behavior, mobile layouts, PWA/offline-lite behavior, SEO metadata/sitemap for public pages, and the free generator’s browser-local draft/preset behavior.

## 5. URL and integration contract

- Preserve current application URLs and route semantics where possible: `/`, `/login`, `/register`, password reset, `/dashboard`, `/parties`, `/invoices`, `/credit-notes`, `/payments`, `/reminders`, `/summary`, `/reports/*`, `/items`, `/recurring-invoices`, `/staff`, `/settings*`, `/support*`, `/catalogue*`, `/audit`, `/admin/*`, module routes, `/calculators/*`, `/free-invoice-generator`, `/catalog/{slug}`, and `/s/{invoice|statement|receipt|doc}/{id}`.
- Use route groups/layouts internally, but keep public URLs stable; emit 301 maps for any unavoidable changes. Preserve query/filter behavior and pagination where externally visible.
- Signed public links must be re-issued or verified through a documented compatibility path during migration. Old links created by the Laravel app should not silently break customer access; include a re-share/notice workflow.
- Keep CSV import/export schemas and error behavior compatible; add tests for all-or-nothing imports, duplicate handling and encoding.

## 6. Data migration and cutover

- Source: current MySQL (production/local) or SQLite. Target: PostgreSQL (recommended). Build the ETL/migration tool inside `nextjs/` (e.g. `nextjs/tools/migration`); it reads Laravel and writes only the new database. Use an idempotent, per-tenant ETL script, not a one-shot full load for production.
- Preserve existing IDs where practical, then reset sequences; preserve timestamps, money, enum/status values, JSON fields, soft-delete/audit semantics and file keys. Migrate users/password hashes, tenants, permissions, parties, items, invoices/lines/adjustments, payments/allocations, credit notes, payables, recurring templates, reminders, attachments/files, module records, support/catalogue/admin rows as applicable.
- Handle encrypted data explicitly: decrypt/re-encrypt tenant WhatsApp tokens through a temporary Laravel helper into a secret store, or require re-entry. Never log tokens. Migrate or reissue signed links; communicate any breakage.
- Rehearse on production-like data with row counts, financial totals, ledger balances, invoice/sequence next values, status counts, attachment/file hashes and module-specific counts. Produce a per-tenant reconciliation report and fail closed on mismatch.
- Cutover per tenant/wave: freeze writes → final export/delta → import → reconcile → smoke test (login, core flows, module flow, PDF, payments/reminders) → switch users → monitor → rollback decision window. Keep a Laravel snapshot/read-only fallback until the window closes. Do not run dual writes without a single authoritative writer per tenant.
- Sequence: migrate all core data for pilot tenants first, then expand by tenant wave; start the pilot with a small cohort and keep the rest on Laravel until their wave is scheduled. Keep public sites/calculators available throughout; plan SEO/redirects and customer communications.

## 7. Delivery phases and exit criteria

### Phase 0 — Discovery and risk spike
Inventory routes/screens/actions/permissions/validations/states; profile source data and volumes; inventory PDF templates/integrations/credentials; choose final DB/ORM/auth/PDF stack; create the isolated `nextjs/` skeleton, CI, environments and test harness without touching Laravel. Deliver a parity matrix and an end-to-end spike: one core invoice (create/PDF/share) plus one high-risk module slice (recommend pharmacy FEFO stock or clinic token/duplicate prevention) proving domain logic, PDF rendering and tenant isolation.
Exit: signed architecture/parity decisions; spike passes financial/PDF/security checks.

### Phase 1 — Foundation
Next.js app inside `nextjs/`, deployment (web/worker/scheduler/DB/object storage), auth/tenancy/roles/permissions, session revocation, password reset/OTP, audit, design system/layout/navigation, file storage, CSV utilities, error handling/logging, health/monitoring. Port core reference data and settings. No Laravel source changes.
Exit: tenant login/logout, password reset, role/permission enforcement, tenant isolation tests, deployment/backup/restore drill.

### Phase 2 — Core billing
Parties, items, invoices (CRUD, GST, document types, numbering, void/adjustment rules), payments/allocations, credit notes, payables, recurring invoices, attachments/deliveries, themes/settings, dashboard/summary/reports/CSV, PDF/share/email/WhatsApp, audit.
Exit: core parity tests pass; ledger/numbering/tax/rounding/void/refund cases match Laravel; PDF visual QA per template; E2E critical journeys pass.

### Phase 3 — Platform and public surface
Support, error tracker, catalogue/admin (platform users/tenants/audit), staff/settings, OTP/reminders scheduling, PWA/offline-lite, i18n, landing/calculators/free invoice generator/public catalogues, SEO/redirects.
Exit: platform and public parity; free generator data-handling/PDF/share flows pass; public pages/SEO/accessibility checks pass.

### Phase 4 — Vertical modules
Build in risk/dependency groups, each with domain package, UI, migrations/data, tests, PDFs if applicable, and parity sign-off:
- 4a high-risk domain: pharmacy, clinic, dairy, coaching, gym, events.
- 4b transactional/ops: retail, transport, tailor, salon, agri, builder, photographer, broker, driving school, society.
Use the existing tests and README “not built yet” lists as the parity boundary. Do not expand scope mid-phase without a change decision.
Exit: each module passes unit/integration/E2E/PDF/security checks and a business-side smoke test; no regressions in shared core.

### Phase 5 — Migration and cutover
Rehearsals, per-tenant migration/verification, pilot then waves, rollback drills, monitoring, user/support runbooks, customer communications. Keep Laravel available and its source intact until each wave is accepted; any decommissioning is a separate, approved operation after retention/backup/legal requirements are met.
Exit: all intended tenants migrated and reconciled; rollback paths exercised; a separate decision on whether/when any Laravel decommissioning is approved, documented; Laravel source remains by default.

### Phase 6 — Hardening and optimization
Performance/load, accessibility, security review, backup/restore, alerting, PDF/queue reliability, cost/ops tuning, documentation/training, parity regression suite in CI.
Exit: acceptance criteria met and stable operation for an agreed observation period.

## 8. Validation plan

- Unit: domain calculators (GST, pro-rata, installment, FEFO, rate charts, slot conflicts, ledger, rounding, money), validators, permissions, state machines. Port existing PHPUnit cases as behavioral oracles; add property/golden cases for edge cases.
- Integration: database constraints, transactions/row locks, concurrency (token numbers, invoice sequences, duplicate lessons/bookings, payment allocation), file uploads, CSV, auth/session revocation, tenant isolation.
- E2E: Playwright across Chromium/Firefox/WebKit/mobile; critical journeys for core and each module; role-based access; public catalogs/calculators/generator; PDF download/share; email/WhatsApp mocked; signed links.
- PDF: golden/visual and content checks per template; Marathi shaping, totals/tax, page breaks, signatures/stamps, attachments; print-to-PDF QA.
- Migration: dry runs, reconciliation, sequence resets, file hashes, rollback drill; compare parallel-run outputs for sampled tenants/documents.
- Performance/security/ops: large lists/reports/PDF latency, index/query plans, backup/restore, secrets, CSRF/XSS/file validation, rate limits, audit completeness, error/alerting.
- Acceptance: per-module parity sign-off, financial reconciliation, PDF/print QA, migration sign-off, and regression suite in CI. New tests live under `nextjs/`; the Laravel suite remains untouched and can remain as an oracle during the parallel run. Do not delete or modify Laravel tests before decommission.

## 9. Key risks and controls

- Scope creep: parity matrix and phase gates; known gaps stay out; new features need separate approval.
- PDF/Devanagari/print: font/shaping and page-break regressions; golden/visual tests and document-type QA.
- Complex domain logic: port as pure/testable functions; golden cases; parallel-run comparisons; concurrency tests.
- Data migration: encrypted tokens, password hashes, sequences, files, custom formats; rehearsal/reconciliation/rollback.
- Tenancy/concurrency: fail-closed scoping, constraints/row locks, cross-tenant tests, RLS optional.
- Integrations: WhatsApp template approval, email deliverability, SMS costs, queue failures; retries/DLQ/alerts and visible delivery status.
- Security/compliance: HTTPS/secure cookies, DPDP/sensitive clinic data, GST documentation, file access, secrets, audit; legal/compliance review before real use.
- Ops: self-hosted worker/scheduler, backups, monitoring, upgrades, zero-downtime deploys; runbooks.

## 10. Discovery inputs before Phase 1 build

Confirm source database/data volume, tenant/user/file counts, peak usage and concurrency; production backup/retention requirements; third-party credentials/accounts (WhatsApp, email/SMS, Sentry, object storage); legal/compliance constraints; final PostgreSQL vs MySQL and auth-library choice; PDF visual-QA owner; tenant cutover waves and pilot cohort. These are discovery gates, not reasons to delay architecture spikes.
