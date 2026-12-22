<?php
/** @var Tenant $tenant @var \App\Models\Invoice $invoice @var string $theme */
use App\Models\Tenant;
use App\Support\IndianStates;
use App\Support\InvoiceAssets;
use App\Support\InvoiceThemeConfig;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;

$theme = $theme ?? 'composition';
$qty = fn ($q) => rtrim(rtrim((string) $q, '0'), '.');
$labels = InvoiceThemeConfig::all($tenant ?? null, $theme);
$amountInWords = filled($labels['amount_in_words'] ?? null)
    ? $labels['amount_in_words']
    : Money::inWords((int) $invoice->total_paise);
$inr = fn (int $paise) => Money::inr($paise);
$inr1 = fn (int $paise) => Money::inr1($paise);
$logoPath = filled($tenant->logo) ? Storage::url($tenant->logo) : null;
$stampSrc = InvoiceAssets::imageSrc($tenant?->stamp_image, true);
$signatureSrc = InvoiceAssets::imageSrc($tenant?->signature_image, true);
$base = 'table{width:100%;border-collapse:collapse}th,td{padding:4px 6px;border-bottom:1px solid #bbb;text-align:left;vertical-align:top;font-size:8pt}th{background:#1B2D4F;color:#fff;font-size:8pt;text-transform:uppercase}.r{text-align:right}.muted{color:#667085;font-size:8pt}.plain td{border:0;padding:2px 4px}.bad{color:#c92a2a}.center{text-align:center}';
$css = 'body{font-family:mukta,sans-serif;font-size:9pt;color:#1B1B1E}@page{margin:10mm 10mm 12mm 10mm}h1{font-size:15pt;margin:0;color:#031839}h2{font-size:10pt;margin:0 0 3px;color:#031839}.doc-type{font-weight:700;text-transform:uppercase;font-size:11pt;color:#fff}.doc-gstin{font-weight:500;font-size:11pt;color:#fff}.banner{background:#FFEDE3;color:#4D2600;padding:4px 12px;border-bottom:1px solid #C5C6CF;text-align:center;margin:0;font-weight:600;font-size:9pt;text-transform:uppercase}.brand{padding:8px 12px;}.brand-table{width:100%;}.brand-name{font-size:17pt;font-weight:700;color:#031839;margin:0}.brand-sub{font-size:9pt;color:#44474E;margin:2px 0}.brand-loc{font-size:9pt;color:#1B1B1E;margin:2px 0}.contact-label{font-weight:600;color:#44474E;font-size:9pt}.info-section{border-bottom:1px solid #C5C6CF;padding:6px 12px}.info-table{width:100%;}.info-card{padding:6px 0;vertical-align:top}.info-title{font-weight:700;color:#031839;text-transform:uppercase;font-size:9pt;margin:0 0 4px 0}.info-name{font-size:10pt;font-weight:600;color:#1B1B1E;margin:0 0 2px 0}.info-text{font-size:9pt;color:#44474E;margin:0 0 2px 0}.info-label{font-weight:600;color:#44474E;font-size:9pt}.summary-section{border-bottom:1px solid #C5C6CF;padding:6px 12px}.summary-title{font-weight:700;color:#031839;text-transform:uppercase;font-size:9pt;margin:0 0 6px 0}.summary-text{font-size:9pt;color:#1B1B1E;margin:0 0 2px 0}.summary-muted{color:#44474E;font-size:8pt}.summary-table{width:100%;}.summary-label{font-size:9pt;color:#44474E}.summary-value{font-weight:500;color:#1B1B1E}.summary-primary{font-weight:600;color:#031839}.footer-section{padding:6px 12px}.footer-title{font-weight:700;color:#031839;text-transform:uppercase;font-size:9pt;margin:0 0 4px 0}.footer-terms{font-size:8pt;color:#44474E;margin:0}.signatory-title{font-weight:600;color:#031839;font-size:9pt;margin:0 0 2px 0}.signatory-label{font-weight:600;color:#44474E;font-size:8pt}.signatory-line{width:100%;border-top:1px solid #C5C6CF;padding-top:4px;margin-bottom:2px}.signatory-assets{margin:4px 0 4px 0;text-align:center}.signatory-assets img{display:inline-block;vertical-align:middle;margin:0 3px;width:auto;height:auto}.signatory-stamp{max-width:68px;max-height:68px}.signatory-signature{max-width:112px;max-height:48px}';
?><!doctype html>
<html lang="<?= e(app()->getLocale()) ?>"><head><meta charset="utf-8"><style><?= $css.$base ?></style></head><body>
<!-- Document Top Bar -->
<table class="plain"><tr>
<?php $docTypeLabel = method_exists($invoice,'documentTypeLabel') ? $invoice->documentTypeLabel() : ($labels['document_type'] ?? __('messages.tax_invoice')); ?>
<td style="width:55%"><h2><?= e($docTypeLabel) ?></h2>
<div class="muted"><?= ($invoice->supplier_address ?? $tenant->address) ? e($invoice->supplier_address ?? $tenant->address).'<br>' : '' ?><?= ($invoice->supplier_phone ?? $tenant->phone) ? '+'.e($invoice->supplier_phone ?? $tenant->phone) : '' ?><?= ($invoice->supplier_gstin ?? $tenant->gstin) ? '<br>GSTIN: '.e($invoice->supplier_gstin ?? $tenant->gstin) : '' ?></div></td>
<td class="r"><?= e(__('messages.invoice_no')) ?>: <b><?= e($invoice->number) ?></b><br>
<?= e(__('messages.issue_date')) ?>: <?= e($invoice->issue_date->format('d/m/Y')) ?><br>
<?php if ($invoice->due_date) { ?><?= e(__('messages.due_date')) ?>: <?= e($invoice->due_date->format('d/m/Y')) ?><br><?php } ?>
<?php if ($invoice->status === 'void') { ?><b class="bad"><?= e(__('messages.status_void')) ?></b><?php } ?>
</td></tr></table>

