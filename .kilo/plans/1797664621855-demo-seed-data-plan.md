# Demo Seed Data Plan — maha-core

## Goal

Add safe, realistic, idempotent demo data for the core platform and every tenant module, enough to exercise lists, detail views, search, filters, pagination, and relationships. Seed only for `local`/`testing`; never production. Support incremental re-runs by default and an explicit full reset of demo tenants.

## Verified context

- Laravel 12 / PHP 8.2, single database with `tenant_id` on owned tables and a fail-closed global tenant scope. Money is integer paise.
- 17 tenant types: `retail, society, pharmacy, clinic, other, coaching, gym, events, tailor, salon, agri, dairy, transport, builder, photographer, broker, driving_school`.
- `RoleSeeder` creates exactly one tenant per type (`demo-<type>`), three users per tenant (owner/staff/viewer), plus two platform super admins. It is explicitly tested for idempotency and exact counts (`tests/Feature/RoleCredentialsTest.php`). **Do not modify it or its counts.**
- Existing seeders: `DatabaseSeeder` is a production no-op; `DemoSeeder` is local-only but seeds one random-slug retail tenant and is not idempotent; `E2ESeeder` is guarded to `e2e.sqlite` and calls `RoleSeeder`.
- No module seeders exist. Core and module schemas are defined in `database/migrations` (including Phase 0 payables/adjustments, remaining features, GST upgrades, support/catalogue, and driving school).
- Financial invariants: `InvoiceService` assigns per-tenant/FY invoice numbers, snapshots GST particulars, applies advances, and enforces HSN/address when the tenant GSTIN is set. `PaymentService` allocates payments to open invoices and keeps `paid_paise`/status consistent. Opening balances must be set before any transaction for a party.
- Module tables carry unique constraints (e.g. gym check-in per membership/day, dairy collection per farmer/date/session, coaching attendance per student/date, driving lesson attendance per lesson, broker lead/property pairs). Seed data must respect them.
- Some module FKs use `restrictOnDelete` (driving enrollments/lessons/students), so reset order matters.

## Scope

In scope: core entities plus all 16 vertical modules (society, pharmacy, retail, clinic, coaching, gym, events, tailor, salon, agri, dairy, transport, builder, photographer, broker, driving_school). `other` is a generic tenant and gets core baseline only.

Out of scope: production seeding, real personal/clinical data, changes to business logic, and modifying `RoleSeeder` counts.

## Design

### Entry points

1. New `database/seeders/DemoModuleSeeder.php` — the supported comprehensive entry point. Guards `APP_ENV` to `local`/`testing` (refuse production), calls `RoleSeeder`, then dispatches per-module seeders inside `TenantContext`.
2. New `database/seeders/Modules/` classes: `CoreSeeder`, `RetailSeeder`, `SocietySeeder`, `PharmacySeeder`, `ClinicSeeder`, `CoachingSeeder`, `GymSeeder`, `EventsSeeder`, `TailorSeeder`, `SalonSeeder`, `AgriSeeder`, `DairySeeder`, `TransportSeeder`, `BuilderSeeder`, `PhotographerSeeder`, `BrokerSeeder`, `DrivingSchoolSeeder`.
3. New `database/seeders/Concerns/DemoSeederSupport.php` — marker helper, deterministic data helpers, tenant setup, invoice/payment helpers, and reset utilities.
4. New migration `2026_12_22_000001_create_demo_seed_markers_table.php`:
   `id, tenant_id FK cascade, entity (80), seed_key (120), ref_type (80 nullable), ref_id nullable, timestamps`, unique `(tenant_id, entity, seed_key)`.
5. `DemoSeeder` should be updated to delegate to `DemoModuleSeeder` (or explicitly marked legacy). The README/DEPLOYMENT instructions must name one supported command. Keep the documented quick login working if possible.
6. `DatabaseSeeder` remains a production no-op and must not call the demo seeder.

### Idempotency and reset (user decision)

