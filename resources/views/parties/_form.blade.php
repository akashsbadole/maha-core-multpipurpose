@php($p = $party ?? null)
@csrf
<label for="name">{{ __('messages.name') }}</label>
<input id="name" name="name" value="{{ old('name', $p?->name) }}" required maxlength="120" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
@error('name')<p id="name-error" class="bad" role="alert">{{ $message }}</p>@enderror
<div class="row">
    <div>
        <label for="phone">{{ __('messages.phone') }}</label>
        <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" value="{{ old('phone', $p?->phone ? substr($p->phone, 2) : '') }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
        @error('phone')<p id="phone-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="gstin">{{ __('messages.gstin') }}</label>
        <input id="gstin" name="gstin" value="{{ old('gstin', $p?->gstin) }}" maxlength="15" @error('gstin') aria-invalid="true" aria-describedby="gstin-error" @enderror>
        @error('gstin')<p id="gstin-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="state_code">{{ __('messages.state') }}</label>
        <select id="state_code" name="state_code">
            <option value="">—</option>
            @foreach ($states as $code => $state)
                <option value="{{ $code }}" @selected(old('state_code', $p?->state_code) === $code)>{{ $state }}</option>
            @endforeach
        </select>
        @error('state_code')<p class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="opening_balance">{{ __('messages.opening_balance') }}</label>
        <input id="opening_balance" name="opening_balance" type="number" step="0.01" value="{{ old('opening_balance', $p ? \App\Support\Money::rupees($p->opening_balance_paise) : '0.00') }}" @error('opening_balance') aria-invalid="true" aria-describedby="opening_balance-error" @enderror>
        @error('opening_balance')<p id="opening_balance-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
</div>
<label for="address">{{ __('messages.address') }}</label>
<textarea id="address" name="address" rows="2" maxlength="500" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ old('address', $p?->address) }}</textarea>
@error('address')<p id="address-error" class="bad" role="alert">{{ $message }}</p>@enderror
<label for="notes">{{ __('messages.notes') }}</label>
<textarea id="notes" name="notes" rows="2" maxlength="500" @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>{{ old('notes', $p?->notes) }}</textarea>
@error('notes')<p id="notes-error" class="bad" role="alert">{{ $message }}</p>@enderror
<div class="actions">
    <button class="btn">{{ __('messages.save') }}</button>
    <a class="btn secondary" href="{{ route('parties.index') }}">{{ __('messages.cancel') }}</a>
</div>
