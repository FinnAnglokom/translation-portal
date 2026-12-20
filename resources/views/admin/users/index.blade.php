@extends('layouts.app', ['title' => 'Users'])

@section('content')
    <div class="page-head">
        <h1>Users</h1>
        <a class="button" href="{{ route('admin.users.create') }}">Add user</a>
    </div>

    <div class="grid">
        <form class="filters" method="GET">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email or language pair">
            <select name="role">
                <option value="">All roles</option>
                @foreach (App\Enums\Role::cases() as $role)
                    <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <button class="button button-quiet">Filter</button>
        </form>

        <details class="card">
            <summary>Import linguists from a spreadsheet (CSV)</summary>
            <p class="muted">Save your translator list as CSV with the columns <code>name</code>, <code>email</code> and <code>language_pairs</code> (for example <code>DE&gt;EN-GB; FR&gt;EN-GB</code>). Existing emails are skipped.</p>
            <form method="POST" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="form">
                @csrf
                <input type="file" name="csv" accept=".csv,text/csv" required>
                <label class="check"><input type="checkbox" name="send_invites" value="1"> Email each linguist an invitation now</label>
                <button class="button button-quiet">Import</button>
            </form>
        </details>
    </div>

    <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Language pairs</th><th>Last sign-in</th><th></th></tr></thead>
        <tbody>
            @foreach ($users as $user)
                <tr @class(['inactive' => ! $user->is_active])>
                    <td><strong>{{ $user->name }}</strong>@unless ($user->is_active) <span class="muted">(deactivated)</span>@endunless</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role->label() }}</td>
                    <td>{{ $user->language_pairs ?? '—' }}</td>
                    <td>{{ $user->last_login_at?->format('j M Y') ?? 'Never' }}</td>
                    <td class="nowrap">
                        <a href="{{ route('admin.users.edit', $user) }}">Edit</a>
                        @if ($user->is_active && ! $user->last_login_at)
                            · <form method="POST" action="{{ route('admin.users.invite', $user) }}" class="inline">@csrf<button class="link-button">Send invite</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $users->links('partials.pagination') }}
@endsection
