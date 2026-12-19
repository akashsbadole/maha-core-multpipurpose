# Plan: Configurable Composition Bill-of-Supply theme with print/PDF parity

**Goal:** Turn the pasted Tailwind "Bill of Supply (GST Composition Scheme)" design into an app-wide, per-tenant configurable invoice theme where every field is configurable, and browser `window.print()` output is identical to the mPDF download.

**Target file:** `.kilo/plans/1797673010760-composition-invoice-theme.md` (this file)

## Context (verified against codebase)

- Laravel 12, multi-tenant (`App\Models\Tenant`, `TenantContext` shares `$tenant` into all views via `SetTenant` middleware).
- Invoice theming already exists: `resources/views/invoices/themes/{default,minimal,colorful,modern,driving-school,composition}.blade.php`; theme selectable per invoice (`Invoice.theme`, validated in `InvoiceController::store/update`, listed in `show.blade.php` allowedThemes).
- `show.blade.php` includes theme with `['invoice' => $invoice, 'tenant' => $tenant]`; has print button (`window.print()`) and PDF link (`route('invoices.pdf')`).
- PDF: `App\Services\Pdf\PdfDocuments::invoice()` renders blade themes `composition`/`driving-school` directly, then `PdfRenderer` (mPDF, A4, margins 12/12/12/14mm, `resources/fonts/Mukta-*.ttf`, default_font Mukta). Public share PDF (`PublicShareController`) uses the same pipeline.
- `@inr` Blade directive (`AppServiceProvider`) formats paise → ₹. No `amountInWords` implementation (theme uses `$invoice->amountInWords ?? 'Four Thousand Rupees Only'`).
- Invoice data is snapshot at creation (`InvoiceService::invoiceSnapshot`): supplier/recipient name, address, phone, GSTIN, place of supply, supply type — already configurable via tenant settings + party.
- `resources/fonts/` contains only Mukta (Regular/Bold). No Red Hat Display/Radio Canada Big/Red Hat Mono TTFs available locally; network download of binaries is not possible from this shell (no curl/wget).

## Decisions

1. **Overwrite `resources/views/invoices/themes/composition.blade.php`** with the pasted design, reimplemented as a self-contained Blade theme:
   - Inline `<style>` only (no Tailwind CDN script — mPDF cannot run it; inline CSS guarantees identical browser-print vs mPDF output).
   - Copy the design token values from the pasted HTML: colors (`#D97707`, `#031839`, `#1B2D4F`, `#FFEDE3`, `#4D2600`, `#FBF8FC`, `#EFEDF1`, `#E9E7EB`, `#75777F`, `#C5C6CF`, `#44474E`, `#1B1B1E`), border radius 4/6/8/12px, spacing tokens, type scale (36/24/18/15/13/12px etc.), the amber sun logo SVG, and the same section structure (doc bar, composition banner, branding, billed-to, training details, line-items table, amount summary, footer).
   - Keep Google Fonts `@import` (Red Hat Display, Radio Canada Big, Red Hat Mono, Material Symbols) so browser/print uses the exact design fonts. mPDF falls back to Mukta — identical design tokens, approximated typeface in PDF. (Font parity later: bundle Red Hat TTFs in `resources/fonts/` and register in `PdfRenderer`.)
   - mPDF-friendly layout: simple grid/flex/tables (same patterns already used by existing themes), `@page { size: A4; margin: ... }`, no viewport-relative units.
   - Wrapper class `.inv-composition` (reuses the theme slot; old Mukta design is replaced).

