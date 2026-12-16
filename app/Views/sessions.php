<?php $opsList = $actor['peran'] === 'ADMIN_OPERASIONAL'; ?>
<section class="work-section" aria-labelledby="session-list-title">
    <div class="page-heading"><div><h1 id="session-list-title"><?= $opsList ? 'Daftar sesi' : 'Sesi saya' ?></h1><p><?= $opsList ? 'Pantau sesi terjadwal dan tinjau pelaksanaan sebelum penutupan.' : 'Lihat jadwal, status, dan riwayat sesi Anda.' ?></p></div></div>
    <div class="panel list-panel"><?php $sessionRows = $sessions; $sessionPerson = $actor['peran'] === 'MENTOR' ? 'mahasiswa_nama' : 'mentor_nama'; require __DIR__ . '/components/session-table.php'; ?></div>
</section>
