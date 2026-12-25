@extends('layouts.app')
@section('title', $invoice->number)
@section('content')
@php
    $u = auth()->user();
    $canCreateInvoice = $u?->hasPermission('invoices.create');
    $canEditInvoice = $u?->hasPermission('invoices.edit');
    $canVoidInvoice = $u?->hasPermission('invoices.void');
    $canSharePdf = $u?->hasPermission('pdf.share');
    $canManageSettings = $u?->hasPermission('settings.manage');
    $missingBiz = app(\App\Tenancy\TenantContext::class)->get()?->missingInvoiceProfileFields() ?? [];
@endphp
@if (!empty($missingBiz) && $canManageSettings)
    <div class="alert alert-warning no-print" style="margin-bottom:1rem">
        Business profile incomplete ({{ implode(', ', $missingBiz) }}). <a href="{{ route('settings.edit') }}">Update settings</a> before sharing invoices.
    </div>
@endif
@if($invoice->isEstimate())
<div class="card no-print" style="margin-bottom:1rem;border-color:#bfdbfe;background:#eff6ff">
    <strong>{{ $invoice->documentTypeLabel() }}</strong>
    <span class="muted">— this is not a tax invoice.</span>
    @if($invoice->converted_to_id)
        <span>Converted to <a href="{{ route('invoices.show', $invoice->converted_to_id) }}">invoice #{{ $invoice->converted_to_id }}</a>.</span>
    @elseif ($canCreateInvoice)
        <form method="post" action="{{ route('invoices.convert', $invoice) }}" style="display:inline;margin-left:.5rem">
            @csrf
            <button class="btn" type="submit">Convert to Invoice</button>
        </form>
    @endif
</div>
@endif

