<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('ui.app')) · {{ __('ui.app') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header"><a href="{{ route('companies.index') }}" class="brand">{{ __('ui.app') }}</a>
    @auth <form action="{{ route('logout') }}" method="post">@csrf <button class="text-button">{{ __('ui.logout') }}</button></form> @endauth
</header>
<main class="content">
    @if(session('status')) <p class="notice">{{ session('status') }}</p> @endif
    @if($errors->any()) <div class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    @yield('content')
</main>
</body>
</html>
