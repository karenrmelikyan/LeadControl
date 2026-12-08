@extends('layouts.app')
@section('title', __('ui.reset_password'))
@section('content')
<section class="panel narrow"><h1>{{ __('ui.reset_password') }}</h1><form method="post" action="{{ route('password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email', $email) }}" required></label>
<label>{{ __('ui.password') }}<input type="password" name="password" required></label>
<label>{{ __('ui.confirm_password') }}<input type="password" name="password_confirmation" required></label>
<button>{{ __('ui.reset_password') }}</button></form></section>
@endsection
