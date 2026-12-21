# Feature Tracker (Real-Use Readiness)

Last updated: 2026-12-21
Scope: authenticated invoicing app + free public invoice generator (`/free-invoice-generator`).
Note: GST API integration excluded by request.

## Status legend
- [x] Done
- [~] Partial
- [ ] Planned

## 1) Free Invoice Generator (public)
- [x] No-signup generator with 5 templates, logo, items, discount, tax (GST/VAT/etc), preview, PDF download.
- [x] Server-side validation + server-side total recalculation.
- [x] No invoice data stored on server (render-only).
- [x] Local draft autosave in browser (localStorage) + reset draft.
- [x] Share (WhatsApp text + email draft) from generator (no server-stored PDF); native file-share fallback/download flow.
- [x] Saved business preset (localStorage) + next invoice number helper (local-only).
- [x] Reusable customer library + saved item sets (local-only save/load in browser).
- [~] PDF QA across browsers/fonts/long content (automated smoke done; manual browser/PDF QA pending).

## 2) Invoicing (authenticated, multi-tenant)
- [x] Core CRUD: parties, invoices, line items, payments, void, PDF, signed share link.
- [x] Tenant isolation (BelongsToTenant) and tenant-scoped access.
- [x] Paid/partially-paid invoice financial fields locked (accounting safety).
- [x] UI message clarifies paid/partial invoices can edit only date/notes/theme.
- [x] Invoice numbering is automatic per tenant/financial year (locked sequence; prefix-aware).
- [~] Tenant invoice numbering settings (prefix editable in Settings; next-number/FY preview shown; sequence reset UI intentionally not exposed).
- [x] Business profile completeness warning shown on invoice create/show (missing fields). Bank details/signatory name supported in DB columns (`tenants.bank_details`, `tenants.signatory_name`) + settings + theme config fallback + composition rendering.
- [x] Item/service master added (DB migration + model + CRUD UI + invoice-create preset picker). Tax/terms/bank/signatory presets available via settings/theme config.
- [x] Share invoice by WhatsApp (signed link) and Email (mailto with signed PDF link) from invoice show; copy 7-day signed share link button added.
- [~] Payment reminders / overdue follow-ups (reminder system exists; overdue report + remind action added; `reminders:send-due` scheduled daily for WhatsApp API tenants; `reminders:send-email-due --dry-run` added for parties with email; `reminders:overdue` for export/list). Non-WhatsApp delivery needs mail credentials/scheduling.

## 3) Reports / Exports / Audit
- [x] Receivables/outstanding report (`/reports/outstanding`) with overdue filter + CSV export.
- [x] Sales report + tax summary (`/reports/sales`) with date range + invoices/payments CSV export.
- [x] Party ledger report (`/reports/party-ledger`) + CSV export.
- [x] CSV export for invoices/payments/ledger.
- [x] Audit log exists (model/logger/trait/UI at `/audit`; create/update/delete events captured, actor/timestamp recorded). Share/delivery-specific events can be expanded.

## 4) Access / Operations / Security
- [x] Role-based permissions system exists (super_admin/owner/staff/viewer + permission middleware/keys; staff management UI exists).
- [~] Backup/restore runbook added (`docs/BACKUP_RUNBOOK.md`); automated verified backups still need server/ops setup.
- [~] Error monitoring/alerts (error prune command/scheduling exists; PDF/share failure logging added; no centralized alerting/Sentry integration).
- [x] Pagination on main invoice/party/payment lists (existing) and report lists.
- [~] QA matrix documented (`docs/QA_MATRIX.md`); automated smoke done for free templates; manual execution still pending.

## 5) UX / Consistency fixes (ongoing)
- [x] Shared public header/footer across public pages (landing/calculators/free tool).
- [x] Invoice theme/label defaults fixed (non-driving-school no driving-school subtitle).
- [x] GST/IGST/tax breakup display fixes in templates/PDF.
- [x] Print layout fixes to avoid horizontal scrollbar/cutoff.
- [x] Reports linked from Summary page.

