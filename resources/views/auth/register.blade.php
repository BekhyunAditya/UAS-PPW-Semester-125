<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - KuyFokus</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    <!-- Font modern dari Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS utama aplikasi -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="auth-split">

        <!-- ==================== KOLOM KIRI: FORM REGISTER ==================== -->
        <section class="auth-left">
            <div class="auth-box">

                <!-- Tombol Kembali ke Halaman Awal -->
                <a href="{{ route('home') }}" class="auth-back anim-masuk delay-1">
                    &larr; Kembali ke Beranda
                </a>

                <!-- Logo -->
                <a href="{{ route('home') }}" class="auth-brand anim-masuk delay-1">
                    <img src="{{ asset('logo.png') }}" alt="Logo KuyFokus" class="brand-logo">
                    <span>KuyFokus</span>
                </a>

                <!-- Judul & Deskripsi -->
                <h1 class="auth-title anim-masuk delay-1">Buat Akun</h1>
                <p class="auth-subtitle anim-masuk delay-2">
                    Daftar gratis untuk mulai mengelola tugas dan waktu luangmu.
                </p>

                <!-- Area Notifikasi Sukses / Error -->
                <div class="notification-area">
                    @if (session('success'))
                        <div class="alert alert-success" role="alert">
                            <span>{{ session('success') }}</span>
                            <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-error" role="alert">
                            <span>{{ session('error') }}</span>
                            <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                        </div>
                    @endif
                </div>

                <!-- Form Register -->
                <form action="{{ route('register.store') }}" method="POST" novalidate>
                    @csrf

                    <!-- Input Nama Lengkap -->
                    <div class="form-group anim-masuk delay-3">
                        <label for="nama" class="form-label">Nama Lengkap</label>
                        <div class="glass-input @error('nama') is-invalid @enderror">
                            <input
                                type="text"
                                id="nama"
                                name="nama"
                                value="{{ old('nama') }}"
                                placeholder="Masukkan nama lengkap"
                                required
                                autofocus
                            >
                        </div>
                        @error('nama')
                            <span class="error-text">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Input Email -->
                    <div class="form-group anim-masuk delay-4">
                        <label for="email" class="form-label">Alamat Email</label>
                        <div class="glass-input @error('email') is-invalid @enderror">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="Masukkan alamat email"
                                required
                            >
                        </div>
                        @error('email')
                            <span class="error-text">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Input Password -->
                    <div class="form-group anim-masuk delay-5">
                        <label for="password" class="form-label">Password</label>
                        <div class="glass-input has-toggle @error('password') is-invalid @enderror">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Buat password yang kuat"
                                required
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('password', this)" aria-label="Lihat password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <span class="error-text">{{ $message }}</span>
                        @else
                            <span class="form-hint">Minimal 8 karakter, terdiri dari huruf besar, huruf kecil, angka, dan simbol.</span>
                        @enderror
                    </div>

                    <!-- Input Konfirmasi Password -->
                    <div class="form-group anim-masuk delay-6">
                        <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                        <div class="glass-input has-toggle @error('password') is-invalid @enderror">
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                placeholder="Ulangi password"
                                required
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('password_confirmation', this)" aria-label="Lihat konfirmasi password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Tombol Submit -->
                    <button type="submit" class="btn-auth anim-masuk delay-7">Daftar Sekarang</button>
                </form>

                <!-- Link Login -->
                <p class="auth-footer anim-masuk delay-7">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="auth-link">Masuk di sini</a>
                </p>

            </div>
        </section>

        <!-- ==================== KOLOM KANAN: GAMBAR & TESTIMONI ==================== -->
        @include('auth.partials.hero')

    </div>

    <!-- JS sederhana untuk lihat/sembunyikan password & auto-tutup notifikasi 5 detik -->
    <script>
        function togglePassword(idInput, tombol) {
            const input = document.getElementById(idInput);
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';

            // Ubah ikon: mata distrip saat password terlihat, mata biasa saat disembunyikan
            tombol.innerHTML = tampil
                ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>'
                : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
        }

        document.querySelectorAll('.notification-area .alert').forEach(function (alertBox) {
            setTimeout(function () {
                alertBox.classList.add('fade-out');
                setTimeout(function () { alertBox.remove(); }, 300);
            }, 5000);
        });
    </script>
</body>
</html>
