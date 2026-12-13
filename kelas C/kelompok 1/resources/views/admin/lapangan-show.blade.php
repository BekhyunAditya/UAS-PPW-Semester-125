@extends('admin.layout', [
    'active' => 'lapangan',
    'searchAction' => route('admin.lapangan'),
    'searchPlaceholder' => 'Cari lapangan atau lokasi...',
])

@section('title', 'Detail Lapangan')

@section('content')
    <div class="head">
        <div>
            <h1>Detail Lapangan</h1>
            <p>{{ $lapangan->nama_lapangan }} ({{ $lapangan->id_lapangan }})</p>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="{{ route('admin.lapangan.edit', $lapangan) }}" class="btn-main">Edit</a>
            <a href="{{ route('admin.lapangan') }}" class="btn-main">Kembali</a>
        </div>
    </div>

    <div class="tbl-wrap" style="max-width:640px;">
        <table class="tbl">
            <tbody>
                <tr><td><strong>ID</strong></td><td>{{ $lapangan->id_lapangan }}</td></tr>
                <tr><td><strong>Nama Lapangan</strong></td><td>{{ $lapangan->nama_lapangan }}</td></tr>
                <tr><td><strong>Jenis Olahraga</strong></td><td>{{ $lapangan->jenisOlahraga->nama_jenis ?? '-' }}</td></tr>
                <tr><td><strong>Harga / Jam</strong></td><td>Rp{{ number_format($lapangan->harga_per_jam, 0, ',', '.') }}</td></tr>
                <tr><td><strong>Lokasi</strong></td><td>{{ $lapangan->lokasi }}</td></tr>
                <tr><td><strong>Status</strong></td><td>{{ $lapangan->status }}</td></tr>
            </tbody>
        </table>
    </div>

    <h2 style="margin-top:28px;">Riwayat Booking Lapangan Ini</h2>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr><th>ID Booking</th><th>Pemesan</th><th>Tanggal</th><th>Waktu</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($lapangan->booking as $b)
                    <tr>
                        <td>{{ $b->id_booking }}</td>
                        <td>{{ $b->user->nama_user ?? $b->id_user }}</td>
                        <td>{{ $b->tanggal->format('d M Y') }}</td>
                        <td>{{ substr($b->jam_mulai, 0, 5) }} – {{ substr($b->jam_selesai, 0, 5) }}</td>
                        <td>{{ $b->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada booking di lapangan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
