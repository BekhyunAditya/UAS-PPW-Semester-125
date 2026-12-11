@extends('layouts.app')

@section('content')
<div class="form-card">
    <h2 style="font-size:20px; font-weight:800; margin-bottom:4px;">Daftar Akun Member Free</h2>
    <p style="font-size:13px; color:var(--muted-text); margin-bottom:16px;">Buat akun baru untuk menyimpan resep dan akses membership.</p>

    @if($errors->any())
        <div style="background:#fee2e2; color:#991b1b; padding:10px 12px; border-radius:8px; font-size:13px; font-weight:600; margin-bottom:12px;">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label style="font-size:13px; font-weight:700;">Nama Lengkap</label>
        <input type="text" name="name" required>

        <label style="font-size:13px; font-weight:700;">Email</label>
        <input type="email" name="email" required>

        <label style="font-size:13px; font-weight:700;">Password (min. 6 karakter)</label>
        <input type="password" name="password" required>

        <button type="submit" class="btn btn-brown" style="width:100%;">Daftar Sekarang</button>
    </form>
    <p style="text-align:center; font-size:13px; color:var(--muted-text); margin-top:14px;">
        Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--brown-text); font-weight:700;">Masuk</a>
    </p>
</div>
@endsection