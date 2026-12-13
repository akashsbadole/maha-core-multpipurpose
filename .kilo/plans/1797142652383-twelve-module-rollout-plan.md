# Twelve-Module Rollout Plan — maha-core (Laravel 12, Marathi-first, multi-tenant)

Status: implementation-ready. One team builds in phase order; each phase ends with `php artisan test` green (legacy 4 modules included) before the next phase starts.

## 0. Verified current state (read this first)

Contradiction found and resolved: the brief states coaching is "already built (back end)". It is not in this repo. Verified: clean git tree on `main` @ `72a1e59`; no `app/Coaching/`, no `routes/coaching.php`, no coaching migration/views/lang/tests. Decision (confirmed by user): **coaching is green-field**, built like every other module below. No import step.

What actually exists (the shared core every module reuses):

- Multi-tenancy: one DB, `tenant_id` forced on create, fail-closed global scope (`app/Tenancy/BelongsToTenant.php:10`). Foreign IDs in URLs 404.
- Parties (customers, `app/Models/Party.php`) — name/phone/address/GSTIN/opening balance. Balance = opening + non-void invoices − payments (`Party::scopeWithBalance`).
- Invoices: `InvoiceService::create/update/void` (`app/Services/InvoiceService.php`) — FY-numbered (`INV/2026-27/0001`), GST exclusive or tax-inclusive, CGST+SGST split, unpaid editable, paid/partial lines locked (due date/notes only), void only if unpaid. No credit notes, no draft status, no discount parameter (`app/Support/InvoiceCalculator.php` — per-line `description/qty/rate/gst_rate` only).
- Payments: `PaymentService::record/update/reverse` — preferred invoice first, then oldest-first foreign, excess stays advance (unallocated), auto-applies to next invoice. All money integer paise (`app/Support/Money.php`).
- Reminders: `wa.me` click-to-chat, customer text always Marathi (`app/Services/ReminderService.php`); automatic daily sending only for the Meta `payment_reminder` template via `reminders:send-due` (10:00 Asia/Kolkata, `routes/console.php`).
- PDFs: `PdfDocuments::invoice/statement` only, mPDF + bundled Mukta font, 7-day HMAC-signed customer links (`routes/web.php:109`).
- Daily summary: `SummaryService::build()` + per-type `extras()` switch (`app/Services/SummaryService.php:56`), owner-only.
- Roles/permissions: `Permissions::catalogue()` — 17 business + 4 module (`society/pharmacy/retail/clinic.manage`) + 3 platform keys (`app/Support/Permissions.php`). Stored per-user permission array **overrides** role defaults (`app/Models/User.php:60`) — adding catalogue keys alone does not grant anything to users with a stored set.
- Existing modules (the pattern to copy): Society (`app/Society`, idempotent monthly billing with `tenant+flat+period` unique index, paste-Excel import), Pharmacy (FEFO batches), Retail (fast bill + udhari collections + promises), Clinic (token queue with lock+retry in `AppointmentService`, per-day lists, one-tap Marathi reminders). Each: `Ensure<Type>` middleware 404s other business types, `routes/<m>.php` required from `web.php`, own lang files in en+mr+hi, own nav block in `resources/views/layouts/app.blade.php`, summary extras, landing copy, `tests/Feature/<M>ModuleTest.php` + `tests/Unit/<M>SupportTest.php`.

Core gaps the 12 modules expose (none exist today): no payables/outbound money, no expenses, no refunds, no invoice discount/adjustment, no quotation/draft document, no module-person concept (workers/drivers/teachers/stylists), no `parties.birth_date`, no private file storage for photos/bills, PDFs only for invoice/statement, no generic signed-document link beyond invoice/statement.

## 1. Shared decisions (apply to every module)

