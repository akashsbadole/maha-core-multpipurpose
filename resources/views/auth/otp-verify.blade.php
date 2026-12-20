@extends('layouts.guest')
@section('title', __('messages.otp_title'))
@section('content')
<form method="POST" action="{{ route('otp.check') }}" class="space-y-6">
    @csrf

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ __('messages.otp_verify_channel') }}
        </label>

        <select name="channel" id="channel" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <option value="email">{{ __('messages.otp_channel_email') }}</option>
            @if ($canSms)
                <option value="sms">{{ __('messages.otp_channel_sms') }}</option>
            @endif
            @if ($canWhatsapp)
                <option value="whatsapp">{{ __('messages.otp_channel_whatsapp') }}</option>
            @endif
        </select>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ __('messages.otp_enter_email_phone') }}
        </label>
        <input type="text" name="identifier" id="identifier" placeholder="{{ __('messages.otp_placeholder_email_phone') }}"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ __('messages.otp_enter_code') }}
        </label>
        <input type="text" name="code" id="code" maxlength="6" placeholder="{{ __('messages.otp_placeholder_code') }}"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
    </div>

    <div class="pt-4">
        <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            {{ __('messages.otp_verify_code') }}
        </button>
    </div>
</form>

<div class="mt-6 text-center">
    <a href="{{ route('otp.request') }}" class="text-sm text-blue-600 hover:text-blue-500">
        {{ __('messages.otp_request_new_code') }}
    </a>
</div>
@endsection
