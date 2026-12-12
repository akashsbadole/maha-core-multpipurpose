@extends('layouts.app')
@section('title', __('messages.edit_customer'))
@section('content')
<h1>{{ __('messages.edit_customer') }}</h1>
<form class="card" method="post" action="{{ route('parties.update', $party) }}">
    @method('PUT')
    @include('parties._form', ['party' => $party])
</form>
@endsection