1. **Tenant = one business type.** `Tenant::TYPES` (`app/Models/Tenant.php:9`) gains one value per module: `coaching, gym, events, tailor, salon, agri, dairy, transport, builder, photographer, broker, panchayat`. A hall+caterer+decorator business picks `events`; a milk-collection + produce trader picks `dairy` (both sub-flows inside one module); repair/spa shops pick `salon`. One module per tenant in v1 — multi-branch/multi-module tenants are deferred.
2. **"Customer/member/farmer/client" = `Party`** (core ledger party). **"Worker/driver/teacher/stylist/team member/labour gang" = module-local person record, never a login `User`** in v1. Persons link to a `Party` only when money must be tracked in the shared payables ledger (decision 5). Clinic patients stay separate records by precedent — module persons likewise stay module tables.
3. **Money in = core `Invoice` + `PaymentService`.** Modules never write invoice/payment rows directly; they call `InvoiceService::create()` / `PaymentService::record($party, $amt, $meta, $preferInvoiceId)`. Part payments, advances, cash/UPI split (one `Payment` per method) all reuse this.
4. **Quotation ≠ invoice.** Core has no draft state and invoice numbers are gap-free — quotations are module-local tables (`*_quotes` + lines) that convert to a real invoice via `InvoiceService` on acceptance/confirmation. Quote numbers are module-local sequences, never consume `INV/...` numbers.
5. **Money out = new shared payables ledger (Phase 0, gate for 7 modules).** Tailor wages, salon commission payouts, agri company payables, dairy farmer payments, transport driver advances/expenses, builder vendor/labour dues, photographer team payouts all need "we owe X". Reversing Party invoices for this is explicitly rejected. Phase 0 adds:
   - `payables` (tenant_id, payee_type, payee_id — `Party` or module person model, source_type/source_id, amount_paise, due_on, notes) and `payable_payments` (amount_paise, method, paid_on, reference, notes) + `payable_allocations`, mirroring `PaymentAllocator` semantics: preferred payable first, then oldest `due_on`; excess = advance-to-payee, auto-applies to next payable.
   - `PayableService::recordPayable(...)`, `recordOutboundPayment($payee, $amt, $meta, $preferPayableId)`, `reverseOutboundPayment(...)` (delete-reverses-allocations like core payments; payment *edit* deferred).
   - Immediate cash expenses (diesel, cement, hamali) are a payable created and paid in the same transaction, linked from the module expense row — one money-out source of truth for profit maths.
   - Refunds of customer advances/security deposits: outbound payment to a `Party` with `kind=refund`; `LedgerService::advance()` and `Party::scopeWithBalance()` net these so balance/advance stay truthful. Covered by CoreFlow-level tests.
6. **Invoice discount/adjustment = one Phase-0 mechanism.** `InvoiceService::applyAdjustment(Invoice $invoice, int $deltaPaise, string $reason)` — locks the invoice, allows negative delta (discount/write-off/cancellation-retention) down to `paid_paise`, positive delta for extras; writes `invoice_adjustments` audit rows; `total_paise` becomes the current payable (so `Party.withBalance` SQL is untouched); invoice PDF shows adjustment lines when present. Used by: coaching scholarships, salon loyalty redemption, agri early-payment cash discount and bad-debt write-off, events cancellation retention on unpaid invoices. Per-line discount in `InvoiceCalculator` is *not* built.
7. **WhatsApp v1 = one-tap `wa.me` lists only.** Reuse the pharmacy-refill/clinic-reminder pattern: a Phase-0 `WhatsAppLink::to($phone, $marathiText)` helper (phone normalization via `App\Support\Phone`), customer-facing text always `mr`. Auto-sending stays limited to the existing `payment_reminder` Cloud API template. Money reminders to Parties also log a core `Reminder` row; reminders to non-Party persons (broker leads, absent-student guardians are Parties) just open the link.
8. **PDFs:** new documents are new `PdfDocuments` methods + `resources/views/pdf/<doc>.php` blades reusing `PdfRenderer`/Mukta. Signed 7-day public links extended only where the brief requires sending the document itself (dairy passbook, events booking confirmation, coaching fee receipt = the fee invoice PDF); LR/weighing-slip/job-card PDFs are staff-download/print in v1.
9. **Files/photos** (builder bill photos, site-report photos): private `local` disk + permission-gated download route. Never `public/` disk, never `storage:link` for these.
10. **Scaffolding checklist per module** (copy Society): one migration creating **prefixed** tables (`coaching_*`, `gym_*`, `events_*`, `tailor_*`, `salon_*`, `agri_*`, `dairy_*`, `transport_*`, `builder_*`, `photo_*`, `broker_*`, `panchayat_*` — unprefixed names collide across modules in the single DB); `app/<Module>/{Models,Services,Support,Http/{Controllers,Ensure<Module>}}`; `routes/<module>.php` + `require` in `web.php`; views under `resources/views/<module>/`; `lang/{en,mr,hi}/<module>.php`; `messages.php` `type_<type>` label ×3 locales; nav block in `layouts/app.blade.php`; `SummaryService` extras + `summary.php` keys ×3; landing tab/copy ×3 at launch; permission key `<module>.manage`; feature + unit tests; README module section including any "verify with CA/department" banner.
11. **GST defaults are never asserted by the app.** Every service/plan/charge line carries an owner-entered GST slab (allowed slabs from `InvoiceCalculator::ALLOWED_GST`); defaults are 0 and the module README section states the owner/CA must set the correct slab. Verify flags from the brief (hall rent, GTA freight) are README warnings, not code.
12. **Money is integer paise; quantities are decimal strings** (litres/kg/acres). All date logic `Asia/Kolkata`, tests use `Carbon::setTestNow()`.

