@extends('layouts.app')
@section('title', __('ui.create_company'))
@section('content')
<section class="panel narrow"><h1>{{ __('ui.create_company') }}</h1><form method="post" action="{{ route('companies.store') }}">@csrf
<label>{{ __('ui.company_name') }}<input name="name" value="{{ old('name') }}" required maxlength="160"></label>
<label>{{ __('ui.slug') }}<input name="slug" value="{{ old('slug') }}" required maxlength="100" pattern="[a-z0-9-]+"></label>
<button>{{ __('ui.create_company') }}</button></form></section>
@endsection
