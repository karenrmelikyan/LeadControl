@extends('layouts.app')
@section('title', $company->name)
@section('content')
<div class="heading"><div><p class="eyebrow">{{ __('ui.workspace') }}</p><h1>{{ $company->name }}</h1>
<p>{{ __('ui.role') }}: {{ $membership->role }}</p></div><a href="{{ route('companies.index') }}">{{ __('ui.switch') }}</a></div>
@if($membership->role === 'owner')
<div class="panel settings-item"><h2>{{ __('ui.settings') }}</h2>
@include('settings.nav')
</div>
@endif
@endsection
