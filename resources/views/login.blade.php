<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="{{ asset('login.css') }}">
</head>
<body>
    <main class="login-page">
        <section class="login-card" aria-labelledby="login-title">
            <header class="login-card__header">
                <span class="login-card__eyebrow">Stok Opname</span>
                <h1 id="login-title">Selamat Datang</h1>
                <p>Masuk untuk melanjutkan ke aplikasi.</p>
            </header>

            <form class="login-form" action="{{ route('login.store') }}" method="post">
                @csrf
                <div class="login-field">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        maxlength="50"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        required
                        autofocus
                    >
                    @error('username')
                        <p class="login-field__error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="login-field">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                    @error('password')
                        <p class="login-field__error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button class="login-submit" type="submit">Masuk</button>
            </form>
        </section>
    </main>
</body>
</html>