- **Default incremental:** never delete. For every seeded record, create a marker and the record in one DB transaction. On re-run, an existing marker means skip. Resolve parents by marker or a natural key, never by assuming auto-increment IDs. This prevents duplicate invoices, payments, and child rows.
- Use deterministic seed keys and deterministic data (derive values from stable indices/names, not unseeded `random()`). Re-runs and resets produce equivalent data.
- Invoices: `InvoiceService` auto-numbers, so the marker is mandatory; create invoice + marker in one transaction. Payments: use a deterministic `reference` and marker before calling `PaymentService`. Module records: marker keyed by parent plus a stable business key; use parent lookup by marker/natural key.
- If a record exists without a marker (e.g. legacy `DemoSeeder` data), the seeder should detect it by a natural/lookup key and skip or update it; document that legacy data may require `--reset`.
- `--reset`: explicit. Delete only demo tenants (slug prefix `demo-`, or a tenant baseline marker) and all their rows in FK-safe order (module/restricting children first, then invoices/payments/parties, then users/tenants), clear markers, then reseed. Never touch non-demo tenants or platform admins. Document that this wipes manual edits inside demo tenants.
- Optional nuclear reset: `php artisan migrate:fresh --seed --class=DemoModuleSeeder --force` (wipes the whole database; document separately).
- Refuse to run in production regardless of `--force`.

### Baseline per tenant

- Ensure the tenant from `RoleSeeder`; set `is_active`, a future `trial_ends_at` (or active plan), a valid GSTIN, address, and invoice prefix. Generate a GSTIN with a valid checksum (brute-force the final character using the same algorithm as `App\Support\Gstin`) so GST invoices work; include 4+ digit HSN/SAC on taxable lines. Give some parties inter-state GSTIN to exercise IGST.
- Seed core data into every tenant: ~8–12 parties (walk-in, regular, wholesale, family, inter-state), opening balances only where no transactions exist, 3–6 invoices per active party with varied statuses (paid, partial, unpaid, overdue, void), 1–3 payments/advances, 1–2 promises, 1–2 reminders, adjustments/credit notes for a few, support tickets/replies, and catalogue entries/enquiries. `demo-other` gets core baseline only.
- Vary dates relative to today (overdue, due today, upcoming, historical), amounts, GST slabs (0/5/12/18/28), intra/inter-state, tax-inclusive/exclusive, payment methods (cash/UPI/bank/cheque), and references.
- Use `InvoiceService`/`PaymentService` for core and module financial records; use module services where they exist (`SaleService`, `MembershipService`, `ConsultationService`, `BillingService`, etc.) to preserve rules. Fall back to model inserts only where no service exists, with explicit constraint checks.
- Coverage rule: every table gets at least one realistic row per relevant tenant; central transaction tables get 10–40; optional/edge tables get at least one edge case (expired, cancelled, lost, vacant, no-show, zero stock, etc.).

### Module entity inventory and data recipes

