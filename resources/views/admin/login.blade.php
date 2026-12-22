<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk admin — CineTix</title>
    @vite(['resources/css/app.css', 'resources/js/password-toggle.js'])
</head>
<body>
    <main class="admin-login-shell">
        <form class="admin-login-card" method="post" action="{{ route('admin.login.submit') }}">
            @csrf
            <a class="brand" href="{{ url('/') }}" aria-label="CineTix"><span>Cine</span><strong>Tix</strong></a>
            <span class="auth-eyebrow">Panel admin</span>
            <h1>Masuk admin</h1>
            <p class="auth-lead">Gunakan akun admin CineTix untuk mengelola data.</p>
            @if ($errors->any())
                <div class="message error">{{ $errors->first() }}</div>
            @endif
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            <label for="password">Kata sandi</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="password-toggle" type="button" data-password-toggle data-visible="false" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18" data-eye-slash/></svg>
                </button>
            </div>
            <label class="remember-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <button class="primary full-width" type="submit">Masuk</button>
            <div class="auth-links">
                <a href="{{ route('login') }}">Masuk sebagai pelanggan</a>
                <a href="{{ url('/') }}">Kembali ke CineTix</a>
            </div>
        </form>
    </main>
</body>
</html>
