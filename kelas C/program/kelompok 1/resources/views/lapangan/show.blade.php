<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Lapangan | MainYuk!</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>

    <div class="site-card site-card--full-chrome">
        @include('partials.navbar', ['activeMenu' => 'lapangan'])

        <main class="page-body">
            <a class="back" href="{{ route('lapangan.index') }}" aria-label="Kembali">
                <svg viewBox="0 0 75 68" fill="none" stroke="#000" stroke-width="7" stroke-linecap="round"
                    stroke-linejoin="round">
                    <path d="M72 34H6M34 5L5 34l29 29" />
                </svg>
            </a>
            <h1 class="title">{{ $lapangan->nama_lapangan }}</h1>
            <p class="subtitle">Detail lapangan dan riwayat pemesanan</p>

            <div class="detail" style="margin:22px 0; max-width:none;">
                <div class="row"><span class="k">Kode Lapangan</span><span class="v">{{ $lapangan->id_lapangan }}</span>
                </div>
                <div class="row"><span class="k">Jenis Olahraga</span><span
                        class="v">{{ $lapangan->jenisOlahraga->nama_jenis ?? '-' }}</span></div>
                <div class="row"><span class="k">Harga per Jam</span><span class="v">Rp
                        {{ number_format($lapangan->harga_per_jam, 0, ',', '.') }}</span></div>
                <div class="row"><span class="k">Lokasi</span><span class="v">{{ $lapangan->lokasi }}</span></div>
                <div class="row"><span class="k">Status</span><span class="v">{{ $lapangan->status }}</span></div>
            </div>

            <div style="display:flex; gap:12px; margin-bottom:24px;">
                <a href="{{ route('lapangan.edit', $lapangan->id_lapangan) }}" class="btn">Edit Lapangan</a>
                <a href="{{ route('form-booking', ['id_lapangan' => $lapangan->id_lapangan]) }}"
                    class="btn btn--outline">Booking Lapangan Ini</a>
            </div>

            <h2 style="font-family:var(--font-head); color:var(--navy); margin-bottom:12px;">Riwayat Booking</h2>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:15px;">
                    <thead>
                        <tr style="background:var(--soft); color:var(--navy); text-align:left;">
                            <th style="padding:10px 12px; border-bottom:1px solid var(--line);">ID</th>
                            <th style="padding:10px 12px; border-bottom:1px solid var(--line);">Pemesan</th>
                            <th style="padding:10px 12px; border-bottom:1px solid var(--line);">Tanggal</th>
                            <th style="padding:10px 12px; border-bottom:1px solid var(--line);">Jam</th>
                            <th style="padding:10px 12px; border-bottom:1px solid var(--line);">Total</th>
                            <th style="padding:10px 12px; border-bottom:1px solid var(--line);">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lapangan->booking as $b)
                        <tr>
                            <td style="padding:10px 12px; border-bottom:1px solid var(--line);">{{ $b->id_booking }}
                            </td>
                            <td style="padding:10px 12px; border-bottom:1px solid var(--line);">
                                {{ $b->user->nama_user ?? $b->id_user }}</td>
                            <td style="padding:10px 12px; border-bottom:1px solid var(--line);">
                                {{ \Carbon\Carbon::parse($b->tanggal)->format('Y-m-d') }}</td>
                            <td style="padding:10px 12px; border-bottom:1px solid var(--line);">
                                {{ substr($b->jam_mulai, 0, 5) }} - {{ substr($b->jam_selesai, 0, 5) }}</td>
                            <td style="padding:10px 12px; border-bottom:1px solid var(--line);">Rp
                                {{ number_format($b->total_harga, 0, ',', '.') }}</td>
                            <td style="padding:10px 12px; border-bottom:1px solid var(--line);">{{ $b->status }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="padding:14px; text-align:center; color:var(--grey);">Belum ada
                                booking pada lapangan ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <footer class="footer">
        <img src="{{ asset('images/logo-2.jpeg') }}" alt="Logo MainYuk!">
        <p>Main lebih seru bersama MainYuk!</p>
    </footer>

</body>

</html>