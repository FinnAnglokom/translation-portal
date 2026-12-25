<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Review portal' }} · Majenta</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:500,600|mulish:400,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=3">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('jobs.index') }}" class="wordmark" aria-label="Majenta review portal">m a j e n t a<span>.</span></a>
            @auth
                <nav class="nav">
                    <a href="{{ route('jobs.index') }}" @class(['active' => request()->routeIs('jobs.*')])>Jobs</a>
                    @can('admin')
                        <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>Users</a>
                        <a href="{{ route('admin.activity.index') }}" @class(['active' => request()->routeIs('admin.activity.*')])>Activity</a>
                    @endcan
                </nav>
                <div class="account">
                    <span>{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button">Sign out</button></form>
                </div>
            @endauth
        </div>
    </header>

    <main class="page">
        @if (session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="flash flash-error" role="alert">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">Majenta review portal · Files are confidential and deleted {{ config('portal.retention_days') }} days after a job closes.</footer>
    @stack('scripts')
</body>
</html>
