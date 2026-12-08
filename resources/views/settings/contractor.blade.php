@extends('layouts.app')
@section('title', $record->display_name)
@section('content')
@include('settings.nav')
<h1>{{ $record->display_name }}</h1>
<section class="panel"><h2>{{ __('ui.contractor_settings') }}</h2>
<form method="post" action="{{ route('settings.contractors.update',[$company,$record->public_id]) }}" class="settings-grid">@csrf @method('PATCH')
<label>{{ __('ui.display_name') }}<input name="display_name" value="{{ $record->display_name }}" required></label>
<label>{{ __('ui.status') }}<select name="is_active"><option value="1" @selected($record->is_active)>{{ __('ui.active') }}</option><option value="0" @selected(!$record->is_active)>{{ __('ui.inactive') }}</option></select></label>
<label>{{ __('ui.availability') }}<select name="is_available"><option value="1" @selected($record->is_available)>{{ __('ui.available') }}</option><option value="0" @selected(!$record->is_available)>{{ __('ui.unavailable') }}</option></select></label>
<label>{{ __('ui.pool') }}<select name="distribution_pool"><option value="main" @selected($record->distribution_pool==='main')>{{ __('ui.main_pool') }}</option><option value="reserve" @selected($record->distribution_pool==='reserve')>{{ __('ui.reserve_pool') }}</option></select></label>
<label>{{ __('ui.weight') }}<input type="number" name="distribution_weight" min="0" max="100" value="{{ $record->distribution_weight }}" required></label>
<label>{{ __('ui.notification_locale') }}<input name="notification_locale" value="{{ $record->notification_locale }}" maxlength="16"></label>
<button>{{ __('ui.save') }}</button></form></section>
<section class="panel settings-item"><h2>{{ __('ui.coverage') }}</h2>
<p>{{ __('ui.coverage_note') }}</p>
<form method="post" action="{{ route('settings.coverage.store',[$company,$record->public_id]) }}" class="settings-grid">@csrf
<label>{{ __('ui.city_category') }}<select name="pair" required><option value="">—</option>
@foreach($validPairs as $pair)<option value="{{ $pair->city_id }}:{{ $pair->category_id }}">{{ $pair->city_name }} · {{ $pair->category_name }}</option>@endforeach
</select></label>
<label>{{ __('ui.district_or_citywide') }}<select name="district_id"><option value="">{{ __('ui.full_city') }}</option>
@foreach($districts->where('is_active',true) as $district)<option value="{{ $district->id }}">{{ $cities[$district->city_id]->name ?? '' }} · {{ $district->name }}</option>@endforeach
</select></label><button>{{ __('ui.add_coverage') }}</button></form>
@foreach($coverages as $coverage)
<div class="company-row"><span>{{ $cities[$coverage->city_id]->name ?? '—' }} · {{ $categories[$coverage->category_id]->name ?? '—' }} · {{ $coverage->district_id ? ($districts[$coverage->district_id]->name ?? '—') : __('ui.full_city') }}</span>
<form method="post" action="{{ route('settings.coverage.remove',[$company,$record->public_id,$coverage->id]) }}">@csrf @method('DELETE')<button class="text-button">{{ __('ui.remove') }}</button></form></div>
<details><summary>{{ __('ui.edit_coverage') }}</summary>
<form method="post" action="{{ route('settings.coverage.update',[$company,$record->public_id,$coverage->id]) }}" class="settings-grid">@csrf @method('PATCH')
<label>{{ __('ui.city_category') }}<select name="pair" required>
@foreach($validPairs as $pair)<option value="{{ $pair->city_id }}:{{ $pair->category_id }}" @selected($coverage->city_id==$pair->city_id && $coverage->category_id==$pair->category_id)>{{ $pair->city_name }} · {{ $pair->category_name }}</option>@endforeach
</select></label>
<label>{{ __('ui.district_or_citywide') }}<select name="district_id"><option value="" @selected($coverage->district_id===null)>{{ __('ui.full_city') }}</option>
@foreach($districts->where('is_active',true) as $district)<option value="{{ $district->id }}" @selected($coverage->district_id==$district->id)>{{ $cities[$district->city_id]->name ?? '' }} · {{ $district->name }}</option>@endforeach
</select></label><button>{{ __('ui.save') }}</button></form></details>
@endforeach
</section>
@endsection
