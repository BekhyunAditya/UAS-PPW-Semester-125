@php($isReset = $mode === 'reset')
@php($isEmbedded = ! empty($embedded))

@if (! $isEmbedded)
<main class="wadah">
    <div class="container">
        <div class="card-login">
@endif
            <form class="form-login" data-password-page="{{ $mode }}">
                <h1 class="title">{{ $isReset ? 'Atur ulang password' : 'Lupa password' }}</h1>
                @if ($isReset)
                    <div class="input-box">
                        <input type="password" class="input" id="new-password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
                        <label for="new-password">Password baru</label>
                    </div>
                    <div class="input-box">
                        <input type="password" class="input" id="confirm-password" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password">
                        <label for="confirm-password">Konfirmasi password</label>
                    </div>
                @else
                    <p class="password-helper-text">Masukkan email akun Anda. Jika email terdaftar, tautan reset password akan dikirim.</p>
                    <div class="input-box">
                        <input type="email" class="input" id="email" name="email" required maxlength="255" autocomplete="email">
                        <label for="email">Email terdaftar</label>
                    </div>
                @endif
                <p role="alert" class="master-error"></p>
                <p data-password-message role="status"></p>
                <button type="submit" class="btn-submit">{{ $isReset ? 'Simpan password' : 'Kirim tautan reset' }}</button>
                <p class="password-nav-links">
                    @if (! $isReset)
                        <a href="/loginPJ.html" data-password-back>Kembali ke Login PJ</a> &middot; <a href="/loginAdmin.html" data-password-alt>Login Admin</a>
                    @else
                        <a href="/loginPJ.html">Login PJ</a> &middot; <a href="/loginAdmin.html">Login Admin</a>
                    @endif
                </p>
            </form>
@if (! $isEmbedded)
        </div>
    </div>
</main>
@endif
