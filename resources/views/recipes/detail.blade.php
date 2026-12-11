@extends('layouts.app')

@section('content')
@php
    $ingredients = json_decode($recipe->ingredients, true) ?: [];
    $isBookmarked = auth()->check()
        ? \App\Models\Bookmark::where('user_id', auth()->id())->where('recipe_id', $recipe->id)->exists()
        : false;
@endphp

<!-- Sub-Header Halaman 02 -->
<div class="top-bar-box">
    <a href="{{ route('home') }}" style="text-decoration:none; font-weight:700; color:var(--brown-text); font-size:13.5px;">&larr; Kembali ke Katalog</a>

    <span style="font-size:13.5px; font-weight:700; color:var(--gold-text);">
        Status Akun:
        @guest Tamu (Belum Login)
        @elseif(auth()->user()->role === 'member_free') Member Free (Non-Premium)
        @elseif(auth()->user()->role === 'member_premium') Member Premium (VIP)
        @else Admin
        @endguest
    </span>

    @auth
        <form method="POST" action="{{ route('bookmarks.toggle', $recipe->id) }}" style="margin:0;">
            @csrf
            <button type="submit" class="btn {{ $isBookmarked ? 'btn-gold' : 'btn-cream' }}">
                {{ $isBookmarked ? '★ Tersimpan di Favorit' : '☆ Simpan Favorit' }}
            </button>
        </form>
    @else
        <button type="button" onclick="document.getElementById('login-alert-box').style.display='block'" class="btn btn-cream">
            ☆ Simpan Favorit
        </button>
    @endauth
</div>

<!-- Kotak Peringatan Login saat Tamu Klik Simpan Favorit -->
@guest
<div id="login-alert-box" style="display:{{ session('login_required') ? 'block' : 'none' }}; background:#fef3c7; border:1.5px solid #c59b43; border-radius:10px; padding:14px 18px; margin-bottom:16px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <span style="font-size:13.5px; font-weight:700; color:#6e4710;">
            🔒 Anda harus login terlebih dahulu untuk menyimpan resep ke daftar favorit.
        </span>
        <a href="{{ route('login') }}" class="btn btn-brown">Ke Halaman Login</a>
    </div>
</div>
@endguest

@if(session('success'))
    <div class="alert-ok">{{ session('success') }}</div>
@endif

<!-- Judul & Kalkulator Porsi -->
<div class="detail-title-strip">
    <span class="badge-tag {{ $recipe->is_premium ? 'badge-prem' : 'badge-free' }}" style="margin-bottom:4px;">
        {{ $recipe->is_premium ? 'KONTEN EKSKLUSIF PREMIUM' : 'RESEP GRATIS' }}
    </span>
    <h2>
        {{ $recipe->title }} | Chef {{ $recipe->author->name }} | {{ $recipe->cooking_time_minutes }} Menit |
        Kalkulator:
        <button type="button" onclick="changePortion(-1)" style="padding:1px 7px; cursor:pointer;">[-]</button>
        <span id="portion-count" data-base="{{ $recipe->servings }}">{{ $recipe->servings }}</span> Porsi
        <button type="button" onclick="changePortion(1)" style="padding:1px 7px; cursor:pointer;">[+]</button>
    </h2>
</div>

<!-- Area Video Tutorial / Paywall -->
@if($hasFullAccess)
    @if(!empty($recipe->video_url))
        @php
            $url = $recipe->video_url;
            $isYoutube = str_contains($url, 'youtube.com') || str_contains($url, 'youtu.be');
            if ($isYoutube) {
                preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([^&\?\/]+)/', $url, $matches);
                $ytId = $matches[1] ?? '';
            } else {
                $videoSrc = str_starts_with($url, 'http') ? $url : asset($url);
            }
        @endphp

        @if($isYoutube && !empty($ytId))
            <iframe width="100%" height="380" src="https://www.youtube.com/embed/{{ $ytId }}" frameborder="0" allowfullscreen style="border-radius:12px; margin-bottom:18px; border:1.5px solid var(--border-soft);"></iframe>
        @else
            <video width="100%" height="380" controls style="background:#000; border-radius:12px; margin-bottom:18px; border:1.5px solid var(--border-soft);">
                <source src="{{ $videoSrc }}" type="video/mp4">
            </video>
        @endif
    @endif

    @if(!empty($recipe->thumbnail_url))
        <img src="{{ asset($recipe->thumbnail_url) }}" alt="{{ $recipe->title }}" style="width:100%; max-height:380px; object-fit:contain; background:#2c180c; border-radius:12px; margin-bottom:18px;">
    @endif
@else
    <div class="video-locked-banner">
        <h3>[ VIDEO TUTORIAL HD TERKUNCI ]</h3>
        <p>Hanya member premium aktif yang dapat memutar panduan video langkah demi langkah</p>
        <a href="{{ route('plans') }}" class="btn btn-gold" style="padding:10px 24px;">Upgrade ke Premium untuk Menonton</a>
    </div>
@endif

<!-- 2 Kolom Bawah: Daftar Bahan & Langkah Memasak -->
<div class="grid-2-detail">
    <div class="content-panel">
        <h4>Daftar Bahan:</h4>
        @if($hasFullAccess)
            <ul style="margin-left:18px; line-height:1.9; font-size:13.5px;">
                @foreach($ingredients as $item)
                    <li class="ingredient-item" data-raw="{{ $item }}">{{ $item }}</li>
                @endforeach
            </ul>
        @else
            <ul style="margin-left:18px; line-height:1.9; font-size:13.5px;">
                @foreach(array_slice($ingredients, 0, 3) as $item)
                    <li>{{ $item }}</li>
                @endforeach
                <li style="color:var(--gold-text); font-style:italic; font-weight:600;">
                    ...dan {{ max(0, count($ingredients) - 3) }} bumbu rahasia terkunci
                </li>
            </ul>
        @endif
    </div>

    <div class="content-panel">
        <h4>Langkah Memasak:</h4>
        @if($hasFullAccess)
            <p style="white-space:pre-line; line-height:1.85; font-size:13.5px;">{{ $recipe->instructions }}</p>
        @else
            <p style="line-height:1.85; font-size:13.5px;">
                {{ \Illuminate\Support\Str::limit($recipe->instructions, 65, '...') }}
            </p>
        @endif
    </div>
</div>
@endsection