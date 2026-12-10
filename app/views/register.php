<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | PetRide</title>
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

            <a href="login.php" class="login-link"
                data-en="Log In" data-id="Masuk">
                Log In
            </a>
        </div>
    </header>

    <main class="auth-container">
        <section class="auth-card register-card">
            <div class="auth-heading">
                <span class="auth-icon">🐾</span>
                <h1 data-en="Create Your Account" data-id="Buat Akun Anda">
                    Create Your Account
                </h1>
                <p
                    data-en="Join PetRide and make your pet's journeys easier."
                    data-id="Bergabunglah dengan PetRide dan buat perjalanan hewan Anda lebih mudah.">
                    Join PetRide and make your pet's journeys easier.
                </p>
            </div>

            <form id="register-form">
                <div class="form-group">
                    <label for="full-name" data-en="Full Name" data-id="Nama Lengkap">
                        Full Name
                    </label>
                    <input
                        type="text"
                        id="full-name"
                        name="full_name"
                        placeholder="Enter your full name"
                        data-placeholder-en="Enter your full name"
                        data-placeholder-id="Masukkan nama lengkap Anda"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="register-email" data-en="Email Address" data-id="Alamat Email">
                        Email Address
                    </label>
                    <input
                        type="email"
                        id="register-email"
                        name="email"
                        placeholder="Enter your email"
                        data-placeholder-en="Enter your email"
                        data-placeholder-id="Masukkan email Anda"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="phone" data-en="Phone Number" data-id="Nomor Telepon">
                        Phone Number
                    </label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Enter your phone number"
                        data-placeholder-en="Enter your phone number"
                        data-placeholder-id="Masukkan nomor telepon Anda"
                        autocomplete="tel"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="register-password" data-en="Password" data-id="Kata Sandi">
                        Password
                    </label>
                    <input
                        type="password"
                        id="register-password"
                        name="password"
                        placeholder="Create a password"
                        data-placeholder-en="Create a password"
                        data-placeholder-id="Buat kata sandi"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="confirm-password" data-en="Confirm Password" data-id="Konfirmasi Kata Sandi">
                        Confirm Password
                    </label>
                    <input
                        type="password"
                        id="confirm-password"
                        name="confirm_password"
                        placeholder="Enter your password again"
                        data-placeholder-en="Enter your password again"
                        data-placeholder-id="Masukkan kembali kata sandi Anda"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary auth-submit"
                    data-en="Create Account" data-id="Buat Akun">
                    Create Account
                </button>

                <p id="register-message" class="form-message" aria-live="polite"></p>
            </form>

            <div class="auth-divider">
                <span data-en="Already have an account?" data-id="Sudah memiliki akun?">
                    Already have an account?
                </span>
            </div>

            <a href="login.php" class="register-link"
                data-en="Log In" data-id="Masuk">
                Log In
            </a>
            <p class="auth-role-links">
                <a href="courier-register.php" data-en="Want to join as a courier?" data-id="Ingin bergabung sebagai kurir?">Want to join as a courier?</a>
            </p>
        </section>
    </main>

    <footer class="footer auth-footer">
        <p data-en="Making every pet journey easier."
            data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">
            Making every pet journey easier.
        </p>
        <p class="copyright">© 2026 PetRide. All rights reserved.</p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/auth.js"></script>

</body>
</html>
