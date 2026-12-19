# Plan: GST billing, udhari ledger, WhatsApp reminders per module

## Goal
Verify GST billing, udhari (credit) ledger, and WhatsApp reminders are implemented across every business module; close gaps where a module lacks a remind button or per-entity due/udhari UI.

## Context (verified by code inspection)

### GST billing — COMPLETE across all modules
- `gst_rate decimal(5,2)` column on module tables: tailor_orders, broker_rentals, broker_deals, builder_milestones, builder_running_bills, clinic_visits, transport_lrs, gym_pt_packs
- Plus existing: invoice_items, retail_items, pharmacy_products, agri_products, coaching_batches, driving_school_courses, society_charge_heads
- GST percentage selection validation `Rule::in(InvoiceCalculator::ALLOWED_GST)` in each module's controller
- `App\Support\InvoiceCalculator` is the single source of truth for exclusive/inclusive GST math, CGST/SGST/IGST split
- Migrations `2026_12_21_000003` through `000010` add `gst_rate`; `000011` adds `theme` to invoices
- Tests: 399 PHP tests pass; invoice E2E 15/15 pass across 5 browsers

### Udhari ledger — CORE COMPLETE (applies to all modules via core)
- `App\Services\LedgerService`: `balance()`, `advance()`, `statement()`
- `App\Models\Invoice`: `duePaise()`, `scopeOpen()`, `scopeOverdue()`
- `Party::withBalance()` scope; parties show view renders balance + ledger statement
- Core routes: invoices create/edit/void, payments create/edit/delete, reminders index/store
- Parties show: new invoice, receive payment, send reminder, statement PDF
- Dashboard: overdue amount + party balances; Summary: udhari stats
- Each module service creates invoices with due dates and records payments against them

### WhatsApp reminders — CORE INFRASTRUCTURE COMPLETE, per-module UI PARTIAL
Core (✅):
- `ReminderService` (Marathi message + click-to-chat `wa.me` link), `Reminder` model, `ReminderController` (index + store)
- `SendDueReminders` console command, scheduled daily at 10:00 (routes/console.php:6)
- `WhatsAppManager`, `CloudApiSender`, `Sender`; Tenant `whatsapp_phone_number_id`/`whatsapp_token`/`hasWhatsAppApi()`
- `WhatsAppLink` zero-setup click-to-chat
- Routes: `/reminders` (index), `/parties/{party}/remind` (store, permission `reminders.manage`)
- Parties show view: remind button (when phone + balance > 0)
- Reminders index: per-party remind buttons + reminder log

Per-module reminder UI gaps (main entity show pages lack a remind button):
- Builder: projects show
- Gym: memberships show
- Transport: LRs show
- Society: flats/billing
- Coaching: students/enquiries
- Events: bookings show
- Photographer: bookings show
- Salon: appointments show
- Dairy: passbook (has WhatsApp link, not a reminder)
- Agri: sales show

Modules WITH remind buttons on entity pages (✅):
- Parties (core), Reminders index (core), Retail collections, Driving school students show, Clinic appointments/followups, Pharmacy refills

## Decisions
1. GST billing is considered complete — no action needed.
2. Udhari ledger is core-complete; verify each module's entity show page displays `duePaise()` and links to the invoice (some already do).
3. WhatsApp reminders: add a "send reminder" button to each module's main entity show page that posts to the existing core `reminders.store` route (`/parties/{party}/remind`), gated on `party->phone && balance > 0`, matching the parties show pattern (`resources/views/parties/show.blade.php:20-25`).
4. Reuse the existing `ReminderController@store` and `ReminderService` — no new controller/action needed.
5. Use click-to-chat `WhatsAppLink` (zero setup) consistent with existing per-module WhatsApp links.

## Risks
- Adding remind buttons to modules whose primary entity isn't always linked to a party with an outstanding balance — must guard on `balance > 0` to match core behavior.
- Some modules (e.g. builder milestones, transport LRs) link to invoices indirectly; the remind button should target the party balance, not a single invoice, consistent with `ReminderController@store` which uses `$ledger->balance($party)`.
- The `reminders.store` route requires `permission:reminders.manage` — views should only render the button when the user has that permission (check existing blade permission directives).

## Validation
- `php artisan test` — all 399 PHP tests must pass
- `npx playwright test tests/e2e/core/invoices.spec.js` — 15/15 invoice E2E pass
- Optionally add a feature test asserting remind button renders on a party with balance and is hidden without balance/phone
- Verify each module's entity show page displays due amount (`duePaise()`) where an invoice is linked

## Ordered tasks
1. [ ] Audit each module's main entity show blade: confirm `duePaise()` display + invoice link where applicable (builder projects, gym memberships, transport LRs, society flats, coaching students, events bookings, photographer bookings, salon appointments, dairy passbook, agri sales)
2. [ ] Add remind button (`route('reminders.store', $party)`, gated on phone + balance > 0 + permission) to each module show page missing it
3. [ ] Run `php artisan test` and invoice E2E to confirm no regressions
4. [ ] (Optional) Add feature test for remind button visibility

## Open questions
- Should reminders be scoped to a single invoice (e.g. remind about this specific LR/milestone) or to the party's total balance (current core behavior)? Recommendation: keep party-balance scope to match `ReminderController@store`.
- Are there module-specific reminder message variants needed beyond the shared Marathi `messages.reminder_text`? Recommendation: reuse shared message unless a module requests otherwise.
