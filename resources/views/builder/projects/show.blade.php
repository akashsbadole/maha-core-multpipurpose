@extends('layouts.app')
@section('title', $project->name)
@section('content')
<h1>{{ $project->name }}</h1>
<p class="muted">{{ $project->client?->name }} · {{ __('builder.contract') }} @inr((int)$project->contract_paise) · <strong>{{ __('builder.margin') }} @inr((int)$summary['margin_paise'])</strong></p>
<p class="muted">{{ __('builder.deferred_notice') }}</p>

<div class="card">
<h2>{{ __('builder.budgets') }} — {{ __('builder.actual') }}</h2>
<div class="table-scroll"><table>
<thead><tr><th scope="col">{{ __('builder.head_material') === 'Material' ? '' : '' }}{{ __('builder.budgets') }}</th><th scope="col" class="right">{{ __('builder.budget') }}</th><th scope="col" class="right">{{ __('builder.actual') }}</th><th scope="col" class="right">{{ __('builder.variance') }}</th></tr></thead>
<tbody>
@foreach ($summary['rows'] as $row)<tr><td>{{ __('builder.head_'.$row['head']) }}</td><td class="right">@inr((int)$row['budget_paise'])</td><td class="right">@inr((int)$row['actual_paise'])</td><td class="right">@inr((int)$row['variance_paise'])</td></tr>@endforeach
</tbody></table></div>
<form method="post" action="{{ route('builder.projects.budgets', $project) }}">
@csrf
<div class="row">
@foreach (\App\Builder\Models\Project::HEADS as $head)
<div><label>{{ __('builder.head_'.$head) }}<input type="number" step="0.01" min="0" name="budgets[{{ $head }}]" value="{{ \App\Support\Money::rupees((int)($project->budgets->firstWhere('head', $head)?->budget_paise ?? 0)) }}"></label></div>
@endforeach
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.save') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('builder.expenses') }}</h2>
@forelse ($project->expenses as $e)
<p>{{ __('builder.head_'.$e->head) }} — {{ $e->label }} · @inr((int)$e->amount_paise) · {{ $e->vendor?->name ?? '—' }} · {{ $e->isPaid() ? __('builder.paid_status') : __('builder.unpaid_status') }}
@if ($e->bill_photo_path) <a href="{{ route('builder.files.show', $e->bill_photo_path) }}" target="_blank" rel="noopener">{{ __('builder.view_photo') }}</a> @endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse

<form method="post" enctype="multipart/form-data" action="{{ route('builder.projects.expenses.store', $project) }}">
@csrf
<div class="row">
<div><label for="head">{{ __('builder.budgets') }}</label><select id="head" name="head">@foreach (\App\Builder\Models\Project::HEADS as $h)<option value="{{ $h }}">{{ __('builder.head_'.$h) }}</option>@endforeach</select></div>
<div><label for="vendor_party_id">{{ __('builder.vendor') }}</label><select id="vendor_party_id" name="vendor_party_id"><option value="">{{ __('builder.vendor_none') }}</option>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="label">{{ __('builder.label') }}</label><input id="label" name="label" required maxlength="255"></div>
<div><label for="amount">{{ __('builder.amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="spent_on">{{ __('builder.spent_on') }}</label><input id="spent_on" type="date" name="spent_on" required value="{{ today()->toDateString() }}"></div>
<div><label for="paid_now">{{ __('builder.paid_now') }}</label><input id="paid_now" type="number" step="0.01" min="0" name="paid_now"></div>
<div><label for="method">{{ __('builder.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="bill_photo">{{ __('builder.bill_photo') }}</label><input id="bill_photo" type="file" name="bill_photo" accept="image/*,.pdf"></div>
</div>
<div class="actions"><button class="btn">{{ __('builder.add_expense') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('builder.milestones') }}</h2>
@forelse ($project->milestones as $ms)
<p>{{ $ms->label }} — @inr((int)$ms->amount_paise) · {{ $ms->due_on?->format('d/m/Y') ?? '—' }}
@if ($ms->invoice) <a href="{{ route('invoices.show', $ms->invoice) }}">{{ $ms->invoice->number }}</a> · {{ __('builder.due') }} <span class="bad">@inr($ms->invoice->duePaise())</span>
@else
<form method="post" action="{{ route('builder.projects.milestones.invoice', [$project, $ms]) }}" style="display:inline-flex;gap:.3rem">@csrf<input type="date" name="issue_date" required value="{{ today()->toDateString() }}" aria-label="{{ __('dairy.issue_date') }}"><button class="btn secondary">{{ __('builder.make_invoice') }}</button></form>
@endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('builder.projects.milestones.store', $project) }}">
@csrf
<div class="row">
<div><label for="mlabel">{{ __('builder.label') }}</label><input id="mlabel" name="label" required maxlength="255"></div>
<div><label for="mamount">{{ __('builder.amount') }}</label><input id="mamount" type="number" step="0.01" min="0" name="amount" required></div>
<div><label for="due_on">{{ __('builder.due_on') }}</label><input id="due_on" type="date" name="due_on"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('builder.add_milestone') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('builder.stock_title') }}</h2>
<p>@foreach ($summary['stock'] as $item => $qty){{ $item }}: {{ rtrim(rtrim(number_format($qty,3,'.',''),'0'),'.') }} · @endforeach</p>
<form method="post" action="{{ route('builder.projects.stock.store', $project) }}">
@csrf
<div class="row">
<div><label for="item_name">{{ __('builder.item_name') }}</label><input id="item_name" name="item_name" required maxlength="120"></div>
<div><label for="direction">{{ __('builder.stock_title') }}</label><select id="direction" name="direction"><option value="in">{{ __('builder.direction_in') }}</option><option value="out">{{ __('builder.direction_out') }}</option></select></div>
<div><label for="qty">{{ __('builder.qty') }}</label><input id="qty" type="number" step="0.001" min="0.001" name="qty" required></div>
<div><label for="unit">{{ __('builder.unit') }}</label><input id="unit" name="unit" maxlength="30"></div>
<div><label for="on_date">{{ __('builder.date') }}</label><input id="on_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.save') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('builder.reports_title') }}</h2>
@forelse ($project->reports as $r)
<div style="border-bottom:1px solid var(--line);padding:.4rem 0">
<p><strong>{{ $r->on_date?->format('d/m/Y') }}</strong> — {{ $r->notes }}
@foreach (($r->photo_paths ?? []) as $path) <a href="{{ route('builder.files.show', $path) }}" target="_blank" rel="noopener">{{ __('builder.photos') }}</a> @endforeach
@php($link = $reportLinks[$r->id] ?? null) @if ($link) <a class="btn wa" href="{{ $link }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a> @endif</p>
</div>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse

<form method="post" enctype="multipart/form-data" action="{{ route('builder.projects.reports.store', $project) }}">
@csrf
<div class="row">
<div><label for="ron_date">{{ __('builder.date') }}</label><input id="ron_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="photos">{{ __('builder.photos') }}</label><input id="photos" type="file" name="photos[]" multiple accept="image/*,.pdf"></div>
</div>
<label for="notes">{{ __('builder.notes') }}</label>
<textarea id="notes" name="notes" rows="3"></textarea>
<div class="actions"><button class="btn">{{ __('builder.add_report') }}</button></div>
</form>
</div>
@endsection
