<?php
/** @var \App\Models\Tenant $tenant @var \App\Models\CreditNote $note @var \App\Models\Invoice $invoice */
use App\Support\Money;
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8">
<style>
body{font-family:mukta;font-size:10.5pt;color:#1d2430}
h1{font-size:16pt;margin:0}h2{font-size:13pt;margin:0 0 3px}
table{width:100%;border-collapse:collapse}
th,td{padding:5px 4px;border-bottom:1px solid #ccc;text-align:left;vertical-align:top}
th{font-size:8.5pt;color:#555}
.r{text-align:right}.muted{color:#667085}
</style></head><body>
<table style="border:0"><tr>
<td style="width:60%;border:0"><h1><?= e($tenant->name) ?></h1>
<div class="muted"><?= $tenant->address ? e($tenant->address) . '<br>' : '' ?><?= $tenant->phone ? '+' . e($tenant->phone) : '' ?><?= $tenant->gstin ? '<br>GSTIN: ' . e($tenant->gstin) : '' ?></div></td>
<td class="r" style="border:0"><h2><?= e(__('messages.credit_note')) ?></h2>
<b><?= e($note->number) ?></b><br><?= e(__('messages.issue_date')) ?>: <?= e($note->issue_date->format('d/m/Y')) ?><br>
<?= e(__('messages.invoice_no')) ?>: <?= e($invoice->number) ?> (<?= e($invoice->issue_date->format('d/m/Y')) ?>)</td></tr></table>

<p><span class="muted"><?= e(__('messages.bill_to')) ?>:</span><br><strong><?= e($invoice->party->name) ?></strong>
<?= $invoice->party->gstin ? '<br>GSTIN: ' . e($invoice->party->gstin) : '' ?></p>

<table class="plain">
<tr><td style="width:60%"><?= e(__('messages.credit_note_reason')) ?>: <?= e($note->reason ?? '—') ?></td>
<td class="r"><b><?= e(Money::inr((int) $note->amount_paise)) ?></b></td></tr>
<tr><td><?= e(__('messages.original_total')) ?> (<?= e($invoice->number) ?>)</td><td class="r"><?= e(Money::inr((int) $invoice->total_paise + (int) $note->amount_paise)) ?></td></tr>
<tr><td><?= e(__('messages.total')) ?></td><td class="r"><b><?= e(Money::inr((int) $invoice->total_paise)) ?></b></td></tr>
<tr><td><?= e(__('messages.paid')) ?></td><td class="r"><?= e(Money::inr((int) $invoice->paid_paise)) ?></td></tr>
<tr><td><?= e(__('messages.due')) ?></td><td class="r"><?= e(Money::inr($invoice->duePaise())) ?></td></tr>
</table>
</body></html>
