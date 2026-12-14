<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/RememberTokenModel.php';
require_once __DIR__ . '/../includes/remember_auth.php';

$userModel = new UserModel($pdo);
$rememberTokenModel = new RememberTokenModel($pdo);
petRideRestoreRememberedSession($userModel, $rememberTokenModel);

$courierLoginMode = (($_GET['role'] ?? '') === 'courier');

$loggedInUser = $_SESSION['user'] ?? null;
if (is_array($loggedInUser)) {
    $dashboardByRole = [
        'admin' => 'admin-dashboard.php',
        'courier' => 'courier-dashboard.php',
        'customer' => 'dashboard.php',
    ];
    $role = (string) ($loggedInUser['role'] ?? '');
    if (isset($dashboardByRole[$role])) {
        header('Location: ' . $dashboardByRole[$role]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $courierLoginMode ? 'Courier Login' : 'Login' ?> | PetRide</title>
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

                <?php if ($courierLoginMode): ?>
                    <h1 data-en="Courier Login" data-id="Masuk Kurir">Courier Login</h1>
                    <p data-en="Sign in to manage your assigned pet journeys."
                        data-id="Masuk untuk mengelola perjalanan hewan yang ditugaskan kepada Anda.">
                        Sign in to manage your assigned pet journeys.
                    </p>
                <?php else: ?>
                    <h1 data-en="Welcome Back!" data-id="Selamat Datang Kembali!">Welcome Back!</h1>
                    <p data-en="Log in to continue your PetRide journey."
                        data-id="Masuk untuk melanjutkan perjalanan Anda bersama PetRide.">
                        Log in to continue your PetRide journey.
                    </p>
                <?php endif; ?>
            </div>

            <div id="saved-accounts" class="saved-accounts" hidden>
                <p class="saved-accounts-heading" data-en="Quick switch · Saved accounts" data-id="Ganti cepat · Akun tersimpan">Quick switch · Saved accounts</p>
                <p class="saved-accounts-help" data-en="Choose an email below, then enter its password." data-id="Pilih email di bawah, lalu masukkan kata sandinya.">Choose an email below, then enter its password.</p>
                <div id="saved-account-list" class="saved-account-list"></div>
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
                        <input type="checkbox" id="remember-me" name="remember_me" value="1">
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

            <?php if ($courierLoginMode): ?>
                <div class="auth-divider">
                    <span data-en="New to PetRide as a courier?" data-id="Baru bergabung sebagai kurir?">
                        New to PetRide as a courier?
                    </span>
                </div>
                <a href="courier-register.php" class="register-link"
                    data-en="Create a Courier Account" data-id="Buat Akun Kurir">
                    Create a Courier Account
                </a>
                <p class="auth-role-links">
                    <a href="login.php" data-en="Customer / Admin Login" data-id="Masuk Pelanggan / Admin">Customer / Admin Login</a>
                </p>
            <?php else: ?>
                <div class="auth-divider">
                    <span data-en="Don't have an account?" data-id="Belum memiliki akun?">
                        Don't have an account?
                    </span>
                </div>
                <a href="register.php" class="register-link"
                    data-en="Create an Account" data-id="Buat Akun">
                    Create an Account
                </a>
                <p class="auth-role-links">
                    <a href="login.php?role=courier" data-en="Courier Login" data-id="Masuk Kurir">Courier Login</a>
                    <span> · </span>
                    <a href="courier-register.php" data-en="Become a Courier" data-id="Daftar sebagai Kurir">Become a Courier</a>
                </p>
            <?php endif; ?>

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
