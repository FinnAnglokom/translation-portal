@extends('layouts.guest', ['title' => 'Sign in'])

@section('content')
    <h1>Sign in</h1>
    <form method="POST" action="{{ route('login') }}" class="form">
        @csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
        <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
        <button class="button">Sign in</button>
    </form>
    <p class="muted"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
@endsection
