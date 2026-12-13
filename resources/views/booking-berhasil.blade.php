<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking Berhasil | MainYuk!</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    <div class="site-card site-card--full-chrome">
        @include('partials.navbar', ['activeMenu' => 'pesanan'])

        <main class="page-body success">
            <a class="back" href="{{ route('pilih-lapangan') }}" aria-label="Kembali" style="float:left">
                <svg viewBox="0 0 75 68" fill="none" stroke="#000" stroke-width="7" stroke-linecap="round"
                    stroke-linejoin="round">
                    <path d="M72 34H6M34 5L5 34l29 29" />
                </svg>
            </a>
            <div style="clear:both"></div>

            <svg class="sukses" viewBox="0 0 435 435" aria-hidden="true">
                <circle cx="218" cy="217" r="217" fill="#3BAE3E" />
                <path fill="#fff"
                    d="M80 213L134 200Q160 208 175 230C210 180 255 140 293 103L349 103C300 160 225 260 178 355C160 300 130 245 80 232Z" />
            </svg>

            <h1>Booking Berhasil</h1>
            <p class="sub">Pesanan kamu telah berhasil dibuat</p>

            <div class="detail">
                @if($booking)
                <div class="row"><span class="k">Nomor Booking</span><span class="v">{{ $booking->id_booking }}</span>
                </div>
                <div class="row"><span class="k">Pemesan</span><span
                        class="v">{{ $booking->user->nama_user ?? '-' }}</span></div>
                <div class="row"><span class="k">Lapangan</span><span
                        class="v">{{ $booking->lapangan->nama_lapangan ?? '-' }}</span></div>
                <div class="row"><span class="k">Tanggal</span><span
                        class="v">{{ \Carbon\Carbon::parse($booking->tanggal)->locale('id')->translatedFormat('d F Y') }}</span>
                </div>
                <div class="row"><span class="k">Jam</span><span class="v">{{ substr($booking->jam_mulai, 0, 5) }} -
                        {{ substr($booking->jam_selesai, 0, 5) }}</span></div>
                <div class="row"><span class="k">Status</span><span class="v">{{ $booking->status }}</span></div>
                <div class="row"><span class="k">Status Pembayaran</span><span class="v">
                        @if($booking->latestPembayaran?->status === 'success')
                        <strong>Lunas (QRIS)</strong>
                        @elseif($booking->latestPembayaran)
                        {{ ucfirst($booking->latestPembayaran->status) }} (QRIS)
                        @else
                        Belum Dibayar
                        @endif
                    </span></div>
                @if($booking->latestPembayaran?->transaction_id)
                <div class="row"><span class="k">ID Transaksi QRIS</span><span
                        class="v">{{ $booking->latestPembayaran->transaction_id }}</span></div>
                @endif
                <div class="row"><span class="k">Total Pembayaran</span><span class="v">Rp
                        {{ number_format($booking->total_harga, 0, ',', '.') }}</span></div>
                @else
                <div class="row"><span class="k">Info</span><span class="v">Belum ada data booking.</span></div>
                @endif
            </div>

            <div style="display:flex; flex-direction:column; gap:12px; max-width:420px; margin:0 auto;">
                @if($booking && $booking->status === 'Menunggu' && $booking->latestPembayaran?->status !== 'success')
                <a class="btn btn--block" href="{{ route('pembayaran.show', $booking->id_booking) }}">
                    Bayar Sekarang via QRIS
                    <svg viewBox="0 0 56 34">
                        <path d="M3 17h48M36 3l15 14-15 14" />
                    </svg>
                </a>
                @endif
                <a class="btn btn--outline btn--block" href="{{ route('pesanan') }}">
                    Lihat semua pesanan
                    <svg viewBox="0 0 56 34">
                        <path d="M3 17h48M36 3l15 14-15 14" />
                    </svg>
                </a>
            </div>
        </main>
    </div>

    <footer class="footer">
        <img src="{{ asset('images/logo-2.jpeg') }}" alt="Logo MainYuk!">
        <p>Main lebih seru bersama MainYuk!</p>
    </footer>    

</body>

</html>