| Module | Core entities (tables) | Demo focus / edge cases |
|---|---|---|
| Core | tenants, users, parties, invoice_sequences, invoices, invoice_items, invoice_adjustments, payments, payment_allocations, reminders, payables, payable_payments, payable_allocations, credit_notes, credit_note_sequences, support_tickets, support_replies, error_issues, catalogue_entries, catalogue_enquiries | Mixed paid/partial/overdue/void; advances, refunds, write-offs, discounts; support thread with admin reply/internal note; catalogue enquiry lifecycle and conversion |
| Retail | retail_items, promises | Fast-bill invoices, udhari ageing, pending/fulfilled/cancelled promises (past due, today, future), walk-in full payment, partial payment/advance |
| Society | flats, charge_heads, bill_runs, maintenance_bills, complaints, notices | 12–20 flats across wings (owner/tenant/vacant, nullable area), fixed/per-sqft heads with GST, 2–3 bill runs (some skips), open/in-progress/resolved complaints, pinned/unpinned notices |
| Pharmacy | products, batches, sale_lines, refills | 10–15 products, 2–3 batches each (expired, near-expiry, future, zero/low stock), FEFO/multi-batch sales, refills pending/reminded/done; expired stock not sold |
| Clinic | patients, appointments, visits | 10–15 patients (allergies, sex, birth year), today/past/upcoming appointments with unique tokens and booked/arrived/no-show/cancelled states, visits with clinical notes/follow-ups/fees, paid/partial/unpaid invoices; zero-fee visit without invoice, follow-up overdue |
| Coaching | teachers, batches, students, enrollments, bills, attendance, tests, test_marks, lectures, enquiries, notices, homework | 4–6 teachers, 6–10 batches, 15–25 students, 20–40 enrollments (joined/ended, scholarships, fee due day), monthly guardian bills (unique tenant/party/period), attendance with absence, tests/marks (ranking), lectures without conflicts, enquiries across pipeline, notices/homework; sibling/guardian shared ledger |
| Gym | plans, memberships, freezes, checkins, pt_packs, classes, class_bookings, measurements | 6–10 plans, 15–25 memberships with snapshots/freezes/referred-by/trainer, check-ins per membership/day, PT packs with session usage, classes with capacity/bookings, measurements over time; expired/expiring/inactive/birthday, freeze extension, early/lapsed renewal |
| Events | resources, bookings, quotes, quote_lines, schedules, auspicious_dates, packages, vendor_payments, checklist_items | 4–8 resources, 8–12 bookings across stages (enquiry/tentative/confirmed/completed/cancelled) with non-overlapping resource/slot windows, deposits/retentions, quotes/lines, instalment schedules, manual auspicious dates, catering/decor/hall packages, vendor payments, checklist items; tentative hold expiry, cancellation retention |
| Tailor | profiles, workers, orders, order_items, settings, fabrics | 12–20 orders across statuses/delivery dates (rush, fabric source, worker, alterations via `original_order_id`, profile, invoice, trial/readymade/rental, deposit, GST), items with completed/fabric/meters, fabrics stock, workers piece rates, daily capacity; due-this-week/overdue, ready status, advance at delivery |
| Salon | services, staff, packages, appointments, lines, customer_notes, settings, job_cards, products | 8–12 services, 4–6 staff, prepaid packages with session usage, appointments across statuses/walk-ins/queue/staff with non-overlapping times, lines (service/product/qty/GST/staff/package), customer notes (allergies/formulas), job cards (received/ready/delivered, estimate/approval/warranty), products/stock; loyalty earn/redeem, commission, 60-day/birthday lists |
| Agri | seasons, profiles, products, credit_sales, purchases, targets, advisories | Seasons, 10–15 farmer profiles (village/taluka/acres/crops/guarantor), 10–15 products with batches/expiry/stock, credit sales with expected recovery/discount/promised, company purchases with payables, targets/schemes, advisories; early-payment discount, bad-debt write-off, season/village ageing |
| Dairy | farmers, rate_charts, rate_lines, collections, cycles, deductions, commodities, rates, slips, share_ledger | Farmers with codes/villages, effective-dated rate charts/lines, morning/evening collections (unique farmer/date/session) with litres/fat/SNF, cycles with feed/advance/vet deductions and quality bonus, commodities/rates, produce slips (gross−tare, hamali/commission, buyer/invoice), share-capital ledger; rate effective dating, passbook/PDF, combined buyer invoices |
| Transport | vehicles, drivers, trips, lr_sequences, lrs, expenses, vehicle_maintenance | Vehicles with insurance/fitness/permit/PUC dates, drivers, trips with distance/fuel, LR sequences per FY, 15–25 LRs (paid/to-pay/to-be-billed, consignor/consignee, places, goods, packages/weight, loading/detention, delivery, invoice, e-way/POD), expenses, maintenance; gap-free numbers, pending-freight ageing, trip profit, combined party bills |
| Builder | projects, budgets, workers, expenses, attendance, stock_entries, milestones, reports, boq_items, running_bills | 3–5 projects with 4 budget heads each, workers, expenses/vendor payables, attendance (day/piece, unique worker/project/date), stock in/out, milestones with TDS/invoices, daily reports/photos, BOQ items, running bills against milestones; budget-vs-actual/margin, vendor ageing, weekly wages, site stock |
| Photographer | packages, crew, bookings, quotes, quote_lines, assignments, deliverables, expenses, gear | Packages, crew, 8–12 bookings across stages with event kinds/venues/gallery/approval, quotes/lines, crew assignments/payouts, deliverable tracker stages (unique booking/stage), expenses/payables, gear inventory/status/assignment; team-clash/advance-gated confirmation, tracker due dates, per-event profit |
| Broker | leads, properties, lead_properties, visits, deals, rentals | Leads across pipeline stages (new→closed/lost with reasons, follow-ups, assigned agent), properties (sale/rent, status), lead/property matches, site visits/feedback, deals with commission/invoice/GST, managed rentals with rent/due day/last paid/active; duplicate-phone warning scenario, overdue follow-ups, commission to payer |
| Driving school | courses, students, enrollments, instructors, vehicles, lessons, lesson_attendances, license_milestones | Courses with lesson counts/validity/price/GST/SAC, students tied to parties, enrollments with unique invoice/key/status, instructors linked to users, vehicles, lessons with instructor/vehicle/student and no overlaps, attendances (attended/absent/no-show, unique lesson, marked_by), learner/permanent milestones; package billed once, only attended lessons consume counts, overlap rejection |

