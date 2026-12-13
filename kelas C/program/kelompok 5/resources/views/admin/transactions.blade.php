@extends('layouts.app')

@section('content')
<!-- Header Admin Panel -->
<div class="top-bar-box">
    <span class="brand-title">ADMIN PANEL — DapurNusantara+</span>
    <div class="nav-group">
        <a href="{{ route('home') }}" style="text-decoration:none; font-weight:700; color:var(--brown-text); font-size:13px;">[Lihat Katalog]</a>
        <span style="font-weight:700; color:var(--gold-text); font-size:13px;">[Verifikasi Membership ({{ $transactions->count() }})]</span>
        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
            @csrf
            <button type="submit" style="background:none; border:none; color:#991b1b; font-weight:700; font-size:13px; cursor:pointer;">[Keluar]</button>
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
        <h2>{{ $totalUsers }} User</h2>
    </div>
    <div class="stat-box">
        <span>Member Premium Aktif</span>
        <h2>{{ $activePremium }} Member</h2>
    </div>
    <div class="stat-box">
        <span>Pendapatan Membership (Bulan Ini)</span>
        <h2>Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}</h2>
    </div>
</div>

<!-- Tabel 1: Antrean Verifikasi Pembayaran Membership -->
<div class="admin-table-box">
    <h3 style="font-size:15.5px; font-weight:800;">
        Antrean Verifikasi Pembayaran Membership (PUT /api/admin/transactions/{id}/approve)
    </h3>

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
            @forelse($transactions as $trx)
                <tr>
                    <td>#TRX-{{ $trx->id }}</td>
                    <td><strong>{{ $trx->user->name }}</strong><br><small style="color:var(--muted-text);">{{ $trx->user->email }}</small></td>
                    <td>{{ $trx->plan->name }}</td>
                    <td>Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                    <td>
                        @if(!empty($trx->payment_proof_url))
                            <a href="{{ asset($trx->payment_proof_url) }}" target="_blank" style="color:var(--gold-text); font-weight:700;">[Lihat Bukti]</a>
                        @else
                            <span style="color:var(--muted-text);">-</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <form method="POST" action="{{ route('admin.approve', $trx->id) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="btn btn-gold" style="padding:5px 12px; font-size:12px;">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('admin.reject', $trx->id) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="btn btn-danger" style="padding:5px 12px; font-size:12px;">Tolak</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; color:var(--muted-text); padding:20px;">
                        Tidak ada antrean transaksi pending saat ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Tabel 2: Daftar Pengguna Terdaftar & Status Membership -->
<div class="admin-table-box">
    <h3 style="font-size:15.5px; font-weight:800;">
        Daftar Pengguna Terdaftar ({{ $users->count() }} Akun)
    </h3>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Lengkap</th>
                <th>Email</th>
                <th>Status Akun</th>
                <th>Masa Aktif VIP</th>
                <th>Karya Resep</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $u)
                @php
                    $isVipActive = $u->role === 'member_premium' && $u->premium_expired_at && strtotime($u->premium_expired_at) > time();
                @endphp
                <tr>
                    <td>#{{ $u->id }}</td>
                    <td><strong>{{ $u->name }}</strong></td>
                    <td>{{ $u->email }}</td>
                    <td>
                        @if($u->role === 'admin')
                            <span class="badge-tag" style="background:var(--brown-dark); color:#fff; border-color:var(--brown-dark); margin:0;">ADMIN</span>
                        @elseif($isVipActive)
                            <span class="badge-tag badge-prem" style="margin:0;">MEMBER PREMIUM (VIP)</span>
                        @elseif($u->role === 'member_premium')
                            <span class="badge-tag badge-danger" style="background:#fee2e2; color:#991b1b; border-color:#fca5a5; margin:0;">VIP KEDALUWARSA</span>
                        @else
                            <span class="badge-tag badge-free" style="margin:0;">MEMBER FREE</span>
                        @endif
                    </td>
                    <td>
                        @if($u->role === 'admin')
                            <span style="color:var(--muted-text);">Akses Penuh Permanen</span>
                        @elseif(!empty($u->premium_expired_at))
                            {{ date('d M Y, H:i', strtotime($u->premium_expired_at)) }}
                        @else
                            <span style="color:var(--muted-text);">-</span>
                        @endif
                    </td>
                    <td><strong>{{ $u->recipes_count }}</strong> Resep</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<!-- Tabel 3: Manajemen Semua Resep (Akses Penuh Admin Edit & Hapus) -->
