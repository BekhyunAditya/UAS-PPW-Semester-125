@extends('layouts.app')

@section('content')
<!-- Splash / Loading Page memakai bg-batik.jpg -->
<div id="dn-splash" style="display:none; position:fixed; inset:0; background:#ffffff url('{{ asset('images/bg-batik.jpg') }}') center/100% 100% no-repeat; z-index:9999; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:24px;">
    <div style="position:relative; z-index:2;">
        <h1 style="font-family:'Playfair Display', serif; font-size:clamp(42px, 7vw, 76px); font-weight:800; line-height:1.05; color:#f3dfb9; -webkit-text-stroke:2.5px #3f2312; text-shadow:4px 5px 0px #5e1d14; letter-spacing:2px; margin-bottom:28px;">
            DAPUR<br>NUSANTARA
        </h1>
        <button type="button" onclick="closeSplash()" class="btn btn-gold" style="padding:11px 64px; font-size:15px;">
            Masuk
        </button>
    </div>
</div>

<script>
    if (!sessionStorage.getItem('dn_welcomed')) {
        document.getElementById('dn-splash').style.display = 'flex';
    }
    function closeSplash() {
        sessionStorage.setItem('dn_welcomed', '1');
        document.getElementById('dn-splash').style.display = 'none';
    }
</script>

