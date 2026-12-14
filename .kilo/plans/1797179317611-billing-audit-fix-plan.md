# Billing Audit & Fix — All Modules

## Goal

Fix wrong billing results as Owner across core invoices and every module
(Retail, Society, Coaching, Transport, Clinic, Pharmacy, Gym, Salon, Tailor,
Dairy, Builder, Broker, Agri, Events, Photographer): invoice amount/total,
paid status, party, due date, duplicate/link, and invoice number/PDF must
match what was entered in the module.

## Locked decisions

- Scope: **all modules + core** (`InvoiceService`), not one module.
- Test user: **Owner** (role-default permissions; installer/403 is out of scope
  unless reproduced).
- All six wrong-result types are in scope: amount, paid status, party, due
  date, duplicate/link, number/PDF.
- Money semantics stay as encoded in existing tests: GST **exclusive** where
  an entity carries `gst_rate`; **inclusive** only for Pharmacy sales and
  Retail when the prices-include-GST flag is set. Do not invent new tax
  policy; fix only where an entered/stored GST rate or amount is dropped,
  double-added, or mis-rounded.
- Due dates: use the due field the module entity already carries where one
  exists; where none exists and the flow is same-day-paid counter billing,
  `due_date = null` is intended — document it, do not invent dates.

## Context — how billing flows

Every module bills through core `App\Services\InvoiceService::create()`
(`app/Services/InvoiceService.php:29`), which calculates lines via
`InvoiceCalculator`, assigns a gap-free FY number, then **auto-applies the
party's unallocated advance** (`applyAdvance()`, `:53,65-130`). Party balance
is opening + non-void invoice totals − payments + refunds
(`app/Models/Party.php:44-51`). Explicit module flows then record a payment
with `PaymentService::record(..., $preferInvoiceId)`; excess over an
invoice's remaining due silently becomes new advance on that party.

Explicit billing entry points: Retail `BillService`, Society
`BillingService::generate`, Coaching `BillingService::generateMonthly` +
`chargeInstalment`, Transport `BillingService::billLrs` + `LrService::deliver`.
Implicit billing: Clinic `ConsultationService::complete`, Pharmacy
`SaleService::sell`, Gym `MembershipService::join/renew` +
`GymFeatureService::sellPtPack`, Salon `AppointmentService::complete/
sellPackage` + `JobCardService::deliver`, Tailor `OrderService::deliver`,
Dairy `ProduceService::invoiceBuyer`, Builder `MilestoneService::
invoiceMilestone` + `RunningBillService::invoiceEntry`, Broker
`DealService::close`, Agri `CreditSaleService::sell`, Events
`QuoteService::accept` + `ScheduleService::invoiceSchedule`, Photographer
`QuoteService::accept`.

## Confirmed defects (fix these)

1. **Advance double-count (amount + paid status, all modules).**
   `InvoiceService::create()` may already pay the new invoice from party
   advance, but several services then record the *full* entered amount
   uncapped, creating phantom advance that corrupts the party's *next*
   invoice:
   - Clinic records full fee: `app/Clinic/Services/ConsultationService.php:65`
   - Pharmacy records full invoice total: `app/Pharmacy/Services/SaleService.php:123`
   - Transport delivery records uncapped collect:
     `app/Transport/Services/LrService.php:114-117`
   - Retail records full `received` after advance may have paid part:
     `app/Retail/Services/BillService.php:57`
   - Transport bill form validates `collect_rupees`/`method` but never uses
     them: `app/Transport/Http/Controllers/PageController.php:75-80`
   Correct pattern already used elsewhere (cap at `duePaise()` on a fresh
   invoice): Salon, Tailor, Gym `collect()`. Apply it uniformly; use
   `$invoice->fresh()->duePaise()` where the in-memory model may be stale.
   Walk-in party (Retail/Pharmacy shared party,
   `app/Services/WalkInCustomer.php`) must not accumulate phantom advance
   either — same cap fixes it.

2. **Transport bills zero-value LRs and malformed form (amount, link).**
   `billLrs()` skips zero-total LRs when building lines
   (`app/Transport/Services/BillingService.php:51-54`) but links *all*
   selected LRs to the invoice (`:73-75`), marking unbilled-value LRs as
   billed. Link only LRs that produced a line; report skipped zero LRs.
   `resources/views/transport/bill.blade.php:12-23` opens one `<form>` per
   LR and closes only one — replace with a single form containing all
   checkboxes, and wire the validated collect amount/method (defect 1).

3. **Discounts silently lost when advance was applied (amount).**
   Coaching scholarship is capped at post-creation `duePaise()`
   (`app/Coaching/Services/BillingService.php:88-93`); same shape in Gym
   referral (`app/Gym/Services/MembershipService.php:50-55`) and Salon
   loyalty (`app/Salon/Services/AppointmentService.php:169-175`). If advance
   already paid the invoice, the discount vanishes but the gross total
   stays. Fix: compute the discount against the pre-advance total (apply
   adjustment before advance can consume it, or reduce lines before
   `create()`), so net total = gross − discount regardless of advance.

4. **Duplicate / non-idempotent billing (duplicate, link).**
   - Broker `DealService::close()` never checks the lead is still open —
     closing twice creates two commission invoices
     (`app/Broker/Services/DealService.php:21-64`). Guard on lead stage.
   - Photographer `QuoteService::accept()` creates the invoice outside the
     transaction that marks the quote accepted, and a second quote can
     overwrite `booking.invoice_id`, orphaning the first invoice
     (`app/Photographer/Services/QuoteService.php:75-104`). Make it atomic
     and idempotent like Events/Builder (lock quote, return existing).
   - Events `QuoteService::accept()` throws on retry after success
     (`app/Events/Services/QuoteService.php:47-49`) — return the existing
     invoice instead of erroring, matching Builder/Schedule behaviour.
   - Audit remaining entry points (Gym join, Salon package/PT sale, Dairy
     `invoiceBuyer`, Agri `sell`) for double-submit duplicates; add the
     same lock-and-return-existing guard where the entity already links
     `invoice_id`. Society/Coaching batch runs are already idempotent via
     unique indexes — keep as regression tests.

