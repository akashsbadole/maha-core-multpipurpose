<?php
/** @var \App\Models\Tenant $tenant @var \App\Models\Party $party */
use App\Support\Money;
$closing = $statement['closing_paise'];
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
<td class="r"><h2><?= e(__('messages.statement')) ?></h2><?= e(__('messages.date')) ?>: <?= e($generatedOn) ?></td></tr></table>

<p><b><?= e($party->name) ?></b><?= $party->phone ? '<br>+' . e($party->phone) : '' ?><?= $party->address ? '<br>' . e($party->address) : '' ?></p>

<table>
<thead><tr><th><?= e(__('messages.date')) ?></th><th><?= e(__('messages.particulars')) ?></th><th class="r"><?= e(__('messages.debit')) ?></th><th class="r"><?= e(__('messages.credit')) ?></th><th class="r"><?= e(__('messages.balance')) ?></th></tr></thead>
<tbody>
<?php foreach ($statement['rows'] as $row): ?>
<tr>
<td><?= $row['date'] ? e(\Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y')) : '' ?></td>
<td><?= e($row['kind'] === 'opening' ? __('messages.opening') : $row['label']) ?></td>
<td class="r"><?= $row['debit_paise'] ? e(Money::inr($row['debit_paise'])) : '' ?></td>
<td class="r"><?= $row['credit_paise'] ? e(Money::inr($row['credit_paise'])) : '' ?></td>
<td class="r"><?= e(Money::inr($row['balance_paise'])) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>

<table style="width:50%;margin-left:50%;margin-top:8px" class="plain">
<tr><td><b><?= e(__('messages.closing')) ?></b></td><td class="r"><b class="<?= $closing > 0 ? 'bad' : '' ?>"><?= e(Money::inr($closing)) ?></b></td></tr>
<?php if ($advance > 0): ?><tr><td><?= e(__('messages.advance')) ?></td><td class="r"><?= e(Money::inr($advance)) ?></td></tr><?php endif; ?>
</table>

<!-- Branding footer -->
<footer class="footer-brand" style="padding:6px 12px;text-align:center;font-size:7pt;color:#667085;border-top:1px solid #ccc;margin-top:6px">
<p style="margin:0"><?= e(__('messages.powered_by')) ?> <strong>appixen.com</strong> · <?= e(__('messages.free_trial_cta')) ?></p>
</footer>
</body></html>
