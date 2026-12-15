@php($isPj = $role === 'PJ')

<main>
    <div class="wadah">
        @include('frontend.components.breadcrumb', [
            'links' => [['label' => 'Beranda', 'url' => 'index.html']],
            'current' => 'Login ' . $role,
        ])
    </div>

    <div class="container">
        <div class="content">
            <div class="contact-info">
                <p class="info-title">Selamat datang, {{ $role }}</p>
                <div class="gambar-info" aria-label="Ilustrasi mahasiswa MATRA">
                    <img class="tokoh-utama-info" src="{{ asset('assets/images/main.webp') }}" alt="#">
                </div>
            </div>

            <div class="card-login">
                <div class="auth-role-tabs">
                    <a class="{{ $isPj ? 'auth-role-tab-active' : 'auth-role-tab' }}" href="loginPJ.html">Login PJ</a>
                    <a class="{{ $isPj ? 'auth-role-tab' : 'auth-role-tab-active' }}" href="loginAdmin.html">Login Admin</a>
                </div>
                <div class="card-login-login">
                    <form action="/api/login" method="post" class="form-login" data-login data-login-role="{{ $isPj ? 'PJ' : 'ADMIN' }}">
                        <h1 class="title">Masuk dengan akun {{ $role }} Anda</h1>
                        <div class="input-box">
                            <input id="{{ $inputPrefix }}-email" type="email" name="email" class="input" autocomplete="username" maxlength="255" required>
                            <label for="{{ $inputPrefix }}-email">Email</label>
                            <span aria-hidden="true">Email</span>
                        </div>
                        <div class="input-box">
                            <input id="{{ $inputPrefix }}-password" type="password" name="password" class="input" autocomplete="current-password" required>
                            <label for="{{ $inputPrefix }}-password">Password</label>
                            <span aria-hidden="true">Password</span>
                        </div>
                        <p class="auth-error" id="error" role="alert"></p>
                        <a class="dash-lihat-semua" href="/forgotPassword.html?asal={{ $isPj ? 'pj' : 'admin' }}">Lupa password?</a>
                        <input type="submit" value="Login" class="btn-submit">
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
