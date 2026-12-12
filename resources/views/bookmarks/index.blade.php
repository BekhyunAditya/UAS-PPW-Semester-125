@extends('layouts.app')

@section('content')
<div class="top-bar-box">
    <span class="brand-title">Daftar Resep Favorit Tersimpan</span>
    <a href="{{ route('home') }}" class="btn btn-cream">&larr; Kembali ke Katalog</a>
</div>

@guest
    <div class="promo-banner" style="padding:32px 20px;">
        <h4>🔒 Anda Harus Login Terlebih Dahulu</h4>
        <p>Silakan masuk ke akun DapurNusantara+ terlebih dahulu untuk melihat dan menyimpan resep favoritmu.</p>
        <a href="{{ route('login') }}" class="btn btn-brown" style="padding:10px 24px;">Login Sekarang</a>
    </div>
@else
    @if(session('success'))
        <div class="alert-ok">{{ session('success') }}</div>
    @endif

    @if($recipes->isEmpty())
        <div class="promo-banner">
            <h4>Belum Ada Resep Favorit</h4>
            <p>Klik tombol "Simpan Favorit" di dalam halaman resep untuk menyimpannya di sini.</p>
            <a href="{{ route('home') }}" class="btn btn-brown">Jelajahi Katalog Resep</a>
        </div>
    @else
        <div class="grid-3" style="align-items:start;">
            @foreach($recipes as $r)
                <div class="recipe-card {{ $r->is_premium ? 'premium-border' : '' }}">
                    <div>
                        @if(!empty($r->thumbnail_url))
                            <img src="{{ asset($r->thumbnail_url) }}" alt="{{ $r->title }}" style="width:100%; height:auto; display:block; border-radius:8px; margin-bottom:12px;">
                        @else
                            <div class="photo-placeholder">[Foto {{ $r->title }}]</div>
                        @endif

                        <span class="badge-tag {{ $r->is_premium ? 'badge-prem' : 'badge-free' }}">
                            {{ $r->is_premium ? 'PREMIUM (LOCK)' : 'GRATIS' }}
                        </span>
                        <h3>{{ $r->title }}</h3>
                        <div class="recipe-sub">{{ $r->category->name }} | {{ $r->cooking_time_minutes }} Menit</div>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <a href="{{ route('recipes.show', $r->id) }}" class="btn btn-brown" style="flex:1;">Buka Resep</a>
                        <form method="POST" action="{{ route('bookmarks.toggle', $r->id) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endguest
@endsection