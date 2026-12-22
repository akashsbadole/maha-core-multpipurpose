{{-- Signature section for legacy invoice themes (screen + print). --}}
@php
    $sigPdf = $pdf ?? false;
    $stampSrc = \App\Support\InvoiceAssets::imageSrc($tenant->stamp_image ?? null, $sigPdf);
    $signatureSrc = \App\Support\InvoiceAssets::imageSrc($tenant->signature_image ?? null, $sigPdf);
    $sigPrefix = $labels['signatory_prefix'] ?? 'For';
    $sigLabel = $labels['signatory_label'] ?? 'Authorised Signatory';
    $sigName = filled($labels['signatory_name'] ?? null) ? $labels['signatory_name'] : ($tenant->signatory_name ?? null);
@endphp
<style>
    .inv-signature-block { clear: both; margin-top: 18px; padding-top: 12px; border-top: 1px solid #e2e5e9; text-align: right; font-family: mukta, sans-serif; color: #1d2430; page-break-inside: avoid; }
    .inv-signature-block .sig-inner { display: inline-block; min-width: 190px; text-align: center; vertical-align: top; }
    .inv-signature-block .sig-title { margin: 0 0 4px 0; font-size: 12px; font-weight: 700; }
    .inv-signature-block .sig-name { margin: 0 0 4px 0; font-size: 11px; color: #667085; }
    .inv-signature-block .sig-assets { margin: 4px 0 6px 0; }
    .inv-signature-block .sig-assets img { display: inline-block; vertical-align: middle; margin: 0 4px; }
    .inv-signature-block .sig-stamp { max-width: 68px; max-height: 68px; width: auto; height: auto; }
    .inv-signature-block .sig-signature { max-width: 112px; max-height: 48px; width: auto; height: auto; }
    .inv-signature-block .sig-line { border-top: 1px solid #9aa3af; margin: 4px auto; width: 100%; }
    .inv-signature-block .sig-label { margin: 0; font-size: 11px; font-weight: 600; color: #667085; }
    @media print { .inv-signature-block { page-break-inside: avoid; } }
</style>
<div class="inv-signature-block">
    <div class="sig-inner">
        <p class="sig-title">{{ $sigPrefix }} {{ $invoice->supplier_name ?? $tenant?->name }}</p>
        @if ($sigName)
            <p class="sig-name">{{ $sigName }}</p>
        @endif
        @if ($stampSrc || $signatureSrc)
            <div class="sig-assets">
                @if ($stampSrc)
                    <img src="{{ $stampSrc }}" class="sig-stamp" alt="Company stamp">
                @endif
                @if ($signatureSrc)
                    <img src="{{ $signatureSrc }}" class="sig-signature" alt="Authorised signature">
                @endif
            </div>
        @endif
        <div class="sig-line"></div>
        <p class="sig-label">{{ $sigLabel }}</p>
    </div>
</div>
