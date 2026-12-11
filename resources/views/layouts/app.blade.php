<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DapurNusantara+ — Platform Resep & Video Tutorial</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

        :root {
            --card-surface: #ffffff;
            --box-cream: #fcf5e3;
            --gold-fill: #f9e6b3;
            --gold-fill-hover: #f3d689;
            --gold-border: #c59b43;
            --gold-text: #6e4710;
            --brown-dark: #3f2312;
            --brown-hover: #291509;
            --brown-text: #2c180c;
            --muted-text: #735c43;
            --border-soft: #d6be8a;
            --placeholder-bg: #efe3c8;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif; }

        body {
            background-color: #ffffff;
            background-image: url("{{ asset('images/bg-batik.jpg') }}");
            background-size: 100% 100%;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            color: var(--brown-text);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .page-wrapper {
            position: relative;
            z-index: 1;
            max-width: 1080px;
            margin: 0 auto;
            padding: 36px 24px 54px;
        }

        /* Bar Atas (Navbar / Header Box sesuai Mockup 01-04) */
        .top-bar-box {
            background: rgba(255, 253, 248, 0.96);
            border: 1.5px solid var(--border-soft);
            border-radius: 10px;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 16px;
            box-shadow: 0 2px 10px rgba(63, 35, 18, 0.05);
        }

        .brand-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--brown-text);
            text-decoration: none;
            white-space: nowrap;
        }

        .search-form {
            flex: 1;
            max-width: 360px;
            position: relative;
            display: flex;
            align-items: center;
        }
        .search-form input {
            width: 100%;
            padding: 8px 36px 8px 14px;
            border: 1.5px solid var(--border-soft);
            border-radius: 8px;
            background: #ffffff;
            font-size: 13px;
            color: var(--brown-text);
            margin: 0;
        }
        .search-form input:focus { outline: none; border-color: var(--gold-border); }
        .search-form button {
            position: absolute;
            right: 8px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            color: var(--muted-text);
        }

        .nav-group { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

        /* Tombol Utama */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1.5px solid var(--border-soft);
            transition: all 0.15s ease;
        }
        .btn-gold { background: var(--gold-fill); color: var(--brown-text); border-color: var(--gold-border); }
        .btn-gold:hover { background: var(--gold-fill-hover); }
        .btn-cream { background: var(--card-surface); color: var(--brown-text); border-color: var(--border-soft); }
        .btn-cream:hover { background: var(--box-cream); }
        .btn-brown { background: var(--brown-dark); color: #ffffff; border-color: var(--brown-dark); }
        .btn-brown:hover { background: var(--brown-hover); }
        .btn-danger { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }

        /* Banner Promo Membership (Mockup 01) */
        .promo-banner {
            background: rgba(249, 230, 179, 0.94);
            border: 1.5px solid var(--gold-border);
            border-radius: 10px;
            padding: 18px 20px;
            text-align: center;
            margin-bottom: 16px;
        }
        .promo-banner h4 { font-size: 14px; font-weight: 800; color: var(--brown-text); margin-bottom: 4px; }
        .promo-banner p { font-size: 13px; color: var(--gold-text); margin-bottom: 12px; }

        /* Filter Bar (Mockup 01) */
        .filter-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
        .filter-row span { font-size: 13px; font-weight: 700; margin-right: 4px; }
        .pill {
            padding: 7px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.95);
            color: var(--brown-text);
            border: 1.5px solid var(--border-soft);
        }
        .pill.pill-gold { background: var(--gold-fill); border-color: var(--gold-border); }
        .pill.active { background: var(--brown-dark); color: #ffffff; border-color: var(--brown-dark); }

        /* Grid 3 Kolom Resep (Mockup 01) */
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 18px; }
        .recipe-card {
            background: rgba(255, 255, 255, 0.97);
            border: 1.5px solid var(--border-soft);
            border-radius: 12px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 3px 10px rgba(63, 35, 18, 0.05);
        }
        .recipe-card.premium-border { border: 2px solid var(--gold-border); }
        .photo-placeholder {
            width: 100%;
            height: 150px;
            background: var(--placeholder-bg);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--muted-text);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 12px;
            text-align: center;
            padding: 10px;
        }
        .badge-tag {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            padding: 4px 12px;
            border-radius: 6px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .badge-free { background: var(--card-surface); border: 1.5px solid var(--border-soft); color: var(--brown-text); }
        .badge-prem { background: var(--gold-fill); border: 1.5px solid var(--gold-border); color: var(--brown-text); }
        .recipe-card h3 { font-size: 16.5px; font-weight: 800; margin-bottom: 4px; color: var(--brown-text); }
        .recipe-sub { font-size: 12.5px; color: var(--muted-text); margin-bottom: 14px; }

        /* Halaman 02: Detail Resep & Paywall */
        .detail-title-strip {
            background: rgba(255, 253, 248, 0.97);
            border: 1.5px solid var(--border-soft);
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 16px;
        }
        .detail-title-strip h2 { font-size: 16.5px; font-weight: 800; margin-top: 6px; }
        .video-locked-banner {
            background: rgba(249, 230, 179, 0.96);
            border: 1.5px solid var(--gold-border);
            border-radius: 12px;
            padding: 32px 20px;
            text-align: center;
            margin-bottom: 18px;
        }
        .video-locked-banner h3 { font-size: 15px; font-weight: 800; margin-bottom: 6px; }
        .video-locked-banner p { font-size: 13px; color: var(--gold-text); margin-bottom: 14px; }

        .grid-2-detail { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        @media (max-width: 768px) { .grid-2-detail { grid-template-columns: 1fr; } }
        .content-panel {
            background: rgba(255, 255, 255, 0.97);
            border: 1.5px solid var(--border-soft);
            border-radius: 12px;
            padding: 20px;
            min-height: 240px;
        }
        .content-panel h4 { font-size: 15px; font-weight: 800; margin-bottom: 10px; }

        /* Halaman 03: Paket & Pembayaran */
        .plan-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px; margin-bottom: 18px; }
        .plan-box {
            background: rgba(255, 255, 255, 0.97);
            border: 1.5px solid var(--border-soft);
            border-radius: 12px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            cursor: pointer;
        }
        .plan-box.active-plan { background: rgba(252, 243, 217, 0.97); border: 2px solid var(--gold-border); }
        .plan-box ul { list-style: none; margin: 12px 0 16px; font-size: 13px; color: var(--muted-text); line-height: 1.8; }
        .plan-box ul li::before { content: "• "; font-weight: 800; color: var(--brown-text); }

        .payment-panel {
            background: rgba(255, 255, 255, 0.97);
            border: 1.5px solid var(--border-soft);
            border-radius: 12px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        .qris-box {
            width: 145px;
            height: 145px;
            background: var(--placeholder-bg);
            border: 1.5px solid var(--border-soft);
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 13px;
            text-align: center;
        }

        /* Halaman 04: Admin Panel */
        .stat-box {
            background: rgba(252, 245, 227, 0.97);
            border: 1.5px solid var(--border-soft);
            border-radius: 10px;
            padding: 16px 18px;
        }
        .stat-box span { font-size: 12.5px; color: var(--muted-text); font-weight: 600; }
        .stat-box h2 { font-size: 22px; font-weight: 800; margin-top: 4px; }

        .admin-table-box {
            background: rgba(255, 255, 255, 0.97);
            border: 1.5px solid var(--border-soft);
            border-radius: 12px;
            padding: 20px;
            margin-top: 18px;
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 12px 14px; border-bottom: 1px solid var(--border-soft); text-align: left; font-size: 13.5px; }
        th { background: var(--placeholder-bg); font-weight: 700; }

        .system-note {
            background: rgba(252, 245, 227, 0.97);
            border: 1.5px solid var(--border-soft);
            border-radius: 10px;
            padding: 14px 18px;
            font-size: 12.5px;
            color: var(--gold-text);
            margin-top: 18px;
        }

        /* Form & Alert */
        .alert-ok { background: #dcfce7; border: 1.5px solid #86efac; color: #166534; padding: 12px 16px; border-radius: 8px; font-size: 13px; font-weight: 700; margin-bottom: 16px; }
        .form-card { max-width: 420px; margin: 36px auto; background: rgba(255, 255, 255, 0.98); border: 1.5px solid var(--border-soft); border-radius: 12px; padding: 26px; }
        input[type="text"], input[type="email"], input[type="password"], input[type="file"], select {
            width: 100%; padding: 9px 12px; margin: 6px 0 14px; border: 1.5px solid var(--border-soft); border-radius: 8px; background: #fff; font-size: 13.5px;
        }
    </style>
</head>
<body>

<div class="page-wrapper">
    @if(!request()->routeIs('admin.*') && !request()->routeIs('plans'))
        <!-- Header Utama (Halaman 01) -->
        <header class="top-bar-box">
            <a href="{{ route('home') }}" class="brand-title">[LOGO] DapurNusantara+</a>

            <form method="GET" action="{{ route('home') }}" class="search-form">
                <input type="text" name="search" placeholder="Cari resep masakan..." value="{{ request('search') }}">
                <button type="submit" title="Cari">🔍</button>
            </form>

            <div class="nav-group">
                <a href="{{ route('bookmarks.index') }}" class="btn btn-cream">☆ Favorit</a>

                @auth
                    @if(auth()->user()->role === 'admin')
                        <a href="{{ route('admin.transactions') }}" class="btn btn-gold">Panel Admin</a>
                    @elseif(auth()->user()->role === 'member_free')
                        <a href="{{ route('plans') }}" class="btn btn-gold">Upgrade Premium</a>
                    @else
                        <span class="btn btn-gold" style="cursor:default;">
                            VIP Aktif (s.d. {{ date('d M Y', strtotime(auth()->user()->premium_expired_at)) }})
                        </span>
                    @endif

                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-cream">Keluar ({{ auth()->user()->name }})</button>
                    </form>
                @else
                    <a href="{{ route('plans') }}" class="btn btn-gold">Upgrade Premium</a>
                    <a href="{{ route('login') }}" class="btn btn-cream">Masuk / Daftar</a>
                @endauth
            </div>
        </header>
    @endif

    @yield('content')
</div>

<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>