@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/plyr@3.8.5/dist/plyr.css">

<style>
    :root {
        --plyr-color-main: #c59b43;
        --plyr-video-background: #1a110b;
    }
    .media-showcase-grid {
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: 18px;
        align-items: stretch;
        margin-bottom: 18px;
    }
    .media-photo-single {
        max-width: 300px;
        margin: 0 auto 18px;
    }
    .media-photo-box {
        background: rgba(255, 253, 248, 0.97);
        border: 1.5px solid var(--border-soft);
        border-radius: 12px;
        padding: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .media-photo-box img {
        width: 100%;
        aspect-ratio: 3 / 4;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid var(--border-soft);
        display: block;
    }
    .media-video-box {
        background: rgba(255, 253, 248, 0.97);
        border: 1.5px solid var(--border-soft);
        border-radius: 12px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 360px;
    }
    .media-video-box.locked-box {
        background: rgba(249, 230, 179, 0.96);
        border: 1.5px solid var(--gold-border);
        text-align: center;
        padding: 28px 24px;
    }
    .video-frame-wrap {
        position: relative;
        width: 100%;
        flex: 1;
        min-height: 330px;
        border-radius: 8px;
        overflow: hidden;
        background: #1a110b;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .video-frame-wrap .plyr {
        width: 100%;
        height: 100%;
        min-height: 330px;
    }
    .video-frame-wrap iframe {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        border: 0;
    }
    .recipe-desc-text {
        font-size: 16px;
        color: var(--brown-text);
        margin-top: 12px;
        line-height: 1.65;
    }
    .recipe-detail-panel h4 {
        font-size: 18px;
        font-weight: 800;
        margin-bottom: 12px;
        color: var(--brown-text);
    }
    .recipe-ingredients-list {
        padding-left: 22px;
        font-size: 16px;
        line-height: 1.9;
        color: var(--brown-text);
    }
    .recipe-instructions-text {
        font-size: 16px;
        line-height: 1.85;
        color: var(--brown-text);
        white-space: pre-line;
    }
    @media (max-width: 820px) {
        .media-showcase-grid {
            grid-template-columns: 1fr;
        }
        .media-photo-box img {
            max-width: 280px;
            margin: 0 auto;
        }
        .media-video-box {
            min-height: 240px;
        }
    }
</style>

@php
    $user = auth()->user();
    $isVipOrAdmin = $user && (
        $user->role === 'admin' ||
        ($user->role === 'member_premium' && (!$user->premium_expired_at || strtotime($user->premium_expired_at) > time()))
    );
    $canWatchVideo = !$recipe->is_premium || $isVipOrAdmin;

    $isBookmarked = $user
        ? \App\Models\Bookmark::where('user_id', $user->id)->where('recipe_id', $recipe->id)->exists()
        : false;

    $videoUrl = trim((string) ($recipe->video_url ?? ''));
    $hasVideo = $videoUrl !== '';
    $embedUrl = null;
    if ($hasVideo) {
        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $videoUrl, $m)) {
            $embedUrl = 'https://www.youtube.com/embed/' . $m[1];
        }
    }

    $ingredients = is_array($recipe->ingredients)
        ? $recipe->ingredients
        : (json_decode($recipe->ingredients, true) ?: array_filter(array_map('trim', explode("\n", (string) $recipe->ingredients))));
@endphp

