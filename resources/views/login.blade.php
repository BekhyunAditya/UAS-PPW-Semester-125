<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Masuk</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/auth.css',
        'resources/js/global.js',
        'resources/js/auth.js'
    ])
</head>
<body>
   <header class="auth-header">
        <a href="{{ url('/beranda') }}" class="navbar-brand">
            <img src="{{ asset('images/Florea-logo.png') }}" alt="Florea">
            <span>Florea</span>
        </a>

        <a href="{{ url('/beranda') }}" class="back-link">
            &larr; Kembali ke Beranda
        </a>
    </header>

    <main>
        <div class="auth-container">
            <div class="auth-visual">
                <img src="{{ asset('images/scarlet romance.png') }}" alt="Buket Mawar Merah Florea">
            </div>

            <div class="auth-card">
                <div class="auth-card-header">
                    <h1 class="auth-heading">MASUK</h1>
                    <p class="auth-deskripsi">Belum punya akun? <a href="{{ url('/signup') }}" class="auth-link">Daftar</a>
                    </p>
                </div>

                <hr>

                <form action="{{ url('/login') }}" method="POST" class="auth-form" id="loginForm" novalidate>
                    @csrf

                    <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}" id="emailGroup">
                        <label for="email" class="form-label">EMAIL</label>
                        <div class="input-wrapper">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-input"
                                placeholder="email@email.com"
                                value="{{ old('email') }}"
                                required
                            >
                            <span class="material-symbols-outlined input-error-icon">error</span>
                        </div>
                        <p class="field-error-msg" id="emailError">
                            <span class="material-symbols-outlined">error</span>
                            <span class="error-text">{{ $errors->first('email') }}</span>
                        </p>
                    </div>

                    <div class="form-group {{ $errors->has('password') ? 'has-error' : '' }}" id="passwordGroup">
                        <label for="password" class="form-label">KATA SANDI</label>
                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-input"
                                placeholder="Masukkan kata sandi"
                                required
                            >
                            <span class="material-symbols-outlined input-error-icon">error</span>
                            <button type="button" class="toggle-password" data-target="password">
                                <span class="material-symbols-outlined">visibility_off</span>
                            </button>
                        </div>
                        <p class="field-error-msg" id="passwordError">
                            <span class="material-symbols-outlined">error</span>
                            <span class="error-text">{{ $errors->first('password') }}</span>
                        </p>
                    </div>

                    <div class="forgot-password">
                        <a href="{{ route('password.request') }}" class="auth-link">Lupa kata sandi?</a>
                    </div>

                    <!-- Banner Error di Bawah (di atas tombol Masuk) -->
                    <div class="auth-alert {{ ($errors->has('login') || session('error')) ? '' : 'is-hidden' }}" id="loginAlert">
                        <span class="material-symbols-outlined">error</span>
                        <span id="loginAlertText">{{ $errors->first('login') ?: session('error', 'Email atau Password salah. Coba lagi') }}</span>
                    </div>

                    <button type="submit" class="btn-submit">Masuk</button>
                </form>
            </div>
        </div>
    </main>

    @include('footer')
</body>
</html>