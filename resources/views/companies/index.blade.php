@extends('layouts.app')
@section('title', __('ui.companies'))
@section('content')
<div class="heading"><h1>{{ __('ui.companies') }}</h1><a class="button" href="{{ route('companies.create') }}">{{ __('ui.create_company') }}</a></div>
@forelse($companies as $company)
<article class="company-row"><div><h2>{{ $company->name }}</h2><span>{{ $company->slug }}</span></div>
<a href="{{ route('companies.workspace', $company) }}">{{ __('ui.open') }}</a></article>
@empty <p>{{ __('ui.no_companies') }}</p> @endforelse
@endsection
