<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7efe3">
    <title>@yield('title', '[NAMA RESTORAN]')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="customer-site">
    <header class="customer-header">
        <div class="customer-shell customer-header-content">
            <p class="customer-brand">[NAMA RESTORAN]</p>
            @yield('navigation')
        </div>
    </header>
    <main class="customer-shell customer-main">
        @if (session('status'))
            <p class="customer-message customer-message--success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="customer-message customer-message--error" role="alert">
                @foreach ($errors->unique() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif
        @yield('content')
    </main>
    @yield('scripts')
</body>
</html>