## 2. Phase 0 — Shared core extensions (build first; gates Phases 3–5)

1. `Tenant::TYPES` += 12 types; `type_*` labels in `lang/{en,mr,hi}/messages.php`; confirm register + admin tenant forms iterate `Tenant::TYPES` (fix if hard-coded); landing lists stay as-is until each module launches.
2. `Permissions::catalogue()` Modules group += `coaching.manage, gym.manage, events.manage, tailor.manage, salon.manage, agri.manage, dairy.manage, transport.manage, builder.manage, photographer.manage, broker.manage, panchayat.manage`. Backfill migration: for tenant users with non-null stored `permissions` array, append the key matching their tenant's `business_type` if absent (stored sets override role defaults — `User.php:60`). Super admins untouched.
3. Migration: `parties.birth_date` nullable date (gym birthdays, salon birthday offers).
4. `invoice_adjustments` table + `InvoiceService::applyAdjustment()` (decision 6) + PDF adjustment lines (backward-compatible: no adjustments → identical PDF).
5. Payables ledger (decision 5): migration, models (`BelongsToTenant`), `PayableService`, refund netting in `LedgerService`/`Party::withBalance`, tests mirroring CoreFlow advance cases.
6. `WhatsAppLink` helper + generic signed-document route `s/doc/{kind}/{id}` allowlist (`passbook`, `booking-confirmation`) in `PublicShareController`, same `signed`+`throttle` middleware.
7. Private-disk download pattern (one reference controller + route, reused by builder).
8. Regression gate: full `php artisan test` green, incl. new tests for stored-permission backfill, adjustment on partial invoice, outbound refund restoring advance balance, wrong-business-type tenant hitting a stub module route → 404.

## 3. Phase 1 — Coaching (`coaching`) — green-field, full v1 incl. additions

Tables: `coaching_batches` (name, fee_paise, timing text, teacher_id nullable), `coaching_teachers` (person: name, phone, pay_type `salary|per_lecture`, pay_paise), `coaching_students` (guardian `party_id`, name, phone, birth_date, class/school text), `coaching_enrollments` (student, batch, joined_on, ended_on, discount_paise, fee_due_day), `coaching_bills` (party_id, `period` YYYY-MM, invoice_id; unique tenant+party+period), `coaching_attendance` (student, batch, on date, present bool; unique tenant+student+date), `coaching_tests` (batch, name, on date, max_marks), `coaching_test_marks` (test, student, marks; unique), `coaching_lectures` (teacher, batch, on date — feeds per-lecture pay), `coaching_enquiries` (name, phone, class, source, status, follow_up_on, notes).

