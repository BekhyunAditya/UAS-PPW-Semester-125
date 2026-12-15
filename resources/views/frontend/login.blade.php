@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | BEMP Ilmu Komputer</title>

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- CSS Utama -->
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')

@endsection

@section('header')
<x-frontend.public-header login-href="/login" />
@endsection

@section('content')
<!-- ================= HEADER ================= -->



    <!-- ================= HALAMAN LOGIN ================= -->
    <section class="login-section">

        <!-- FOTO KAMPUS -->
        <div class="login-image">
            <img src="/frontend/assets/gedung-fmipa.jpg" alt="Gedung FMIPA Universitas Negeri Jakarta">
            <div class="login-image-overlay"></div>
        </div>

        <!-- FORM LOGIN -->
        <div class="login-form-area">

            <div class="login-card">

                <div class="login-heading">
                    <h1>Login ke BEMP Ilmu Komputer</h1>
                    <p>Silakan masukkan NIM dan password akun yang diberikan admin.</p>
                </div>

                <p id="login-error" class="login-error" role="alert" aria-live="polite" hidden></p>

                <form id="login-form">

                    <div class="login-form-group">
                        <label for="nim">NIM</label>

                        <div class="login-input-wrapper">
                            <svg class="login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="8" r="4" />
                                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" />
                            </svg>
                            <input type="text" id="nim" name="nim" placeholder="Masukkan NIM"
                                autocomplete="username" maxlength="20" required>
                        </div>
                    </div>

                    <div class="login-form-group">
                        <label for="password">Password</label>

                        <div class="login-input-wrapper">
                            <svg class="login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="10" rx="2" />
                                <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                                <circle cx="12" cy="16" r="1" />
                            </svg>
                            <input type="password" id="password" name="password" placeholder="Masukkan password anda"
                                autocomplete="current-password" required>

                            <button type="button" class="toggle-password" aria-label="Lihat password">
                                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l18 18" />
                                    <path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a10 10 0 0 0 4.3-.9" />
                                    <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-login-submit">Login</button>

                </form>

                <div class="forgot-password">
                    <a href="#">Lupa password? Hubungi admin.</a>
                </div>

            </div>

        </div>

    </section>


    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<script>
        const form = document.getElementById('login-form');
        const errorMessage = document.getElementById('login-error');
        const password = document.getElementById('password');
        const toggle = document.querySelector('.toggle-password');

        function readCookie(name) {
            const cookie = document.cookie.split('; ').find((value) => value.startsWith(`${name}=`));

            return cookie ? decodeURIComponent(cookie.substring(name.length + 1)) : null;
        }

        toggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.classList.toggle('showing', show);
            toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Lihat password');
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            errorMessage.hidden = true;

            const submitButton = form.querySelector('[type="submit"]');
            submitButton.disabled = true;

            try {
                const csrfResponse = await fetch('/sanctum/csrf-cookie', {
                    credentials: 'same-origin',
                });

                if (!csrfResponse.ok) {
                    throw new Error('Tidak dapat menyiapkan perlindungan login. Coba muat ulang halaman.');
                }

                const csrfToken = readCookie('XSRF-TOKEN');

                if (!csrfToken) {
                    throw new Error('Token keamanan tidak ditemukan. Coba muat ulang halaman.');
                }

                const response = await fetch('/api/login', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        nim: form.elements.nim.value,
                        password: form.elements.password.value,
                    }),
                });
                const result = await response.json();

                if (!response.ok) {
                    errorMessage.textContent = result.message || 'Login gagal. Periksa kembali data akun.';
                    errorMessage.hidden = false;

                    return;
                }

                const dashboardByRole = {
                    STAFF: '/dashboard/staf',
                    SEKRETARIS: '/dashboard/staf',
                    BENDAHARA: '/dashboard/staf',
                    ADMIN: '/dashboard/staf',
                };
                const destination = dashboardByRole[result.data?.role];

                if (!destination) {
                    throw new Error('Role akun tidak dikenali. Hubungi admin.');
                }

                if (result.data?.must_change_password) {
                    window.location.assign('/ganti-password');

                    return;
                }

                window.location.assign(destination);
            } catch (error) {
                errorMessage.textContent = error instanceof Error
                    ? error.message
                    : 'Tidak dapat terhubung ke server. Coba lagi.';
                errorMessage.hidden = false;
            } finally {
                submitButton.disabled = false;
            }
        });
    </script>
@endsection
