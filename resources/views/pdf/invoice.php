<?php
/** @var \App\Models\Tenant $tenant @var \App\Models\Invoice $invoice @var string $theme */
use App\Support\Money;
use App\Support\IndianStates;
$theme = $theme ?? 'default';
$qty = fn ($q) => rtrim(rtrim((string) $q, '0'), '.');
$base = 'table{width:100%;border-collapse:collapse}th,td{padding:5px 4px;border-bottom:1px solid #ccc;text-align:left;vertical-align:top}th{font-size:8.5pt;color:#555}.r{text-align:right}.muted{color:#667085}.plain td{border:0;padding:2px 4px}.bad{color:#c92a2a}';
$cssMap = [
    'default' => 'body{font-family:mukta;font-size:10.5pt;color:#1d2430}h1{font-size:17pt;margin:0}h2{font-size:12pt;margin:0 0 3px}' . $base,
    'minimal' => 'body{font-family:mukta;font-size:10pt;color:#232323}h1{font-size:16pt;margin:0;text-transform:uppercase;letter-spacing:.5px}h2{font-size:12pt;margin:0 0 3px;border-bottom:2px solid #232323;padding-bottom:8px}table{width:100%;border-collapse:collapse}th{background:#f5f7fa;color:#667085;font-size:9px;text-transform:uppercase;padding:8px 6px;border:1px solid #e2e5e9}td{padding:8px 6px;border:1px solid #e2e5e9}.r{text-align:right}.muted{color:#667085;font-size:9pt}.plain td{border:0;padding:2px 4px}',
    'colorful' => 'body{font-family:mukta;font-size:10.5pt;color:#1d2430}h1{font-size:17pt;margin:0;color:#2563eb}h2{font-size:12pt;margin:0 0 3px;color:#1d4ed8}table{width:100%;border-collapse:collapse}th{background:#2563eb;color:#fff;font-size:8.5pt;padding:6px 4px}tr:nth-child(even)td{background:#eff6ff}.r{text-align:right}.muted{color:#64748b}.plain td{border:0;padding:2px 4px}',
    'modern' => 'body{font-family:mukta;font-size:10.5pt;color:#1d2430}h1{font-size:18pt;margin:0}h2{font-size:12pt;margin:0 0 3px}table{width:100%;border-collapse:collapse}th{color:#64748b;font-size:9px;text-transform:uppercase;padding:10px 6px;border-bottom:2px solid #e2e8f0}td{padding:10px 6px;border-bottom:1px solid #f1f5f9}.r{text-align:right}.muted{color:#64748b}.plain td{border:0;padding:2px 4px}',
];
$css = $cssMap[$theme] ?? $cssMap['default'];
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8">
<style><?= $css ?></style></head><body>
<table class="plain"><tr>
<td style="width:60%"><h1><?= e($invoice->supplier_name ?? $tenant->name) ?></h1>
<div class="muted"><?= ($invoice->supplier_address ?? $tenant->address) ? e($invoice->supplier_address ?? $tenant->address) . '<br>' : '' ?><?= ($invoice->supplier_phone ?? $tenant->phone) ? '+' . e($invoice->supplier_phone ?? $tenant->phone) : '' ?><?= ($invoice->supplier_gstin ?? $tenant->gstin) ? '<br>GSTIN: ' . e($invoice->supplier_gstin ?? $tenant->gstin) : '' ?></div></td>
<td class="r"><h2><?= e(__('messages.tax_invoice')) ?></h2>
<?= e(__('messages.invoice_no')) ?>: <b><?= e($invoice->number) ?></b><br>
<?= e(__('messages.issue_date')) ?>: <?= e($invoice->issue_date->format('d/m/Y')) ?><br>
<?php if ($invoice->due_date): ?><?= e(__('messages.due_date')) ?>: <?= e($invoice->due_date->format('d/m/Y')) ?><br><?php endif; ?>
<?php if ($invoice->status === 'void'): ?><b class="bad"><?= e(__('messages.status_void')) ?></b><?php endif; ?>
</td></tr></table>