Flow: monthly bill run copied from `Society\Services\BillingService` — one invoice per guardian per month, one line per enrolled student (pro-rated by days remaining in joining month, paise rounding last-line), scholarship/discount via `applyAdjustment`, idempotent re-run via unique index. Manual instalment charge: explicit due date + amount → invoice with `due_date` (satisfies custom instalment dates without a schedule table). Attendance day screen per batch; absent-student WhatsApp list to guardian Party phones. Results: rank per test (standard competition ranking 1,2,2,4), WhatsApp result text to guardian. Alerts: attendance % per student/month = present ÷ sessions recorded for that batch that month; list <75%. Teacher pay: salary fixed monthly or per-lecture × `coaching_lectures` count → payable + outbound payment. Enquiries: today/overdue follow-up list. Paste-Excel student import all-or-nothing, guardians matched/created by normalized phone (copy `FlatImportService` pattern). Fee receipt PDF = core invoice PDF via signed link.

Summary extras: absent today, unpaid fee bills this month, below-75% count. Tests: pro-rata maths, idempotent run, sibling single-ledger lines, rank ties, <75% boundary, cross-tenant 404.

Deferred: parent report-card PDF, re-admission year rollover, homework/notice board, certificates, parent login.

## 4. Phase 2 — Gym & yoga (`gym`)

Tables: `gym_plans` (name, duration_months, price_paise, joining_fee_paise, active), `gym_memberships` (party_id, plan_id, price snapshot, joining_fee snapshot, start_on, end_on, frozen_days_total), `gym_freezes` (membership, from_on, days), `gym_checkins` (membership, checked_in_at; unique tenant+membership+date).

Flow: join → invoice (plan price + joining fee lines) via `InvoiceService`; part payment = `PaymentService` preferring that invoice. End date = start + months (30-day months avoided: `addMonths` calendar semantics, unit-tested incl. Jan 31). Freeze(days): shifts `end_on` by days, accumulates `frozen_days_total`, forbidden when expired. Renew early: new period starts day after current `end_on` (unused days kept), invoice now; renew after lapse: starts today. Lists: expiring ≤7 days, expired-not-renewed, inactive (no check-in ≥14 days — the "quietly stop coming" problem), birthdays this week (`parties.birth_date`). Check-in screen: phone lookup → same-day repeat tap returns existing row (idempotent), today count on screen + summary.

Summary extras: check-ins today, expiring in 7 days, expired count.
Deferred: trainer commission, PT packs, timetable/seat limits, measurements, QR/fingerprint, referrals.

## 5. Phase 3 — Booking trio (shared overlap discipline, separate modules)

Overlap rule for all three: check inside `DB::transaction` with `lockForUpdate` on the resource/person rows; date-based uniqueness backed by indexes where the domain allows; pure checker class in `Support/` unit-tested (mirrors `Clinic\Support\AppointmentStatus` style).

### 5a. Wedding halls / caterers / decorators (`events`)
Tables: `events_resources` (name, kind hall|lawn|room, capacity), `events_bookings` (party, resource_id, title, event_kind, date_from, date_to, slot `morning|evening|full_day`, stage `enquiry|tentative|confirmed|completed|cancelled`, hold_expires_on, quote_id, deposit_paise, retained_pct), `events_quotes` + `events_quote_lines` (description, qty — plates×guests is a qty line — rate_paise, gst_rate), `events_schedules` (booking, due_on, amount_paise, invoice_id nullable), `events_auspicious_dates` (date, label).

Flow: overlap = date ranges intersect AND (either `full_day` OR same slot); tentative blocks only while `hold_expires_on >= today` (expired holds auto-release logically in queries — no scheduler job). Confirm requires advance recorded (core Payment preferring the schedule invoice; service throws otherwise). Quote accepted → invoice via `InvoiceService`; instalments invoiced as due. Cancellation: retain `retained_pct` of quote total — void unpaid schedule invoices beyond retained amount, `applyAdjustment` unpaid invoices down to retained if already invoiced, refund excess advance/deposit via Phase-0 outbound refund. Deposit received/refunded tracked on booking from allocation flags. PDF booking confirmation (signed link). Auspicious dates are manual rows shown as badges on the calendar list; the app never computes muhurat.