<div class="admin-table-box">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <h3 style="font-size:15.5px; font-weight:800;">
            Kelola Semua Resep Katalog ({{ $allRecipes->count() }} Resep)
        </h3>
        <a href="{{ route('creator.index') }}" class="btn btn-brown" style="padding:6px 14px; font-size:12.5px;">+ Tambah Resep Baru</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Foto</th>
                <th>Judul Masakan</th>
                <th>Kreator / Chef</th>
                <th>Kategori</th>
                <th>Akses Video</th>
                <th>Aksi Admin</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allRecipes as $r)
                <tr>
                    <td>#{{ $r->id }}</td>
                    <td>
                        @if(!empty($r->thumbnail_url))
                            <img src="{{ asset($r->thumbnail_url) }}" alt="{{ $r->title }}" style="width:54px; height:40px; object-fit:cover; border-radius:6px; border:1px solid var(--border-soft);">
                        @else
                            <span style="font-size:11.5px; color:var(--muted-text);">Tanpa Foto</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $r->title }}</strong><br>
                        <small style="color:var(--muted-text);">{{ $r->cooking_time_minutes }} Menit | {{ $r->servings }}</small>
                    </td>
                    <td>{{ $r->author->name ?? 'Unknown' }}</td>
                    <td>{{ $r->category->name ?? '-' }}</td>
                    <td>
                        @if($r->is_premium)
                            <span class="badge-tag badge-prem" style="margin:0;">PREMIUM</span>
                        @else
                            <span class="badge-tag badge-free" style="margin:0;">GRATIS</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <a href="{{ route('recipes.show', $r->id) }}" class="btn btn-cream" style="padding:5px 10px; font-size:12px;">Lihat</a>
                            <a href="{{ route('creator.edit', $r->id) }}" class="btn btn-gold" style="padding:5px 10px; font-size:12px;">Edit</a>
                            <form method="POST" action="{{ route('creator.destroy', $r->id) }}" style="margin:0;" onsubmit="return confirm('Admin: Yakin ingin menghapus resep &quot;{{ $r->title }}&quot;?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding:5px 10px; font-size:12px;">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; color:var(--muted-text); padding:20px;">
                        Belum ada resep di katalog.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<!-- Tabel 4: Kelola Kategori Masakan -->
<div class="admin-table-box">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <h3 style="font-size:15.5px; font-weight:800; margin:0;">
            Kelola Kategori Masakan ({{ $categories->count() }} Kategori)
        </h3>

        <form method="POST" action="{{ route('admin.categories.store') }}" style="display:flex; gap:8px; margin:0;">
            @csrf
            <input type="text" name="name" placeholder="Nama kategori baru (misal: Minuman)" required style="padding:6px 12px; border:1.5px solid var(--border-soft); border-radius:8px; font-size:13px; margin:0; width:240px;">
            <button type="submit" class="btn btn-brown" style="padding:6px 14px; font-size:12.5px;">+ Tambah Kategori</button>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Kategori</th>
                <th>Jumlah Resep</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($categories as $cat)
                <tr>
                    <td>#{{ $cat->id }}</td>
                    <td><strong>{{ $cat->name }}</strong></td>
                    <td>{{ $cat->recipes_count }} Resep</td>
                    <td>
                        <form method="POST" action="{{ route('admin.categories.destroy', $cat->id) }}" style="margin:0;" onsubmit="return confirm('Hapus kategori &quot;{{ $cat->name }}&quot;?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger" style="padding:4px 10px; font-size:12px;">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="system-note">
    Catatan Sistem: Saat Admin menekan tombol [Approve], sistem otomatis mengubah role user menjadi 'member_premium' dan mengisi kolom premium_expired_at = NOW() + duration_days sesuai paket yang dipilih.
</div>
@endsection