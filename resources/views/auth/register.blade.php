@extends('layouts.app')
@section('title', __('ui.register'))
@section('content')
<section class="panel narrow"><h1>{{ __('ui.register') }}</h1>
<form method="post" action="{{ route('register') }}">@csrf
<label>{{ __('ui.name') }}<input name="name" value="{{ old('name') }}" required autocomplete="name"></label>
<label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
<label>{{ __('ui.password') }}<input type="password" name="password" required autocomplete="new-password"></label>
<label>{{ __('ui.confirm_password') }}<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
<button>{{ __('ui.register') }}</button></form><p><a href="{{ route('login') }}">{{ __('ui.login') }}</a></p></section>
@endsection
