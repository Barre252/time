@extends('layouts.app', ['title' => 'Log in'])

@section('content')
<section class="card auth">
    <h1 class="auth-title"><img src="{{ asset('icons/icon.svg') }}" alt="" width="40" height="40"> HourTrack</h1>
    <p class="muted">Log in to track your day, hour by hour.</p>

    <form method="POST" action="{{ url('/login') }}" class="stack">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" maxlength="255">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password" maxlength="255">
        </label>
        <label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label>
        <button type="submit" class="btn primary">Log in</button>
    </form>

    @if ($registrationOpen)
        <p class="muted center">No account yet? <a href="{{ route('register') }}">Register</a></p>
    @endif
</section>
@endsection
