<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @stack('head')
    <link rel="stylesheet" href="{{ asset('app.css') }}">
</head>
<body>
<header>
    <div class="wrap">
        <a class="brand" href="{{ route('books.index') }}">{{ config('app.name') }}</a>
        <nav aria-label="Utama">
            <a href="{{ route('books.index') }}" @if(request()->routeIs('books.*')) aria-current="page" @endif>Buku</a>
            @if (Route::has('sync-logs.index'))
                <a href="{{ route('sync-logs.index') }}" @if(request()->routeIs('sync-logs.*')) aria-current="page" @endif>Sinkronisasi</a>
            @endif
        </nav>
    </div>
</header>
<main class="wrap">
    @if (session('status'))
        <p class="note" role="status">{{ session('status') }}</p>
    @endif
    @yield('content')
</main>
</body>
</html>
