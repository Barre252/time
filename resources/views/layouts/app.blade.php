<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f1115">
    <meta name="color-scheme" content="dark">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="HourTrack">
    <title>{{ isset($title) ? $title.' · ' : '' }}HourTrack</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" sizes="192x192" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    <script defer src="{{ asset('js/alpine-3.14.9.min.js') }}"></script>
</head>
<body>
    <div class="offline-bar" role="status">You're offline. Showing the copy saved on this device.</div>
    @auth
        <header class="topbar">
            <a href="{{ route('day') }}" class="brand" aria-label="HourTrack home">
                <img src="{{ asset('icons/icon.svg') }}" alt="" width="24" height="24"> HourTrack
            </a>
            <nav class="nav">
                <a href="{{ route('day') }}" @class(['active' => request()->routeIs('day')])>Day</a>
                <a href="{{ route('plan') }}" @class(['active' => request()->routeIs('plan', 'plan-series.*')])>Plan</a>
                <a href="{{ route('calendar') }}" @class(['active' => request()->routeIs('calendar')])>Calendar</a>
                <a href="{{ route('review') }}" @class(['active' => request()->routeIs('review')])>Review</a>
                <a href="{{ route('reports') }}" @class(['active' => request()->routeIs('reports')])>Reports</a>
                <a href="{{ route('categories.index') }}" @class(['active' => request()->routeIs('categories.*')])>Categories</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link">Log out</button>
                </form>
            </nav>
        </header>
    @endauth

    <main class="container">
        @if (session('status'))
            <div class="flash" role="status" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition.opacity>
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