Screens: calendar (by date, blocked/tentative/confirmed chips + auspicious marks), resources, booking pipeline, quote editor, schedule/deposits, cancellation. Summary extras: confirmed this week, tentative expiring soon, balance due this week. **Verify (README banner): GST treatment of hall rent — CA.**
Deferred: menu packages/plate changes, decorator stock clash, vendor payouts (payables-ready), event-day checklist, multi-branch.

### 5b. Photographers & studios (`photographer`)
Tables: `photo_packages` (name, price_paise, includes text — hours/albums/video/drone), `photo_bookings` (party, package_id, event_kind wedding|pre-wedding|birthday|other, event_on, time_from/to nullable, venue, stage `enquiry|confirmed|delivered|cancelled`, gallery_url, approval_status, revision_notes), `photo_quotes`+lines (same shape as events), `photo_assignments` (booking, crew person `photo_crew`, role, payout_paise), `photo_deliverables` (booking, stage `shortlist|edit|album_design|client_approval|print|delivered`, due_on, done_on, notes), `photo_expenses` via payables with source booking.

Flow: clash warning = same crew assigned to another booking on `event_on` with overlapping times (date-only overlap if times null) — warning, not block (owner may double-book with a warning shown). Advance/balance schedule + reminders reuse core. Profit per event = invoiced total − expenses accrued − assignment payouts. Balance-due list = open invoices of photo parties.
Deferred: proofing portal, e-signed contracts, gear rental, reviews.

### 5c. Salons & local services (`salon`)
Tables: `salon_services` (name, duration_minutes, price_paise, gst_rate, active), `salon_staff` (person: name, phone, commission_pct, weekly hours text), `salon_appointments` (party, staff_id, starts_at, ends_at = start + Σ durations, status `booked|waiting|in_chair|done|no_show|cancelled`, walkin bool, queue_seq per day — Clinic token pattern), `salon_lines` (appointment, service_id nullable, description snapshot, price_paise, staff_id credited, prepaid_package_id nullable), `salon_packages` (party, name, total_sessions, sessions_used, price_paise, invoice_id), `salon_customer_notes` (party, body, author user_id), `salon_settings` (singleton row: earn_points_per_rupee, redeem_paise_per_point, daily_capacity unused here), `salon_job_cards` (party, item_desc, received_on, estimate_paise, approved_at, warranty_until, status `received|ready|delivered`, invoice_id).

Flow: appointment or walk-in queue → done creates one invoice from lines (each line credited to its staff member); cash/UPI split = two Payments preferring the invoice; package-covered lines excluded from invoice and decrement `sessions_used` atomically. Loyalty: points earned = floor(paid_paise/100) × rate on Party (derived from payments, no stored balance column); redemption value applied via `applyAdjustment` at billing. Commission report = Σ line price × staff pct per period → payable payout. Not-visited-60-days and birthday lists from appointments/`parties.birth_date`. Job cards (repair/spa tenants): estimate → approval → invoice at delivery; "uncollected" = ready & not delivered, aged by ready date.
Summary extras: appointments today, no-shows today, walk-ins waiting.
Deferred: online booking link, product stock, review requests, multi-branch, staff logins.

## 6. Phase 4 — Tailor, transport, broker

### 6a. Tailors & boutiques (`tailor`)
Tables: `tailor_profiles` (party, garment_type, fields JSON, design_notes — field sets per garment in pure `Support\GarmentFields`: blouse/kurta/pant/other), `tailor_workers` (person: name, phone, piece_rate default), `tailor_orders` (party, garment_type, fabric_source `customer|shop`, delivery_on, status `received|cutting|stitching|finishing|ready|delivered`, rush_pct, worker_id, original_order_id nullable for alterations), `tailor_order_items` (order, garment_type, charge_paise, worker_id, piece_rate_paise, completed_on nullable), `tailor_settings` (daily_capacity).

