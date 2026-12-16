<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - KuyFokus</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="auth-split">

        <section class="auth-left">
            <div class="auth-box">

                <a href="{{ route('home') }}" class="auth-back anim-masuk delay-1">
                    &larr; Kembali ke Beranda
                </a>

                <a href="{{ route('home') }}" class="auth-brand anim-masuk delay-1">
                    <img src="{{ asset('logo.png') }}" alt="Logo KuyFokus" class="brand-logo">
                    <span>KuyFokus</span>
                </a>

                <h1 class="auth-title anim-masuk delay-1">Buat Akun</h1>
                <p class="auth-subtitle anim-masuk delay-2">
                    Daftar gratis untuk mulai mengelola tugas dan waktu luangmu.
                </p>

                <div class="notification-area" id="authNotification">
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

                <form id="registerForm" action="{{ route('register.store') }}" method="POST" novalidate>
                    @csrf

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

                    <button type="submit" class="btn-auth anim-masuk delay-7">Daftar Sekarang</button>
                </form>

                <p class="auth-footer anim-masuk delay-7">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="auth-link">Masuk di sini</a>
                </p>

            </div>
        </section>

        @include('auth.partials.hero')

    </div>

    <script>
        function togglePassword(idInput, tombol) {
            const input = document.getElementById(idInput);
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';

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

        function tampilkanAlertAuth(pesan, tipe = 'error') {
            const area = document.getElementById('authNotification');
            area.innerHTML = '';

            const box = document.createElement('div');
            box.className = 'alert ' + (tipe === 'success' ? 'alert-success' : 'alert-error');
            box.setAttribute('role', 'alert');

            const teks = document.createElement('span');
            teks.textContent = pesan;

            const tutup = document.createElement('button');
            tutup.type = 'button';
            tutup.className = 'alert-close';
            tutup.innerHTML = '&times;';
            tutup.onclick = function () { box.remove(); };

            box.appendChild(teks);
            box.appendChild(tutup);
            area.appendChild(box);
        }

        function bersihkanErrorField(form) {
            form.querySelectorAll('.glass-input.is-invalid').forEach(function (el) {
                el.classList.remove('is-invalid');
            });
            form.querySelectorAll('.error-text').forEach(function (el) {
                el.remove();
            });
        }

        function tampilkanErrorField(form, errors) {
            Object.keys(errors || {}).forEach(function (nama) {
                const input = form.querySelector(`[name="${nama}"]`);
                if (!input) return;
                const wrap = input.closest('.glass-input');
                if (wrap) wrap.classList.add('is-invalid');
                if (nama === 'password') {
                    const konf = form.querySelector('[name="password_confirmation"]');
                    const wrapKonf = konf ? konf.closest('.glass-input') : null;
                    if (wrapKonf) wrapKonf.classList.add('is-invalid');
                }
                const group = input.closest('.form-group');
                if (group) {
                    const span = document.createElement('span');
                    span.className = 'error-text';
                    span.textContent = errors[nama][0];
                    group.appendChild(span);
                }
            });
        }

        document.getElementById('registerForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const form = this;
            const tombol = form.querySelector('button[type="submit"]');
            const teksAsli = tombol.textContent;

            bersihkanErrorField(form);
            document.getElementById('authNotification').innerHTML = '';
            tombol.disabled = true;
            tombol.textContent = 'Memproses...';

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const hasil = await res.json();

                if (!res.ok) {
                    if (hasil.errors) {
                        tampilkanErrorField(form, hasil.errors);
                    }
                    if (!hasil.errors || Object.keys(hasil.errors).length === 0) {
                        tampilkanAlertAuth(hasil.message || 'Pendaftaran gagal. Periksa kembali datamu.', 'error');
                    }
                    return;
                }

                window.location.href = hasil.redirect || '{{ route("login") }}';
            } catch (err) {
                tampilkanAlertAuth('Terjadi kesalahan koneksi. Silakan coba lagi.', 'error');
            } finally {
                tombol.disabled = false;
                tombol.textContent = teksAsli;
            }
        });
    </script>
</body>
</html>
