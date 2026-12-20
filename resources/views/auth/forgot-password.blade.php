@extends('layouts.guest', ['title' => 'Forgot password'])

@section('content')
    <h1>Set a new password</h1>
    <p class="muted">Enter your email and we'll send you a link to set a new password.</p>
    <form method="POST" action="{{ route('password.email') }}" class="form">
        @csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
        <button class="button">Send the link</button>
    </form>
    <p class="muted"><a href="{{ route('login') }}">Back to sign in</a></p>
@endsection
