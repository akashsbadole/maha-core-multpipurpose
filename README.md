# Maharashtra SaaS Core (Laravel, Marathi-first)

Multi-tenant core for small-business apps: customers, GST invoices, payments, ledger (udhari),
WhatsApp reminders, Marathi/English UI. Vertical modules (housing society, pharmacy, ...) plug in on top.
The public landing page (`/`, `/landing`) presents these features — editable bills/payments, PDF statements,
roles/permissions and settings — plus per-module capability lists.

Written for Laravel 11/12 (PHP 8.2+). No third-party packages beyond Laravel itself.

## Install
```bash
composer create-project laravel/laravel maha-core
cd maha-core
composer require mpdf/mpdf            # PDF bills/statements (needs the php-gd and php-mbstring extensions)
cp -R /path/to/this/overlay/* .        # app, bootstrap, config, database, lang, public, resources, routes, tests
# merge env.additions.txt into .env, set DB_* (MySQL/MariaDB recommended)
php artisan lang:publish               # publishes English validation text so fallbacks work
rm tests/Feature/ExampleTest.php       # skeleton test expects '/' to return 200; here it redirects to /dashboard
php artisan migrate
php artisan test                       # runs unit + feature tests
php artisan serve
```
Overlay replaces: `bootstrap/app.php`, `routes/web.php`, `routes/console.php`, `app/Models/User.php`,
`app/Providers/AppServiceProvider.php`, `app/Http/Controllers/Controller.php`.

**Existing installs — follow-up migrations:** run `php artisan migrate` to apply
`2026_12_16_000001_add_unique_appointment_to_visits_table` (unique visit per appointment),
`2026_12_16_000002_add_status_to_retail_promises_table` (promise pending/fulfilled/cancelled lifecycle) and
`2026_12_17_000001_add_platform_admin_fields` (platform-admin panel: `users.is_active`/`permissions`/`last_login_at`,
`tenants.is_active`) — the platform-admin migration runs via the same `php artisan migrate`.
Production caveat: the visits unique index requires no pre-existing duplicate visits per appointment — resolve any duplicates first, or the migration will fail.

Demo data (local only): `php artisan db:seed --class=DemoSeeder` → login `9999999999` / `password123`.

## Settings and staff (core, owner only)
- **Settings**: business name, phone, address, GSTIN (format + checksum validated offline), invoice number prefix,
  optional WhatsApp Cloud API credentials (the token is write-only; leaving it blank keeps the saved one), and change-my-password.
- **Staff**: the owner adds staff logins (mobile + password), resets their passwords, removes them, or edits a
  staff member's name/phone (phone must be globally unique across all users). Every user (owner or staff) has their
  own **Change password** page at `/account/password`. Staff can do everyday work (billing, patients, flats ...)
  but get a 403 on settings and staff pages.