Flow: invoice created at ready/delivery (charges + rush surcharge line); advance paid at order = core Payment advance, auto-applied by `InvoiceService::applyAdvance`; balance collected at delivery. "Ready" Marathi WhatsApp one-tap. Due-this-week/overdue lists; workload = count due per day vs `daily_capacity` warning. Worker wages = Σ piece rates where `completed_on` set in period → payable payout. Alteration orders link `original_order_id` and copy measurement snapshot.
Summary extras: due today, overdue, ready-not-delivered.
Deferred: fabric stock, readymade/rental, design catalogue, trial appointments.

### 6b. Small transport operators (`transport`)
Tables: `transport_vehicles` (registration unique per tenant, kind, insurance_on, fitness_on, permit_on, puc_on), `transport_drivers` (person: name, phone), `transport_trips` (vehicle, driver, started_on, status `loading|in_transit|empty|completed`), `transport_lrs` (own sequence `LR/FY/NNNN` under lock like `InvoiceSequence`, trip_id nullable, consignor party_id, consignee text, route_from/to, goods, packages, weight_kg, freight_paise, freight_type `paid|to_pay|to_be_billed`, loading_paise, detention_paise, lr_date, delivered_on), `transport_bill_lrs` (invoice_id, lr_id), `transport_expenses` (trip, kind diesel|toll|other, amount via payable source=trip).

Flow: printable LR PDF (Marathi/English by locale param) — new `PdfDocuments::lr()`. `paid` freight: Payment recorded at LR; `to_pay`: invoice at delivery; `to_be_billed`: combined bill = one invoice for many LRs (`transport_bill_lrs`). Trip profit (documented formula, tested) = Σ freight of trip LRs invoiced − trip expenses accrued; driver advance (outbound payable payment to driver person) shown as cash-out line, not a profit cost. Pending-freight ageing buckets by `lr_date` (0-30/31-60/61-90/90+, reuse Retail `Aging` thresholds); vehicle doc alerts ≤30 days + expired; daily board groups vehicles by latest trip status.
**Verify (README banner): GST on goods transport — CA.**
Deferred: e-way bill field, POD photo, mileage, tyre/maintenance log, GPS.

### 6c. Property brokers (`broker`)
Tables: `broker_leads` (name, phone, source, intent buy|rent, budget_min/max paise, locality, bhk, notes, stage `new|contacted|visit_scheduled|visited|negotiation|closed|lost`, lost_reason, next_follow_up_on), `broker_properties` (owner_name/phone text, title, locality, bhk, size_sqft, price_paise, kind sale|rent, photo_url, status `available|under_offer|closed`), `broker_lead_properties` (lead, property), `broker_visits` (lead, property, scheduled_at, feedback, visited_at), `broker_deals` (lead, property, party_id who pays commission, commission_pct, commission_paise, due_on, invoice_id). Leads are **not** Parties until deal/invoice (phone-duplicate warning across leads+parties on create — warn, allow override, list duplicates; never silent block).

Flow: today/overdue follow-ups with `tel:` + WhatsApp buttons (generic helper — works pre-Party). Matching screen: properties filtered by lead budget/locality/bhk auto-suggested, manual link. Deal → commission invoice via `InvoiceService` (GST slab owner-set), received via `PaymentService`; commission due/received = invoice due/paid. Daily follow-up summary = summary extras (follow-ups due, visits today).
Privacy (README banner): lead phones are personal data — consent + DPDP handling, no export in v1.
Deferred: portal CSV import, WhatsApp property cards, rent tracking, agent teams.

## 7. Phase 5 — Seasonal & heavy (agri, dairy, builder)

### 7a. Agri input dealers (`agri`)
Tables: `agri_profiles` (party farmer, village, taluka, acres, crops text, guarantor name/phone), `agri_seasons` (label Kharif/Rabi/custom, year), `agri_products` (name, category seed|fertiliser|pesticide|equipment, batch_no, expiry_date, gst_rate, rate_paise, qty_in_stock decimal), `agri_credit_sales` (invoice_id, season_id, expected_recovery_on, discount_pct, discount_until_on, promised_on), purchases → payables to company Parties (product/batch/qty/rate, company invoice no).