2. **Every label/text configurable** via per-tenant theme configuration:
   - New JSON column `invoice_theme_config` on `tenants` (migration, cast `array`, nullable).
   - Theme defaults defined in new config class `App\Support\InvoiceThemeConfig` (per-theme label dictionary keyed by theme name, e.g. `composition`): document type, GSTIN label, composition banner text, business name/subtitle/address/phone labels, billed-to label, training-details labels (place of supply, vehicle number, joining date), table headers (#, description, SAC, qty, rate, amount), total-value label, amount-in-words label, payment-mode label/value, total/received/balance-due labels, terms & conditions, signatory prefix + label, currency format.
   - Resolution: tenant JSON override merged over theme defaults; blade reads via `\App\Support\InvoiceThemeConfig::get($tenant, 'composition', 'document_type')`.
   - Fields already data-driven (`$invoice->number`, `issue_date`, items, amounts, `notes`, supplier/recipient snapshot) remain so — configurable via invoice create/edit and tenant settings.

3. **Amount in words:** add `App\Support\Money::inWords(int $paise): string` (Indian numbering, lakhs/crores, no dependencies), used in theme with a tenant-configurable override (`amount_in_words`). Falls back gracefully for zero/negative.

4. **Configuration UI:** new `App\Http\Controllers\InvoiceThemeController` (`edit`, `update`) storing `invoice_theme_config` JSON on the tenant; routes `GET/PUT /settings/invoice-theme` inside the existing `permission:settings.manage` middleware group in `routes/web.php`. Validation restricts keys to the known label dictionary.

5. **No changes** to `Invoice`, `InvoiceItem`, `InvoiceService`, `PdfDocuments`, `PdfRenderer`, `show.blade.php`, `edit.blade.php` (theme dropdown already includes `composition`). `PdfDocuments::invoice()` already renders the composition blade — works unchanged.

6. Print button stays in `show.blade.php` actions bar; theme itself renders no `no-print` buttons (avoids duplication with the page actions bar; public share and `invoices.pdf` bypass the browser actions entirely).

## Risks

- mPDF 8.x flex/grid support is best-effort; complex nested grid may shift slightly vs browser. Mitigate: keep summary/totals rows as table cells where existing themes already do, verify PDF visually.
- PDF typeface = Mukta, not Red Hat Display (font files unavailable in this environment). Colors/layout/spacing identical; only font differs.
- `tenant` may be null in some render paths; theme must use `$tenant ?? null` fallbacks everywhere (already the pattern in existing themes).
- Existing `amountInWords` fallback strings in other themes remain unchanged (scope limited to composition theme).

## Open questions (confirm before implementation)

1. UI placement: new `/settings/invoice-theme` page under `settings.manage` permission — acceptable, or should theme labels be edited on the existing settings page?
2. Accept Mukta typeface in PDF for now (layout parity), or defer until Red Hat TTFs can be bundled?
3. Should `Money::inWords` output be translatable (en/mr/hi)? Propose English only now, translatable later.

## Ordered implementation tasks

1. Create migration adding `invoice_theme_config` JSON (nullable) to `tenants`; add `$casts` to `App\Models\Tenant`.
2. Create `App\Support\InvoiceThemeConfig` with composition label defaults + `get($tenant, $theme, $key)` resolver (tenant JSON over defaults).
3. Add `App\Support\Money::inWords(int $paise)`.
4. Create `config/invoice-themes.php`? — No: defaults live in `InvoiceThemeConfig` class instead (simpler, no new config file). Skip.
5. Create `InvoiceThemeController` (edit/update) + routes in `routes/web.php` under `permission:settings.manage`.
6. Rewrite `resources/views/invoices/themes/composition.blade.php`: inline CSS + all labels from `InvoiceThemeConfig`, data from `$invoice`/`$tenant`, `@page` A4.
7. Add a Feature test (extend `tests/Feature/BillingRegressionTest.php` or new `InvoiceThemeTest`) covering: theme renders with defaults, tenant config override renders, PDF endpoint returns 200/pdf for composition invoice.
8. Update `lang/en|mr|hi/messages.php` if new user-facing strings are introduced (prefer config defaults over lang keys for theme labels; add keys only for controller UI).
9. Verify: open an invoice show page → print preview matches the pasted design; download PDF → same layout; invalid theme config keys rejected.

## Validation (to be run by implementation agent; PHP/Composer/Node not executable in this shell)

- `php -l` on all new/changed PHP files.
- `./vendor/bin/pint --test` on `app/` changes (Laravel Pint is a dev dependency).
- `php artisan route:list` confirms `/settings/invoice-theme` routes.
- Browser: open an invoice, print preview — layout matches pasted design; colors, table alignment, totals correct.
- PDF: `GET /invoices/{id}/pdf` — 200 `application/pdf`, same section order and totals as print.
- Existing invoice tests (`BillingRegressionTest`, `PdfSharingTest`, `SettingsStaffTest`) still pass.

## Files to touch

- `database/migrations/YYYY_MM_DD_HHMMSS_add_invoice_theme_config_to_tenants_table.php` (new)
- `app/Models/Tenant.php` (casts)
- `app/Support/InvoiceThemeConfig.php` (new)
- `app/Support/Money.php` (inWords)
- `app/Http/Controllers/InvoiceThemeController.php` (new)
- `routes/web.php` (2 routes)
- `resources/views/invoices/themes/composition.blade.php` (rewrite)
- `tests/Feature/InvoiceThemeTest.php` (new, optional but recommended)
- `lang/en|mr|hi/messages.php` (only if controller UI strings needed)