<?php if (filled($labels['composition_banner'] ?? null)) { ?>
<!-- Composition Banner -->
<p class="banner"><?= e($labels['composition_banner']) ?></p>
<?php } ?>

<!-- Branding -->
<table class="brand-table"><tr>
<td style="width:64px;vertical-align:middle">
<?php if ($logoPath) { ?><img src="<?= e($logoPath) ?>" style="width:64px;height:64px;border-radius:6px;border:1px solid #D97707;object-fit:cover;display:block;margin:0 auto;" alt="Logo"><?php } else { ?><div style="width:64px;height:64px;border-radius:6px;border:1px solid #D97707;display:flex;align-items:center;justify-content:center;margin:0 auto;font-size:9pt;color:#031839;font-weight:600">S</div><?php } ?>
</td>
<td style="vertical-align:middle">
<h1 class="brand-name"><?= e($invoice->supplier_name ?? $tenant?->name) ?></h1>
<?php if (filled($labels['business_subtitle'] ?? '')) { ?><p class="brand-sub"><?= e($labels['business_subtitle']) ?></p><?php } ?>
<p class="brand-loc"><?= e($invoice->supplier_address ?? $tenant?->address) ?></p>
</td>
<td style="text-align:right;vertical-align:middle">
<p><span class="contact-label"><?= e($labels['bill_no_label'] ?? 'Bill No.:') ?></span> <b><?= e($invoice->number) ?></b></p>
<p><span class="contact-label"><?= e($labels['date_label'] ?? 'Date:') ?></span> <b><?= e($invoice->issue_date->format('d/m/Y')) ?></b></p>
<p><span class="contact-label"><?= e($labels['phone_label'] ?? 'Phone:') ?></span> <b><?= e($invoice->supplier_phone ?? $tenant?->phone ?? '—') ?></b></p>
</td>
</tr></table>

<!-- Recipient & Info -->
<section class="info-section">
<table class="info-table"><tr>
<td class="info-card" style="width:50%">
<h2 class="info-title"><?= e($labels['billed_to'] ?? 'Billed To') ?></h2>
<p class="info-name"><?= e($invoice->recipient_name ?? $invoice->party->name) ?></p>
<p class="info-text"><?= e($invoice->recipient_address ?? $invoice->party->address) ?></p>
<p><span class="info-label"><?= e($labels['phone_label'] ?? 'Phone:') ?></span> <span><?= e($invoice->recipient_phone ?? $invoice->party->phone ?? '—') ?></span></p>
</td>
<td class="info-card" style="width:50%">
<h2 class="info-title"><?= e($labels['training_details'] ?? 'Training Details') ?></h2>
<p><span class="info-label"><?= e($labels['place_of_supply_label'] ?? 'Place of Supply:') ?></span> <span><?= e(IndianStates::all()[$invoice->place_of_supply_code] ?? '—') ?> (<?= e($invoice->place_of_supply_code ?? '—') ?>)</span></p>
</td>
</tr></table>
</section>

