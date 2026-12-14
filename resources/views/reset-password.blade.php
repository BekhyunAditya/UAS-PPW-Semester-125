<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Reset Kata Sandi</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite(['resources/css/global.css', 'resources/css/auth.css', 'resources/js/global.js'])
</head>
<body>
    <header class="auth-header">
        <a href="{{ url('/beranda') }}" class="navbar-brand">
            <img src="{{ asset('images/Florea-logo.png') }}" alt="Florea">
            <span>Florea</span>
        </a>
        <a href="{{ url('/login') }}" class="back-link">&larr; Kembali ke Masuk</a>
    </header>

    <main>
        <div class="auth-container">
            <div class="auth-visual">
                <img src="{{ asset('images/scarlet romance.png') }}" alt="Buket Mawar Merah Florea">
            </div>

            <div class="auth-card">
                <div class="auth-card-header">
                    <h1 class="auth-heading">BUAT KATA SANDI BARU</h1>
                    <p class="auth-deskripsi">Masukkan kata sandi baru untuk akun <strong>{{ $email }}</strong>.</p>
                </div>

                <hr>

                <form action="{{ route('password.update') }}" method="POST" class="auth-form" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="email" value="{{ $email }}">

                    <div class="form-group {{ $errors->has('password') ? 'has-error' : '' }}">
                        <label for="password" class="form-label">KATA SANDI BARU</label>
                        <div class="input-wrapper">
                            <input type="password" id="password" name="password" class="form-input"
                                   placeholder="Minimal 6 karakter" required>
                            <span class="material-symbols-outlined input-error-icon">error</span>
                        </div>
                        <p class="field-error-msg">
                            <span class="material-symbols-outlined">error</span>
                            <span class="error-text">{{ $errors->first('password') }}</span>
                        </p>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation" class="form-label">KONFIRMASI KATA SANDI</label>
                        <div class="input-wrapper">
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-input"
                                   placeholder="Ulangi kata sandi baru" required>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Simpan Kata Sandi</button>
                </form>
            </div>
        </div>
    </main>

    @include('footer')
</body>
</html>