@extends('layouts.app')

@section('content')
<!-- Header Panel Admin (Halaman 04) -->
<div class="top-bar-box">
    <span class="brand-title">ADMIN PANEL — DapurNusantara+</span>
    <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; font-size:13px;">
        <a href="{{ route('home') }}" style="text-decoration:none; color:var(--muted-text); font-weight:600;">[Lihat Katalog]</a>
        <a href="{{ route('admin.transactions') }}" style="text-decoration:none; color:var(--brown-text); font-weight:700;">
            [Verifikasi Membership ({{ $transactions->where('status', 'pending')->count() }})]
        </a>
        <form method="POST" action="{{ route('logout') }}" style="display:inline; margin:0;">
            @csrf
            <button type="submit" style="background:none; border:none; color:#991b1b; font-weight:700; cursor:pointer; font-size:13px;">
                [Keluar]
            </button>
        </form>
    </div>
</div>

@if(session('success'))
    <div class="alert-ok">{{ session('success') }}</div>
@endif

<!-- 3 Kartu Statistik -->
<div class="grid-3">
    <div class="stat-box">
        <span>Total Pengguna Terdaftar</span>
        <h2>{{ $stats['totalUsers'] }} User</h2>
    </div>
    <div class="stat-box">
        <span>Member Premium Aktif</span>
        <h2>{{ $stats['premiumUsers'] }} Member</h2>
    </div>
    <div class="stat-box">
        <span>Pendapatan Membership (Bulan Ini)</span>
        <h2>Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</h2>
    </div>
</div>

<!-- Tabel Antrean Verifikasi Pembayaran -->
<div class="admin-table-box">
    <h3 style="font-size:15px; font-weight:800;">Antrean Verifikasi Pembayaran Membership (PUT /api/admin/transactions/{id}/approve)</h3>
    <table>
        <thead>
            <tr>
                <th>ID TRX</th>
                <th>Nama User</th>
                <th>Paket Dipilih</th>
                <th>Nominal</th>
                <th>Bukti</th>
                <th>Aksi Verifikasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $t)
                <tr>
                    <td><strong>#TRX-{{ $t->id }}</strong></td>
                    <td>{{ $t->user->name }}</td>
                    <td>{{ $t->plan->plan_name }} ({{ $t->plan->duration_days }} Hr)</td>
                    <td><strong>Rp {{ number_format($t->amount, 0, ',', '.') }}</strong></td>
                    <td>
                        <a href="{{ asset($t->payment_proof_url) }}" target="_blank" style="color:#1d4ed8; font-weight:600; text-decoration:none;">
                            [Lihat Bukti]
                        </a>
                    </td>
                    <td>
                        @if($t->status === 'pending')
                            <div style="display:flex; gap:6px;">
                                <form method="POST" action="{{ route('admin.approve', $t->id) }}" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="btn btn-brown" style="padding:6px 14px;">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.reject', $t->id) }}" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="btn btn-cream" style="padding:6px 14px;">Tolak</button>
                                </form>
                            </div>
                        @else
                            <span class="badge-tag {{ $t->status === 'approved' ? 'badge-free' : 'badge-prem' }}" style="margin:0;">
                                {{ strtoupper($t->status) }}
                            </span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<!-- Catatan Sistem -->
<div class="system-note">
    Catatan Sistem: Saat Admin menekan tombol [Approve], sistem otomatis mengubah role user menjadi 'member_premium' dan mengisi kolom premium_expired_at = NOW() + duration_days sesuai paket yang dipilih.
</div>
@endsection