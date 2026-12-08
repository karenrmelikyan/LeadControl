<nav class="settings-nav" aria-label="{{ __('ui.settings') }}">
    <a href="{{ route('companies.workspace',$company) }}">{{ __('ui.workspace') }}</a>
    <a href="{{ route('settings.cities',$company) }}">{{ __('ui.cities') }}</a>
    <a href="{{ route('settings.categories',$company) }}">{{ __('ui.categories') }}</a>
    <a href="{{ route('settings.contractors',$company) }}">{{ __('ui.contractors') }}</a>
    <a href="{{ route('settings.policy',$company) }}">{{ __('ui.distribution_settings') }}</a>
</nav>
