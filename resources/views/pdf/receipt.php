<?php
/** @var \App\Models\Tenant $tenant @var \App\Models\Payment $payment @var \App\Models\Party $party */
use App\Support\Money;
$method = $payment->method ? (__('messages.method_' . $payment->method) !== 'messages.method_' . $payment->method ? __('messages.method_' . $payment->method) : ucfirst($payment->method)) : '—';
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8">
<style>
body{font-family:mukta;font-size:10.5pt;color:#1d2430}
h1{font-size:17pt;margin:0}h2{font-size:13pt;margin:0 0 3px}
table{width:100%;border-collapse:collapse}
th,td{padding:5px 4px;border-bottom:1px solid #ccc;text-align:left;vertical-align:top}
th{font-size:8.5pt;color:#555}
.r{text-align:right}.muted{color:#667085}.plain td{border:0;padding:2px 4px}
.box{border:1px solid #d7dce3;border-radius:6px;padding:10px;margin-top:10px}
.total{font-size:14pt;font-weight:700;color:#0b6b3a}
</style></head><body>
<table class="plain"><tr>
<td style="width:60%"><h1><?= e($tenant->name) ?></h1>
<div class="muted"><?= $tenant->address ? e($tenant->address) . '<br>' : '' ?><?= $tenant->phone ? '+' . e($tenant->phone) : '' ?><?= $tenant->gstin ? '<br>GSTIN: ' . e($tenant->gstin) : '' ?></div></td>
<td class="r"><h2>Payment Receipt</h2>
<div class="muted">Receipt #: <?= e((string) $payment->id) ?><br>
<?= e(__('messages.date')) ?>: <?= e(optional($payment->paid_on)->format('d/m/Y')) ?><br>
Generated: <?= e($generatedOn) ?></div></td></tr></table>

<div class="box">
  <table class="plain">
    <tr><td style="width:30%" class="muted">Received from</td><td><b><?= e($party->name ?? '—') ?></b><?= !empty($party?->phone) ? '<br>+' . e($party->phone) : '' ?><?= !empty($party?->address) ? '<br>' . e($party->address) : '' ?></td></tr>
    <tr><td class="muted">Amount</td><td class="total"><?= e(Money::inr((int) $payment->amount_paise)) ?></td></tr>
    <tr><td class="muted">Amount in words</td><td><?= e(Money::inWords((int) $payment->amount_paise)) ?></td></tr>
    <tr><td class="muted">Payment method</td><td><?= e($method) ?></td></tr>
    <tr><td class="muted">Reference</td><td><?= e($payment->reference ?: '—') ?></td></tr>
    <tr><td class="muted">Notes</td><td><?= e($payment->notes ?: '—') ?></td></tr>
  </table>
</div>

<?php if ($allocations && $allocations->count()): ?>
<h3 style="margin:12px 0 4px;font-size:11pt">Allocated to invoices</h3>
<table>
<thead><tr><th>Invoice</th><th>Issue date</th><th class="r">Allocated</th></tr></thead>
<tbody>
<?php foreach ($allocations as $alloc): ?>
<tr>
  <td><?= e($alloc->invoice?->number ?? ('#'.$alloc->invoice_id)) ?></td>
  <td><?= e(optional($alloc->invoice?->issue_date)->format('d/m/Y') ?: '—') ?></td>
  <td class="r"><?= e(Money::inr((int) $alloc->amount_paise)) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>

<p class="muted" style="margin-top:14px">This is a computer-generated payment receipt.</p>

<footer class="footer-brand" style="padding:6px 12px;text-align:center;font-size:7pt;color:#667085;border-top:1px solid #ccc;margin-top:10px">
<p style="margin:0"><?= e(__('messages.powered_by')) ?> <strong>appixen.com</strong> · <?= e(__('messages.free_trial_cta')) ?></p>
</footer>
</body></html>