5. **Dropped due dates / GST rates (due date, amount).**
   - Pharmacy credit sales set `due_date = null` although the sale is on
     credit (`app/Pharmacy/Services/SaleService.php:104-109`) — credit
     invoices never go overdue/remind. Set due date from the sale flow's
     expected date if the controller collects one; otherwise document.
   - Dairy `invoiceBuyer`, Transport `billLrs`/`deliver`, Gym join/renew,
     Salon complete/package, Tailor deliver, Photographer/Events quote
     accept, Builder running bill: no due date is passed. Where the entity
     has a due field (milestone `due_on` already used correctly in
     `MilestoneService:32`; schedule `due_on` in `ScheduleService:38`;
     Agri `expected_recovery_on`; Broker `due_on`), verify every path
     passes it; fill gaps only from existing fields.
   - Services hardcoding `'gst_rate' => '0'`: Transport (×2), Builder
     milestone + running bill, Broker deal, Tailor deliver, Dairy produce,
     Events schedule/extras, Gym PT pack, Salon package/job card. For each,
     check whether the source entity/form stores a `gst_rate` that is being
     ignored (e.g. Photographer `Package.gst_rate`,
     `database/migrations/2026_12_19_000004_create_photographer_tables.php:17`);
     wire it through where present, otherwise leave 0 and note it.

6. **Silent skips (amount/link visibility).**
   Coaching monthly run silently drops guardian groups with no billable
   lines and reports only created/already/total
   (`app/Coaching/Services/BillingService.php:43-98`) — add a skipped count
   like Society's `no_member/no_charges/missing_area` result. Verify
   Society's result counts reach the flash message
   (`resources/views/society/billing/index.blade.php:6-21`).

## Tasks (in order)

1. **Reproduce first.** For each module, in a clean Owner tenant: enter a
   known amount (GST 0 and GST > 0 cases), collect part/full/none as the
   flow allows, and capture the created invoice row (party, lines,
   subtotal, tax, total, paid, status, due_date, number), payments +
   allocations, party balance/advance, and module link (`invoice_id`).
   Include the advance scenario: give the party an unallocated advance
   first, then bill — this reproduces defect 1 in Clinic, Pharmacy,
   Transport, Retail. Record expected vs actual in a table in the PR/test
   names; no fix without a failing reproduction.
2. **Core fix (defect 1):** cap every post-create payment at the invoice's
   fresh remaining due; make Transport's bill form actually collect.
   Add a shared test in `tests/Feature/Phase0CoreTest.php` style:
   advance → module bill → invoice paid from advance only, no phantom
   advance, correct status.
3. **Transport fix (defect 2):** link only line-producing LRs, single-form
   view, wire collect amount/method with cap.
4. **Discount fix (defect 3):** Coaching scholarship, Gym referral, Salon
   loyalty applied against pre-advance total.
5. **Idempotency fixes (defect 4):** Broker close guard, Photographer
   atomic accept, Events accept-return-existing, plus audit list.
6. **Due-date/GST wiring (defect 5)** per entity fields found in step 1's
   audit; add skipped-count reporting for Coaching (defect 6).
7. **Wrong-party check:** verify each flow bills the intended party
   (Transport consignee-vs-consignor on `to_pay`, Dairy buyer argument vs
   slip buyers, Coaching guardian grouping, Society flat member, Retail/
   Pharmacy walk-in) against the reproduction table; fix only mismatches
   proven there.
8. **Number/PDF check:** confirm FY numbering and prefix per tenant
   (`InvoiceService::nextNumber`) and that `resources/views/pdf/invoice.php`
   totals (subtotal + adjustment + CGST + SGST = total, paid, due) match
   the invoice row after fixes, including an adjusted invoice and a
   tax-inclusive Retail/Pharmacy invoice. Fix view only if mismatched.

## Validation

- `php artisan test` full suite green, including new regression tests per
  defect (advance+Clinic, advance+Pharmacy, advance+Retail partial,
  Transport zero-LR + collect, Coaching scholarship with advance, Broker
  double-close, Photographer double-accept, Events accept retry).
- Manual Owner walk-through per module with the step-1 table: entered
  amount = invoice total (GST 0 case), status and party balance correct
  after payment, due date present where an entity due field exists,
  module record links the invoice, re-running the flow does not duplicate.
- Verify PDF download for one exclusive-GST, one tax-inclusive, and one
  discounted invoice.

## Risks

- Capping payments changes amounts recorded for parties who genuinely
  overpaid at a counter expecting advance: excess must still be recorded
  as a payment (becoming advance) only where the UI explicitly collected
  more than due — the cap is `min(collected, due)`; never drop money the
  user entered as received without leaving it unallocated on the payment.
- Discount-before-advance ordering must not break `applyAdjustment`'s
  invariant (total ≥ paid) — apply discount while paid is still 0.
- Mid-transaction invoice creation in Photographer accept currently sits
  outside its transaction; moving it inside must keep quote-status and
  booking-link updates atomic.

## Out of scope

- Permission/role redesign (Owner reproduction only), new tax policy or
  GST slabs, schema changes unless a due/GST field is genuinely missing
  from an entity (prefer using existing fields).
