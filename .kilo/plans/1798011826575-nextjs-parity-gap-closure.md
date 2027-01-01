# Next.js Parity Gap Closure — Comprehensive Feature Audit

## Goal
Compare Laravel feature set against Next.js implementation, identify all missing pages/features, and fix the immediate "dashboard not visible in menu" issue.

## Immediate Fix
- `src/app/dashboard/page.tsx` does NOT wrap content in `<AppShell>`, so the sidebar (with Dashboard menu item) is invisible on the dashboard page. Every other page uses `<AppShell>`. Fix: wrap dashboard content in `<AppShell>`.

## Gap Analysis: Laravel → Next.js

### Core (Laravel routes/web.php)
| Laravel Route | Next.js Status |
|---|---|
| `/dashboard` | ✅ exists, but no AppShell wrapper |
| `/parties` CRUD + import-csv + show/edit | ✅ basic CRUD, search+pagination done |
| `/invoices` CRUD + edit + void + convert + attachments | ⚠️ create/show done; edit, attachments, invoice-theme missing |
| `/credit-notes` | ✅ exists |
| `/payments` per-party + edit | ✅ basic CRUD wired |
| `/reminders` | ✅ exists |
| `/recurring-invoices` | ✅ exists |
| `/items` + import-csv + edit + delete | ⚠️ create done; edit/delete/import missing |
| `/settings` + invoice-theme | ⚠️ settings done; invoice-theme missing |
| `/audit` | ✅ exists |
| `/summary` + reports (outstanding, sales, party-ledger) | ✅ exists |
| `/staff` CRUD + password reset | ⚠️ basic list+create; edit/delete/password missing |
| `/support` tickets + replies + close/reopen | ⚠️ basic; replies/close/reopen missing |
| `/catalogue` entries + enquiries | ⚠️ basic; edit/delete/toggle missing |

### Vertical Modules (Laravel route files)
All 16 verticals have basic Next.js pages. Laravel has deeper sub-features:

| Vertical | Laravel Sub-features | Next.js Status |
|---|---|---|
| Pharmacy | sale create, sales list, products, stock, alerts, refills | ⚠️ basic page only |
| Clinic | today, appointments, patients, visits, doctors, departments, services, reminders | ⚠️ basic page only |
| Transport | vehicles, drivers, trips, LRs, maintenance, board, bill, alerts, pending | ⚠️ basic page only |
| Coaching | students, batches, teachers, enquiries, tests, attendance, billing, notices, import | ⚠️ basic page only |
| Gym | members, plans, memberships, classes, PT, checkin | ⚠️ basic page only |
| Events | bookings, calendar, packages, resources, auspicious dates | ⚠️ basic page only |
| Society | flats, charges, billing, complaints, notices | ⚠️ basic page only |
| Tailor | customers, measurements, orders | ⚠️ basic page only |
| Driving school | students, lessons | ⚠️ basic page only |
| Broker | leads, properties, deals | ⚠️ basic page only |
| Photographer | clients, shoots | ⚠️ basic page only |
| Builder | projects, materials | ⚠️ basic page only |
| Agri | farms, crops, harvests | ⚠️ basic page only |
| Dairy | cattle, milk records, rate charts | ⚠️ basic page only |
| Salon | customers, appointments | ⚠️ basic page only |
| Retail | sales, products, udhari | ⚠️ basic page only |

### Missing Entirely in Next.js
- Invoice attachments (upload/download/delete)
- Invoice theme selector (`/settings/invoice-theme`)
- Invoice edit page
- Party edit/show pages
- Item edit/delete/import-csv
- Payment edit page
- Staff edit/delete/password reset
- Support ticket detail/reply/close/reopen
- Catalogue entry edit/delete/toggle
- Super-admin area (`/admin/*`)
- Account password change (`/account/password`)
- Email change (`/account/email`)
- Registration page (`/register`)
- Free invoice generator (exists but may need parity)

## Priority Order
1. Fix dashboard AppShell wrapper (immediate UX fix)
2. Invoice edit + attachments
3. Party edit/show + import-csv
4. Item edit/delete/import-csv
5. Staff edit/delete/password
6. Support ticket detail/reply/close
7. Catalogue entry edit/delete/toggle
8. Invoice theme selector
9. Vertical sub-page deepening (pharmacy, clinic, transport, coaching, gym, events, society)
10. Super-admin area
11. Account password/email change
12. Registration

## Implementation Notes
- All new code in `nextjs/apps/web/`
- Laravel files untouched
- Follow existing patterns: server actions in `*/actions.ts`, API routes in `api/*/route.ts`, pages in `*/page.tsx`
- Use AppShell wrapper on all authenticated pages
- Use `t(locale, key)` for i18n
- Use indigo theme (not red)
- Run `tsc --noEmit`, `npm test`, `npm run build` after changes
