@extends('frontend.layouts.public')

@section('title', 'MATRA - Pertanyaan umum')

@section('content')
<main class="wadah">
       @include('frontend.components.breadcrumb', ['links' => [['label' => 'Beranda', 'url' => 'index.html']], 'current' => 'FAQ'])

       <h1 class="page-title">Pusat Pertanyaan / Kendala Peminjaman Ruang</h1>
       <p class="page-description">Jika pertanyaan Anda belum terjawab, hubungi Admin.</p>
       <section class="account-info">
           <h2>Bagaimana mendapat akun PJ?</h2>
           <p>Admin membuat akun dan menetapkan mata kuliah beserta periode tugas. Login menggunakan email dan password akun tersebut.</p>
           <h2>Kapan harus mengonfirmasi ruangan?</h2>
           <p>Konfirmasi paling lambat H-1 pukul 23:59:59 WIB. Jika tidak dikonfirmasi, slot menjadi AVAILABLE setelah tenggat.</p>
           <h2>Apakah ruang yang sudah dikonfirmasi bisa dilepas?</h2>
           <p>Bisa, jika ruangan pertemuan tersebut tidak jadi digunakan dan jam mulai belum tiba, termasuk pada hari H. PJ lain dapat mengajukan slot yang dilepas.</p>
           <h2>Apakah pengajuan langsung menjadi reservasi?</h2>
           <p>Pengajuan menunggu keputusan Admin. Hanya satu pengajuan yang dapat disetujui untuk ruangan dan interval yang bertabrakan. Pengajuan PENDING yang bersaing otomatis ditolak setelah ada persetujuan.</p>
           <h2>Berapa lama ruang yang dipinjam dapat digunakan?</h2>
           <p>Untuk slot yang dilepas, waktu penggunaan mengikuti jam mulai dan selesai slot asal. Untuk ruang kosong, PJ dapat memilih interval sendiri. Pengajuan dan persetujuan ditutup saat jam mulai tiba.</p>
           <h2>Apakah ruang tanpa jadwal dapat diajukan?</h2>
           <p>Ya. PJ dapat memilih ruang kosong, tanggal dan interval waktu mendatang yang tidak bertabrakan dengan jadwal atau peminjaman disetujui. Persetujuan Admin tetap diperlukan.</p>
       </section>
    </main>
@endsection
