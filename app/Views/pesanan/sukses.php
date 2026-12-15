<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800&family=Titan+One&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<?php

?>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="burst" viewBox="0 0 240 240">
        <polygon points="129.0,8.4 140.7,42.7 176.0,23.0 176.6,63.4 221.2,71.9 197.3,99.3 232.0,120.0 197.3,140.7 212.2,183.6 176.6,176.6 176.0,217.0 140.7,197.3 111.0,231.6 99.3,197.3 64.0,217.0 63.4,176.6 18.8,168.1 42.7,140.7 8.0,120.0 42.7,99.3 27.8,56.4 63.4,63.4 64.0,23.0 99.3,42.7"
                 fill="currentColor" stroke="#111" stroke-width="5" stroke-linejoin="round"/>
    </symbol>
    <symbol id="bowl" viewBox="0 0 240 240">
        <g fill="none" stroke="#111" stroke-width="5" stroke-linecap="round">
            <path d="M98 78c-8-9 8-14 0-24"/><path d="M122 74c-8-9 8-14 0-24"/><path d="M146 78c-8-9 8-14 0-24"/>
        </g>
        <path d="M62 120c4-26 28-34 58-34s54 8 58 34z" fill="#FFEC89" stroke="#111" stroke-width="5" stroke-linejoin="round"/>
        <circle cx="96" cy="106" r="9" fill="#CC1400" stroke="#111" stroke-width="4"/>
        <circle cx="132" cy="102" r="8" fill="#6BAA75" stroke="#111" stroke-width="4"/>
        <circle cx="154" cy="112" r="6" fill="#CC1400" stroke="#111" stroke-width="3.5"/>
        <path d="M50 118h140c0 40-26 68-70 68s-70-28-70-68z" fill="#4C57A9" stroke="#111" stroke-width="5" stroke-linejoin="round"/>
        <path d="M70 134c4 18 16 30 30 36" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".55"/>
        <rect x="86" y="184" width="68" height="12" rx="6" fill="#4C57A9" stroke="#111" stroke-width="5"/>
    </symbol>
</svg>

<div class="home sukses">

    <header class="home__header">
        <a class="logo" href="<?= url('/beranda') ?>">SantapIn</a>

        <nav class="nav" aria-label="Navigasi utama">
            <a class="nav__item" href="<?= url('/beranda') ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3v8M4.5 3v5a2.5 2.5 0 0 0 5 0V3M7 11v10M17 21V3c-2.5 1.5-3.5 4.5-3.5 8H17"/></svg>
                <span>Menu</span>
            </a>
            <a class="nav__item" href="<?= url('/keranjang') ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h3l2.5 11h9.5l2-8H7"/><circle cx="10" cy="19.5" r="1.5"/><circle cx="17" cy="19.5" r="1.5"/></svg>
                <span>Keranjang</span>
            </a>
            <a class="nav__item" href="<?= url('/pesanan') ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/></svg>
                <span>Pesanan</span>
            </a>
            <a class="nav__item is-active" href="<?= url('/pesanan?tab=riwayat') ?>" aria-current="page">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span>Riwayat</span>
            </a>
        </nav>

        <a class="cart" href="<?= url('/keranjang') ?>">
            Keranjang
            <span class="cart__badge" aria-label="<?= (int) $jmlKeranjang ?> item"><?= (int) $jmlKeranjang ?></span>
        </a>
    </header>

    <main class="smain">
        <div class="sgrid">

            <div class="sart">
                <img class="sart__logo" src="<?= asset('images/logo.png') ?>" alt="Logo SantapIn">
            </div>

            <div class="sinfo">
                <h1 class="stitle">Pesanan selesai!</h1>
                <p class="slead">
                    Terima kasih sudah memesan lewat SantapIn.
                    Pesananmu sudah masuk ke riwayat.
                </p>

                <div class="card sreceipt">
                    <div class="sreceipt__row">
                        <span>Nomor pesanan</span>
                        <span class="sreceipt__kode"><?= e($pesanan['kode']) ?></span>
                    </div>
                    <div class="sreceipt__row">
                        <span>Status</span>
                        <span class="tag tag--selesai">Selesai</span>
                    </div>
                    <div class="sreceipt__total">
                        <span>Total</span>
                        <span>Rp <?= number_format($pesanan['total'], 0, ',', '.') ?></span>
                    </div>
                </div>

                <div class="sactions">
                    <a class="btn btn--indigo btn--lg" href="<?= url('/pesanan?tab=riwayat') ?>">Lihat Riwayat</a>
                    <a class="btn btn--primary btn--lg" href="<?= url('/beranda') ?>">Pesan Lagi</a>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>