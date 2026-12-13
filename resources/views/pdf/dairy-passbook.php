<?php
/** @var \App\Models\Tenant $tenant @var \App\Models\Party $farmer @var array $entries */
use App\Support\Money;
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8">
<style>
body{font-family:mukta;font-size:10.5pt;color:#1d2430}
h1{font-size:15pt;margin:0}h2{font-size:12pt;margin:0 0 3px}
table{width:100%;border-collapse:collapse}
th,td{padding:5px 4px;border-bottom:1px solid #ccc;text-align:left;vertical-align:top}
th{font-size:8.5pt;color:#555}
.r{text-align:right}.muted{color:#667085}
</style></head><body>
<h1><?= e($tenant->name) ?></h1>
<p><b><?= e(__('dairy.passbook_title')) ?></b> — <?= e($farmer->name) ?><br>
<span class="muted"><?= e($from) ?> → <?= e($to) ?></span></p>
<table>
<thead><tr><th><?= e(__('dairy.on_date')) ?></th><th><?= e(__('dairy.passbook_title')) ?></th><th class="r"><?= e(__('dairy.credit')) ?></th><th class="r"><?= e(__('dairy.debit')) ?></th><th class="r"><?= e(__('dairy.balance')) ?></th></tr></thead>
<tbody>
<?php foreach ($entries as $e): ?>
<tr><td><?= e(\Illuminate\Support\Carbon::parse($e['date'])->format('d/m/Y')) ?></td><td><?= e($e['label']) ?></td><td class="r"><?= e(Money::inr((int) $e['credit_paise'])) ?></td><td class="r"><?= e(Money::inr((int) $e['debit_paise'])) ?></td><td class="r"><?= e(Money::inr((int) $e['balance_paise'])) ?></td></tr>
<?php endforeach; ?>
<tr><td colspan="4"><b><?= e(__('dairy.balance')) ?></b></td><td class="r"><b><?= e(Money::inr((int) $totalPaise)) ?></b></td></tr>
</tbody></table>
</body></html>
