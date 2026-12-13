<?php
/** @var \App\Models\Tenant $tenant @var \App\Coaching\Models\Student $student */
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8">
<style>
body{font-family:mukta;font-size:13pt;color:#1d2430;text-align:center;padding-top:70px}
h1{font-size:20pt;margin:0 0 6px}
.name{font-size:20pt;font-weight:bold;margin:26px 0}
.bordered{border:3px double #555;padding:46px 30px;margin:20px}
</style></head><body>
<div class="bordered">
<h1><?= e($tenant->name) ?></h1>
<p><?= e(__('coaching.certificate')) ?></p>
<div class="name"><?= e($student->name) ?></div>
<p><?= e($line1) ?></p>
<p><?= e($line2) ?></p>
<p style="margin-top:36px"><?= e($date) ?></p>
</div>
</body></html>