- **Roles & per-user permissions**: alongside owner/staff there is now a read-only viewer role, and users can carry
  an explicit per-user permission set — see [Platform super admin](#platform-super-admin-admin) below.
- **Daily summary** (owner only, `/summary`): bills made, money collected (cash / UPI / bank / cheque), how much of
  that day's billing is still unpaid, total receivable, overdue, top 3 debtors, plus a few lines specific to the business
  type (clinic: patients seen/waiting/no-shows; pharmacy: expired, near-expiry and low-stock counts; retail: promises due;
  society: open complaints). Any past date can be viewed; one tap opens WhatsApp on the owner's own number with the
  summary text ready to send.
- A GSTIN with a state code other than 27 (Maharashtra) is accepted, but invoices still split tax as CGST + SGST;
  inter-state IGST is not built.

## Platform super admin (`/admin`)
- **Access**: for platform operators only (`auth` + `super_admin` middleware, no tenant context), so tenant users
  get a 403. Paths: `/admin` dashboard (platform totals, users by role, tenants by business type, trials ending
  soon, recent tenants/users), `/admin/users` (search by name/phone/email/tenant, filter by role/status/business
  type, paginated) and `/admin/tenants` (search, filter by type/plan/status).
- **Users**: create/edit/show/delete users across all tenants. Phone login is normalized and globally unique; email
  is optional. Activate/deactivate (deactivation kills sessions and blocks login; deactivating a tenant blocks all
  its users) and reset a user's password from the panel.
- **Roles & permissions**: `super_admin` (platform, `tenant_id` null, all permissions), `owner` (all business and
  module permissions, exactly one per tenant — promoting someone transfers ownership and the old owner becomes staff),
  `staff` (operational permissions, no settings/staff/reports) and `viewer` (read-only core). The catalogue has
  17 business + 4 module + 3 platform keys (`App\Support\Permissions`); a super admin can set an explicit per-user
  permission set in the user form, and a stored set overrides the role defaults. Enforcement: settings/staff/summary
  and all write/PDF/module routes are permission-gated (`permission:*` middleware), and inactive users/tenants are
  blocked by the login check plus `SetTenant`.
- **Safety guards**: you cannot deactivate/delete/demote yourself, the last active super admin, or a sole tenant
  owner; deleting any current owner is blocked (transfer ownership first). Super admins have no tenant, and tenants
  are never hard-deleted from the panel (deactivate instead).
- **Creating the first super admin**: no default credentials are seeded (`DatabaseSeeder` stays a no-op):
  `php artisan admin:create-super-admin 9876543210 --name="Platform Admin"` (prompts for a hidden password,
  min 8 characters; or pass `--password=`). Idempotent by phone — re-running updates the name and reactivates the
  account. A super admin can then create further platform admins from `/admin/users` (role Super admin).
- **Tenants**: create a business + its owner in one form (30-day trial on the trial plan), edit type/plan/trial
  end/invoice prefix/GSTIN, and activate/deactivate a whole business.

## Customers, invoices and payments (core)
- **Parties**: a party can be deleted only when it has no invoices, payments or reminders (the shared walk-in
  customer is protected and can never be deleted). Opening balance is locked once the party has any transaction.
  A party GSTIN is validated for format + checksum, like the business GSTIN in Settings.
- **Invoices**: editable while unpaid (the invoice number never changes); once paid/partially paid only the due
  date and notes can change. The invoice list can be searched by invoice number or party name. Create and edit
  both offer a *Prices include GST* (tax-inclusive) checkbox — see the PDF section below.
- **Payments**: fully correctable. Payments are listed per party; amount, method and date can be edited (existing
  allocations are reversed and reallocated oldest-first) and a payment can be deleted, which reverses its
  allocations. A paid invoice still cannot be voided.
- **Advance**: any unallocated advance automatically applies to the party's next invoice (up to its total).
- **Dashboard**: recent invoices exclude voided invoices.

## PDF bills and account statements (core)
- **Download PDF** on every bill and **Statement (PDF)** on every customer page. Marathi is shaped correctly
  (conjuncts, matras, ₹) using mPDF with the bundled **Mukta** font (`resources/fonts`, SIL Open Font License included).
- **Send on WhatsApp**: opens WhatsApp to the customer with a Marathi message and a **7-day signed link** to the PDF
  (no login needed for the customer). Anyone who receives the link can open that one document until it expires, like any
  PDF forwarded on WhatsApp; links cannot be guessed or edited (HMAC-signed by `APP_KEY`; keep `APP_KEY` secret and never change it casually).
- If `mpdf/mpdf` is not installed the buttons show a friendly "PDF support is not enabled" message and nothing else breaks.
- Bills now store whether the rates were GST-inclusive (MRP style); the bill shows *Taxable value* and *Total* per line
  and an "MRP includes GST" note when it applies.
- Use `APP_URL` with your real https address in `.env`, otherwise the links sent to customers will point at localhost.
- Font note: the newer *Noto Sans Devanagari* does **not** load in mPDF 8.2 (GPOS lookup error), which is why Mukta is used.

## Design decisions
- **Money is integer paise** everywhere. Never floats.
- **Tenancy = one DB, `tenant_id` on every owned table**, enforced by a global scope that *fails closed*
  (no active tenant ⇒ zero rows) and forces `tenant_id` on create. Foreign IDs in URLs return 404.
- **Ledger**: balance = opening + non-void invoices − payments. Payments allocate to the chosen invoice first,
  then oldest-first; excess stays as an advance.
- **Invoice numbers**: `INV/2026-27/0001`, per tenant per Indian financial year, assigned under a row lock.
- **GST**: exclusive by default (or tax-inclusive/MRP style when ticked), slabs 0/0.25/3/5/12/18/28, shown as CGST+SGST (intra-Maharashtra). Inter-state IGST is not built.
- **PDF**: see the PDF section above (the invoice page also keeps print styles as a fallback).
- **Reminders**: the default is a `wa.me` click-to-chat button (no setup, no API cost, logged in `reminders`).
  Automatic daily sending (`reminders:send-due`, scheduled 10:00 IST) only runs for tenants that have WhatsApp Cloud API
  credentials, and needs a Meta-approved template named `payment_reminder`, language `mr`, with 3 variables, e.g.:
  `नमस्कार {{1}}, {{2}} कडून आठवण: आपली {{3}} ची रक्कम येणे बाकी आहे. कृपया लवकरात लवकर भरणा करावा. धन्यवाद.`
  Add a cron entry: `* * * * * php /path/to/artisan schedule:run`

## Known limitations (MVP)
- No "forgot password" for the owner (it needs SMS/WhatsApp OTP): every user can change their own password at `/account/password`, and the owner resets staff passwords.
- Cannot void an invoice that has payments (paid/partial invoices can only have due date/notes edited); no credit notes.
- No subscription billing; `plan` / `trial_ends_at` are stored but not enforced.
- Super admin panel has no audit log of admin actions.

## Module 1: Housing society (`app/Society`, `routes/society.php`)
Available to tenants registered with business type *Housing society* (others get a 404).
- **Flats**: wing + number, area, billed member, occupancy, with a per-flat show page and a guarded delete
  (a flat with billing history cannot be deleted). Fastest onboarding: *Import list* — paste rows
  (`A-101, Suresh Patil, 98220 12345, 850`, comma or Excel-tab separated). All-or-nothing: any bad row blocks the import
  and is reported by line number. Members are matched by mobile number (or exact name if no number).
- **Charge heads**: fixed amount per flat or rate per sq ft (e.g. maintenance, sinking fund), optional GST slab; editable after creation.
- **Monthly bills**: one invoice per member-flat per month using the core invoice, ledger and reminders.
  Re-running a month only bills flats not yet billed (enforced by a unique index `tenant+flat+period`).
  A per-sq-ft charge is skipped (and reported) for flats with no area.
- **Complaints** (open / in progress / resolved, logged by the secretary; show, edit and delete) and **Notices**
  (pin, print, share to a WhatsApp group; notices are editable).
- Residents do not log in yet; the secretary/treasurer operates everything.

Not built yet: late-payment interest, resident portal, parking/vehicle register, per-wing charge rules,
bulk payment import from bank statements. Society accounts (Tally-style books) are out of scope.

Run `php artisan migrate` again after copying the overlay; the module adds six tables.

## Module 2: Pharmacy / medical store (`app/Pharmacy`, `routes/pharmacy.php`)
Available to tenants registered with business type *Medical store* (others get a 404).
- **Counter billing**: pick medicines + quantity; stock is taken automatically from the batch that expires first
  (FEFO), expired and empty batches are never sold, and a bill that spans two batches gets one line per batch.
  Payment mode cash / UPI (bill is marked paid immediately) or credit (needs a customer, goes to the udhari ledger).
  Anonymous sales use one shared "walk-in" customer.
- **Tax-inclusive pricing**: MRP is printed per batch and already contains GST, so the bill total equals the
  MRP total exactly and the GST is carved out of it (core `InvoiceCalculator` now has a tax-inclusive mode).
- **Medicines and stock by batch**: batch number, expiry (month/year; sellable through the last day of that month), MRP, quantity.
  A product can be deleted only when it has never been used (otherwise deactivate it instead). Batches are editable
  (a batch that has sold can only have its MRP changed) and deletable when unsold; zero-quantity batches stay visible
  in the stock list.
- **Sales history**: a list of past sales bills. Voiding an unpaid credit sale restocks its batches (paid sales still cannot be voided).
- **Alerts**: expired stock, stock expiring in 90 days, and low stock against each medicine's reorder level.
- **Refill reminders**: enter "refill after N days" on a bill line for a named customer; due refills show up
  3 days ahead with a one-tap Marathi WhatsApp reminder.

Not built yet (deliberately, MVP): sales returns and bill cancellation for paid bills (paid bills cannot be voided;
only an unpaid credit sale can be voided, which restocks its batches), discounts,
purchase bills and supplier ledger, barcode scanning, schedule H/H1 register, sub-unit selling (tablets from a strip),
inter-batch stock adjustment. Check your drug-licence record-keeping duties with your pharmacist/CA — this app is not a
statutory register.

Run `php artisan migrate` again after copying the overlay; the module adds four tables.

## Module 3: Retail billing + udhari (`app/Retail`, `routes/retail.php`)
Available to tenants registered with business type *Shop / trading* (others get a 404).
- **Fast bill screen**: pick a customer, or type a new customer's name and mobile right on the bill, or sell to an
  anonymous walk-in. Type an item name and its saved rate and GST fill in. Toggle *prices include GST* (MRP style)
  or exclusive. The bill total is previewed live.
- **Pay now, rest is udhari**: enter the amount received (default = full total). Anything unpaid stays on the
  customer's ledger with a due date (default 15 days). A walk-in must pay in full; receiving more than the total is refused.
  The money received is allocated to *this* bill first, never to someone's older dues.
- **Items list**: name, unit, rate, GST, deletable. Optional — free-text lines work too.
- **Bills list**: all bills with search (bill number / customer) and status filter.
- **Udhari collection screen**: every customer who owes money, biggest first, with ageing buckets
  (0-30 / 31-60 / 61-90 / 90+ days from invoice date; old opening balances count as 90+), a "promised to pay on" date
  and note (red once passed), one-tap *receive payment* and Marathi WhatsApp reminder (core reminders).
  Promises have a pending / fulfilled / cancelled lifecycle (and can be deleted); collections shows the latest
  pending promise, or the latest outcome when none is pending.

Not built yet (deliberately, MVP): stock/inventory, purchase bills and supplier payables, discounts, returns and
credit notes, e-invoice / e-way bill, barcode scanning, customer statements as PDF, interest on late payment.

Run `php artisan migrate` again after copying the overlay; the module adds two tables.

## Module 4: Clinic (`app/Clinic`, `routes/clinic.php`)
Available to tenants registered with business type *Clinic* (others get a 404). Built for a single-doctor clinic.
- **Patient queue**: book an appointment (new patient on the spot, or a returning one from *Patients*), each gets the
  day's next **token number** (restarts every date; a unique index stops two receptionists getting the same token).
  Mark *arrived* / *no-show* / *cancelled*; allergies are shown prominently on the queue and the consultation screen.
  Appointments in *booked*/*arrived* state can be rescheduled — the token is kept for a same-day move, and a new
  token is issued for a new date.
- **Patients**: standalone create page plus a guarded delete; the mobile number is normalized when a patient is edited.
- **Consultation**: complaints, diagnosis, prescription (free text), advice, follow-up date, fee. Saving closes the
  appointment and bills the fee: cash / UPI (paid at once) or *pay later* (stays on the patient's fee ledger). Zero fee = no invoice.
  The fee field is pre-filled with the last fee charged. A saved visit can be edited for its clinical notes only
  (the fee is fixed once the consult is saved), and duplicate consults for one appointment are prevented by a
  unique index plus locking.
- **Printable prescription** with the clinic's name/address/phone, and the full **patient history**.
- **Reminders**: tomorrow's appointments and follow-ups due in 3 days (or overdue), each with a one-tap Marathi WhatsApp message.
- Patients with the same mobile number (family) are kept as separate records on purpose.

**Patient data is sensitive personal data.** Before real use: serve the app over HTTPS only, restrict who gets a login,
take regular encrypted backups, and get advice on your obligations under India's Digital Personal Data Protection Act.
This MVP has no audit log, role-based access or per-doctor separation.

Not built yet (deliberately, MVP): multiple doctors and per-doctor schedules, time-slot conflict checks, medicine
database/auto-complete, lab-report and file uploads, doctor registration number and signature on the prescription,
fee receipts as exempt-service receipts (the fee invoice currently prints as "Tax invoice" with GST 0 — check with your CA),
vaccination/ANC schedules, video consults.

Run `php artisan migrate` again after copying the overlay; the module adds three tables.

## Adding a vertical module
Create a model using `BelongsToTenant`, a migration with `tenant_id`, and link to `parties` / `invoices`.
Example: housing society = `flats` (belongs to a party) + a monthly job that creates maintenance invoices.
