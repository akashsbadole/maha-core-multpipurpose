# Plan: Phase 1 — "Powered by appixen.com" branding + calculator SEO funnel

## Goal
Launch the 6-month free trial acquisition engine: (1) add "Powered by appixen.com" branding to invoice PDFs, statement PDFs, WhatsApp share messages, and landing page so every bill sent is a free ad; (2) build public EMI/GST/interest calculator pages that capture Indian SEO traffic and funnel visitors to free registration. Catalogue mini-websites (`/catalog/{slug}`) already exist — no code needed, only promotion.

## Context (verified from codebase)
- Laravel 12, PHP 8.2+, multi-tenant (`tenant_id` global scope, fails closed).
- `App\Support\InvoiceCalculator` — integer-paise GST math, slabs `0/0.25/3/5/12/18/28`, CGST/SGST/IGST, tax-inclusive MRP mode. Tested in `tests/Unit/SupportTest.php`.
- `App\Support\Money` — integer paise, `toPaise()`, `inr()`. Never floats for money.
- PDFs render via `PdfDocuments` → mPDF. Invoice themes: blade themes (`default`, `colorful`, `minimal`, `modern`, `composition`, `driving-school`); non-blade themes use `resources/views/pdf/invoice.php`. Statement uses `resources/views/pdf/statement.php`.
- WhatsApp sharing: `PdfController::shareInvoice()` and `shareStatement()` build `wa.me` links with Marathi text from `lang/messages.php` (`bill_share_text`, `statement_share_text`).
- Landing page: `resources/views/landing.blade.php`, footer at lines 481-519.
- Routes: `routes/web.php`, public (guest) routes outside `auth`/`tenant` groups.
- Tests: PHPUnit, `tests/Unit/` and `tests/Feature/`. Run `php artisan test`.
- `robots.txt` allows all crawlers. `APP_URL` must be real https in production for canonical links.

## Decisions

| Item | Decision |
|---|---|
| Branding scope (free tier only) | Invoice PDF footer, statement PDF footer, WhatsApp share message text, landing page footer, calculator page footer. Paid-tier white-label (remove branding) is future upsell — not built now. |
| Branding text | "Powered by appixen.com" + CTA "Start 6 months free — GST billing & udhari ledger". One English string; Marathi/Hindi translations added. |
| PDF injection point | Add a footer row to `resources/views/pdf/invoice.php` (line ~103 footer-section) and `resources/views/pdf/statement.php` (before `</body>`). Blade themes (`default.blade.php` etc.) — add footer to `default.blade.php`; other blade themes inherit via `pdf.invoice`? No — blade themes are standalone. Add footer to `default.blade.php` only; note that `colorful`/`minimal`/`modern` use `pdf.invoice` non-blade path. Verify which themes use blade vs non-blade. |
| WhatsApp share | Append " — Powered by appixen.com. Start 6 months free." to `bill_share_text` and `statement_share_text` in `lang/{en,mr,hi}/messages.php`. |
| Calculator routes | `GET /calculators/emi`, `GET /calculators/gst`, `GET /calculators/interest`. Named `calculators.emi`, `calculators.gst`, `calculators.interest`. Public (guest), no tenancy. Added to `routes/web.php` outside auth/tenant groups. |
| Calculator controller | `App\Http\Controllers\PublicCalculatorController` with `emi()`, `gst()`, `interest()`. Query params → computed results → Blade view. |
| Calculator math class | `App\Support\FinancialCalculator` — pure static methods, integer paise. EMI (reducing balance), simple interest, compound interest, FD/RD maturity. GST reuses `InvoiceCalculator`. |
| Calculator views | `resources/views/calculators/emi.blade.php`, `gst.blade.php`, `interest.blade.php`. Standalone Blade, `css/app.css`, `Money::inr()` for rupees, branding footer, register CTA. |
| Lang | New `lang/{en,mr,hi}/calculators.php`. Add branding keys to `messages.php` and `landing.php`. |
| SEO | `<title>` + meta description with Indian keywords (emi calculator india, gst calculator india, fd calculator india). Canonical URL from `APP_URL`. No sitemap.xml (out of scope). |
| Math accuracy | Unit tests assert known-good EMI/GST/interest values. Disclaimer: "Verify with your CA/GST practitioner before statutory use" (matches README convention). |

