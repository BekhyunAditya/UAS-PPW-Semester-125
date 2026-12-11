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

<!-- Banner Promo Membership (Monetisasi) -->
<div class="promo-banner">
    <h4>BANNER PROMO MEMBERSHIP (MONETISASI)</h4>
    <p>"Buka 500+ Resep Rahasia Chef &amp; Video Tutorial HD — Mulai Rp 29.000/bulan"</p>
    <a href="{{ route('plans') }}" class="btn btn-brown">Lihat Paket Langganan</a>
</div>

<!-- Filter Akses -->
<div class="filter-row">
    <span>Filter Akses:</span>
    <a href="{{ route('home', ['filter' => 'all']) }}" class="pill {{ $filter === 'all' ? 'active' : '' }}">Semua</a>
    <a href="{{ route('home', ['filter' => 'free']) }}" class="pill {{ $filter === 'free' ? 'active' : '' }}">Gratis</a>
    <a href="{{ route('home', ['filter' => 'premium']) }}" class="pill pill-gold {{ $filter === 'premium' ? 'active' : '' }}">Khusus Premium</a>
    <a href="{{ route('home', ['filter' => 'nusantara']) }}" class="pill {{ $filter === 'nusantara' ? 'active' : '' }}">Nusantara</a>
    <a href="{{ route('home', ['filter' => 'dessert']) }}" class="pill {{ $filter === 'dessert' ? 'active' : '' }}">Dessert</a>
</div>

<!-- Grid Katalog Resep -->
<div class="grid-3">
    @foreach($recipes as $r)
        <div class="recipe-card {{ $r->is_premium ? 'premium-border' : '' }}">
            <div>
                <div class="photo-placeholder">[Foto {{ $r->title }}]</div>

                <span class="badge-tag {{ $r->is_premium ? 'badge-prem' : 'badge-free' }}">
                    {{ $r->is_premium ? 'PREMIUM (LOCK)' : 'GRATIS' }}
                </span>

                <h3>{{ $r->title }}</h3>
                <div class="recipe-sub">
                    {{ $r->category->name }} | {{ $r->cooking_time_minutes }} Menit
                </div>
            </div>

            <a href="{{ route('recipes.show', $r->id) }}" class="btn {{ $r->is_premium ? 'btn-gold' : 'btn-cream' }}" style="width:100%;">
                {{ $r->is_premium ? 'Preview Resep' : 'Buka Resep' }}
            </a>
        </div>
    @endforeach
</div>
@endsection