<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('app.name') }}</title>
    @include('partials.styles')
</head>
<body>
    <nav class="nav">
        <strong>{{ config('app.name') }}</strong>
        <div>
            {{ auth()->user()->name }}
            <span class="badge">{{ auth()->user()->roleSlug()->label() }}</span>
            <form method="POST" action="{{ route('logout') }}" style="display:inline; margin-left:12px;">
                @csrf
                <button class="btn-link" type="submit">Logout</button>
            </form>
        </div>
    </nav>

    <main class="container">
        @yield('content')
    </main>
</body>
</html>