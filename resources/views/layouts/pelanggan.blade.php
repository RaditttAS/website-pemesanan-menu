<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fcf8f3">
    <title>@yield('title', '[NAMA RESTORAN]')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css').'?v='.filemtime(public_path('css/app.css')) }}">
</head>
<body class="customer-site @yield('body-class')">
    <main class="customer-main">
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
