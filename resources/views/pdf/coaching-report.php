<?php
/** @var \App\Models\Tenant $tenant @var array $data */
use App\Support\Money;
$student = $data['student'];
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8">
<style>
body{font-family:mukta;font-size:11pt;color:#1d2430}
h1{font-size:15pt;margin:0}h2{font-size:12pt;margin:12px 0 4px}
table{width:100%;border-collapse:collapse}
th,td{padding:5px 4px;border-bottom:1px solid #ccc;text-align:left}
th{font-size:8.5pt;color:#555}.r{text-align:right}.muted{color:#667085}
</style></head><body>
<h1><?= e($tenant->name) ?></h1>
<p><b><?= e(__('coaching.report_card')) ?></b><br>
<?= e(__('coaching.student_name')) ?>: <strong><?= e($student->name) ?></strong> · <?= e(__('coaching.class_name')) ?>: <?= e($student->class_name ?? '—') ?><br>
<span class="muted"><?= e(__('coaching.guardian')) ?>: <?= e($data['guardian']?->name ?? '') ?></span></p>

<h2><?= e(__('coaching.tests_title')) ?></h2>
<table>
<thead><tr><th><?= e(__('coaching.test_name')) ?></th><th class="r"><?= e(__('coaching.marks')) ?></th><th class="r"><?= __('coaching.max_marks') ?></th></tr></thead>
<tbody>
<?php foreach ($data['marks'] as $m): ?>
<tr><td><?= e($m->test?->name ?? '') ?></td><td class="r"><?= e(rtrim(rtrim((string) $m->marks_obtained, '0'), '.')) ?></td><td class="r"><?= e(rtrim(rtrim((string) $m->test->max_marks, '0'), '.')) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<p><?= e(__('coaching.average')) ?>: <strong><?= e($data['average_pct'] !== null ? $data['average_pct'] . '%' : '—') ?></strong> ·
<?= e(__('coaching.attendance_title')) ?>: <strong><?= e($data['attendance_pct'] !== null ? $data['attendance_pct'] . '%' : '—') ?></strong> (<?= e($data['sessions']) ?>)</p>

<h2><?= e(__('coaching.billing_title')) ?></h2>
<table>
<tr><td><?= e(__('coaching.billed')) ?></td><td class="r"><?= e(Money::inr((int) $data['billed_paise'])) ?></td></tr>
<tr><td><?= e(__('photographer.paid')) ?></td><td class="r"><?= e(Money::inr((int) $data['paid_paise'])) ?></td></tr>
<tr><td><?= e(__('photographer.due')) ?></td><td class="r"><b><?= e(Money::inr(max(0, (int) $data['billed_paise'] - (int) $data['paid_paise']))) ?></b></td></tr>
</table>
</body></html>
