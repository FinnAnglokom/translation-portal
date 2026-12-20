@extends('layouts.app', ['title' => $user->exists ? 'Edit user' : 'Add user'])

@section('content')
    <div class="page-head"><h1>{{ $user->exists ? 'Edit '.$user->name : 'Add user' }}</h1></div>

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card form narrow">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <label>Name<input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="200"></label>
        <label>Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
        <label>Role
            <select name="role" @disabled($user->is(auth()->user()))>
                @foreach (App\Enums\Role::cases() as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            @if ($user->is(auth()->user()))<input type="hidden" name="role" value="{{ $user->role->value }}">@endif
        </label>
        <label>Language pairs <small>(for linguists, e.g. DE&gt;EN-GB; FR&gt;EN-GB)</small><input type="text" name="language_pairs" value="{{ old('language_pairs', $user->language_pairs) }}" maxlength="500"></label>
        @if ($user->exists)
            @unless ($user->is(auth()->user()))
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Active (untick to block sign-in)</label>
            @endunless
        @else
            <label class="check"><input type="checkbox" name="send_invite" value="1" checked> Email an invitation to set a password</label>
        @endif
        <div class="actions"><button class="button">Save</button><a href="{{ route('admin.users.index') }}">Cancel</a></div>
    </form>
@endsection
