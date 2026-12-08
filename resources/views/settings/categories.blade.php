@extends('layouts.app')
@section('title', __('ui.categories'))
@section('content')
@include('settings.nav')
<h1>{{ __('ui.categories') }}</h1>
<section class="panel"><h2>{{ __('ui.add_category') }}</h2><form method="post" action="{{ route('settings.categories.store',$company) }}" class="settings-grid">@csrf
<label>{{ __('ui.name') }}<input name="name" required></label>
<label>{{ __('ui.slug') }}<input name="slug" required></label>
<input type="hidden" name="is_active" value="1"><button>{{ __('ui.add_category') }}</button></form></section>
@foreach($categories as $category)
<section class="panel settings-item"><h2>{{ $category->name }}</h2><form method="post" action="{{ route('settings.categories.update',[$company,$category->id]) }}" class="settings-grid">@csrf @method('PATCH')
<label>{{ __('ui.name') }}<input name="name" value="{{ $category->name }}" required></label>
<label>{{ __('ui.slug') }}<input name="slug" value="{{ $category->slug }}" required></label>
<label>{{ __('ui.status') }}<select name="is_active"><option value="1" @selected($category->is_active)>{{ __('ui.active') }}</option><option value="0" @selected(!$category->is_active)>{{ __('ui.inactive') }}</option></select></label>
<button>{{ __('ui.save') }}</button></form>
<h3>{{ __('ui.city_availability') }}</h3>
@foreach($cities as $city)
@php($enabled = (bool) ($availability[$city->id.':'.$category->id]->is_active ?? false))
<form method="post" action="{{ route('settings.categories.availability',[$company,$category->id,$city->id]) }}" class="inline-form">@csrf @method('PUT')
<span>{{ $city->name }}</span><select name="is_active"><option value="1" @selected($enabled)>{{ __('ui.available') }}</option><option value="0" @selected(!$enabled)>{{ __('ui.unavailable') }}</option></select><button>{{ __('ui.save') }}</button></form>
@endforeach
</section>
@endforeach
@endsection