<div class="actions no-print">
    <button class="btn" onclick="window.print()">{{ __('messages.print') }}</button>
    @if ($canSharePdf)
    <a class="btn secondary" href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer">{{ __('messages.download_pdf') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></a>
    @if ($invoice->party->phone)
        <form method="post" action="{{ route('invoices.share', $invoice) }}" target="_blank" style="display:inline">@csrf<button class="btn wa">{{ __('messages.share_bill') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button></form>
    @endif
    <form method="post" action="{{ route('invoices.email', $invoice) }}" style="display:inline">@csrf<button class="btn secondary" type="submit">Email draft</button></form>
    <button class="btn secondary" type="button" onclick="navigator.clipboard?.writeText(@js($signedShareUrl ?? '')).then(()=>this.textContent='Link copied').catch(()=>prompt('Copy link', @js($signedShareUrl ?? '')))" title="Copies 7-day signed invoice link">Copy share link</button>
    @endif
    <a class="btn secondary" href="{{ route('parties.show', $invoice->party) }}">{{ $invoice->party->name }}</a>
    @if ($invoice->status !== 'void' && $canEditInvoice)
        <a class="btn secondary" href="{{ route('invoices.edit', $invoice) }}">{{ __('messages.edit_invoice') }}</a>
    @endif
    @if ($invoice->status !== 'void' && $invoice->paid_paise === 0 && $canVoidInvoice)
        <form method="post" action="{{ route('invoices.void', $invoice) }}" onsubmit="return confirm(@js(__('messages.void_confirm')))">
            @csrf
            <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)">{{ __('messages.void') }}</button>
        </form>
    @endif
</div>

@if ($canSharePdf)
<div class="card no-print" style="margin-bottom:1rem">
    <h2 style="margin-top:0">Send invoice by email</h2>
    <form method="post" action="{{ route('invoices.send-email', $invoice) }}" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
        @csrf
        <div style="min-width:260px">
            <label for="send_email">Customer email</label>
            <input id="send_email" type="email" name="email" value="{{ old('email', $invoice->party->email) }}" placeholder="customer@example.com">
        </div>
        <button class="btn" type="submit">Send invoice email</button>
    </form>
    <p class="muted" style="margin:.5rem 0 0">Sends a real email with a signed PDF link (7 days). Requires mail to be configured.</p>
    @if (!empty($deliveries) && $deliveries->count())
        <div class="table-scroll" style="margin-top:.75rem">
            <table>
                <thead><tr><th>Time</th><th>Channel</th><th>Recipient</th><th>Status</th><th>Error</th></tr></thead>
                <tbody>
                @foreach ($deliveries as $d)
                    <tr>
                        <td>{{ $d->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $d->channel }}</td>
                        <td>{{ $d->recipient }}</td>
                        <td>{{ ucfirst($d->status) }} @if($d->sent_at) ({{ $d->sent_at->format('d/m/Y H:i') }}) @endif</td>
                        <td class="muted">{{ $d->error ?: '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endif

@if (filled($tenant->upi_id ?? null) && $invoice->status !== 'void' && $invoice->duePaise() > 0)
    @php
        $upiName = rawurlencode($tenant->name ?? 'Business');
        $upiAmt = number_format($invoice->duePaise() / 100, 2, '.', '');
        $upiNote = rawurlencode('Invoice '.$invoice->number);
        $upiUri = 'upi://pay?pa='.rawurlencode($tenant->upi_id).'&pn='.$upiName.'&am='.$upiAmt.'&cu=INR&tn='.$upiNote;
        $upiQr = \App\Support\QrCode::svgDataUri($upiUri, 180);
    @endphp
    <div class="card no-print" style="margin-bottom:1rem;display:flex;gap:1rem;align-items:flex-start;flex-wrap:wrap">
        <div>
            <h2 style="margin:0 0 .25rem">Pay by UPI</h2>
            <p class="muted" style="margin:0 0 .5rem">Scan QR or use the UPI link. Amount: ₹{{ \App\Support\Money::fromPaise($invoice->duePaise()) }}</p>
            <p style="margin:0 0 .5rem"><strong>UPI ID:</strong> {{ $tenant->upi_id }}</p>
            <a class="btn secondary" href="{{ $upiUri }}">Open UPI app</a>
        </div>
        @if ($upiQr)
            <img src="{{ $upiQr }}" alt="UPI QR code" width="180" height="180" style="border:1px solid #e5e7eb;border-radius:8px;background:#fff">
        @endif
    </div>
@endif

<div class="card">
    @php
        $allowedThemes = ['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'];
        $theme = $invoice->theme ?? ($tenant->business_type === 'driving_school' ? 'driving-school' : 'default');
        if (! in_array($theme, $allowedThemes, true)) {
            $theme = $tenant->business_type === 'driving_school' ? 'driving-school' : 'default';
        }
        $labels = \App\Support\InvoiceThemeConfig::all($tenant, $theme);
        if (filled($tenant?->bank_details)) $labels['bank_details'] = $tenant->bank_details;
        if (filled($tenant?->signatory_name)) $labels['signatory_name'] = $tenant->signatory_name;
        $amountInWords = filled($labels['amount_in_words'] ?? null)
            ? $labels['amount_in_words']
            : \App\Support\Money::inWords((int) $invoice->total_paise);
    @endphp
    @include('invoices.themes.' . $theme, ['invoice' => $invoice, 'tenant' => $tenant, 'labels' => $labels, 'amountInWords' => $amountInWords, 'pdf' => false])
</div>

<div class="card no-print" style="margin-top:1rem">
    <h2 style="margin-top:0">Attachments</h2>
    @if ($canEditInvoice)
    <form method="post" action="{{ route('invoices.attachments.store', $invoice) }}" enctype="multipart/form-data" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:end;margin-bottom:.75rem">
        @csrf
        <div>
            <label for="invoice_attachment">File (PDF/image/doc, max 5MB)</label>
            <input id="invoice_attachment" type="file" name="attachment" required>
        </div>
        <button class="btn secondary" type="submit">Upload</button>
    </form>
    @endif
    @if ($invoice->attachments->count())
        <div class="table-scroll">
            <table>
                <thead><tr><th>File</th><th>Size</th><th>Uploaded</th><th></th></tr></thead>
                <tbody>
                @foreach ($invoice->attachments as $att)
                    <tr>
                        <td><a href="{{ route('invoices.attachments.download', $att) }}">{{ $att->original_name }}</a></td>
                        <td>{{ number_format($att->size / 1024, 1) }} KB</td>
                        <td>{{ $att->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="right">
                            @if ($canEditInvoice)
                            <form method="post" action="{{ route('invoices.attachments.destroy', $att) }}" style="display:inline" onsubmit="return confirm('Delete attachment?')">
                                @csrf @method('DELETE')
                                <button class="btn secondary" type="submit" style="color:#b42318">Delete</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="muted" style="margin:0">No attachments.</p>
    @endif
</div>

@if ($invoice->status !== 'void')
<div class="card no-print">
    <h2>{{ __('messages.credit_notes') }}</h2>
    @forelse ($invoice->creditNotes as $note)
        <p><strong>{{ $note->number }}</strong>A· {{ $note->issue_date->format('d/m/Y') }}A· @inr((int) $note->amount_paise)A· {{ ucfirst($note->status ?? 'issued') }}A· {{ $note->reason }}
        @if ($canSharePdf)
        <a href="{{ route('credit-notes.pdf', $note) }}" target="_blank" rel="noopener noreferrer">{{ __('messages.download_pdf') }}</a>
        @endif
        </p>
    @empty
        <p class="muted">{{ __('messages.nothing_yet') }}</p>
    @endforelse
    @if ($invoice->duePaise() > 0 && $canEditInvoice)
    <form method="post" action="{{ route('invoices.credit-notes.store', $invoice) }}">
        @csrf
        <div class="row">
            <div><label for="cn_amount">{{ __('messages.credit_note_amount') }}</label><input id="cn_amount" type="number" step="0.01" min="0.01" name="amount" required></div>
            <div><label for="cn_date">{{ __('messages.issue_date') }}</label><input id="cn_date" type="date" name="issue_date" required value="{{ today()->toDateString() }}"></div>
            <div><label for="cn_reason">{{ __('messages.credit_note_reason') }}</label><input id="cn_reason" name="reason" maxlength="255"></div>
        </div>
        <div class="actions"><button class="btn secondary">{{ __('messages.credit_note_create') }}</button></div>
    </form>
    @endif
</div>
@endif
@endsection

