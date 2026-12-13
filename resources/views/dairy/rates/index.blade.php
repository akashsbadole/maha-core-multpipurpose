@extends('layouts.app')
@section('title', __('dairy.rates_title'))
@section('content')
<h1>{{ __('dairy.rates_title') }}</h1>
<div class="card">
<h2>{{ __('dairy.add_chart') }}</h2>
<form method="post" action="{{ route('dairy.rates.store') }}">
@csrf
<div class="row">
<div><label for="effective_from">{{ __('dairy.effective_from') }}</label><input id="effective_from" type="date" name="effective_from" required></div>
<div><label for="label">{{ __('dairy.label') }}</label><input id="label" name="label" maxlength="120"></div>
</div>
@for ($i = 0; $i < 3; $i++)
<div class="row">
<div><label>{{ __('dairy.fat_min') }}<input type="number" step="0.01" min="0" name="lines[{{ $i }}][fat_min]"></label></div>
<div><label>{{ __('dairy.fat_max') }}<input type="number" step="0.01" min="0" name="lines[{{ $i }}][fat_max]"></label></div>
<div><label>{{ __('dairy.snf_min') }}<input type="number" step="0.01" min="0" name="lines[{{ $i }}][snf_min]"></label></div>
<div><label>{{ __('dairy.snf_max') }}<input type="number" step="0.01" min="0" name="lines[{{ $i }}][snf_max]"></label></div>
<div><label>{{ __('dairy.rate') }}<input type="number" step="0.01" min="0" name="lines[{{ $i }}][rate]"></label></div>
</div>
@endfor
<div class="actions"><button class="btn">{{ __('dairy.add_chart') }}</button></div>
</form>
</div>

@foreach ($charts as $chart)
<div class="card">
<h2>{{ $chart->label ?: __('dairy.rates_title') }} — {{ $chart->effective_from?->format('d/m/Y') }}</h2>
<div class="table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.fat') }}</th><th scope="col">{{ __('dairy.snf') }}</th><th scope="col" class="right">{{ __('dairy.rate') }}</th></tr></thead>
<tbody>
@foreach ($chart->lines as $l)<tr><td>{{ rtrim(rtrim((string)$l->fat_min,'0'),'.') }} – {{ rtrim(rtrim((string)$l->fat_max,'0'),'.') }}</td><td>{{ $l->snf_min !== null ? rtrim(rtrim((string)$l->snf_min,'0'),'.').' – '.rtrim(rtrim((string)$l->snf_max,'0'),'.') : '—' }}</td><td class="right">@inr((int)$l->rate_paise_per_litre)</td></tr>@endforeach
</tbody></table></div>
<form method="post" action="{{ route('dairy.rates.destroy', $chart) }}" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
</div>
@endforeach
{{ $charts->links() }}
@endsection
