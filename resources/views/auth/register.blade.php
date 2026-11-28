@extends('layouts.app', ['title' => 'Register'])

@section('content')
<section class="card auth">
    <h1 class="auth-title"><img src="{{ asset('icons/icon.svg') }}" alt="" width="40" height="40"> Create account</h1>

    <form method="POST" action="{{ url('/register') }}" class="stack">
        @csrf
        <label>Name
            <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="100">
        </label>
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" maxlength="255">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="new-password" minlength="8">
        </label>
        <label>Confirm password
            <input type="password" name="password_confirmation" required autocomplete="new-password" minlength="8">
        </label>
        <button type="submit" class="btn primary">Register</button>
    </form>

    <p class="muted center">Already registered? <a href="{{ route('login') }}">Log in</a></p>
</section>
@endsection
