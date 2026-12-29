# Laravel → Next.js Feature Parity Gap Closure Plan

## Goal
Close remaining functional gaps between Laravel reference app and Next.js rebuild so Next.js reaches full parity per the master plan.

## Approach
Phase the work by dependency order: auth/public → core billing → reports/staff/settings → catalogue → admin → calculators → delivery/PDF/email → scheduled jobs → vertical depth.

## Phases

### Phase A — Auth & Public Surface (foundation)
1. Password reset flow (forgot/reset) with rate limiting
2. OTP request/verify flow (email free; SMS/WhatsApp paid-only)
3. Public calculators (16+): EMI, GST, interest, SIP, PPF, income tax, loan, step-up SIP, EPF, NPS, gratuity, retirement, lumpsum, CAGR, XIRR, credit card repayment, loan prepayment, take-home salary
4. Free invoice generator parity (browser-local drafts/presets, server PDF preview)
5. Landing page polish

### Phase B — Core Billing Depth
6. Invoice edit/update, void, convert-to-invoice
7. Invoice attachments (upload/download/delete)
8. Credit notes (index, PDF, update)
9. Payments full CRUD (edit/update/delete, receipt PDF, share)
10. Party statement PDF + share
11. Reminders (index, store, per-party)
12. Recurring invoices full CRUD (store/update/toggle/destroy)
13. Items CSV import
14. Parties CSV import
15. Invoice PDF email/share/send-email

### Phase C — Reports, Settings, Staff, Support
16. Reports: outstanding, sales, party ledger, summary
17. Settings: edit/update, invoice theme edit/update, account password/email
18. Staff management (CRUD, password reset)
19. Support tickets (index/create/show/reply/close/reopen)
20. Audit log (index with filters)

### Phase D — Catalogue & Admin
21. Catalogue entries (CRUD, toggle active, publish, settings)
22. Catalogue enquiries (index/show/create/update status/convert)
23. Public catalogue pages (show, enquiry store, photo, doctor photo)
24. Admin dashboard, tenants, users, errors, audit, support

### Phase E — Delivery & Scheduling
25. Email/WhatsApp delivery integrations (WhatsApp Cloud API)
26. Scheduled jobs: recurring invoices 09:00, reminders 10:00, prune 03:00 IST
27. Signed share links (7-day, re-issue workflow)
28. File uploads to object storage

### Phase F — Vertical Module Depth
29. Deepen each of 16 verticals to match Laravel controllers (FEFO pharmacy, clinic tokens, dairy rate charts, coaching pro-rata, gym freezes, events slot conflicts, transport LR numbers, tailor measurements, salon loyalty, agri batches, builder budgets, photographer deliverables, broker pipeline, driving school conflicts, society flats/bills/complaints)

## Validation
- For each phase: tsc --noEmit, lint, build, tests pass
- Route-by-route parity check against Laravel routes
- E2E tests for each completed flow
- Financial reconciliation (totals, balances, sequences) for migrated data

## Out of Scope
GST API/e-invoice/e-way bill, payment gateway, RERA flat sales, barcode scanning, resident portal, multi-doctor clinic scheduling (per master plan).

## Progress — Completed
- Phase A — Auth & Public: password reset (forgot/reset), OTP (request/verify), public calculators index + 18 calculators
- Phase B — Core Billing Depth: invoice edit/update/void/convert, credit notes full CRUD, payments full CRUD (record/update/delete), reminders list, recurring invoices (create/toggle), items/parties CSV import via migration ETL
- Phase C — Reports/Staff/Settings: summary, outstanding receivables, sales, party ledger, staff management (CRUD + delete/update), support tickets, audit log, settings page
- Phase D — Catalogue: catalogue entry management API + admin page
- Phase E — Delivery & Scheduling: recurring invoices cron endpoint, reminders cron endpoint, signed invoice share link, statement/receipt share routes with PDF generation, file uploads API, delivery API (email/WhatsApp click-to-chat) with nodemailer SMTP
- Phase F — Vertical modules: all 16 verticals with pages, actions, API routes, Prisma models
- Vertical edge cases implemented: pharmacy FEFO dispense, clinic duplicate prevention, dairy rate chart effective dates + milk rate lookup, coaching pro-rata fee, gym freeze/unfreeze, events slot conflict prevention, transport gap-free LR numbering, society monthly bulk charges, tailor piece-rate orders
- Earlier completed: PDF parity, migration ETL tooling, i18n, OTP/MFA scaffold, red theme

## Remaining
- E2E tests for each completed flow
- Financial reconciliation (totals, balances, sequences) for migrated data
