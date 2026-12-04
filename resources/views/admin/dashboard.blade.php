@extends('layouts.app')

@section('title', 'Dashboard Antrean Dapur — KantinKuy Preorder')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header Bar -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-700 mb-1.5">
                Panel Admin / Dapur
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Dashboard Antrean Harian</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Perbarui status pesanan secara berurutan: <strong>Diterima &rarr; Disiapkan &rarr; Siap Diambil &rarr; Selesai</strong>.
            </p>
        </div>

        <!-- Filter Tanggal -->
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <label for="tanggal" class="text-xs font-semibold text-slate-600">Tanggal:</label>
            <input id="tanggal"
                   type="date"
                   name="tanggal"
                   value="{{ $tanggal }}"
                   onchange="this.form.submit()"
                   class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-orange-500">
            <a href="{{ route('admin.menus.index') }}"
               class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition">
                Kelola Menu
            </a>
        </form>
    </div>

    <!-- KPI Cards -->
    <section class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5 mb-6" aria-label="Ringkasan Antrean Harian">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <span class="text-xs font-semibold text-slate-500">Total Antrean</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <span class="text-xs font-semibold text-slate-500">Diterima</span>
            <p class="text-2xl font-extrabold text-slate-700 mt-1">{{ $stats['diterima'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-orange-200 p-4">
            <span class="text-xs font-semibold text-orange-600">Disiapkan</span>
            <p class="text-2xl font-extrabold text-orange-600 mt-1">{{ $stats['disiapkan'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4">
            <span class="text-xs font-semibold text-emerald-600">Siap Diambil</span>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stats['siap_diambil'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <span class="text-xs font-semibold text-slate-500">Selesai</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['selesai'] }}</p>
        </div>
        <div class="bg-slate-900 text-white rounded-2xl p-4">
            <span class="text-xs font-semibold text-slate-300">Omzet Harian</span>
            <p class="text-lg font-extrabold text-orange-400 mt-1.5">
                Rp {{ number_format($stats['omzet'], 0, ',', '.') }}
            </p>
        </div>
    </section>

    <!-- Status Filter Tabs -->
    @php
        $tabs = [
            'aktif' => 'Antrean Aktif (' . ($stats['diterima'] + $stats['disiapkan'] + $stats['siap_diambil']) . ')',
            'diterima' => 'Diterima (' . $stats['diterima'] . ')',
            'disiapkan' => 'Disiapkan (' . $stats['disiapkan'] . ')',
            'siap_diambil' => 'Siap Diambil (' . $stats['siap_diambil'] . ')',
            'selesai' => 'Selesai (' . $stats['selesai'] . ')',
            'dibatalkan' => 'Dibatalkan (' . $stats['dibatalkan'] . ')',
            'semua' => 'Semua (' . $stats['total'] . ')',
        ];
    @endphp
    <div class="flex flex-wrap items-center gap-2 mb-6">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.dashboard', ['tanggal' => $tanggal, 'status' => $key]) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $statusFilter === $key ? 'bg-orange-500 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Daftar Kartu Antrean -->
    @if ($orders->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
            <p class="text-base font-bold text-slate-700">Tidak ada pesanan pada filter ini</p>
            <p class="text-xs text-slate-500 mt-1">Pesanan baru dari pembeli pada tanggal {{ \Carbon\Carbon::parse($tanggal)->format('d M Y') }} akan muncul di sini.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($orders as $order)
                @php
                    $nextStatus = $order->nextStatus();
                    $nextActionConfig = match ($nextStatus) {
                        'disiapkan' => ['label' => 'Mulai Siapkan', 'class' => 'bg-orange-500 hover:bg-orange-600 text-white'],
                        'siap_diambil' => ['label' => 'Tandai Siap Diambil', 'class' => 'bg-emerald-600 hover:bg-emerald-700 text-white'],
                        'selesai' => ['label' => 'Selesaikan Pesanan', 'class' => 'bg-slate-900 hover:bg-slate-800 text-white'],
                        default => null,
                    };
                    $statusStyle = match ($order->status) {
                        'diterima' => 'bg-slate-100 text-slate-700 border-slate-200',
                        'disiapkan' => 'bg-orange-100 text-orange-700 border-orange-200',
                        'siap_diambil' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                        'selesai' => 'bg-emerald-600 text-white border-emerald-700',
                        'dibatalkan' => 'bg-red-100 text-red-700 border-red-200',
                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                @endphp

                <article class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col">
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xl font-extrabold text-slate-900">{{ $order->kode_antrean }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $statusStyle }}">
                                    {{ strtoupper(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </div>
                            <p class="text-xs font-semibold text-slate-700 mt-1">
                                {{ $order->user?->nama ?? 'Pembeli' }}
                                <span class="text-slate-400 font-normal">({{ $order->user?->nomor_induk ?? '-' }})</span>
                            </p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pickup: <strong class="text-slate-700">{{ $order->pickup_time }}</strong>
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="block text-[11px] text-slate-400">{{ $order->created_at->format('H:i') }} WIB</span>
                            <span class="text-sm font-extrabold text-orange-600">
                                Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Rincian Menu -->
                    <ul class="py-3 space-y-1.5 flex-1">
                        @foreach ($order->items as $item)
                            <li class="flex justify-between text-xs text-slate-700">
                                <span><strong class="text-slate-900">{{ $item->qty }}x</strong> {{ $item->menu?->nama_menu ?? 'Menu' }}</span>
                                <span class="text-slate-500">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>

                    @if ($order->catatan)
                        <div class="mb-3 p-2.5 rounded-xl bg-orange-50 border border-orange-200 text-xs text-orange-800">
                            <strong>Catatan:</strong> {{ $order->catatan }}
                        </div>
                    @endif

                    <!-- Tombol Transisi Status Berurutan (Tidak Bisa Mundur) -->
                    <div class="pt-3 border-t border-slate-100">
                        @if ($nextActionConfig)
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $nextStatus }}">
                                <button type="submit"
                                        class="w-full py-2.5 px-4 rounded-xl text-xs font-bold shadow-xs transition {{ $nextActionConfig['class'] }}">
                                    {{ $nextActionConfig['label'] }} &rarr;
                                </button>
                            </form>
                        @else
                            <div class="w-full py-2 px-3 rounded-xl bg-slate-100 text-slate-500 text-xs font-semibold text-center">
                                Status Final ({{ strtoupper($order->status) }}) — Terkunci
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
