<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $mode === 'register' ? 'Daftar pelanggan' : 'Masuk pelanggan' }} — CineTix</title>
    @vite(['resources/css/app.css', 'resources/js/password-toggle.js'])
</head>
<body>
    <main class="admin-login-shell">
        <form class="admin-login-card" method="post" action="{{ $mode === 'register' ? route('register.submit') : route('login.submit') }}">
            @csrf
            <a class="brand" href="{{ route('home') }}" aria-label="CineTix"><span>Cine</span><strong>Tix</strong></a>
            <span class="auth-eyebrow">{{ $mode === 'register' ? 'Akun baru' : 'Pelanggan' }}</span>
            <h1>{{ $mode === 'register' ? 'Buat akun pelanggan' : 'Masuk pelanggan' }}</h1>
            <p class="auth-lead">{{ $mode === 'register' ? 'Daftar untuk menyimpan dan melihat riwayat tiket.' : 'Masuk untuk melihat riwayat tiket CineTix.' }}</p>
            @if ($errors->any())
                <div class="message error">{{ $errors->first() }}</div>
            @endif
            @if ($mode === 'register')
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required>
            @endif
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
            <label for="password">Kata sandi</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="{{ $mode === 'register' ? 'new-password' : 'current-password' }}" required>
                <button class="password-toggle" type="button" data-password-toggle data-visible="false" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18" data-eye-slash/></svg>
                </button>
            </div>
            @if ($mode === 'register')
                <label for="password_confirmation">Ulangi kata sandi</label>
                <div class="password-field">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    <button class="password-toggle" type="button" data-password-toggle data-visible="false" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18" data-eye-slash/></svg>
                    </button>
                </div>
            @else
                <label class="remember-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            @endif
            <button class="primary full-width" type="submit">{{ $mode === 'register' ? 'Daftar' : 'Masuk' }}</button>
            <p class="auth-switch">
                {{ $mode === 'register' ? 'Sudah punya akun?' : 'Belum punya akun?' }}
                <a href="{{ $mode === 'register' ? route('login') : route('register') }}">{{ $mode === 'register' ? 'Masuk' : 'Daftar' }}</a>
            </p>
            <div class="auth-links">
                <a href="{{ route('admin.login') }}">Masuk admin</a>
                <a href="{{ route('home') }}">Kembali ke CineTix</a>
            </div>
        </form>
    </main>
</body>
</html>