<!-- Line Items -->
<table>
<thead><tr><th><?= e($labels['column_number'] ?? '#') ?></th><th><?= e($labels['column_description'] ?? __('messages.item_description')) ?></th><th><?= e($labels['column_sac'] ?? __('messages.hsn_sac')) ?></th><th class="r"><?= e($labels['column_qty'] ?? __('messages.qty')) ?></th><th class="r"><?= e($labels['column_unit'] ?? __('messages.unit')) ?></th><th class="r"><?= e($labels['column_mrp'] ?? __('messages.mrp')) ?></th><th class="r"><?= e($labels['column_rate'] ?? __('messages.rate')) ?></th><th class="r"><?= e(__('messages.gst_percent')) ?></th><?php if (($invoice->supply_type ?? 'intra_state') === 'inter_state') { ?><th class="r"><?= e(__('messages.igst')) ?></th><?php } else { ?><th class="r"><?= e(__('messages.cgst')) ?></th><th class="r"><?= e(__('messages.sgst')) ?></th><?php } ?><th class="r"><?= e($labels['column_net_amount'] ?? __('messages.net_amount')) ?></th><th class="r"><?= e($labels['column_unit_price'] ?? __('messages.unit_price')) ?></th><th class="r"><?= e($labels['column_amount'] ?? __('messages.total_amount')) ?></th></tr></thead>
<tbody>
<?php $itemIndex = 0;
foreach ($invoice->items as $item) {
    $itemIndex++; ?>
<tr><td class="r"><?= $itemIndex ?></td><td><?= e($item->description) ?></td><td class="r"><?= e($item->hsn_sac_code ?? '—') ?></td><td class="r"><?= e($qty($item->qty)) ?></td><td class="r"><?= e($item->unit ?? 'Nos') ?></td><td class="r"><?= e($inr1((int) ($item->mrp_paise ?? $item->rate_paise))) ?></td><td class="r"><?= e($inr1($item->rate_paise)) ?></td><td class="r"><?= e(rtrim(rtrim((string) $item->gst_rate, '0'), '.')) ?>%</td><?php if (($invoice->supply_type ?? 'intra_state') === 'inter_state') { ?><td class="r"><?= e($inr1($item->igst_paise)) ?></td><?php } else { ?><td class="r"><?= e($inr1($item->cgst_paise)) ?></td><td class="r"><?= e($inr1($item->sgst_paise)) ?></td><?php } ?><td class="r"><?= e($inr1($item->amount_paise)) ?></td><td class="r"><?= e($inr1($item->rate_paise)) ?></td><td class="r"><?= e($inr1($item->amount_paise + $item->tax_paise)) ?></td></tr>
<?php } ?>
<?php if (! empty($invoice->creditNotes)) {
    foreach ($invoice->creditNotes as $note) { ?>
<tr><td></td><td><?= e(__('messages.credit_note_row', ['number' => $note->number, 'reason' => $note->reason ?? ''])) ?></td><td class="r"></td><td class="r"></td><td class="r"></td><td class="r"></td><td class="r"></td><td class="r"></td><?php if (($invoice->supply_type ?? 'intra_state') === 'inter_state') { ?><td class="r"></td><?php } else { ?><td class="r"></td><td class="r"></td><?php } ?><td class="r"><?= e($inr1(-((int) $note->amount_paise))) ?></td><td class="r"></td><td class="r"><?= e($inr1(-((int) $note->amount_paise))) ?></td></tr>
<?php }
    } ?>
<tr class="plain"><td colspan="4" class="r"><b><?= e($labels['total_value_label'] ?? __('messages.total')) ?></b></td><td class="r"></td><td class="r"></td><td class="r"><b><?= e($inr1($invoice->subtotal_paise)) ?></b></td><td class="r"></td><?php if (($invoice->supply_type ?? 'intra_state') === 'inter_state') { ?><td class="r"><b><?= e($inr1($invoice->igst_paise)) ?></b></td><?php } else { ?><td class="r"><b><?= e($inr1($invoice->cgst_paise)) ?></b></td><td class="r"><b><?= e($inr1($invoice->sgst_paise)) ?></b></td><?php } ?><td class="r"><b><?= e($inr1($invoice->subtotal_paise)) ?></b></td><td class="r"></td><td class="r"><b><?= e($inr1($invoice->total_paise)) ?></b></td></tr>
</tbody></table>

