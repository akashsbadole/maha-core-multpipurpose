# Continue Implementation: Landing Fix + Support Center + Error Tracker + Catalog Module

Workspace: `C:\laragon\www\maha-core`, Laravel 12, branch `main`, clean tree at start.
Baseline: `php artisan test` = **351 passed (1848 assertions)**; local DB migrated through `2026_12_20_000001`.
This plan is for an implementation-capable agent. Work top-to-bottom; run the named tests after each workstream before moving on.

## Decisions locked with the user

1. **Catalog = product/service catalog** (not external listings, not a directory of businesses).
2. **Catalog has a public, shareable page**: customers browse entries and submit enquiries (`name, mobile, message`); staff can also log enquiries/messages manually.
3. **Field mapping**: `profile_name` = entry display title; `company_name` = seller/company per entry (defaults to tenant business name, editable per entry); `url` = optional external link per entry (photo/video/product page). Plus description, price, photo, active, sort order.
4. **Enquiry lifecycle**: statuses `new → contacted → follow_up → converted / closed`, follow-up date with due list, WhatsApp reply button, **Convert to customer** via `PartyResolver` (find-or-create `Party` by mobile, link it, mark converted). No auto-creation of `Party` on submission.
5. **Catalog access**: `catalogue.manage` for owner + staff; viewer read-only. Convert additionally requires `parties.create`.
6. **Support Center** (decided earlier): in-app threaded tickets (tenant side + admin inbox), **all roles incl. viewer** (`support.use` granted to owner/staff/viewer + backfill).
7. **Error tracker**: in-app, Sentry-style grouping/triage inside the admin panel. No Sentry SaaS, no GlitchTip, no SDK in this pass.
8. **Order**: (1) landing fix → (2) support center → (3) error tracker → (4) catalog.

## Global conventions to follow (verified in code)

- Tenant-owned models use `BelongsToTenant` **except** SupportTicket (see tenancy exception below); tables prefixed where module-owned, core tables unprefixed in existing style (`support_tickets`, `catalogue_entries` are new core tables — name them `catalogue_entries`, `catalogue_enquiries`).
- Money = integer paise (`App\Support\Money`); phones normalized via `App\Support\Phone`; photos on private `local` disk served through controllers.
- Permissions live in `App\Support\Permissions::catalogue()['Business']`. **Trap**: stored `users.permissions` arrays override role defaults — every new permission needs a migration backfill for existing users.
- Lang files per module/feature in `lang/{en,mr,hi}/<feature>.php`; flash messages via `->with('status', …)` / `->with('error', …)` (read by `layouts/_flash.blade.php`).
- Tests: `tests/Feature/<Feature>ModuleTest.php` (+ `tests/Unit/*SupportTest.php` where pure logic exists), `RefreshDatabase`, tenant created + `TenantContext` set in `setUp()`, wrong-type/cross-tenant 404 asserted.
- No comments in code unless asked. No new composer packages.

---

## Workstream 1 — Landing page fix (bug patch, no migration)

File: `resources/views/landing.blade.php` (+ `lang/{en,mr,hi}/landing.php`)

