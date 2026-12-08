@extends('layouts.app')
@section('title', __('ui.contractors'))
@section('content')
@include('settings.nav')
<h1>{{ __('ui.contractors') }}</h1>
<section class="panel"><h2>{{ __('ui.add_contractor') }}</h2><form method="post" action="{{ route('settings.contractors.store',$company) }}" class="settings-grid">@csrf
<label>{{ __('ui.display_name') }}<input name="display_name" value="{{ old('display_name') }}" required></label>
<button>{{ __('ui.add_contractor') }}</button></form></section>
@foreach($contractors as $contractor)
<article class="company-row"><div><h2>{{ $contractor->display_name }}</h2>
<span>{{ $contractor->distribution_pool }} · {{ $contractor->distribution_weight }} · {{ $contractor->is_active ? __('ui.active') : __('ui.inactive') }}</span></div>
<a href="{{ route('settings.contractors.show',[$company,$contractor->public_id]) }}">{{ __('ui.edit') }}</a></article>
@endforeach
@endsection