## Ordered tasks (Phase 1)

### A. Branding
1. Add "Powered by appixen.com" footer to `resources/views/pdf/invoice.php` (footer-section) and `resources/views/pdf/statement.php`.
2. Add "Powered by appixen.com" footer to `resources/views/invoices/themes/default.blade.php`.
3. Append branding + free-trial CTA to `bill_share_text` and `statement_share_text` in `lang/en/messages.php`; add `mr`/`hi` translations.
4. Add "Powered by appixen.com" + CTA to landing page footer (`resources/views/landing.blade.php` lines 481-519).

### B. Calculator SEO funnel
5. Create `App\Support\FinancialCalculator` (EMI reducing-balance, simple/compound interest, FD/RD maturity) — integer paise, input validation, documented rounding.
6. Create `tests/Unit/FinancialCalculatorTest.php` — known-good values for EMI, GST slab split, interest; edge cases (zero rate, zero principal, 1 month).
7. Create `App\Http\Controllers\PublicCalculatorController` with `emi`, `gst`, `interest` methods.
8. Add public routes `/calculators/emi`, `/calculators/gst`, `/calculators/interest` in `routes/web.php`.
9. Create `resources/views/calculators/{emi,gst,interest}.blade.php` — form, results via `Money::inr()`, formula explanation, branding footer, register CTA.
10. Create `lang/{en,mr,hi}/calculators.php`.
11. Add "Free calculators" CTA/link to `lang/{en,mr,hi}/landing.php` and `resources/views/landing.blade.php` hero/features section.
12. Create `tests/Feature/CalculatorPagesTest.php` — 200 for guests, result presence, no auth required.

### C. Catalogue promotion (no code)
13. Document: tenants publish catalogue at `/catalogue` (staff) → public link `/catalog/{slug}` → share on WhatsApp. No source change.

### Validation
14. Run `php artisan test` (unit + feature).
15. Verify public calculator pages return 200 for unauthenticated guests.
16. Verify `Money::inr()` used for all rupee display in calculator views (no floats).
17. Verify branding appears in PDF output (visual check / substring test on rendered HTML if feasible).

## Technical dependencies
- New tables: none for Phase 1 (calculators are stateless; no DB writes).
- All new routes are guest-accessible (no tenant context).
- Views are standalone Blade using existing `css/app.css`.
- Slugs not needed for calculators (no tenant scoping).
- WhatsApp reminders reuse existing `wa.me` click-to-chat (no Cloud API required).

## Risks / open questions
- **EMI rounding**: Reducing-balance EMI uses `(1+r)^n` float intermediate; final outputs rounded to integer paise. Document that last EMI may differ by a few paise (standard practice).
- **Blade theme coverage**: `default.blade.php` gets footer directly; `colorful`/`minimal`/`modern` route through `pdf.invoice.php` (non-blade) which gets the footer; `composition`/`driving-school` are blade themes — need separate check whether they need branding. Confirm during implementation which blade themes are actually selectable by tenants.
- **kernel.finance parity**: This plan does NOT match kernel.finance's e-invoice/IRN, GSTR returns, e-way bill, multi-company, payment gateway, Tally XML. Competes on math accuracy + Marathi-first + free trial only.

## Out of scope (Phase 1)
- GST API integration (e-invoice/IRN, GSTR filing, e-way bill) — deferred.
- Multi-company, payment gateway, Tally XML export.
- Blogs, appointments, help center — Phase 2+.
- Sitemap.xml, structured data, Google Search Console.
- Paid-tier white-label / remove-branding toggle.
- User accounts from calculator visitors (register CTA only).
