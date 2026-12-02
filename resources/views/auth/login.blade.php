<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1f3a36">
    <title>Masuk Staf</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="staff-site staff-login-site">
    @php
        $toastMessage = $errors->first('login')
            ?: $errors->first('username')
            ?: $errors->first('password');
    @endphp
    @include('partials.toast-notification', ['message' => $toastMessage])
    <header class="login-hero">
        <div class="login-logo" aria-hidden="true">Logo</div>
        <p class="login-restaurant">[NAMA RESTORAN]</p>
        <h1>Masuk Staf</h1>
        <p>Akses area dapur dan keuangan</p>
    </header>
    <main class="login-content">
        @if (session('status'))
            <p class="staff-message staff-message--success" role="status">{{ session('status') }}</p>
        @endif
        <form class="staff-form" method="POST" action="{{ route('login.store') }}" aria-label="Formulir masuk staf" novalidate data-login-form>
            @csrf
            <div class="login-field">
                <label for="username">Username</label>
                <div class="login-input-control">
                    <svg class="login-input-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="4"></circle>
                        <path d="M5 21a7 7 0 0 1 14 0"></path>
                    </svg>
                    <input class="form-control" id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Username" aria-label="Username" @if ($errors->has('username')) aria-invalid="true" @endif autocomplete="username" data-required-message="Username wajib diisi." required autofocus>
                </div>
            </div>
            <div class="login-field">
                <label for="password">Password</label>
                <div class="password-control login-input-control">
                    <svg class="login-input-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="11" width="16" height="10" rx="2"></rect>
                        <path d="M8 11V7a4 4 0 1 1 8 0v4"></path>
                    </svg>
                    <input class="form-control" id="password" name="password" type="password" placeholder="Password" aria-label="Password" @if ($errors->has('password')) aria-invalid="true" @endif autocomplete="current-password" data-required-message="Kata sandi wajib diisi." required>
                    <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-controls="password" aria-pressed="false" data-password-toggle>
                        <svg data-eye-open aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg data-eye-closed aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" hidden>
                            <path d="m3 3 18 18"></path>
                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                            <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8"></path>
                            <path d="M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4.1-.8"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="login-submit">
                <button class="staff-primary-button" type="submit">
                    <span data-submit-label>Masuk</span>
                    <span class="login-submit-spinner" data-submit-spinner aria-hidden="true" hidden></span>
                </button>
            </div>
        </form>
        <p class="login-account-hint">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M12 11v5"></path>
                <path d="M12 8h.01"></path>
            </svg>
            <span>Gunakan akun staf yang telah diberikan oleh administrator.</span>
        </p>
    </main>
    <footer class="login-footer">
        <div class="login-admin-help">
            <p>Mengalami kendala saat masuk?</p>
            <span>Hubungi administrator</span>
        </div>
    </footer>
    <script src="{{ asset('js/password-toggle.js') }}" defer></script>
    <script src="{{ asset('js/toast-notification.js') }}" defer></script>
    <script src="{{ asset('js/login-validation.js') }}" defer></script>
</body>
</html>
