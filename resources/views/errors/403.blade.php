<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F4F4F2">
    <title>403 - Akses Ditolak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="staff-site staff-error-site">
    @include('partials.toast-notification', [
        'message' => 'Anda tidak memiliki izin untuk mengakses halaman ini. Silakan hubungi administrator jika membutuhkan bantuan.',
    ])
    <main class="staff-shell staff-main staff-auth-main">
        <section class="staff-card staff-error-card">
            <p class="staff-eyebrow">Akses staf</p>
            <h1>403</h1>
            <h2>Akses Ditolak</h2>
        </section>
    </main>
    <script src="{{ asset('js/toast-notification.js') }}" defer></script>
</body>
</html>
