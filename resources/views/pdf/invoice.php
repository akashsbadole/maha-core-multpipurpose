<?php
/** @var \App\Models\Tenant $tenant @var \App\Models\Invoice $invoice */
use App\Support\Money;
$qty = fn ($q) => rtrim(rtrim((string) $q, '0'), '.');
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8">
<style>
body{font-family:mukta;font-size:10.5pt;color:#1d2430}
h1{font-size:17pt;margin:0}h2{font-size:12pt;margin:0 0 3px}
table{width:100%;border-collapse:collapse}
th,td{padding:5px 4px;border-bottom:1px solid #ccc;text-align:left;vertical-align:top}
th{font-size:8.5pt;color:#555}
.r{text-align:right}.muted{color:#667085}.plain td{border:0;padding:2px 4px}
.bad{color:#c92a2a}
</style></head><body>
<table class="plain"><tr>
<td style="width:60%"><h1><?= e($tenant->name) ?></h1>
<div class="muted"><?= $tenant->address ? e($tenant->address) . '<br>' : '' ?><?= $tenant->phone ? '+' . e($tenant->phone) : '' ?><?= $tenant->gstin ? '<br>GSTIN: ' . e($tenant->gstin) : '' ?></div></td>
<td class="r"><h2><?= e(__('messages.tax_invoice')) ?></h2>
<?= e(__('messages.invoice_no')) ?>: <b><?= e($invoice->number) ?></b><br>
<?= e(__('messages.issue_date')) ?>: <?= e($invoice->issue_date->format('d/m/Y')) ?><br>
<?php if ($invoice->due_date): ?><?= e(__('messages.due_date')) ?>: <?= e($invoice->due_date->format('d/m/Y')) ?><br><?php endif; ?>
<?php if ($invoice->status === 'void'): ?><b class="bad"><?= e(__('messages.status_void')) ?></b><?php endif; ?>
</td></tr></table>

<p><span class="muted"><?= e(__('messages.bill_to')) ?>:</span><br><b><?= e($invoice->party->name) ?></b>
<?= $invoice->party->phone ? '<br>+' . e($invoice->party->phone) : '' ?>
<?= $invoice->party->gstin ? '<br>GSTIN: ' . e($invoice->party->gstin) : '' ?>
<?= $invoice->party->address ? '<br>' . e($invoice->party->address) : '' ?></p>

<table>
<thead><tr><th>#</th><th><?= e(__('messages.item_description')) ?></th><th class="r"><?= e(__('messages.qty')) ?></th><th class="r"><?= e(__('messages.rate')) ?></th><th class="r"><?= e(__('messages.gst_percent')) ?></th><th class="r"><?= e(__('messages.taxable_value')) ?></th><th class="r"><?= e(__('messages.line_total')) ?></th></tr></thead>
<tbody>
<?php foreach ($invoice->items as $n => $item): ?>
<tr><td><?= $n + 1 ?></td><td><?= e($item->description) ?></td><td class="r"><?= e($qty($item->qty)) ?></td><td class="r"><?= e(Money::inr($item->rate_paise)) ?></td><td class="r"><?= e($qty($item->gst_rate)) ?>%</td><td class="r"><?= e(Money::inr($item->amount_paise)) ?></td><td class="r"><?= e(Money::inr($item->amount_paise + $item->tax_paise)) ?></td></tr>
<?php endforeach; ?>
</tbody></table>

<table style="width:45%;margin-left:55%;margin-top:8px" class="plain">
<tr><td><?= e(__('messages.subtotal')) ?></td><td class="r"><?= e(Money::inr($invoice->subtotal_paise)) ?></td></tr>
<?php if (!empty($invoice->adjustments)): foreach ($invoice->adjustments as $adj): ?>
<tr><td><?= e(__('messages.adjustment')) ?>: <?= e($adj->reason) ?><?= $adj->notes ? ' — ' . e($adj->notes) : '' ?></td><td class="r"><?= e(Money::inr($adj->amount_paise)) ?></td></tr>
<?php endforeach; endif; ?>
<?php if ($invoice->tax_paise > 0): ?>
<tr><td><?= e(__('messages.cgst')) ?></td><td class="r"><?= e(Money::inr($cgst)) ?></td></tr>
<tr><td><?= e(__('messages.sgst')) ?></td><td class="r"><?= e(Money::inr($sgst)) ?></td></tr>
<?php endif; ?>
<tr><td><b><?= e(__('messages.total')) ?></b></td><td class="r"><b><?= e(Money::inr($invoice->total_paise)) ?></b></td></tr>
<tr><td><?= e(__('messages.paid')) ?></td><td class="r"><?= e(Money::inr($invoice->paid_paise)) ?></td></tr>
<tr><td><?= e(__('messages.due')) ?></td><td class="r"><?= e(Money::inr($invoice->status === 'void' ? 0 : $invoice->duePaise())) ?></td></tr>
</table>
<?php if ($invoice->tax_inclusive): ?><p class="muted"><?= e(__('messages.prices_incl_note')) ?></p><?php endif; ?>
<?php if ($invoice->notes): ?><p class="muted"><?= e($invoice->notes) ?></p><?php endif; ?>
</body></html>
