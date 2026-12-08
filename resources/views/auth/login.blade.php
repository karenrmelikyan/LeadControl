@extends('layouts.app')
@section('title', __('ui.login'))
@section('content')
<section class="panel narrow"><h1>{{ __('ui.login') }}</h1><form method="post" action="{{ route('login') }}">@csrf
<label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
<label>{{ __('ui.password') }}<input type="password" name="password" required autocomplete="current-password"></label>
<button>{{ __('ui.login') }}</button></form><p><a href="{{ route('password.request') }}">{{ __('ui.forgot_password') }}</a> · <a href="{{ route('register') }}">{{ __('ui.register') }}</a></p></section>
@endsection
