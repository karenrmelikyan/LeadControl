@extends('layouts.app')
@section('title', __('ui.districts'))
@section('content')
@include('settings.nav')
<h1>{{ __('ui.districts') }} · {{ $city->name }}</h1>
<p>{{ __('ui.district_mode_note') }}</p>
<section class="panel"><h2>{{ __('ui.add_district') }}</h2><form method="post" action="{{ route('settings.districts.store',[$company,$city->id]) }}" class="settings-grid">@csrf
<label>{{ __('ui.name') }}<input name="name" required></label>
<label>{{ __('ui.slug') }}<input name="slug" required></label>
<input type="hidden" name="is_active" value="1"><button>{{ __('ui.add_district') }}</button></form></section>
@foreach($districts as $district)
<section class="panel settings-item"><form method="post" action="{{ route('settings.districts.update',[$company,$city->id,$district->id]) }}" class="settings-grid">@csrf @method('PATCH')
<label>{{ __('ui.name') }}<input name="name" value="{{ $district->name }}" required></label>
<label>{{ __('ui.slug') }}<input name="slug" value="{{ $district->slug }}" required></label>
<label>{{ __('ui.status') }}<select name="is_active"><option value="1" @selected($district->is_active)>{{ __('ui.active') }}</option><option value="0" @selected(!$district->is_active)>{{ __('ui.inactive') }}</option></select></label>
<button>{{ __('ui.save') }}</button></form></section>
@endforeach
@endsection
