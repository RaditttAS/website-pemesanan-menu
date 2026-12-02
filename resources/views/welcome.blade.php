<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FBF7F2">
    <title>[NAMA RESTORAN] - Pemesanan Menu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="customer-site">
    <header class="customer-header">
        <div class="customer-shell customer-header-content">
            <p class="customer-brand">[NAMA RESTORAN]</p>
        </div>
    </header>
    <main class="customer-shell welcome-main">
        <section class="customer-welcome-card">
            <p class="customer-eyebrow">Sistem pemesanan menu</p>
            <h1>[NAMA RESTORAN]</h1>
            <p>Pindai kode QR pada meja untuk melihat menu dan mengirim pesanan.</p>
            <a class="customer-button" href="{{ route('login') }}">Masuk sebagai Staf</a>
        </section>
    </main>
</body>
</html>
