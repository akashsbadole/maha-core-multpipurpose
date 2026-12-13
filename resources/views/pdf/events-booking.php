<?php
/** @var \App\Models\Tenant $tenant @var \App\Events\Models\Booking $booking */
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
<table style="border:0"><tr>
<td style="width:60%;border:0"><h1><?= e($tenant->name) ?></h1>
<div class="muted"><?= $tenant->address ? e($tenant->address) . '<br>' : '' ?><?= $tenant->phone ? '+' . e($tenant->phone) : '' ?></div></td>
<td class="r" style="border:0"><h2><?= e(__('events.booking_pdf')) ?></h2>
<b><?= e($booking->title) ?></b><br><?= e(__('events.stage')) ?>: <?= e(__('events.stage_' . $booking->stage)) ?></td></tr></table>

<table>
<tr><th><?= e(__('events.customer')) ?></th><td><?= e($booking->party?->name ?? '') ?><?= $booking->party?->phone ? '<br>+' . e($booking->party->phone) : '' ?></td></tr>
<tr><th><?= e(__('events.resource_name')) ?></th><td><?= e($booking->resource?->name ?? '') ?></td></tr>
<tr><th><?= e(__('events.date_from')) ?> – <?= e(__('events.date_to')) ?></th><td><?= e($booking->date_from->format('d/m/Y')) ?> – <?= e($booking->date_to->format('d/m/Y')) ?></td></tr>
<tr><th><?= e(__('events.slot')) ?></th><td><?= e(__('events.slot_' . $booking->slot)) ?></td></tr>
<tr><th><?= e(__('events.event_kind')) ?></th><td><?= e($booking->event_kind ?? '') ?></td></tr>
<tr><th><?= e(__('events.deposit')) ?></th><td><?= e(Money::inr((int) $booking->deposit_paise)) ?> (<?= e(__('events.deposit_received')) ?>: <?= e(Money::inr((int) $booking->deposit_received_paise)) ?>)</td></tr>
</table>

<?php if ($booking->quote): ?>
<h2 style="margin-top:10px"><?= e(__('events.quotes')) ?> #<?= e($booking->quote->id) ?></h2>
<table>
<thead><tr><th><?= e(__('tailor.item_desc')) ?></th><th class="r"><?= e(__('photographer.quote_qty')) ?></th><th class="r"><?= e(__('photographer.quote_rate')) ?></th><th class="r">GST%</th></tr></thead>
<tbody>
<?php foreach ($booking->quote->lines as $l): ?>
<tr><td><?= e($l->description) ?></td><td class="r"><?= e(rtrim(rtrim((string) $l->qty, '0'), '.')) ?></td><td class="r"><?= e(Money::inr((int) $l->rate_paise)) ?></td><td class="r"><?= e(rtrim(rtrim((string) $l->gst_rate, '0'), '.')) ?></td></tr>
<?php endforeach; ?>
<tr><td colspan="3"><b><?= e(__('photographer.total')) ?></b></td><td class="r"><b><?= e(Money::inr($booking->quote->totalPaise())) ?></b></td></tr>
</tbody></table>
<?php endif; ?>

<?php if ($booking->schedules->isNotEmpty()): ?>
<h2 style="margin-top:10px"><?= e(__('events.schedules')) ?></h2>
<table>
<thead><tr><th><?= e(__('events.label')) ?></th><th><?= e(__('events.due_on')) ?></th><th class="r"><?= e(__('events.amount')) ?></th></tr></thead>
<tbody>
<?php foreach ($booking->schedules as $s): ?>
<tr><td><?= e($s->label ?? __('events.instalment')) ?></td><td><?= e($s->due_on->format('d/m/Y')) ?></td><td class="r"><?= e(Money::inr((int) $s->amount_paise)) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</body></html>