Flow: credit sale decrements batch stock (expiry-ordered, small local allocator — pharmacy FEFO concept, decimal qty), creates invoice + `agri_credit_sales`. Season ageing + village-wise outstanding lists for visit planning; promised-date list with Marathi reminders. Early-payment cash discount: on payment ≤ `discount_until_on`, `applyAdjustment(-discount)` then record payment (service-level, tested). Bad debt = adjustment reason `bad_debt` (no new invoice status). Season summary: sales, recovery % = paid ÷ (total − adjustments), bad debt total.
**Verify (README banner, in-app notice on module home): pesticide/fertiliser sales registers are probably legally required — confirm exact format with agriculture department; app is not the statutory register. Interest on late payment deferred pending legality check.**
Deferred: interest, company schemes/targets, crop advisories.

### 7b. Dairy & farm-produce traders (`dairy`, both sub-flows)
Tables: `dairy_farmers` (party, code unique per tenant, village), `dairy_rate_charts` (effective_from, label) + `dairy_rate_lines` (chart, fat_min, fat_max, snf_min, snf_max, rate_paise_per_litre), `dairy_collections` (farmer party, on date, session morning|evening, litres decimal(8,3), fat_pct, snf_pct, rate_paise snapshot, amount_paise = round(litres×rate); unique tenant+farmer+date+session), `dairy_cycles` (farmer, from/to, gross_paise, deductions lines in `dairy_deductions` kind feed|advance|vet|other + amount, net_payable_paise, payable_id), `dairy_commodities`, `dairy_rates` (on date, commodity, rate_paise_per_kg), `dairy_slips` (farmer party, buyer party nullable, commodity, gross_kg, tare_kg, net_kg computed server-side, rate snapshot, amount, hamali_paise, commission_paise).

Flow: rate lookup = chart with latest `effective_from ≤ date`, then band match on fat (SNF band when chart uses it) — **no formula hard-coded**, pure `Support\RateLookup` unit-tested incl. boundary inclusivity. Fast keyboard collection entry (single form, morning/evening toggle). Daily sheet by date. Cycle statement (10-day/fortnightly/monthly = arbitrary from/to ranges): net payable becomes a Phase-0 payable to the farmer Party; deductions reduce it; paying the cycle = outbound payments preferring that payable. Farmer advances = outbound payment with excess allocation. Passbook = date-range statement (collections + cycle payments) as PDF via signed link + WhatsApp text. Produce: slip net = gross−tare (tare > gross rejected), farmer payable += amount−hamali−commission via payables, buyer receivable = invoice on demand from slip(s); rate history per commodity.
Summary extras: litres today, farmers unpaid this cycle, slips today.
**Verify:** each society's own rate chart/deduction rules govern — app stores tenant-entered charts only.
Deferred: scale/analyser integration, quality bonus, cooperative shares, bank files.

### 7c. Builders & contractors (`builder`)
Tables: `builder_projects` (name, client party, contract_paise), `builder_budgets` (project, head material|labour|subcontractor|machinery, budget_paise), `builder_expenses` (project, head, vendor party nullable, amount via payable, bill_photo path private disk, paid flag derived from payable), `builder_workers` (person/gang: name, phone), `builder_attendance` (worker, project, on, rate_paise snapshot, kind day|piece, qty), `builder_advances` via outbound payments, `builder_stock` + `builder_stock_entries` (project, item cement|steel|sand|other, in/out decimal qty, on), `builder_milestones` (project, label, amount_paise, due_on, invoice_id nullable), `builder_reports` (project, on, notes, photo paths).

Flow: vendor payables ageing from Phase-0 ledger filtered by project. Weekly wages sheet: Σ attendance (day-rate × days, piece qty × rate) − advances → payable payout. Milestone → invoice on demand (`InvoiceService`), due/overdue reminders list. Budget-vs-actual pivot per head; margin = contract − accrued expenses (paid + payable). Daily report share = WhatsApp text (photos viewed in-app; wa.me cannot attach).
**Verify/defer banners:** TDS handling and RERA/flat-sales deferred pending CA/legal review — not in v1.
Deferred: BOQ/estimates, running bills, TDS, flat-sales module.

