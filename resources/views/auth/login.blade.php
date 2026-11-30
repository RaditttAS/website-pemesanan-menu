<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Staf</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="container">
        <section class="card" aria-labelledby="login-title">
            <h1 id="login-title">Login Staf</h1>
            @if (session('status'))
                <p class="message-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <div class="message-error" role="alert">
                    @foreach ($errors->unique() as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif
            <form method="POST" action="{{ route('login.store') }}" aria-label="Formulir login staf">
                @csrf
                <label for="username">Username</label>
                <input class="form-control" id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Username" autocomplete="username" required autofocus>

                <label for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" placeholder="Password" autocomplete="current-password" required>

                <button class="button" type="submit">Masuk</button>
            </form>
        </section>
    </main>
</body>
</html>
