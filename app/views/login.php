
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | PetRide</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/auth.css">
</head>
<body>

    <header class="navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>

        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">
                🇬🇧 EN
            </button>

            <a href="home.php" class="login-link"
                data-en="Back to Home" data-id="Kembali ke Beranda">
                Back to Home
            </a>
        </div>
    </header>

    <main class="auth-container">

        <section class="auth-card">

            <div class="auth-heading">
                <span class="auth-icon">🐾</span>

                <h1 data-en="Welcome Back!" data-id="Selamat Datang Kembali!">
                    Welcome Back!
                </h1>

                <p
                    data-en="Log in to continue your PetRide journey."
                    data-id="Masuk untuk melanjutkan perjalanan Anda bersama PetRide.">
                    Log in to continue your PetRide journey.
                </p>
            </div>

            <form id="login-form">

                <div class="form-group">
                    <label for="email"
                        data-en="Email Address"
                        data-id="Alamat Email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        data-placeholder-en="Enter your email"
                        data-placeholder-id="Masukkan email Anda"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password"
                        data-en="Password"
                        data-id="Kata Sandi">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        data-placeholder-en="Enter your password"
                        data-placeholder-id="Masukkan kata sandi Anda"
                        required
                    >
                </div>

                <div class="form-options">
                    <label class="remember-option">
                        <input type="checkbox" name="remember">
                        <span data-en="Remember me" data-id="Ingat saya">
                            Remember me
                        </span>
                    </label>

                    <a href="#"
                        data-en="Forgot password?"
                        data-id="Lupa kata sandi?">
                        Forgot password?
                    </a>
                </div>

                <button type="submit" class="btn btn-primary auth-submit"
                    data-en="Log In" data-id="Masuk">
                    Log In
                </button>

                <p id="login-message" class="form-message"></p>

            </form>

            <div class="auth-divider">
                <span data-en="Don't have an account?"
                    data-id="Belum memiliki akun?">
                    Don't have an account?
                </span>
            </div>

            <a href="register.php" class="register-link"
                data-en="Create an Account"
                data-id="Buat Akun">
                Create an Account
            </a>

        </section>

    </main>

    <footer class="footer auth-footer">
        <p data-en="Making every pet journey easier."
            data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">
            Making every pet journey easier.
        </p>

        <p class="copyright">
            © 2026 PetRide. All rights reserved.
        </p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/auth.js"></script>

</body>
</html>
