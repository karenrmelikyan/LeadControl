@extends('layouts.app')
@section('title', __('ui.cities'))
@section('content')
@include('settings.nav')
<h1>{{ __('ui.cities') }}</h1>
<section class="panel"><h2>{{ __('ui.add_city') }}</h2>
<form method="post" action="{{ route('settings.cities.store',$company) }}" class="settings-grid">@csrf
<label>{{ __('ui.name') }}<input name="name" value="{{ old('name') }}" required></label>
<label>{{ __('ui.slug') }}<input name="slug" value="{{ old('slug') }}" required></label>
<label>{{ __('ui.country') }}<select name="country_code" required><option value="">—</option>@foreach($countries as $country)<option value="{{ $country->code }}">{{ $country->name }} ({{ $country->code }})</option>@endforeach</select></label>
<label>{{ __('ui.timezone') }}<input name="timezone" value="UTC" required></label>
<label>{{ __('ui.currency') }}<input name="currency_code" maxlength="3" placeholder="USD" required></label>
<label>{{ __('ui.district_mode') }}<select name="district_required"><option value="0">{{ __('ui.citywide') }}</option><option value="1">{{ __('ui.district_required') }}</option></select></label>
<input type="hidden" name="is_active" value="1"><button>{{ __('ui.add_city') }}</button></form></section>
@foreach($cities as $city)
<section class="panel settings-item"><h2>{{ $city->name }} <small>({{ $city->slug }})</small></h2>
<form method="post" action="{{ route('settings.cities.update',[$company,$city->id]) }}" class="settings-grid">@csrf @method('PATCH')
<label>{{ __('ui.name') }}<input name="name" value="{{ $city->name }}" required></label>
<label>{{ __('ui.slug') }}<input name="slug" value="{{ $city->slug }}" required></label>
<label>{{ __('ui.country') }}<select name="country_code">@foreach($countries as $country)<option value="{{ $country->code }}" @selected($city->country_code === $country->code)>{{ $country->name }} ({{ $country->code }})</option>@endforeach</select></label>
<label>{{ __('ui.timezone') }}<input name="timezone" value="{{ $city->timezone }}" required></label>
<label>{{ __('ui.currency') }}<input name="currency_code" value="{{ $city->currency_code }}" maxlength="3" required></label>
<label>{{ __('ui.district_mode') }}<select name="district_required"><option value="0" @selected(!$city->district_required)>{{ __('ui.citywide') }}</option><option value="1" @selected($city->district_required)>{{ __('ui.district_required') }}</option></select></label>
<label>{{ __('ui.status') }}<select name="is_active"><option value="1" @selected($city->is_active)>{{ __('ui.active') }}</option><option value="0" @selected(!$city->is_active)>{{ __('ui.inactive') }}</option></select></label>
<button>{{ __('ui.save') }}</button></form>
<p><a href="{{ route('settings.districts',[$company,$city->id]) }}">{{ __('ui.manage_districts') }}</a></p></section>
@endforeach
@endsection
