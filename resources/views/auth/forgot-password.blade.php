@extends('layouts.app')
@section('title', __('ui.forgot_password'))
@section('content')
<section class="panel narrow"><h1>{{ __('ui.forgot_password') }}</h1><form method="post" action="{{ route('password.email') }}">@csrf
<label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" required></label>
<button>{{ __('ui.send_reset') }}</button></form><p><a href="{{ route('login') }}">{{ __('ui.back_to_login') }}</a></p></section>
@endsection