## 8. Phase 6 — Gram panchayat tools (`panchayat`) — gated, last

Gate (hard precondition, not code): pilot panchayat secretary agreement + confirmation of what e-GramSwaraj already covers. Module supplements, never replaces statutory formats — banner on module home and README.

Tables (prefixed): `panchayat_properties` (house_no, owner party_id, ward, area), `panchayat_demands` (property, year, house_tax/water_tax/lighting_tax/sanitation_tax paise per-head columns), `panchayat_collections` (property, year, per-head collected columns, receipt_no from tenant sequence, collected_on, method), `panchayat_connections` (property, consumer, monthly_charge_paise, status), `panchayat_complaints` (party, subject, status — society pattern), `panchayat_notices`, `panchayat_minutes`, `panchayat_certificate_requests` (applicant, kind, applied_on, issued_on, status).

Flow: demand is module-local (panchayat receipts are **not** GST invoices — no core `Invoice` for tax demands; Parties used only as persons). Arrears = demand − collected per property/head; arrears list + WhatsApp reminders in Marathi. Monthly water billing raises the water head demand for active connections. Receipt PDF with receipt-book number (staff download; signed link optional). Audit reports: collection by head and by ward (sums over year range). Marathi-first: `mr` lang complete; `en`/`hi` mirror files exist, no forced-locale exception in v1.
Deferred: government-format export, UPI QR, scheme lists.

## 9. Explicitly out of scope for all v1 modules

Credit-note workflow beyond Phase-0 adjustments; inter-state IGST (core limitation stands); customer/staff self-service logins for module persons; online booking/payment links; multi-branch; hardware (QR/fingerprint entry, milk analysers/weighing scales, GPS); deep inventory (only agri batch qty + builder simple stock); auto WhatsApp beyond existing `payment_reminder` template; subscription/plan enforcement (`plan`/`trial_ends_at` remain stored-only, core limitation stands); statutory registers/formats (agri, panchayat, transport e-way — verify banners instead).

## 10. Validation (every module, no exceptions)

- Unit (pure `Support/` classes): overlap/slot logic, rate-band lookup boundaries, pro-rata + rounding, freeze/renewal date maths, rank ties, ageing buckets, capacity counts, net-weight/tare guard. Existing style: `tests/Unit/<M>SupportTest.php`.
- Feature: CRUD happy path; wrong-`business_type` tenant → 404 on every module route; cross-tenant ID → 404; viewer role → 403 on writes; stored-permission user without the new key → 403; idempotent re-run (billing/collections/check-in); money integrity (invoice total = Σ lines − adjustments; payment allocation prefers intended invoice/payable; advance auto-apply; refund restores balance); WhatsApp link contains normalized phone + Marathi text; PDF method returns `%PDF` bytes with a stubbed renderer.
- Full suite `php artisan test` green after each phase; legacy Society/Pharmacy/Retail/Clinic + core tests are the regression net for Phase 0.
- Manual smoke per module: register fresh tenant of the new type → first record → bill → part-pay → reminder → PDF, in Marathi locale.

## 11. Migration & rollout

One migration per module (+ Phase-0 migrations); `php artisan migrate` on deploy; existing tenants unaffected (404-gated + hidden nav). Existing installs follow the README overlay pattern: copy new `app/<Module>`, routes, views, lang, migration, then migrate. Role reminders for operators: keep `APP_KEY` secret (signed PDF links), set real `APP_URL` https (customer links), cron for `schedule:run` (existing reminder job), private-disk photos directory writable.

## 12. Execution order (summary)

Phase 0 shared core → Phase 1 coaching → Phase 2 gym → Phase 3 events / photographer / salon → Phase 4 tailor / transport / broker → Phase 5 agri / dairy / builder → Phase 6 panchayat (pilot-gated). Within each phase, modules are independent once Phase 0 lands and may be built in any order; Phase 0's payables + adjustment mechanisms are the only hard gates.
