@extends('layouts.app')
@section('title', __('messages.add_customer'))
@section('content')
<h1>{{ __('messages.add_customer') }}</h1>
<form class="card" method="post" action="{{ route('parties.store') }}">
    @include('parties._form')
</form>
@endsection