1. Tab buttons (currently lines ~331–341) render literal broken text `{ {'landing.tab_<x>' } }` for coaching/gym/events/tailor/salon/agri/dairy/transport/builder/photographer/broker — proven by live fetch. Fix each to `{{ __('landing.tab_<x>') }}`, change each `@keydown.end.prevent="tab = '<next>'"` to `tab = 'core'` (End = last tab, matching the original five buttons), restore 20-space indentation.
2. Hero types line (~121) still lists only the old four types. Add `hero_types_coaching|gym|events|tailor|salon|agri|dairy|transport|builder|photographer|broker` keys to all three locales and append them `·`-separated. Values — en: Coaching classes, Gyms, Wedding halls, Tailors, Salons, Agri dealers, Dairy & produce traders, Transporters, Builders, Photographers, Property brokers. mr: कोचिंग क्लासेस, जिम, लग्न हॉल, शिंपी, सलून, कृषी विक्रेते, दूध व्यापारी, वाहतूकदार, बिल्डर, फोटोग्राफर, मालमत्ता दलाल. hi: कोचिंग क्लासेस, जिम, विवाह हॉल, दर्जी, सैलून, कृषि विक्रेता, दुग्ध व्यापारी, परिवहन, बिल्डर, फोटोग्राफर, संपत्ति दलाल.
3. Replace `faq_a1` business-type enumeration in all three locales with the full list ending "…builder, property broker, or general/core only" (keep each locale's existing first sentence): en list `shop, society, medical store, clinic, coaching, gym, wedding halls, tailor, salon, photographer, agri inputs, dairy, transport, builder, property broker, or general/core only`; translate equivalently in mr/hi using the existing label vocabulary.
4. Test: extend `tests/Feature/LocaleTest.php` — `test_landing_shows_all_business_type_tabs_and_panels`: with en session assertSee the 11 tab labels and 11 panel titles (`Coaching classes`, `Gym & yoga`, `Wedding halls & events`, `Tailors & boutiques`, `Salons & local services`, `Agri input dealers`, `Dairy & produce traders`, `Small transport operators`, `Builders & contractors`, `Photographers & studios`, `Property brokers`) and `assertDontSee("{ {'landing.tab_", false)`.
5. Verify: `php artisan test --filter=LocaleTest` green; fetch `/landing` once (serve or test response) and confirm no literal `{ {` remains.

## Workstream 2 — Support Center (in-app tickets with platform admin)

### Migration `2026_12_21_000001_create_support_and_error_tables.php` (shared with WS3)

- `support_tickets`: `tenant_id` FK cascade, `created_by` FK users cascade, `subject` string, `category` enum(`general,billing,bug,how_to,account`), `priority` enum(`low,normal,high`) default `normal`, `status` enum(`open,answered,closed`) default `open`, `last_reply_at` nullable datetime, `tenant_read_at` / `admin_read_at` nullable datetimes, `closed_at` nullable, timestamps. Index (`tenant_id`,`status`), (`status`,`last_reply_at`).
- `support_replies`: `ticket_id` FK cascade, `author_type` enum(`tenant,admin`), `user_id` FK cascade, `body` text, `is_internal_note` bool default false, timestamps. Index `ticket_id`.
- `error_issues` (WS3, same migration file): `fingerprint` char(40) unique, `exception_class` string, `message` string(1000), `context` json nullable, `trace` json nullable, `status` enum(`unresolved,resolved,ignored`) default `unresolved`, `occurrences` unsignedBigInteger default 1, `first_seen_at`, `last_seen_at` datetimes, `last_tenant_id` FK nullOnDelete, `last_user_id` FK nullOnDelete, `route_name` string nullable, timestamps. Index (`status`,`last_seen_at`).
- Backfill in same migration `up()`: add `support.use` to stored `users.permissions` arrays for all users with role != `super_admin` (chunked update; skip null/non-array). `down()` may be a no-op for the backfill (note it).

### Tenancy exception (critical)

`SupportTicket`/`SupportReply` must **not** use `BelongsToTenant`: `TenantScope` fails closed with no tenant (admin sees nothing) and its `creating` callback throws without tenant context (admin replies break). Instead: models are plain; tenant-side controllers/services always filter `where('tenant_id', app(TenantContext::class)->id())` and set `tenant_id` explicitly (from context for tenant creates, from the ticket for admin replies); show/reply/close actions do manual lookup + `abort(404)` on tenant mismatch. Cross-tenant 404 must be tested.

### Models + service

- `app/Models/SupportTicket.php`: constants `CATEGORIES`, `PRIORITIES`, `STATUSES`; `tenant()`, `creator()` (BelongsTo User via created_by), `replies()` ordered, `visibleReplies()` (excludes internal notes — but admin uses all replies).
- `app/Models/SupportReply.php`: `ticket()`, `author()` (User).
- `app/Models/ErrorIssue.php` (WS3): casts `context`/`trace` array; scopes `unresolved()`.
- `app/Services/SupportService.php`:
  - `create(User $user, array $data): SupportTicket` — ticket (tenant from context, created_by user) + opening reply (author_type tenant); `last_reply_at=now`, `admin_read_at=null`.
  - `tenantReply(SupportTicket $t, User $u, string $body)` / `adminReply(SupportTicket $t, User $admin, string $body, bool $internal=false)` — append reply, update `last_reply_at`, clear the other side's read marker; status: tenant reply → `open`; admin non-internal reply → `answered`; internal note → status unchanged.
  - `close()` / `reopen()`; `markTenantRead()` / `markAdminRead()` set the read timestamps when viewing.
  - `tenantUnreadCount(int $tenantId)`: tickets of tenant with `status=answered` and (`tenant_read_at` null or < `last_reply_at`). `adminOpenCount()`: tickets `status=open` with (`admin_read_at` null or < `last_reply_at`).

### Permissions

Add `'support.use' => 'Use support center'` to Business group in `Permissions::catalogue()`; add `support.use` to the explicit `viewer` list in `forRole()` (owner/staff inherit via `tenantModuleKeys()`). All tenant routes gated `permission:support.use`; existing users covered by backfill.

### Controllers + routes

- `app/Http/Controllers/SupportController.php`: `index` (own tickets, latest `last_reply_at` first, show status/category/priority), `create`, `store` (validate subject max 150, category/priority in enums, body required max 5000; throttle not needed), `show` (marks tenant-read; replies excluding internal), `reply` (store guarded by ticket status != closed), `close`, `reopen`.
- Routes in `routes/web.php` inside the permission-gated `auth+tenant` group (near summary/settings block): `support.index|create|store|show|replies.store|close|reopen` with `permission:support.use`.
- `app/Http/Controllers/Admin\SupportController.php`: `index` (filters: status, category, tenant search by name/subject), `show` (all replies incl. internal, marks admin-read), `reply` (any admin; `internal` checkbox), `close`, `reopen`. Routes appended in `routes/admin.php`: `admin.support.index|show|replies.store|close|reopen`.
- Admin dashboard: `Admin\DashboardController` adds `open_tickets` (SupportService::adminOpenCount()) and `unresolved_errors` (WS3 count) to view data; badge/counter cards in `admin/dashboard.blade.php` linking to the lists.

### Views + lang

- Tenant: `resources/views/support/{index,create,show}.blade.php` extending `layouts.app`; sidebar link in the foot block of `layouts/app.blade.php` (all roles) labelled `support.title`, with unread badge count (query guarded by `Schema::hasTable('support_tickets')`, following the guarded-query precedent in `LedgerService`).
- Admin: `resources/views/admin/support/{index,show}.blade.php` extending `layouts.admin`; nav links added in `layouts/admin.blade.php` (`admin.nav_support`) with open-count badge.
- `lang/{en,mr,hi}/support.php`: title, new_ticket, subject, category_*, priority_*, status_*, body, reply, internal_note, close/reopen, no_tickets, sent/closed/reopened flashes, admin_reply/tenant_reply labels. Add `nav_support` + dashboard labels to `lang/{en,mr,hi}/admin.php`.

### Tests — `tests/Feature/SupportModuleTest.php`

Tenant owner creates ticket (opening reply present, status open, admin count 1) → admin replies (status answered, tenant unread badge concept via read markers) → tenant views (read cleared) → tenant replies (status open) → internal note exists in DB/admin view but absent from tenant show response → close/reopen → cross-tenant ticket show/reply = 404 → viewer user can create ticket (decision) → tenant user hitting `admin.support.index` = 404 → pages render (index/create/show both sides).

## Workstream 3 — In-app error tracker (Sentry-style, admin panel)

Config `config/error_tracker.php`: `enabled` = `env('ERROR_TRACKER_ENABLED', app()->environment('production'))`, `retention_days` = 90. Add env keys to `.env.example`.

- `app/Support/ErrorScrubber.php`:
  - `scrub(array $data): array` recursive; keys matching `/password|token|secret|phone|aadhaar|gstin|cookie|authorization|remember_token/i` → `'[Filtered]'`.
  - `cleanText(string $s): string` — mask 10-digit phone patterns (`/(\+?91[\s-]?)?[6-9]\d{9}/` → `[Filtered]`), truncate 1000 chars.
- `app/Support/ErrorFingerprint.php`: `forThrowable(Throwable $e): string` = `sha1(class | frameFile:line | normalisedMessage)`; frame = first trace frame whose `file` starts with `app_path()`, else `$e->getFile():$e->getLine()`; normalise = lowercase + replace `\d+` with `#` + trim/collapse whitespace.
- `app/Support/ErrorTrace.php` (or method on scrubber): frames → list of `['file' => path relative to base_path, 'line', 'function']`, max 50, **no args/locals**.
- `app/Services/ErrorTrackerService.php`:
  - `shouldCapture(Throwable $e): bool` — enabled && none of `HttpException`, `ValidationException`, `AuthenticationException`, `AuthorizationException`, `TokenMismatchException`.
  - `capture(Throwable $e): bool` — fingerprint; `ErrorIssue::firstOrNew(['fingerprint' => …])`; on new: fill class/cleaned message/trace/context (`route_name` from `request()->route()?->getName()`, `tenant_id` from `TenantContext`, `user_id`/role from auth, `business_type` from tenant), `occurrences=1`, first/last seen now, status unresolved; on existing: `occurrences++`, last_seen now, update last_* context ids; if status was `resolved` → back to `unresolved` (regression); refresh message/trace/context snapshot only if `last_seen_at` before update is >60s ago. Whole body wrapped in try/catch returning false — tracking must never break the response.
- Hook in `bootstrap/app.php`: `$exceptions->reportable(fn (Throwable $e) => app(ErrorTrackerService::class)->capture($e) ? false : false)` — i.e. always return `false` so default logging continues; simply call capture. (Write it as a closure that calls capture and returns false.)
- `app/Http/Controllers/Admin\ErrorController.php`: `index` (filter by status; order unresolved first then occurrences desc / last_seen desc), `show` (trace + context pretty-printed, counts, first/last seen, last tenant link), `update` (validate status in `unresolved|resolved|ignored`). Routes `admin.errors.index|show|update` in `routes/admin.php`; nav link `admin.nav_errors` in admin layout with unresolved count badge.
- `app/Console/Commands/PruneErrorIssues.php`: signature `errors:prune`; deletes `resolved|ignored` issues with `last_seen_at` older than retention days; prints count. Schedule in `routes/console.php`: daily 03:00 Asia/Kolkata.
- Lang: error keys inside `lang/{en,mr,hi}/support.php` under `errors_*` or a small `lang/{en,mr,hi}/errors.php` — implementer's choice, but all three locales.
- Tests: `tests/Unit/ErrorSupportTest.php` (fingerprint: same class/frame/message-with-different-numbers → equal; different frame → not equal; scrubber masks password key, phone key, and phone number inside a string; trace strips args), `tests/Feature/ErrorTrackerTest.php` (capture twice with same throwable → one row, occurrences 2; `ValidationException`/404 `HttpException` not captured; stored message/context contain no seeded phone/password; resolved issue re-captured → unresolved again; disabled config captures nothing; tenant user on admin.errors routes = 404; admin pages render). Tests must call the service directly / throw inside a test route — do not rely on the global handler firing under `phpunit` (exception handling converts to test failures; call `capture()` explicitly).

## Workstream 4 — Catalog module (product/service catalog + public page + enquiries)

### Migration `2026_12_21_000002_add_catalogue_tables.php`

- `tenants`: add `catalog_published` boolean default false.
- `catalogue_entries`: `tenant_id` FK cascade, `profile_name` string(150), `company_name` string(150), `url` string(500) nullable, `description` text nullable, `price_paise` bigInteger nullable (null = "price on enquiry", display accordingly), `photo_path` string nullable, `is_active` bool default true, `sort_order` int default 0, timestamps. Index (`tenant_id`,`is_active`,`sort_order`). Uses `BelongsToTenant`.
- `catalogue_enquiries`: `tenant_id` FK cascade, `catalogue_entry_id` FK nullOnDelete, `entry_title` string(150) nullable (snapshot of profile_name at submission so history survives entry deletion), `source` enum(`public_form,manual`), `kind` enum(`enquiry,message,call,other`) default `enquiry`, `name` string(150), `phone` string (normalized), `message` text, `status` enum(`new,contacted,follow_up,converted,closed`) default `new`, `follow_up_on` date nullable, `party_id` FK nullOnDelete, `notes` text nullable (staff-only), timestamps. Indexes (`tenant_id`,`status`), (`tenant_id`,`follow_up_on`).
- Backfill: add `catalogue.manage` to stored permissions of users with role `owner` or `staff`. `down()`: drop tables + column; backfill no-op noted.

### Models / services / support

- `app/Catalogue/Models/Entry.php` (`BelongsToTenant`, fillable above, `enquiries()` hasMany, `price` display via Money helper in views), `Enquiry.php` (`BelongsToTenant`, constants `STATUSES/KINDS/SOURCES`, `entry()`, `party()`, scope `dueToday()` = status in new/contacted/follow_up and `follow_up_on <= today`, scope `open()` = not converted/closed).
- `app/Catalogue/Services/EnquiryService.php`:
  - `logManual(array $data): Enquiry` (source manual, kind from input incl. message/call/other, entry optional, status new).
  - `submitPublic(Entry $entry, array $data): Enquiry` (source public_form, kind enquiry, entry_title snapshot).
  - `convert(Enquiry $e): Party` — `app(PartyResolver::class)->resolve(null, $e->name, $e->phone)`, set `party_id`, status `converted`. Caller (controller) enforces `parties.create`.
  - `whatsAppReplyLink(Enquiry $e): string` via `WhatsAppLink::to($e->phone, Marathi template with business name + entry title)` — reuse `__('catalogue.whatsapp_reply', …)` (plain string, not PDF).
- `app/Catalogue/Services/CatalogueService.php`: `setPublished(Tenant $tenant, bool $on)` toggles `catalog_published`; `shareUrl(Tenant)` = `url('/catalog/'.$tenant->slug)`.

### Permissions

Add `'catalogue.manage' => 'Manage catalogue'` to Business group. Owner/staff inherit by default; **viewer excluded** from `forRole`. Backfill (migration above) covers stored-permission users. View routes (entry list/show, enquiry list/show) are intentionally **not** permission-gated (matches parties index pattern) so viewer is read-only; every write route carries `permission:catalogue.manage`; convert route carries both `permission:catalogue.manage` and a controller `abort_unless($user->hasPermission('parties.create'), 403)`.

### Internal controllers + routes (in `routes/web.php` auth+tenant group)

- `app/Catalogue/Http/Controllers/EntryController.php`: index (entries with enquiry counts, publish toggle + share link + copy/WhatsApp-share buttons at top), create/store, edit/update, destroy (confirm; enquiries survive via nullOnDelete + snapshot), toggle-active. Photo upload on create/update: `image|max:2048`, stored `catalogue/{tenant_id}/…` on private `local` disk, replace deletes old file.
- `app/Catalogue/Http/Controllers/EnquiryController.php`: index (filters: status, `due=1` due-list, entry), show, store (manual log form: kind, optional entry, name, phone, message), updateStatus (status + follow_up_on + notes in one staff form), convert, destroy? — **no destroy in v1** (enquiries are records; close instead).
- Route names: `catalogue.entries.index|create|store|edit|update|destroy|toggle-active|publish`, `catalogue.enquiries.index|show|store|status|convert`. Sidebar link after Reminders in main nav of `layouts/app.blade.php` (all tenant types/roles), label `catalogue.title`, badge = new-enquiry count for the tenant (guarded `Schema::hasTable` query).

### Public catalog (no auth)

- `app/Catalogue/Http/Controllers/PublicCatalogController.php`:
  - `show($slug)`: `Tenant::where('slug',$slug)->where('is_active',true)->where('catalog_published',true)->firstOrFail()`; lists active entries by sort_order; header shows `tenants.name`, phone, address (tenant fields). Enquiry form per entry (anchor `#enquire-{id}`) + one general form.
  - `store($slug, Request)`: same tenant/entry-active checks (entry must exist, belong to tenant, be active — else 404); validate name (req, max 150), phone (req, valid via `Phone::normalize` non-null), message (req, max 2000); honeypot field `website` must be empty else silently drop (redirect back as if success); `throttle:10,1` on the route (per IP). Creates enquiry via service, redirects back with `status` = `__('catalogue.thank_you')`.
  - `photo($slug, Entry $entry)`: 404 unless tenant published+active and entry active+owned; `Storage::disk('local')->response($entry->photo_path)` with `Cache-Control: public, max-age=86400` on the response (filename is not secret, entry must be live).
- Routes (outside auth, after the signed-link block in `web.php`): `GET /catalog/{slug}` name `catalogue.public.show`, `POST /catalog/{slug}/enquiries` name `catalogue.public.store` with `throttle:10,1`, `GET /catalog/{slug}/photo/{entry}` name `catalogue.public.photo`. Slug is tenant slug (already unique; do **not** regenerate it on publish — links are meant to be printed/shared permanently, unlike 7-day PDF links).
- Views: `resources/views/catalogue/{index,create,edit,show}.blade.php` (entries), `resources/views/catalogue/enquiries/{index,show,create}.blade.php`, `resources/views/catalogue/public.blade.php` (standalone minimal page — extend `layouts.guest`). Keep to existing CSS classes (`card`, `btn`, `ledger-list/row`, `grid` patterns from summary/broker views); no new CSS files unless a tiny addition to `app.css` is unavoidable (prefer none).

### Lang — `lang/{en,mr,hi}/catalogue.php`

Keys: `title`, `entries_title`, `enquiries_title`, field labels (`profile_name`, `company_name`, `url`, `description`, `price`, `price_on_enquiry`, `photo`, `active`, `sort_order`), `kind_*`, `status_*`, `source_*`, `publish/unpublish`, `share_link`, `whatsapp_share`, `whatsapp_reply`, `new_enquiry_badge`, `due_today`, `log_communication`, `convert_to_customer`, `converted`, `thank_you`, `enquire` (public button), flashes (`entry_saved`, `entry_deleted`, `enquiry_logged`, `status_saved`, `published`, `unpublished`), empty states. Marathi/Hindi translations in the existing terminology (e.g. enquiry = चौकशी/पूछताछ, follow-up = पाठपुरावा/अनुवर्ती कार्रवाई as used in broker/coaching lang files — check those files for consistency).

### Tests — `tests/Feature/CatalogueModuleTest.php`

- Entry CRUD as owner; `company_name` defaults to tenant name on create when omitted.
- Public page: unpublished tenant slug = 404; after publish = 200, shows active entries only (inactive hidden), shows company_name + price/"Price on enquiry" + external URL button when url present.
- Public form: valid submission creates enquiry (source public_form, entry_title snapshot, status new); honeypot filled → no row created; POST to inactive entry = 404; POST to unpublished catalog = 404.
- Photo route: 404 when unpublished; 200 + image content-type when published and photo exists (use `Storage::fake('local')`).
- Manual log: kinds enquiry/message/call/other stored; index filter by status and `due=1`.
- Convert: creates Party by phone (find-or-create — second convert of another enquiry with same phone reuses Party), sets `party_id` + status converted; viewer convert = 403 (`parties.create` missing); viewer entry create = 403 but viewer entry index = 200.
- Cross-tenant: other tenant's entry/enquiry show/edit = 404. Wrong-type tenant: catalog works for **all** types (assert with e.g. `retail` and `broker` tenants) since it is a core feature — no Ensure* gating.

## Explicitly out of scope (do not build)

- Sentry/GlitchTip SDK or any external error service; WhatsApp Cloud auto-templates for support/catalogue notifications (in-app badges/lists are v1); support ticket attachments (phase 2); catalogue categories, stock, or cart/checkout; enquiry destroy; public catalog on custom domains; summary/dashboard extras for catalog (sidebar badge only); any change to existing module behaviour besides sidebar links, two new permissions, and the admin dashboard counters.

## Risks / failure modes to handle in code

- **Permission backfill misses** → existing staff locked out; mitigation is the migration backfill + tests creating users with *stored* permissions arrays (set `permissions` explicitly in at least one support and one catalogue test to prove backfill-independent behaviour is not assumed).
- **Support tenancy leak** → manual tenant filtering is the only barrier; cross-tenant tests are mandatory, and admin queries must use unscoped queries only inside `Admin\SupportController`.
- **Public form spam** → throttle + honeypot + Party never auto-created; worst case is junk rows a staff member closes.
- **Error-tracker storms / self-inflicted capture loops** → grouping caps row growth; snapshot refresh throttled per fingerprint; tracker wrapped in try/catch; prune command bounds retention.
- **PII in tracker** → scrubber + no trace args + route names only; unit tests assert seeded phone/password never persist.
- **Photo serving cost/abuse** → active-entry check + cache headers; no directory listing possible (single-file response).
- **Slug collisions/permanence** → reuse `tenants.slug` uniqueness; publishing never changes the slug.

## Validation (implementer runs, in order)

1. After WS1: `php artisan test --filter=LocaleTest`.
2. After WS2+WS3: `php artisan migrate` (local), then `php artisan test --filter='SupportModuleTest|ErrorTrackerTest|ErrorSupportTest'`.
3. After WS4: `php artisan test --filter=CatalogueModuleTest`; manual check `GET /catalog/{slug}` 404→200 around publish toggle via test only (no server needed).
4. Final: full `php artisan test` — expect 351 baseline + new tests all green; `php artisan route:list` shows `support.*`, `admin.support.*`, `admin.errors.*`, `catalogue.*`, `catalogue.public.*`; `php artisan migrate:status` shows both new migrations ran; `git status` reviewed and committed only if the user asks.

## Next step for the user

Switch to an implementation-capable agent (this planning session cannot edit source files) and hand it this plan file — implementation then proceeds in the fixed order above, after which the Test Engineer agent can verify each workstream's tests.
