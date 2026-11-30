<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Staf')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="app-header">
        <div class="container">
            <nav aria-label="Navigasi staf">
                @auth
                    <p>{{ auth()->user()->nama_lengkap }} ({{ auth()->user()->peran }})</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button" type="submit">Keluar</button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>
    <main class="container">
        @if (session('status'))
            <p class="message-success" role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>
</body>
</html>
