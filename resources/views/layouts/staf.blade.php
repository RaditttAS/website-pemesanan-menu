<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1f3a36">
    <title>@yield('title', 'Staf')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="staff-site">
    <header class="staff-header">
        <div class="staff-header-content">
            @hasSection('back')
                <a class="staff-back-link" href="@yield('back')" aria-label="Kembali">‹</a>
            @endif
            <div class="staff-heading">
                <h1>@yield('heading', 'Halaman Staf')</h1>
                <p>@yield('subtitle', auth()->user()->peran === 'admin_dapur' ? 'Admin Dapur' : 'Admin Keuangan') · {{ auth()->user()->nama_lengkap }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="staff-logout-button" type="submit">Keluar</button>
            </form>
        </div>
    </header>
    <main class="staff-main">
        @if (session('status'))
            <p class="staff-message staff-message--success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="staff-message staff-message--error" role="alert">
                @foreach ($errors->unique() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif
        @yield('content')
    </main>
    @hasSection('navigation')
        <footer class="staff-bottom-nav">@yield('navigation')</footer>
    @endif
    @yield('scripts')
</body>
</html>