## Validation plan

1. Add `tests/Feature/DemoSeederTest.php` using `RefreshDatabase`:
   - Run `DemoModuleSeeder` twice in incremental mode; assert stable counts for tenants, parties, invoices, payments, and representative module rows; assert no duplicate invoice numbers and no duplicate markers.
   - Assert ledger integrity: invoice totals equal items/adjustments, `paid_paise <= total_paise`, payment allocations sum to payment amounts, invoice paid amounts reconcile to allocations, and party balances reconcile.
   - Assert representative module constraints/relationships (unique keys, parent/child counts, status transitions, expired/low-stock edge rows exist).
   - Test `--reset` clears demo tenant data and reseeds without touching a non-demo tenant.
   - Test the production/non-local guard refuses to seed.
2. Run `php artisan test` (including existing `RoleCredentialsTest` exact-count assertions).
3. Run a manual smoke pass per module as owner/staff/viewer: list, search, filter, detail, create/edit where applicable, relationship clicks, PDF, and reminders. Use local or `e2e.sqlite`, never the dev/production DB.
4. Performance/size target: seed completes in a few seconds, roughly 2.5k–6k rows across all tenants; keep E2E setup acceptable.
5. Check SQLite and MySQL compatibility (portable Eloquent/queries; no MySQL-only syntax).

## Loading and resetting instructions

```bash
php artisan migrate

# Incremental (default): safe to re-run, skips seeded records
php artisan db:seed --class=DemoModuleSeeder --force

# Explicit full reset of demo tenants only, then reseed
php artisan db:seed --class=DemoModuleSeeder --force --reset

# Nuclear option: clean database, then seed (wipes all data)
php artisan migrate:fresh --seed --class=DemoModuleSeeder --force
```

Document that the new seeder is `local`/`testing` only, that `--reset` wipes manual edits inside `demo-*` tenants, and that `DatabaseSeeder` remains a production no-op. Update `README.md` / `DEPLOYMENT.md` and replace the legacy `DemoSeeder` mention with the supported command (or keep `DemoSeeder` as a deprecated quick-start wrapper).

## Risks / decisions for the implementer

- Invoice auto-numbering vs incremental idempotency: solve with the marker table and same-transaction writes; do not call `InvoiceService` for a keyed invoice if its marker exists.
- Reset order with `restrictOnDelete` driving FKs and cascade FKs: write an explicit ordered deleter and verify with integrity checks.
- Service APIs may expect request-shaped data; inspect each module service and prefer it where it enforces invariants, otherwise use models + constraint checks.
- Sensitive data: use fictional Indian mobile/names only; note clinic/broker data handling in the README.
- Keep `RoleSeeder` untouched so its exact-count test stays green; `DemoModuleSeeder` may call it.
- Decide `DemoSeeder` compatibility: delegate to `DemoModuleSeeder` (recommended) or keep as documented legacy quick-start with a deprecation notice.
