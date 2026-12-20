# Feature Tracker (Real-Use Readiness)

Last updated: 2026-04-11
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
- [x] Share (WhatsApp text + email draft) from generator (no server-stored PDF).
- [x] Saved business preset (localStorage) + next invoice number helper (local-only).
- [x] Reusable customer library + saved item sets (local-only save/load in browser).
- [~] PDF QA across browsers/fonts/long content (manual QA still needed).

## 2) Invoicing (authenticated, multi-tenant)
- [x] Core CRUD: parties, invoices, line items, payments, void, PDF, signed share link.
- [x] Tenant isolation (BelongsToTenant) and tenant-scoped access.
- [x] Paid/partially-paid invoice financial fields locked (accounting safety).
- [x] UI message clarifies paid/partial invoices can edit only date/notes/theme.
- [x] Invoice numbering is automatic per tenant/financial year (locked sequence; prefix-aware).
- [~] Tenant invoice numbering settings (prefix editable in Settings; next-number/FY preview shown; sequence reset UI intentionally not exposed).
- [~] Business profile completeness warning shown on invoice create/show (missing fields). Bank details/signatory name added to settings + invoice theme config/rendering (composition theme); DB bank fields not added (used theme config, no migration).
- [~] Reusable tax/terms presets partially available via settings/theme config (terms, bank, signatory). Item/service master still planned.
- [x] Share invoice by WhatsApp (signed link) and Email (mailto with signed PDF link) from invoice show.
- [~] Payment reminders / overdue follow-ups (reminder system exists; overdue report + remind action added; `reminders:send-due` is scheduled daily (WhatsApp API tenants); `reminders:overdue` command added for follow-up/export). Fully automated non-WhatsApp flows still planned.

## 3) Reports / Exports / Audit
- [x] Receivables/outstanding report (`/reports/outstanding`) with overdue filter + CSV export.
- [x] Sales report + tax summary (`/reports/sales`) with date range + invoices/payments CSV export.
- [x] Party ledger report (`/reports/party-ledger`) + CSV export.
- [x] CSV export for invoices/payments/ledger.
- [x] Audit log exists (model/logger/trait/UI at `/audit`; create/update/delete events captured, actor/timestamp recorded). Share/delivery-specific events can be expanded.

## 4) Access / Operations / Security
- [x] Role-based permissions system exists (super_admin/owner/staff/viewer + permission middleware/keys; staff management UI exists).
- [~] Backup/restore runbook added (`docs/BACKUP_RUNBOOK.md`); automated verified backups still need server/ops setup.
- [~] Error monitoring/alerts (error prune command/scheduling exists; PDF/share failures return user errors but no centralized alerting/integration).
- [x] Pagination on main invoice/party/payment lists (existing) and report lists.
- [~] QA matrix documented (`docs/QA_MATRIX.md`); manual execution still pending (automated browser/PDF QA not set up).

## 5) UX / Consistency fixes (ongoing)
- [x] Shared public header/footer across public pages (landing/calculators/free tool).
- [x] Invoice theme/label defaults fixed (non-driving-school no driving-school subtitle).
- [x] GST/IGST/tax breakup display fixes in templates/PDF.
- [x] Print layout fixes to avoid horizontal scrollbar/cutoff.
- [x] Reports linked from Summary page.
- [~] End-to-end manual QA pass pending (see `docs/QA_MATRIX.md`).

## Next priority (recommended)
1. Business profile completeness checks + default bank/terms/signature settings.
2. Item/service master + reusable tax/terms presets.
3. Automated reminders/overdue follow-up workflow (email/WhatsApp queue).
4. Error monitoring/alerts and production backup verification.
5. Full manual QA matrix across invoice templates/PDF/share/exports.
