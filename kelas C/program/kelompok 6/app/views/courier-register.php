<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create a Courier Account | PetRide</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/auth.css">
</head>
<body>

    <header class="navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>

        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">🇬🇧 EN</button>
            <a href="login.php?role=courier" class="login-link"
                data-en="Courier Login" data-id="Masuk Kurir">Courier Login</a>
        </div>
    </header>

    <main class="auth-container">
        <section class="auth-card register-card">
            <div class="auth-heading">
                <span class="auth-icon">🛵</span>
                <h1 data-en="Become a PetRide Courier" data-id="Jadi Kurir PetRide">Become a PetRide Courier</h1>
                <p data-en="Create your courier account to manage pet journeys and assigned tasks."
                    data-id="Buat akun kurir untuk mengelola perjalanan hewan dan tugas yang ditugaskan.">
                    Create your courier account to manage pet journeys and assigned tasks.
                </p>
            </div>

            <div class="courier-registration-note">
                <strong data-en="A quick note" data-id="Informasi penting">A quick note</strong>
                <p data-en="Your courier profile starts as Unavailable. You can change your availability from your courier dashboard whenever you are ready."
                    data-id="Profil kurir Anda dimulai dengan status Tidak Tersedia. Anda dapat mengubah ketersediaan melalui dasbor kurir kapan saja saat siap.">
                    Your courier profile starts as Unavailable. You can change your availability from your courier dashboard when you are ready.
                </p>
            </div>

            <form id="courier-register-form">
                <div class="form-group">
                    <label for="courier-full-name" data-en="Full Name" data-id="Nama Lengkap">Full Name</label>
                    <input type="text" id="courier-full-name" name="full_name"
                        placeholder="Enter your full name"
                        data-placeholder-en="Enter your full name"
                        data-placeholder-id="Masukkan nama lengkap Anda"
                        autocomplete="name" required>
                </div>

                <div class="form-group">
                    <label for="courier-register-email" data-en="Email Address" data-id="Alamat Email">Email Address</label>
                    <input type="email" id="courier-register-email" name="email"
                        placeholder="Enter your email"
                        data-placeholder-en="Enter your email"
                        data-placeholder-id="Masukkan email Anda"
                        autocomplete="email" required>
                </div>

                <div class="form-group">
                    <label for="courier-phone" data-en="Phone Number" data-id="Nomor Telepon">Phone Number</label>
                    <input type="tel" id="courier-phone" name="phone"
                        placeholder="Enter your phone number"
                        data-placeholder-en="Enter your phone number"
                        data-placeholder-id="Masukkan nomor telepon Anda"
                        autocomplete="tel" required>
                </div>

                <div class="form-group">
                    <label for="courier-register-password" data-en="Password" data-id="Kata Sandi">Password</label>
                    <input type="password" id="courier-register-password" name="password"
                        placeholder="Create a password"
                        data-placeholder-en="Create a password"
                        data-placeholder-id="Buat kata sandi"
                        autocomplete="new-password" minlength="8" required>
                </div>

                <div class="form-group">
                    <label for="courier-confirm-password" data-en="Confirm Password" data-id="Konfirmasi Kata Sandi">Confirm Password</label>
                    <input type="password" id="courier-confirm-password" name="confirm_password"
                        placeholder="Enter your password again"
                        data-placeholder-en="Enter your password again"
                        data-placeholder-id="Masukkan kembali kata sandi Anda"
                        autocomplete="new-password" minlength="8" required>
                </div>

                <button type="submit" class="btn btn-primary auth-submit"
                    data-en="Create Courier Account" data-id="Buat Akun Kurir">Create Courier Account</button>
                <p id="courier-register-message" class="form-message" aria-live="polite"></p>
            </form>

            <div class="auth-divider">
                <span data-en="Already have a courier account?" data-id="Sudah memiliki akun kurir?">
                    Already have a courier account?
                </span>
            </div>
            <a href="login.php?role=courier" class="register-link"
                data-en="Log In to Courier Portal" data-id="Masuk ke Portal Kurir">
                Log In to Courier Portal
            </a>
        </section>
    </main>

    <footer class="footer auth-footer">
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">
            Making every pet journey easier.
        </p>
        <p class="copyright">© 2026 PetRide. All rights reserved.</p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/auth.js"></script>
</body>
</html>
