<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Lupa Kata Sandi</title>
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
                    <h1 class="auth-heading">LUPA KATA SANDI</h1>
                    <p class="auth-deskripsi">Masukkan email akunmu untuk membuat kata sandi baru.</p>
                </div>

                <hr>

                @if (session('success'))
                    <div style="background:#e7f6ec;color:#1b7a3d;border:1px solid #b6e0c4;border-radius:12px;padding:14px 18px;margin-bottom:16px;font-size:14px;">
                        {{ session('success') }}
                    </div>
                @endif

                <form action="{{ route('password.check') }}" method="POST" class="auth-form" novalidate>
                    @csrf
                    <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}">
                        <label for="email" class="form-label">EMAIL</label>
                        <div class="input-wrapper">
                            <input type="email" id="email" name="email" class="form-input"
                                   placeholder="email@email.com" value="{{ old('email') }}" required>
                            <span class="material-symbols-outlined input-error-icon">error</span>
                        </div>
                        <p class="field-error-msg">
                            <span class="material-symbols-outlined">error</span>
                            <span class="error-text">{{ $errors->first('email') }}</span>
                        </p>
                    </div>

                    <button type="submit" class="btn-submit">Lanjutkan</button>
                </form>
            </div>
        </div>
    </main>

    @include('footer')
</body>
</html>