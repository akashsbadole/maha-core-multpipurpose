<?php
/** @var \App\Models\Tenant $tenant @var \App\Transport\Models\Lr $lr @var ?\App\Transport\Models\Vehicle $vehicle @var ?\App\Transport\Models\Driver $driver */
use App\Support\Money;
$qty = fn ($q) => rtrim(rtrim((string) $q, '0'), '.');
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8">
<style>
body{font-family:mukta;font-size:10.5pt;color:#1d2430}
h1{font-size:16pt;margin:0}h2{font-size:12pt;margin:0 0 3px}
table{width:100%;border-collapse:collapse}
th,td{padding:5px 4px;border-bottom:1px solid #ccc;text-align:left;vertical-align:top}
th{font-size:8.5pt;color:#555}
.r{text-align:right}.muted{color:#667085}.plain td{border:0;padding:2px 4px}
</style></head><body>
<table class="plain"><tr>
<td style="width:60%"><h1><?= e($tenant->name) ?></h1>
<div class="muted"><?= $tenant->address ? e($tenant->address) . '<br>' : '' ?><?= $tenant->phone ? '+' . e($tenant->phone) : '' ?></div></td>
<td class="r"><h2><?= e(__('transport.lr_print_title')) ?></h2>
<b><?= e($lr->number) ?></b><br><?= e(__('transport.lr_date')) ?>: <?= e($lr->lr_date->format('d/m/Y')) ?>
<?php if ($lr->trip?->vehicle): ?><br><?= e(__('transport.lr_vehicle')) ?>: <?= e($lr->trip->vehicle->registration) ?><?php endif; ?>
<?php if ($lr->trip?->driver): ?><br><?= e(__('transport.lr_driver')) ?>: <?= e($lr->trip->driver->name) ?><?php endif; ?>
</td></tr></table>

<table>
<tr><th><?= e(__('transport.consignor')) ?></th><td><?= e($lr->consignorParty?->name ?? '') ?><?= $lr->consignorParty?->phone ? '<br>+' . e($lr->consignorParty->phone) : '' ?></td></tr>
<tr><th><?= e(__('transport.consignee')) ?></th><td><?= e($lr->consignee_name) ?><?= $lr->consigneeParty?->phone ? '<br>+' . e($lr->consigneeParty->phone) : '' ?></td></tr>
<tr><th><?= e(__('transport.from_place')) ?> → <?= e(__('transport.to_place')) ?></th><td><?= e($lr->from_place) ?> → <?= e($lr->to_place) ?></td></tr>
<tr><th><?= e(__('transport.goods_desc')) ?></th><td><?= e($lr->goods_desc) ?></td></tr>
<tr><th><?= e(__('transport.packages')) ?></th><td><?= e($lr->packages) ?></td></tr>
<tr><th><?= e(__('transport.weight_kg')) ?></th><td><?= e($qty($lr->weight_kg)) ?></td></tr>
<tr><th><?= e(__('transport.freight_type')) ?></th><td><?= e(__('transport.freight_'.$lr->freight_type)) ?></td></tr>
</table>

<table style="width:45%;margin-left:55%;margin-top:8px" class="plain">
<tr><td><?= e(__('transport.freight_amount')) ?></td><td class="r"><?= e(Money::inr($lr->freight_paise)) ?></td></tr>
<tr><td><?= e(__('transport.loading_amount')) ?></td><td class="r"><?= e(Money::inr($lr->loading_paise)) ?></td></tr>
<tr><td><?= e(__('transport.detention_amount')) ?></td><td class="r"><?= e(Money::inr($lr->detention_paise)) ?></td></tr>
<tr><td><b><?= e(__('transport.total')) ?></b></td><td class="r"><b><?= e(Money::inr($lr->totalPaise())) ?></b></td></tr>
</table>
</body></html>
