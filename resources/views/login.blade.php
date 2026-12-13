<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ ($mode ?? 'login') === 'register' ? 'Daftar' : 'Login' }} - Choose Your Arena</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;900&family=Poppins:wght@700&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('css/style.css') }}" />
</head>

<body>
    <div class="login-container">
        <div class="left-section">
            <div class="overlay"></div>

            <h1>Choose<br />your<br />arena</h1>
        </div>

        <div class="right-section">
            <div class="logo">
                <a href="{{ route('home') }}"><img src="{{ asset('images/logo.jpeg') }}" alt="Logo" /></a>
            </div>

            <div class="login-content" @if(($mode ?? 'login' )==='register' ) style="margin-top: 110px;" @endif>
                @if(($mode ?? 'login') === 'register')
                <h2>Buat Akun</h2>
                <p class="subtitle">Daftar untuk mulai booking lapangan</p>
                @else
                <h2>Welcome Back!</h2>
                <p class="subtitle">Masuk untuk melanjutkan</p>
                @endif

                @if($errors->any())
                    <div class="error-alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ ($mode ?? 'login') === 'register' ? route('register.post') : route('login.post') }}"
                    method="POST"
                    novalidate>
                    @csrf

                    @if(($mode ?? 'login') === 'register')
                    <div class="form-group">
                        <label for="nama_user">Nama Lengkap</label>
                        <input type="text" id="nama_user" name="nama_user" value="{{ old('nama_user') }}"
                            placeholder="Masukkan Nama Lengkap Anda" required />
                        <small class="error-message" id="nama_user-error"></small>
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}"
                            placeholder="Masukkan Username" required />
                        <small class="error-message" id="username-error"></small>
                    </div>

                    <div class="form-group">
                        <label for="telp">Nomor HP</label>
                        <input type="text" id="telp" name="telp" value="{{ old('telp') }}" placeholder="08xxxxxxxxxx"
                            required />
                        <small class="error-message" id="telp-error"></small>
                    </div>
                    @endif

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            placeholder="Masukkan Email Anda" required />
                        <small class="error-message" id="email-error"></small>
                    </div>

                    <div class="form-group">
                        <label for="password">Kata Sandi</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="Masukkan Kata Sandi Anda"
                                required />
                            <button type="button" class="toggle-password"
                                aria-label="Tampilkan atau sembunyikan kata sandi" onclick="togglePassword()">
                                <i class="fa-solid fa-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                        <small class="error-message" id="password-error"></small>
                    </div>

                    @if(($mode ?? 'login') === 'login')
                    <div class="forgot-password">
                        <a href="{{ route('register') }}">Belum punya akun? Daftar</a>
                    </div>
                    @else
                    <div class="forgot-password">
                        <a href="{{ route('login') }}">Sudah punya akun? Masuk</a>
                    </div>
                    @endif

                    <button type="submit" class="login-button">
                        {{ ($mode ?? 'login') === 'register' ? 'Daftar' : 'Masuk' }}
                    </button>

                    <div class="divider">
                        <span></span>
                        <p>Atau</p>
                        <span></span>
                    </div>

                    <a href="{{ route('home') }}" class="google-button" style="text-decoration: none;">
                        <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#EA4335"
                                d="M12 10.2v3.9h5.4c-.2 1.2-.9 2.3-2 3l3.2 2.5c1.9-1.7 3-4.3 3-7.4 0-.7-.1-1.4-.2-2H12z" />
                            <path fill="#34A853"
                                d="M12 22c2.7 0 5-.9 6.6-2.4l-3.2-2.5c-.9.6-2 .9-3.4.9-2.6 0-4.8-1.8-5.6-4.1H3.1v2.6C4.7 19.7 8.1 22 12 22z" />
                            <path fill="#4A90E2"
                                d="M6.4 13.9c-.2-.6-.3-1.2-.3-1.9s.1-1.3.3-1.9V7.5H3.1C2.4 8.9 2 10.4 2 12s.4 3.1 1.1 4.5l3.3-2.6z" />
                            <path fill="#FBBC05"
                                d="M12 6c1.5 0 2.8.5 3.9 1.5l2.9-2.9C17 2.9 14.7 2 12 2 8.1 2 4.7 4.3 3.1 7.5l3.3 2.6C7.2 7.8 9.4 6 12 6z" />
                        </svg>
                        <span>Kembali ke Beranda</span>
                    </a>
                </form>
            </div>
        </div>
    </div>

    <script>

        function togglePassword() {
            const password = document.getElementById("password");
            const icon = document.getElementById("toggleIcon");

            if (password.type === "password") {
                password.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                password.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }

        const form = document.querySelector("form");

        function validateInput(input) {
            const error = document.getElementById(input.id + "-error");

            input.classList.remove("input-error");

            if (error) {
                error.textContent = "";
            }

            if (input.value.trim() === "") {
                input.classList.add("input-error");

                if (error) {
                    error.textContent = "Kolom ini wajib diisi.";
                }

                return false;
            }

            if (input.type === "email" && !input.validity.valid) {
                input.classList.add("input-error");

                if (error) {
                    error.textContent = "Format email tidak valid.";
                }

                return false;
            }

            return true;
        }

        form.addEventListener("submit", function(event) {
            let valid = true;

            const inputs = form.querySelectorAll("input[required]");

            inputs.forEach(function(input) {
                if (!validateInput(input)) {
                    valid = false;
                }
            });

            if (!valid) {
                event.preventDefault();
            }
        });

        form.querySelectorAll("input[required]").forEach(function(input) {
            input.addEventListener("input", function() {
                validateInput(input);
            });
        });

    </script>
</body>

</html>