<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Sign in' }} · Majenta</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:500,600|mulish:400,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=1">
</head>
<body class="guest">
    <div class="guest-hero">
        <div class="wordmark wordmark-light">m a j e n t a<span>.</span></div>
        <p>Review portal for Majenta linguists</p>
    </div>
    <main class="guest-card">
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
</body>
</html>
