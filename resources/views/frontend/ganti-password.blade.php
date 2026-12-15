@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css?v=2">
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP" />
@endsection

@section('content')
<div class="staf-layout">
<x-frontend.dashboard-sidebar active="profile" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Ganti Password</h1><p>Beranda › Dashboard › Ganti Password</p></section>
<section class="staf-page-content">

<p id="change-password-message" class="account-message" role="alert" aria-live="polite" hidden></p>
<div class="staf-profile-form">
    <form id="change-password-form">
        <div class="staf-form-group"><label for="current-password">Password Saat Ini</label><input class="staf-form-control" id="current-password" name="current_password" type="password" required autocomplete="current-password"></div>
        <div class="staf-form-group"><label for="new-password">Password Baru</label><input class="staf-form-control" id="new-password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
        <div class="staf-form-group"><label for="password-confirmation">Konfirmasi Password Baru</label><input class="staf-form-control" id="password-confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div>
        <div class="staf-profile-actions"><button class="staf-primary-btn" type="submit" id="change-password-submit">Simpan Password</button></div>
        <p class="staf-note">Password baru minimal 8 karakter. Setelah diganti, Anda akan diarahkan ke dashboard.</p>
    </form>
</div>

</section>
</main>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('change-password-form');
        const message = document.getElementById('change-password-message');
        const submitButton = document.getElementById('change-password-submit');

        if (!form || !window.WebBempAuth) {
            return;
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            message.hidden = true;
            submitButton.disabled = true;

            const formData = new FormData(form);

            try {
                await window.WebBempAuth.apiRequest('/api/ganti-password', {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        current_password: formData.get('current_password'),
                        password: formData.get('password'),
                        password_confirmation: formData.get('password_confirmation'),
                    }),
                });

                window.location.assign('/dashboard/staf');
            } catch (error) {
                const validationMessages = Object.values(error.errors || {}).flat();
                message.textContent = validationMessages.join(' ') || error.message || 'Ganti password gagal. Silakan coba lagi.';
                message.classList.add('is-error');
                message.hidden = false;
                submitButton.disabled = false;
            }
        });
    });
</script>
@endsection