<!-- Header Judul & Info Resep -->
<div class="detail-title-strip">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:8px;">
        <a href="{{ route('home') }}" class="btn btn-cream" style="padding:6px 14px; font-size:12.5px;">
            &larr; Kembali ke Katalog
        </a>

        <div style="display:flex; align-items:center; gap:8px;">
            <span class="badge-tag {{ $recipe->is_premium ? 'badge-prem' : 'badge-free' }}" style="margin-bottom:0;">
                {{ $recipe->is_premium ? 'PREMIUM (VIP)' : 'GRATIS' }}
            </span>

            @auth
                <form method="POST" action="{{ route('bookmarks.toggle', $recipe->id) }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn {{ $isBookmarked ? 'btn-gold' : 'btn-cream' }}" style="padding:6px 14px; font-size:12.5px;">
                        {{ $isBookmarked ? '★ Tersimpan di Favorit' : '☆ Simpan ke Favorit' }}
                    </button>
                </form>
            @endauth
        </div>
    </div>

    <h2 style="font-size:23px; margin-top:2px;">{{ $recipe->title }}</h2>

    <div style="display:flex; flex-wrap:wrap; gap:16px; font-size:13.5px; color:var(--muted-text); font-weight:600; margin-top:6px;">
        <span>👨‍🍳 Oleh: <strong style="color:var(--brown-text);">{{ $recipe->author->name ?? 'Chef Nusantara' }}</strong></span>
        <span>🏷️ {{ $recipe->category->name ?? 'Nusantara' }}</span>
        <span>⏱️ {{ $recipe->cooking_time_minutes }} Menit</span>
        <span>👤 {{ $recipe->servings }}</span>
    </div>

    @if(!empty($recipe->description))
        <p class="recipe-desc-text">
            {{ $recipe->description }}
        </p>
    @endif
</div>

@if($hasVideo)
    <div class="media-showcase-grid">
        <div class="media-photo-box">
            @if(!empty($recipe->thumbnail_url))
                <img src="{{ asset($recipe->thumbnail_url) }}" alt="{{ $recipe->title }}">
            @else
                <div class="photo-placeholder" style="height:100%; min-height:340px; margin-bottom:0;">
                    [Foto {{ $recipe->title }}]
                </div>
            @endif
        </div>

        @if(!$canWatchVideo)
            <div class="media-video-box locked-box">
                <div style="font-size:34px; margin-bottom:8px;">🔒</div>
                <h3 style="font-size:17px; font-weight:800; color:var(--brown-text); margin-bottom:6px;">
                    Video Tutorial Khusus Member Premium (VIP)
                </h3>
                <p style="font-size:13.5px; color:var(--gold-text); max-width:440px; margin:0 auto 16px; line-height:1.5;">
                    Daftar bahan dan langkah memasak tetap dapat Anda baca di bawah. Upgrade ke akun VIP untuk menonton video panduan lengkap dari chef.
                </p>
                <div>
                    <a href="{{ route('plans') }}" class="btn btn-brown" style="padding:10px 22px;">
                        Upgrade ke VIP Sekarang
                    </a>
                </div>
            </div>
        @else
            <div class="media-video-box">
                <div style="font-size:14px; font-weight:800; color:var(--brown-text); margin-bottom:8px;">
                    🎬 Video Tutorial Memasak
                </div>

                @if(!empty($embedUrl))
                    <div class="video-frame-wrap">
                        <iframe src="{{ $embedUrl }}" title="Video Tutorial {{ $recipe->title }}" allowfullscreen></iframe>
                    </div>
                @else
                    <div class="video-frame-wrap" oncontextmenu="return false;">
                        <video id="recipe-plyr-player" playsinline controls controlsList="nodownload" oncontextmenu="return false;">
                            <source src="{{ str_starts_with($videoUrl, 'http') ? $videoUrl : route('video.stream', ['filename' => basename($videoUrl)]) }}" type="video/mp4">
                            Browser Anda tidak mendukung pemutaran video.
                        </video>
                    </div>
                @endif
            </div>
        @endif
    </div>
@else
    @if(!empty($recipe->thumbnail_url))
        <div class="media-photo-single">
            <div class="media-photo-box">
                <img src="{{ asset($recipe->thumbnail_url) }}" alt="{{ $recipe->title }}">
            </div>
        </div>
    @endif
@endif

