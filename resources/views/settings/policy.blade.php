@extends('layouts.app')
@section('title', __('ui.distribution_settings'))
@section('content')
@include('settings.nav')
<h1>{{ __('ui.distribution_settings') }}</h1>
<p>{{ __('ui.policy_version') }} {{ $policy->version }}. {{ __('ui.policy_note') }}</p>
<section class="panel"><form method="post" action="{{ route('settings.policy.update',$company) }}" class="settings-grid">@csrf @method('PUT')
@foreach(['personal_ttl_seconds','reopen_cutoff_minutes','initial_weight','accept_delta','personal_expiry_delta','work_completion_delta'] as $field)
<label>{{ __('ui.'.$field) }}<input type="number" name="{{ $field }}" value="{{ old($field,$policy->{$field}) }}" required></label>
@endforeach
<button>{{ __('ui.save_new_version') }}</button></form></section>
@endsection
