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

function barisRiwayat(array $p): void
{
    $selesai = ($p['status'] === 'Selesai');
    ?>
    <li class="hitem">
        <div class="hitem__left">
            <span class="hitem__kode"><?= e($p['kode']) ?></span>
            <span class="hitem__tgl"><?= e($p['tanggal']) ?></span>
        </div>
        <div class="hitem__right">
            <span class="hitem__total">Rp <?= number_format($p['total'], 0, ',', '.') ?></span>
            <?php if ($selesai): ?>
                <span class="tag tag--selesai">Selesai</span>
            <?php else: ?>
                <span class="tag tag--batal"><span class="lbl-short">Batal</span><span class="lbl-long">Dibatalkan</span></span>
            <?php endif; ?>
        </div>
    </li>
    <?php
}
?>

<div class="home pesanan">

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
            <a class="nav__item<?= $tab === 'aktif' ? ' is-active' : '' ?>" href="<?= url('/pesanan') ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/></svg>
                <span>Pesanan</span>
            </a>
            <a class="nav__item<?= $tab === 'riwayat' ? ' is-active' : '' ?>" href="<?= url('/pesanan?tab=riwayat') ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span>Riwayat</span>
            </a>
        </nav>

        <a class="cart" href="<?= url('/keranjang') ?>">
            Keranjang
            <span class="cart__badge" aria-label="<?= (int) $jmlKeranjang ?> item"><?= (int) $jmlKeranjang ?></span>
        </a>
    </header>

    <main class="pmain">

        <div class="phead">
            <div class="topbar">
                <a class="topbar__back" href="<?= url('/beranda') ?>" aria-label="Kembali ke menu">&#8592;</a>
                <h1 class="topbar__title">Pesanan saya</h1>
            </div>

            <h1 class="ptitle">Pesanan saya</h1>

            <div class="ptabs" role="tablist">
                <a class="ptab<?= $tab === 'aktif' ? ' is-active' : '' ?>" href="<?= url('/pesanan') ?>">Aktif</a>
                <a class="ptab<?= $tab === 'riwayat' ? ' is-active' : '' ?>" href="<?= url('/pesanan?tab=riwayat') ?>">Riwayat</a>
            </div>
        </div>

        <?php if ($tab === 'aktif'): ?>
        <div class="pgrid">

            <section class="pcol" aria-label="Pesanan aktif">
                <?php if (empty($aktif)): ?>
                    <div class="card pempty">
                        <p>Belum ada pesanan aktif.</p>
                        <a class="btn btn--primary btn--sm" href="<?= url('/beranda') ?>">Lihat menu</a>
                    </div>
                <?php endif; ?>

                <?php foreach ($aktif as $o): ?>
                    <article class="card ocard">
                        <div class="ocard__head">
                            <div>
                                <span class="ocard__lbl">Nomor pesanan</span>
                                <span class="ocard__kode"><?= e($o['kode']) ?></span>
                            </div>
                            <span class="tag tag--dipesan">Dipesan</span>
                        </div>

                        <ul class="ocard__items">
                            <?php foreach ($o['items'] as $it): ?>
                                <li>
                                    <span><?= (int) $it['jumlah'] ?>&times; <?= e($it['nama']) ?></span>
                                    <span>Rp <?= number_format($it['harga'] * $it['jumlah'], 0, ',', '.') ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="ocard__total">
                            <span>Total</span>
                            <span>Rp <?= number_format($o['total'], 0, ',', '.') ?></span>
                        </div>

                        <p class="ocard__info">Tunjukkan nomor pesanan di kantin, ambil makanan, lalu bayar langsung.</p>

                        <div class="ocard__actions">
                            <form action="<?= url('/pesanan/batal') ?>" method="post">
                                <input type="hidden" name="kode" value="<?= e($o['kode']) ?>">
                                <button type="submit" class="btn btn--red btn--lg">Batalkan</button>
                            </form>
                            <form action="<?= url('/pesanan/selesai') ?>" method="post">
                                <input type="hidden" name="kode" value="<?= e($o['kode']) ?>">
                                <button type="submit" class="btn btn--primary btn--lg">
                                    <span class="lbl-short">Selesai</span><span class="lbl-long">Tandai Selesai</span>
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <section class="pcol" aria-labelledby="judul-riwayat">
                <h2 class="psub" id="judul-riwayat">Riwayat terakhir</h2>
                <?php if (empty($riwayat)): ?>
                    <p class="pnote">Belum ada riwayat pesanan.</p>
                <?php else: ?>
                    <ul class="hlist">
                        <?php foreach (array_slice($riwayat, 0, 3) as $p) { barisRiwayat($p); } ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <?php else: ?>
        <section class="pcol pfull" aria-labelledby="judul-riwayat">
            <h2 class="psub" id="judul-riwayat">Semua riwayat</h2>
            <?php if (empty($riwayat)): ?>
                <p class="pnote">Belum ada riwayat pesanan.</p>
            <?php else: ?>
                <ul class="hlist">
                    <?php foreach ($riwayat as $p) { barisRiwayat($p); } ?>
                </ul>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>