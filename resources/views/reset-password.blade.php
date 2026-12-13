<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Atur Ulang Kata Sandi</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite(['resources/css/global.css', 'resources/css/auth.css', 'resources/js/global.js', 'resources/js/auth.js'])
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
                    <h1 class="auth-heading">KATA SANDI BARU</h1>
                    <p class="auth-deskripsi">Buat kata sandi baru untuk akunmu.</p>
                </div>

                <hr>

                @if ($errors->any())
                    <div class="auth-alert">
                        <span class="material-symbols-outlined">error</span>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST" class="auth-form" novalidate>
                    @csrf

                    <div class="form-group">
                        <label class="form-label">EMAIL</label>
                        <div class="input-wrapper">
                            <input type="email" class="form-input" value="{{ $email }}" disabled>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">KATA SANDI BARU</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" class="form-input"
                                   placeholder="Minimal 6 karakter" required>
                            <button type="button" class="toggle-password" data-target="password">
                                <span class="material-symbols-outlined">visibility_off</span>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation" class="form-label">KONFIRMASI KATA SANDI</label>
                        <div class="password-wrapper">
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-input"
                                   placeholder="Ulangi kata sandi baru" required>
                            <button type="button" class="toggle-password" data-target="password_confirmation">
                                <span class="material-symbols-outlined">visibility_off</span>
                            </button>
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