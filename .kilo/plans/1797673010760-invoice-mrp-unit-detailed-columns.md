# Plan: Invoice MRP/Unit columns, detailed column rendering, toggle, and inline credit notes

## Scope
Add `mrp_paise` and `unit` per-line columns to `invoice_items`, render detailed columns (Item #, CGST, SGST, Type, MRP, N/SAC, Quantity, Unit, Net Amount, Unit Price, Total Amount) in driving-school, composition, and PDF invoice views behind a per-form toggle, and show credit notes as inline negative rows in the line-items table.

## Decisions (already confirmed)
- **Credit notes**: inline negative rows in the line-items table (user chose option b), not a separate section. Totals already reflect credit notes via `InvoiceAdjustment` (reason `correction`), so inline rows are display-only — no double-counting.
- **Toggle**: checkbox on create/edit forms, only shown when theme is `driving-school` or `composition`. Controls whether detailed columns render. No persistence column — it's a UI preference on the form; show/PDF views always render detailed columns for driving-school/composition themes.
- **mrp_paise default**: if not provided on a line, defaults to `rate_paise`.
- **unit default**: if not provided, defaults to `'Nos'`.
- **cgst_paise/sgst_paise/igst_paise**: already exist on `invoice_items` via migration `2026_12_21_000003_upgrade_gst_invoice_details.php` — do NOT re-add.
- **InvoiceItem fillable** currently has `cgst_paise, sgst_paise, igst_paise` but migration already added them; missing `mrp_paise, unit`.

## Files to change

### 1. Migration — add `mrp_paise` and `unit` to `invoice_items`
New migration file `database/migrations/2026_12_22_000001_add_mrp_and_unit_to_invoice_items.php`:
- `Schema::table('invoice_items', ...)` adding:
  - `$table->unsignedBigInteger('mrp_paise')->default(0)->after('rate_paise');`
  - `$table->string('unit', 20)->default('Nos')->after('qty');`
- `down()` drops both columns.

### 2. `app/Models/InvoiceItem.php`
- Add `'mrp_paise', 'unit'` to `$fillable`.
- Add `'mrp_paise' => 'integer'` to casts.

### 3. `app/Support/InvoiceCalculator.php`
- Update docblock line-array type to include `mrp_paise?:mixed, unit?:mixed`.
- In the loop, read `$line['mrp_paise'] ?? $ratePaise` and `$line['unit'] ?? 'Nos'`.
- Add `'mrp_paise' => $mrpPaise, 'unit' => $unit` to each output line array.
- Validation: `mrp_paise` must be >= 0.

### 4. `app/Services/InvoiceService.php`
- `create()`: lines pass through to `InvoiceCalculator::calculate()` unchanged (calculator handles `mrp_paise`/`unit`). No change needed except ensuring input lines can carry the new fields — they already flow through `$data['lines']`.
- `update()` (line 233-239): when rebuilding lines from existing items for re-calculation, include `'mrp_paise' => $item->mrp_paise` and `'unit' => $item->unit` in the mapped array so re-calc preserves them.

### 5. `app/Http/Controllers/InvoiceController.php`
- `store()` validation: add `'lines.*.mrp_paise' => ['nullable', 'numeric', 'min:0', 'max:100000000']` and `'lines.*.unit' => ['nullable', 'string', 'max:20']`.
- `update()` validation: same additions for both unpaid and paid branches.

### 6. `resources/views/invoices/create.blade.php`
- Add `<th>` columns for MRP and Unit in the line-items table header.
- In `addRow()` JS: add MRP input (`name="lines[i][mrp_paise]"`) and Unit input (`name="lines[i][unit]"`) cells to each row.
- Add toggle checkbox labeled "Show detailed columns" (MRP, Unit, CGST, SGST, etc.), only rendered when the selected theme is `driving-school` or `composition`. Default checked.

### 7. `resources/views/invoices/edit.blade.php`
- Same changes as create.blade.php.
- In `@php` block building `$initialLines` (line 92-98): add `'mrp_paise' => $item->mrp_paise` and `'unit' => $item->unit`.
- In `addRow()` JS: add MRP and Unit input cells.
- Toggle checkbox with `@checked(old('show_detailed_columns', true))`.

### 8. `resources/views/invoices/themes/driving-school.blade.php`
- Replace line-items table header and body with detailed columns: `#`, description, HSN/SAC, Qty, Unit, MRP, Rate, CGST, SGST, Net Amount, Unit Price, Total Amount.
- Load `$invoice->creditNotes` and render each as an inline negative row (labelled "Credit Note: {number}" with negative amount).
- Wrap detailed columns behind the toggle: if toggle off, render simpler columns (#, description, Qty, Rate, Total).
- Use `$item->mrp_paise`, `$item->unit`, `$item->cgst_paise`, `$item->sgst_paise`, `$item->amount_paise` (net), `$item->rate_paise` (unit price), `$item->amount_paise + $item->tax_paise` (total).

### 9. `resources/views/invoices/themes/composition.blade.php`
- Replace line-items table with detailed columns: `#`, description, SAC, Qty, Unit, MRP, Rate, CGST, SGST, Net Amount, Unit Price, Total Amount.
- Load `$invoice->creditNotes` and render each as inline negative row.
- Wrap behind toggle same as driving-school.
- Use `InvoiceThemeConfig` labels where available; fall back to `__()` strings.

### 10. `resources/views/pdf/invoice.php`
- Add detailed columns: `#`, description, HSN/SAC, Qty, Unit, MRP, Rate, CGST %, SGST %, Net Amount, Unit Price, Total.
- Render credit notes as inline negative rows.
- Always show detailed columns (PDF has no toggle).

### 11. Language strings — `lang/en/messages.php`, `lang/hi/messages.php`, `lang/mr/messages.php`
Add keys:
- `unit` => 'Unit'
- `mrp` => 'MRP (₹)'
- `net_amount` => 'Net Amount'
- `unit_price` => 'Unit Price'
- `total_amount` => 'Total Amount'
- `cgst` => 'CGST'
- `sgst` => 'SGST'
- `type` => 'Type'
- `nsac` => 'HSN / SAC'
- `show_detailed_columns` => 'Show detailed columns'
- `credit_note_row` => 'Credit Note: :number (:reason)'

### 12. Tests
- Feature test: create invoice with `mrp_paise` and `unit` on lines, verify they persist on `InvoiceItem`.
- Feature test: update invoice preserves `mrp_paise`/`unit`.
- View test: driving-school/composition theme renders detailed columns and inline credit-note rows.
- Calculator test: `mrp_paise` defaults to `rate_paise`, `unit` defaults to `'Nos'`.

## Validation
- `php -l` on all changed PHP files.
- `php artisan test` — all existing + new tests pass.
- Pint clean on changed files.
- No mutating git commands; do not commit unless asked.

## Rollback
Migration `down()` drops `mrp_paise` and `unit` columns. Code changes are backward-compatible (new fields nullable with defaults).
