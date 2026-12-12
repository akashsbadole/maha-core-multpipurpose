@php($p = $party ?? null)
@csrf
<label for="name">{{ __('messages.name') }}</label>
<input id="name" name="name" value="{{ old('name', $p?->name) }}" required maxlength="120">
<div class="row">
    <div>
        <label for="phone">{{ __('messages.phone') }}</label>
        <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone', $p?->phone ? substr($p->phone, 2) : '') }}">
    </div>
    <div>
        <label for="gstin">{{ __('messages.gstin') }}</label>
        <input id="gstin" name="gstin" value="{{ old('gstin', $p?->gstin) }}" maxlength="15">
    </div>
    <div>
        <label for="opening_balance">{{ __('messages.opening_balance') }}</label>
        <input id="opening_balance" name="opening_balance" type="number" step="0.01" value="{{ old('opening_balance', $p ? \App\Support\Money::rupees($p->opening_balance_paise) : '0.00') }}">
    </div>
</div>
<label for="address">{{ __('messages.address') }}</label>
<textarea id="address" name="address" rows="2" maxlength="500">{{ old('address', $p?->address) }}</textarea>
<label for="notes">{{ __('messages.notes') }}</label>
<textarea id="notes" name="notes" rows="2" maxlength="500">{{ old('notes', $p?->notes) }}</textarea>
<div class="actions">
    <button class="btn">{{ __('messages.save') }}</button>
    <a class="btn secondary" href="{{ route('parties.index') }}">{{ __('messages.cancel') }}</a>
</div>