## 6) New features to add (recommended, GST API excluded)

### High priority
- [~] Real email delivery for invoices (real send with signed PDF link + delivery status/log in `invoice_deliveries`) added; reminders email command added. Needs mail credentials and broader delivery UI.
- [x] Payment receipt PDF + share (download + signed WhatsApp share link) added from payments list.
- [x] Collections/aging added to Outstanding report: due today, upcoming 7 days, overdue buckets (1-7/8-30/31-60/60+), no-due bucket.
- [x] Party statement PDF/share available from party page (existing) + receipt share now available from payments list.
- [x] Configurable business-profile completeness gate before share (opt-in setting in Settings; blocks share/email/send when profile incomplete). Migration: `2026_12_21_103346_add_share_profile_guard_to_tenants_table.php`.

### Medium priority
- [x] Quote/Estimate/Proforma -> Invoice conversion added (document_type + convert action + create-form selector + index type filter/label + document label override in themed/PDF/generic/driving-school templates). Excludes estimates from due/reminder/sales/open flows. Migration: `2026_12_21_223317_add_document_type_to_invoices_table.php`.
- [x] Credit note workflow: issue + PDF + listing/index + status/refund-reference update (`issued/applied/refunded`). Marking refunded creates an idempotent payable refund ledger entry (PayablePayment) for the party. Migration: `2026_12_21_223210_add_status_to_credit_notes_table.php`.
- [x] Recurring invoices (minimal but usable): template table + settings UI + edit/pause/resume + daily generator command (`invoices:generate-recurring`, scheduled 09:00 IST) + last-run/error/last-invoice tracking. Migrations: `2026_12_21_223955_create_recurring_invoices_table.php`, `2026_12_21_232246_add_run_meta_to_recurring_invoices_table.php`.
- [~] Item/service master enhancements: search + CSV export/import + category field added; default GST/rate supported. Still planned: default tax presets per category, richer quick-pick. Migration: `2026_12_21_214601_add_category_to_items_table.php`.
- [x] Role/permission UX: Accountant/Viewer roles added (permission presets), staff management supports Staff/Accountant/Viewer create/update, custom per-permission editor, and recent activity panel on staff page.
- [x] Customer/party CSV export + import added (name/phone/address/GST/state/opening balance/notes; duplicate phone/name skipped).
- [x] Invoice attachments added (upload/download/delete on invoice; tenant-scoped storage). Migration: `2026_12_21_112844_create_invoice_attachments_table.php`.

### Lower priority / ops
- [ ] Automated backup verification (scheduled backup + restore test).
- [~] Centralized error/alerting: `sentry/sentry-laravel` + config present; added `SENTRY_LARAVEL_DSN` to `.env.example`. Still needs DSN/env setup and alert rules.
- [~] Multi-template branding controls: per-tenant default template setting added (Settings + invoice create default). Bank/UPI footer details added to composition/driving-school/PDF templates. Still needs full consistency pass across all themes/PDF variants. Migration: `2026_12_21_214422_add_default_invoice_theme_to_tenants_table.php`.
- [~] UPI payment link/QR added (tenant UPI ID setting + web QR/link on invoice; UPI shown on composition/PDF templates). QR generated locally via `bacon/bacon-qr-code` (no qrserver). No payment gateway/status tracking.
- [ ] Manual QA execution across `docs/QA_MATRIX.md` (PDF/print/mobile/share).
- [~] PWA/offline-lite shell added (manifest + service worker + theme-color/app install metadata). Caches static shell assets; dynamic billing pages remain network-first. Needs icon set and fuller offline workflow.

## Next priority (recommended)
1. Real email-send for invoice/reminder + delivery status.
2. Payment receipt PDF + share.
3. Overdue aging dashboard + one-click reminder from list.
4. Item master import/search/default tax.
5. Complete QA matrix + fix template/PDF inconsistencies.