<!-- Daftar Bahan & Langkah Memasak -->
<div class="grid-2-detail">
    <div class="content-panel recipe-detail-panel">
        <h4>🥗 Daftar Bahan</h4>
        @if(!empty($ingredients))
            <ul class="recipe-ingredients-list">
                @foreach($ingredients as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        @else
            <p style="font-size:15px; color:var(--muted-text);">Belum ada rincian bahan.</p>
        @endif
    </div>

    <div class="content-panel recipe-detail-panel">
        <h4>🍳 Langkah Memasak</h4>
        <div class="recipe-instructions-text">{{ $recipe->instructions }}</div>
    </div>
</div>
@php
    $reviews = \App\Models\Review::with('user')
        ->where('recipe_id', $recipe->id)
        ->orderByDesc('id')
        ->get();
    $avgRating = $reviews->count() > 0 ? round($reviews->avg('rating'), 1) : 0;
@endphp

<!-- Bagian Rating & Ulasan Pengguna -->
<div class="content-panel" style="margin-top:18px; min-height:auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <h4 style="margin:0; font-size:18px;">
            ⭐ Rating &amp; Ulasan Pengguna ({{ $reviews->count() }} Ulasan)
        </h4>
        <span class="badge-tag badge-prem" style="margin:0; font-size:12.5px;">
            Rata-rata: {{ $reviews->count() > 0 ? $avgRating . ' / 5.0 ★' : 'Belum ada rating' }}
        </span>
    </div>

    @if(session('success'))
        <div class="alert-ok">{{ session('success') }}</div>
    @endif

    @auth
        <form method="POST" action="{{ route('reviews.store', $recipe->id) }}" style="background:var(--box-cream); border:1.5px solid var(--border-soft); border-radius:10px; padding:14px; margin-bottom:16px;">
            @csrf
            <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center; margin-bottom:10px;">
                <label style="font-size:13px; font-weight:700;">Beri Penilaian:</label>
                <select name="rating" required style="width:auto; margin:0; padding:6px 12px;">
                    <option value="5">⭐⭐⭐⭐⭐ (5 - Sangat Lezat)</option>
                    <option value="4">⭐⭐⭐⭐ (4 - Enak)</option>
                    <option value="3">⭐⭐⭐ (3 - Cukup)</option>
                    <option value="2">⭐⭐ (2 - Kurang)</option>
                    <option value="1">⭐ (1 - Tidak Cocok)</option>
                </select>
            </div>
            <textarea name="comment" rows="2" placeholder="Bagikan pengalaman memasak resep ini..." required style="width:100%; padding:9px 12px; border:1.5px solid var(--border-soft); border-radius:8px; font-size:13.5px; margin-bottom:10px;"></textarea>
            <button type="submit" class="btn btn-brown" style="padding:8px 18px;">Kirim Ulasan</button>
        </form>
    @else
        <p style="font-size:13.5px; color:var(--muted-text); margin-bottom:14px;">
            <a href="{{ route('login') }}" style="color:var(--brown-text); font-weight:700;">Login</a> untuk memberikan rating dan ulasan pada resep ini.
        </p>
    @endauth

    @forelse($reviews as $rev)
        <div style="padding:12px 0; border-top:1px solid var(--border-soft); display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
            <div>
                <div style="font-size:13.5px; font-weight:800; color:var(--brown-text);">
                    {{ $rev->user->name ?? 'Pengguna' }}
                    <span style="color:#c59b43; margin-left:6px;">{{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}</span>
                </div>
                <p style="font-size:14px; color:var(--brown-text); margin-top:4px; line-height:1.55;">{{ $rev->comment }}</p>
            </div>

            @if(auth()->check() && (auth()->user()->role === 'admin' || (int) auth()->id() === (int) $rev->user_id))
                <form method="POST" action="{{ route('reviews.destroy', $rev->id) }}" style="margin:0;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" style="padding:4px 10px; font-size:11.5px;">Hapus</button>
                </form>
            @endif
        </div>
    @empty
        <p style="font-size:13.5px; color:var(--muted-text);">Belum ada ulasan untuk resep ini. Jadilah yang pertama mengulas!</p>
    @endforelse
</div>
<script src="https://cdn.jsdelivr.net/npm/plyr@3.8.5/dist/plyr.polyfilled.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const videoEl = document.getElementById('recipe-plyr-player');
        if (videoEl && typeof Plyr !== 'undefined') {
            new Plyr(videoEl, {
                controls: [
                    'play-large',
                    'play',
                    'progress',
                    'current-time',
                    'duration',
                    'mute',
                    'volume',
                    'settings',
                    'pip',
                    'fullscreen'
                ],
                settings: ['speed'],
                speed: { selected: 1, options: [0.5, 0.75, 1, 1.25, 1.5, 2] }
            });
        }
    });
</script>
@endsection