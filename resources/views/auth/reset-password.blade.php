@extends('layouts.guest', ['title' => 'Set your password'])

@section('content')
    <h1>Set your password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>Email<input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"></label>
        <label>New password <small>(at least 10 characters)</small><input type="password" name="password" required autocomplete="new-password"></label>
        <label>Repeat the password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="button">Save password</button>
    </form>
@endsection
