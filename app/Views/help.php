<?php
$role = $actor['peran'] ?? '';
$topics = [
    'masuk' => 'Masuk dan menu akun',
    'pengajuan' => 'Pengajuan dan status layanan',
    'penjadwalan' => 'Penjadwalan sesi',
    'catat-sesi' => 'Pencatatan dan verifikasi sesi',
    'modul' => 'Modul PDF dan stok cetak',
    'honor' => 'Honor dan bukti bayar',
];
?>
<section class="<?= $actor ? 'work-section' : 'public-section wrap' ?>" aria-labelledby="help-title">
    <div class="page-heading"><div><h1 id="help-title">Bantuan Pengguna</h1><p>Temukan langkah penggunaan dan arti status di Academic Care.</p></div></div>
    <div class="help-layout">
        <nav class="panel help-index" aria-label="Topik bantuan">
            <h2>Topik bantuan</h2>
            <ul><?php foreach ($topics as $anchor => $topic): ?><li><a href="#<?= e($anchor) ?>"><?= e($topic) ?></a></li><?php endforeach; ?></ul>
        </nav>
        <div class="panel help-articles">
            <section id="masuk" aria-labelledby="help-login-title">
                <h2 id="help-login-title"><?= e($topics['masuk']) ?></h2>
                <p>Masukkan email dan kata sandi akun yang diberikan pengelola. Setelah masuk, menu ruang kerja mengikuti peran akun. Pada ponsel, gunakan tombol <strong>Menu</strong> untuk membuka daftar halaman.</p>
                <p>Jika gagal masuk, periksa email, huruf besar dan kecil pada kata sandi, lalu coba lagi. Jika akun belum tersedia atau masih tidak dapat digunakan, hubungi pengelola Academic Care.</p>
                <?php if (!$actor): ?><a class="text-link" href="<?= e(url('/masuk')) ?>">Buka halaman masuk<?= ui_icon('arrow') ?></a><?php endif; ?>
            </section>
            <section id="pengajuan" aria-labelledby="help-application-title">
                <h2 id="help-application-title"><?= e($topics['pengajuan']) ?></h2>
                <ol>
                    <li><strong>Ajukan layanan.</strong> Mahasiswa memilih konsultasi, tutoring, atau paket modul, lalu mengisi topik. Untuk paket, pilih juga judul dan jumlah modul cetak.</li>
                    <li><strong>Pantau tindak lanjut.</strong> Pengajuan berstatus <em>Diajukan</em> menunggu tinjauan operasional. <em>Terjadwal</em> berarti jadwal dan mentor sudah ditetapkan. <em>Tereservasi</em> berarti modul cetak sudah dialokasikan.</li>
                    <li><strong>Periksa detail dan riwayat.</strong> Buka pengajuan untuk melihat jadwal, penyerahan, atau alasan jika pengajuan ditolak atau dibatalkan. Gunakan <em>Batalkan pengajuan</em> jika tombol tersedia. Sesi yang sudah memasuki waktu mulai tidak bisa dibatalkan oleh mahasiswa.</li>
                </ol>
                <?php if (in_array($role, ['MAHASISWA', 'ADMIN_OPERASIONAL'], true)): ?><a class="text-link" href="<?= e(url('/pengajuan')) ?>">Lihat daftar pengajuan<?= ui_icon('arrow') ?></a><?php endif; ?>
            </section>
            <section id="penjadwalan" aria-labelledby="help-scheduling-title">
                <h2 id="help-scheduling-title"><?= e($topics['penjadwalan']) ?></h2>
                <p>Admin Operasional membuka pengajuan konsultasi atau tutoring berstatus <em>Diajukan</em>. Pilih mentor aktif, waktu mulai di masa depan dalam WIB, dan durasi rencana 1–240 menit. Jika jadwal bentrok, pilih waktu atau mentor lain.</p>
                <p>Setelah disimpan, mahasiswa dan mentor dapat melihat jadwal di ruang kerja masing-masing.</p>
            </section>
            <section id="catat-sesi" aria-labelledby="help-record-title">
                <h2 id="help-record-title"><?= e($topics['catat-sesi']) ?></h2>
                <p>Mentor membuka sesi yang ditugaskan. Setelah waktu mulai, isi durasi aktual 1–240 menit dan tulis ringkasan hasil sesi. Sesi berstatus <em>Terlaksana</em> menunggu verifikasi Admin Operasional.</p>
                <p>Admin Operasional memeriksa catatan dan durasi aktual, memilih faktor kesulitan, lalu menutup sesi. Penutupan membuat satu catatan honor dari durasi dan tarif yang berlaku.</p>
                <?php if (in_array($role, ['MAHASISWA', 'MENTOR', 'ADMIN_OPERASIONAL'], true)): ?><a class="text-link" href="<?= e(url('/sesi')) ?>">Buka halaman sesi<?= ui_icon('arrow') ?></a><?php endif; ?>
            </section>
            <section id="modul" aria-labelledby="help-module-title">
                <h2 id="help-module-title"><?= e($topics['modul']) ?></h2>
                <p>Mahasiswa dan mentor yang sudah masuk dapat memilih <strong>Unduh PDF</strong> pada modul yang memiliki berkas di Katalog Modul. Jumlah tersedia di katalog menunjukkan stok cetak.</p>
                <p>Admin Operasional membuka <strong>Kelola Modul dan Stok</strong>, memilih modul, lalu mengunggah satu PDF maksimal 5 MiB. Pemilihan berkas pengganti mengganti PDF yang disimpan setelah dikonfirmasi.</p>
                <p>Catat penerimaan lewat <strong>Stok masuk</strong>. Saat mereservasi paket, cek jumlah tersedia. Konfirmasi penyerahan setelah semua unit diterima mahasiswa. Perubahan saldo tercatat pada riwayat mutasi.</p>
                <?php if ($role === 'ADMIN_OPERASIONAL'): ?><a class="text-link" href="<?= e(url('/modul')) ?>">Buka pengelolaan modul<?= ui_icon('arrow') ?></a><?php elseif ($role !== 'ADMIN_KEUANGAN'): ?><a class="text-link" href="<?= e(url('/katalog-modul')) ?>">Buka katalog modul<?= ui_icon('arrow') ?></a><?php endif; ?>
            </section>
            <section id="honor" aria-labelledby="help-honor-title">
                <h2 id="help-honor-title"><?= e($topics['honor']) ?></h2>
                <p>Admin Keuangan membuka <strong>Honor dan Bukti Bayar</strong>, memilih catatan, lalu memeriksa mentor, nominal, dan statusnya. Pilih <strong>Tandai dicairkan</strong> untuk mencatat pencairan simulasi.</p>
                <p>Di bagian <strong>Bukti bayar honor (PDF)</strong>, unggah satu PDF maksimal 5 MiB. Bukti dapat diunggah ketika honor masih menunggu pencairan atau sudah dicairkan. Status pencairan dicatat melalui tindakan <strong>Tandai dicairkan</strong>. Bukti tersedia untuk Admin Keuangan.</p>
                <?php if ($role === 'ADMIN_KEUANGAN'): ?><a class="text-link" href="<?= e(url('/honor')) ?>">Buka daftar honor<?= ui_icon('arrow') ?></a><?php endif; ?>
            </section>
        </div>
    </div>
</section>