<p><span class="muted"><?= e(__('messages.bill_to')) ?>:</span><br><b><?= e($invoice->recipient_name ?? $invoice->party->name) ?></b>
<?= ($invoice->recipient_phone ?? $invoice->party->phone) ? '<br>+' . e($invoice->recipient_phone ?? $invoice->party->phone) : '' ?>
<?= ($invoice->recipient_gstin ?? $invoice->party->gstin) ? '<br>GSTIN: ' . e($invoice->recipient_gstin ?? $invoice->party->gstin) : '' ?>
<?= ($invoice->recipient_address ?? $invoice->party->address) ? '<br>' . e($invoice->recipient_address ?? $invoice->party->address) : '' ?></p>
<p class="muted"><?= e(__('messages.place_of_supply')) ?>: <?= e(IndianStates::all()[$invoice->place_of_supply_code] ?? '—') ?> (<?= e($invoice->place_of_supply_code ?? '—') ?>) · <?= e(__('messages.' . $invoice->supply_type)) ?><?= $invoice->reverse_charge ? ' · ' . e(__('messages.reverse_charge')) : '' ?></p>

<table>
<thead><tr><th>#</th><th><?= e(__('messages.item_description')) ?></th><th><?= e(__('messages.hsn_sac')) ?></th><th class="r"><?= e(__('messages.qty')) ?></th><th class="r"><?= e(__('messages.rate')) ?></th><th class="r"><?= e(__('messages.gst_percent')) ?></th><th class="r"><?= e(__('messages.taxable_value')) ?></th><th class="r"><?= e(__('messages.tax')) ?></th><th class="r"><?= e(__('messages.line_total')) ?></th></tr></thead>
<tbody>
<?php foreach ($invoice->items as $n => $item): ?>
<tr><td><?= $n + 1 ?></td><td><?= e($item->description) ?></td><td><?= e($item->hsn_sac_code ?? '—') ?></td><td class="r"><?= e($qty($item->qty)) ?></td><td class="r"><?= e(Money::inr($item->rate_paise)) ?></td><td class="r"><?= e($qty($item->gst_rate)) ?>%</td><td class="r"><?= e(Money::inr($item->amount_paise)) ?></td><td class="r"><?= e(Money::inr($item->tax_paise)) ?></td><td class="r"><?= e(Money::inr($item->amount_paise + $item->tax_paise)) ?></td></tr>
<?php endforeach; ?>
</tbody></table>

<table style="width:45%;margin-left:55%;margin-top:8px" class="plain">
<tr><td><?= e(__('messages.subtotal')) ?></td><td class="r"><?= e(Money::inr($invoice->subtotal_paise)) ?></td></tr>
<?php if (!empty($invoice->adjustments)): foreach ($invoice->adjustments as $adj): ?>
<tr><td><?= e(__('messages.adjustment')) ?>: <?= e($adj->reason) ?><?= $adj->notes ? ' — ' . e($adj->notes) : '' ?></td><td class="r"><?= e(Money::inr($adj->amount_paise)) ?></td></tr>
<?php endforeach; endif; ?>
<?php if ($invoice->tax_paise > 0 && $invoice->supply_type === 'inter_state'): ?>
<tr><td><?= e(__('messages.igst')) ?></td><td class="r"><?= e(Money::inr($invoice->igst_paise)) ?></td></tr>
<?php elseif ($invoice->tax_paise > 0): ?>
<tr><td><?= e(__('messages.cgst')) ?></td><td class="r"><?= e(Money::inr($invoice->cgst_paise)) ?></td></tr>
<tr><td><?= e(__('messages.sgst')) ?></td><td class="r"><?= e(Money::inr($invoice->sgst_paise)) ?></td></tr>
<?php endif; ?>
<tr><td><b><?= e(__('messages.total')) ?></b></td><td class="r"><b><?= e(Money::inr($invoice->total_paise)) ?></b></td></tr>
<tr><td><?= e(__('messages.paid')) ?></td><td class="r"><?= e(Money::inr($invoice->paid_paise)) ?></td></tr>
<tr><td><?= e(__('messages.due')) ?></td><td class="r"><?= e(Money::inr($invoice->status === 'void' ? 0 : $invoice->duePaise())) ?></td></tr>
</table>
<?php if ($invoice->tax_inclusive): ?><p class="muted"><?= e(__('messages.prices_incl_note')) ?></p><?php endif; ?>
<?php if ($invoice->notes): ?><p class="muted"><?= e($invoice->notes) ?></p><?php endif; ?>
</body></html>