<style>
    #catalog-sticky-box {
        position: -webkit-sticky;
        position: sticky;
        top: 94px;
        z-index: 40;
        background: rgba(255, 252, 245, 0.98);
        border: 1.5px solid var(--border-soft);
        padding: 12px 14px;
        margin: 0 0 14px 0;
        border-radius: 14px;
        box-shadow: 0 8px 18px rgba(63, 35, 18, 0.08);
    }
    .horizontal-recipe-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .h-recipe-card {
        display: flex;
        align-items: stretch;
        background: rgba(255, 253, 248, 0.97);
        border: 1.5px solid var(--border-soft);
        border-radius: 14px;
        overflow: hidden;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        box-shadow: 0 3px 10px rgba(63, 35, 18, 0.05);
    }
    .h-recipe-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(63, 35, 18, 0.12);
        border-color: var(--gold-border);
    }
    .h-recipe-thumb {
        width: 155px;
        min-width: 155px;
        aspect-ratio: 3 / 4;
        background: #f5ebd6;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        text-decoration: none;
        color: var(--muted-text);
        font-size: 12px;
        font-weight: 700;
        text-align: center;
    }
    .h-recipe-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .h-recipe-body {
        flex: 1;
        padding: 16px 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
    }
    .h-recipe-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }
    .h-recipe-title {
        font-size: 19px;
        font-weight: 800;
        color: var(--brown-text);
        text-decoration: none;
        line-height: 1.3;
        display: block;
        margin-bottom: 6px;
    }
    .h-recipe-title:hover {
        color: var(--gold-text);
    }
    .h-recipe-ingredients {
        font-size: 13px;
        color: var(--muted-text);
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin-bottom: 10px;
    }
    .h-recipe-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        font-size: 12.5px;
        color: var(--muted-text);
        font-weight: 600;
        margin-bottom: 8px;
    }
    .h-recipe-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 8px;
        border-top: 1px dashed var(--border-soft);
    }
    .h-chef-info {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 700;
        color: var(--brown-text);
    }
    .h-chef-avatar {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: var(--gold-fill);
        border: 1px solid var(--gold-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 800;
        color: var(--brown-text);
    }
    @media (max-width: 640px) {
        .h-recipe-thumb {
            width: 120px;
            min-width: 120px;
        }
        .h-recipe-title {
            font-size: 16px;
        }
    }
</style>

<!-- Bagian Tetap (Tidak Ikut Ter-scroll): Banner Promo (Khusus Free) + Filter Kategori -->
<div id="catalog-sticky-box">
    @if(!auth()->check() || auth()->user()->role === 'member_free')
        <!-- Banner Promo Membership (Hanya Akun Free / Belum Login) -->
        <div class="promo-banner" style="margin-bottom:12px;">
            <h4>BANNER PROMO MEMBERSHIP (MONETISASI)</h4>
            <p>"Buka 500+ Resep Rahasia Chef &amp; Video Tutorial — Mulai Rp 29.000/bulan"</p>
            <a href="{{ route('plans') }}" class="btn btn-brown">Lihat Paket Langganan</a>
        </div>
    @endif

    <!-- Filter Kategori Dinamis dari Database -->
    <div class="filter-row" style="margin-bottom:0; justify-content:space-between;">
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <span>Filter Kategori:</span>
            <a href="{{ route('home', ['filter' => 'all']) }}" class="pill {{ $filter === 'all' ? 'active' : '' }}">Semua</a>
            @foreach($categories as $cat)
                <a href="{{ route('home', ['filter' => strtolower($cat->name)]) }}"
                   class="pill {{ strtolower($filter) === strtolower($cat->name) || (string)$filter === (string)$cat->id ? 'active' : '' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>

        @if(auth()->check() && auth()->user()->role === 'admin')
            <form method="POST" action="{{ route('admin.categories.store') }}" style="display:flex; align-items:center; gap:6px; margin:0;">
                @csrf
                <input type="text" name="name" placeholder="Kategori baru..." required style="padding:6px 10px; border:1.5px solid var(--border-soft); border-radius:8px; font-size:12.5px; margin:0; width:155px;">
                <button type="submit" class="btn btn-brown" style="padding:6px 12px; font-size:12.5px;">+ Kategori</button>
            </form>
        @endif
    </div>
</div>

@php
    $bookmarkedIds = auth()->check()
        ? \App\Models\Bookmark::where('user_id', auth()->id())->pluck('recipe_id')->toArray()
        : [];
@endphp

<!-- Daftar Kartu Resep Horizontal (Foto Vertikal 3:4 di Kiri) -->
<div class="horizontal-recipe-list">
    @forelse($recipes as $r)
        @php
            $ingList = json_decode($r->ingredients, true) ?: [];
            $ingPreview = implode(' • ', array_slice($ingList, 0, 8));
            $chefName = $r->author->name ?? 'Chef Nusantara';
            $isSaved = in_array($r->id, $bookmarkedIds);
        @endphp

        <div class="h-recipe-card">
            <a href="{{ route('recipes.show', $r->id) }}" class="h-recipe-thumb">
                @if(!empty($r->thumbnail_url))
                    <img src="{{ asset($r->thumbnail_url) }}" alt="{{ $r->title }}">
                @else
                    <span style="padding:10px;">[Foto {{ $r->title }}]</span>
                @endif
            </a>

            <div class="h-recipe-body">
                <div>
                    <div class="h-recipe-top">
                        <a href="{{ route('recipes.show', $r->id) }}" class="h-recipe-title">
                            {{ $r->title }}
                        </a>

                        @auth
                            <form method="POST" action="{{ route('bookmarks.toggle', $r->id) }}" style="margin:0;">
                                @csrf
                                <button type="submit" title="{{ $isSaved ? 'Hapus dari Favorit' : 'Simpan ke Favorit' }}" style="background:none; border:none; font-size:20px; cursor:pointer; color:{{ $isSaved ? '#c59b43' : 'var(--muted-text)' }}; padding:2px 4px;">
                                    {{ $isSaved ? '★' : '☆' }}
                                </button>
                            </form>
                        @endauth
                    </div>

                    @if(!empty($ingPreview))
                        <div class="h-recipe-ingredients">{{ $ingPreview }}</div>
                    @endif

                    <div class="h-recipe-meta">
                        <span>⏱️ {{ $r->cooking_time_minutes }} menit</span>
                        <span>👤 {{ $r->servings }}</span>
                        <span>🏷️ {{ $r->category->name ?? 'Nusantara' }}</span>
                    </div>
                </div>

                <div class="h-recipe-footer">
                    <div class="h-chef-info">
                        <span class="h-chef-avatar">{{ strtoupper(substr($chefName, 0, 1)) }}</span>
                        <span>{{ $chefName }}</span>
                    </div>

                    <a href="{{ route('recipes.show', $r->id) }}" class="btn btn-cream" style="padding:6px 18px; font-size:13px;">
                        Buka Resep
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="promo-banner">
            <h4>Belum Ada Resep Ditemukan</h4>
            <p>Coba ganti filter kategori atau kata kunci pencarian Anda.</p>
        </div>
    @endforelse
</div>

<script>
    function updateStickyTop() {
        const topBar = document.querySelector('header.top-bar-box');
        const stickyBox = document.getElementById('catalog-sticky-box');
        if (!topBar || !stickyBox) return;
        const barHeight = topBar.offsetHeight;
        stickyBox.style.top = (14 + barHeight + 10) + 'px';
    }
    window.addEventListener('load', updateStickyTop);
    window.addEventListener('resize', updateStickyTop);
    updateStickyTop();
</script>
@endsection