<!-- Amount Summary -->
<section class="summary-section">
<table style="width:100%;border-collapse:collapse">
<tr><td style="width:100%;text-align:right;border:0;padding:0">
<table style="width:auto;border-collapse:collapse">
<tr><td style="text-align:right" colspan="2"><?= e($labels['amount_in_words_label'] ?? 'Amount in Words') ?> <?= e($amountInWords) ?></td></tr>
<tr><td style="text-align:right" colspan="2"><?= e($labels['payment_mode_label'] ?? 'Payment Mode:') ?> <?= e($labels['payment_mode_value'] ?? 'Cash Payment') ?></td></tr>
<tr><td style="text-align:right"><?= e(__('messages.subtotal')) ?></td><td style="text-align:right"><?= e($inr($invoice->subtotal_paise)) ?></td></tr>
<?php if (($invoice->tax_paise ?? 0) > 0) { ?><tr><td style="text-align:right"><?= e(($invoice->supply_type ?? 'intra_state') === 'inter_state' ? __('messages.igst') : __('messages.tax')) ?></td><td style="text-align:right"><?= e($inr($invoice->tax_paise)) ?></td></tr><?php } ?>
<tr><td style="text-align:right"><?= e($labels['total_amount_label'] ?? 'Total Amount') ?></td><td style="text-align:right"><?= e($inr($invoice->total_paise)) ?></td></tr>
<tr><td style="text-align:right"><?= e($labels['received_label'] ?? 'Received') ?></td><td style="text-align:right"><?= e($inr($invoice->paid_paise)) ?></td></tr>
<tr><td style="text-align:right"><?= e($labels['balance_due_label'] ?? 'Balance Due') ?></td><td style="text-align:right"><b><?= e($inr($invoice->status === 'void' ? 0 : $invoice->duePaise())) ?></b></td></tr>
</table>
</td></tr>
</table>
</section>


<!-- Footer -->
<footer class="footer-section">
<table width="100%"><tr>
<td style="width:66%;vertical-align:top">
<h3 class="footer-title"><?= e($labels['terms_title'] ?? 'Terms &amp; Conditions') ?></h3>
<?php
    $terms = $labels['terms_body'] ?? 'Fees are non-refundable and non-adjustable.';
$termsArr = preg_split('/(?<=[.!?])\s+/', trim($terms)) ?: [];
$count = count($termsArr);
?>
<ol class="terms-list">
<?php for ($i = 0; $i < $count; $i++) { ?>
<li><?= e($termsArr[$i]) ?></li>
<?php } ?>
</ol>
<?php $upi = $tenant->upi_id ?? null; $bank = $tenant->bank_details ?? ($labels['bank_details'] ?? null); ?>
<?php if (filled($bank) || filled($upi)): ?>
<div style="margin-top:6px;font-size:8pt;color:#1B1B1E">
    <?php if (filled($bank)): ?><div><span style="font-weight:700;color:#031839">Bank/Payment:</span> <?= nl2br(e($bank)) ?></div><?php endif; ?>
    <?php if (filled($upi)): ?><div><span style="font-weight:700;color:#031839">UPI ID:</span> <?= e($upi) ?><?php if (($invoice->status ?? '') !== 'void' && ($invoice->duePaise() ?? 0) > 0): ?> | <span style="color:#44474E">Pay: upi://pay?pa=<?= e(rawurlencode($upi)) ?>&amp;am=<?= e(number_format($invoice->duePaise()/100,2,'.','')) ?>&amp;cu=INR&amp;tn=<?= e(rawurlencode('Invoice '.$invoice->number)) ?></span><?php endif; ?></div><?php endif; ?>
</div>
<?php endif; ?>
</td>
<td style="width:34%;vertical-align:top;text-align:center">
<p class="signatory-title"><?= e($labels['signatory_prefix'] ?? 'For') ?> <?= e($invoice->supplier_name ?? $tenant?->name) ?></p>
<?php $legacySignatoryName = filled($labels['signatory_name'] ?? null) ? $labels['signatory_name'] : ($tenant->signatory_name ?? null); ?>
<?php if (filled($legacySignatoryName)): ?><p class="signatory-label" style="margin:0 0 4px 0"><?= e($legacySignatoryName) ?></p><?php endif; ?>
<?php if ($stampSrc || $signatureSrc): ?>
<div class="signatory-assets">
    <?php if ($stampSrc): ?><img src="<?= e($stampSrc) ?>" class="signatory-stamp" alt="Company stamp"><?php endif; ?>
    <?php if ($signatureSrc): ?><img src="<?= e($signatureSrc) ?>" class="signatory-signature" alt="Authorised signature"><?php endif; ?>
</div>
<?php endif; ?>
<div class="signatory-line"></div>
<p class="signatory-label"><?= e($labels['signatory_label'] ?? 'Authorised Signatory') ?></p>
</td>
</tr></table>
</footer>

<!-- Branding footer -->
<footer class="footer-brand" style="padding:6px 12px;text-align:center;font-size:7pt;color:#667085;border-top:1px solid #C5C6CF;margin-top:6px">
<p style="margin:0"><?= e(__('messages.powered_by')) ?> <strong>appixen.com</strong> · <?= e(__('messages.free_trial_cta')) ?></p>
</footer>
</body></html>
