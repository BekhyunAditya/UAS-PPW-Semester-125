@extends('layouts.app')

@section('content')
<div class="form-card">
    <h2 style="font-size:20px; font-weight:800; margin-bottom:4px;">Masuk ke DapurNusantara+</h2>
    <p style="font-size:13px; color:var(--muted-text); margin-bottom:16px;">Masuk untuk menyimpan resep favorit atau mengelola akun.</p>

    @if($errors->any())
        <div style="background:#fee2e2; color:#991b1b; padding:10px 12px; border-radius:8px; font-size:13px; font-weight:600; margin-bottom:12px;">
            {{ $errors->first() }}
        </div>
    @endif
    @if(session('success'))
        <div class="alert-ok">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label style="font-size:13px; font-weight:700;">Email</label>
        <input type="email" name="email" placeholder="andi@demo.test" required>

        <label style="font-size:13px; font-weight:700;">Password</label>
        <input type="password" name="password" placeholder="123456" required>

        <button type="submit" class="btn btn-brown" style="width:100%;">Masuk</button>
    </form>
    <p style="text-align:center; font-size:13px; color:var(--muted-text); margin-top:14px;">
        Belum punya akun? <a href="{{ route('register') }}" style="color:var(--brown-text); font-weight:700;">Daftar Gratis</a>
    </p>
</div>
@endsection