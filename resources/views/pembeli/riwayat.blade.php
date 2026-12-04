@extends('layouts.app')

@section('title', 'Riwayat & Live Queue — KantinKuy Preorder')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Riwayat &amp; Antrean Pesanan</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pantau status pesanan Anda secara berurutan atau batalkan selama status masih <strong>Diterima</strong>.</p>
        </div>
        <a href="{{ route('home') }}"
           class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold shadow-xs transition">
            + Pesan Menu Lagi
        </a>
    </div>

    <!-- Bagian Antrean Aktif dengan Timeline Visual -->
    @if ($activeOrders->isNotEmpty())
        <section class="mb-8" aria-label="Antrean Aktif Saat Ini">
            <div class="flex items-center gap-2 mb-3">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <h2 class="text-base font-bold text-slate-800">Antrean Aktif ({{ $activeOrders->count() }})</h2>
            </div>

            <div class="space-y-4">
                @foreach ($activeOrders as $order)
                    @php
                        $timeline = $orderService->buildTimeline($order);
                    @endphp
                    <article class="bg-white rounded-2xl border border-emerald-200 shadow-xs p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-slate-100">
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <span class="text-xl font-extrabold text-slate-900">{{ $order->kode_antrean }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $order->status === 'siap_diambil' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'disiapkan' ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-700') }}">
                                        {{ strtoupper(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    Tanggal: {{ $order->tanggal_pesan->format('d M Y') }} &bull;
                                    Pickup: <strong class="text-slate-700">{{ $order->pickup_time }}</strong>
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="block text-xs text-slate-400">Total Pembayaran</span>
                                <span class="text-lg font-extrabold text-orange-600">
                                    Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <!-- Timeline 4 Tahap -->
                        <div class="grid grid-cols-4 gap-2 py-4 border-b border-slate-100">
                            @foreach ($timeline['steps'] as $step)
                                <div class="flex flex-col items-center text-center">
                                    <div class="w-7 h-7 rounded-full border-2 flex items-center justify-center text-xs font-bold {{ $step['completed'] ? 'bg-emerald-500 border-emerald-500 text-white' : 'bg-white border-slate-300 text-slate-400' }}">
                                        {!! $step['completed'] ? '&#10003;' : '&bull;' !!}
                                    </div>
                                    <span class="mt-1.5 text-xs {{ $step['current'] ? 'font-bold text-emerald-700' : ($step['completed'] ? 'font-medium text-slate-700' : 'text-slate-400') }}">
                                        {{ $step['label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        <!-- Rincian Item -->
                        <div class="py-3 space-y-1.5">
                            @foreach ($order->items as $item)
                                <div class="flex justify-between text-sm text-slate-600">
                                    <span>{{ $item->qty }}x {{ $item->menu?->nama_menu ?? 'Menu' }}</span>
                                    <span class="font-semibold text-slate-800">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                            @if ($order->catatan)
                                <p class="mt-2 text-xs text-orange-700 bg-orange-50 border border-orange-100 rounded-lg px-3 py-2">
                                    <strong>Catatan Dapur:</strong> {{ $order->catatan }}
                                </p>
                            @endif
                        </div>

                        <!-- Aksi Pembatalan (Hanya jika status masih 'diterima') -->
                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                            @if ($order->canBeCancelled())
                                <span class="text-xs text-slate-500">Pesanan belum dimasak, Anda masih dapat membatalkannya.</span>
                                <form method="POST"
                                      action="{{ route('orders.cancel', $order) }}"
                                      onsubmit="return confirm('Yakin ingin membatalkan pesanan {{ $order->kode_antrean }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl text-xs font-bold bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 transition">
                                        Batalkan Pesanan
                                    </button>
                                </form>
                            @else
                                <span class="text-xs font-medium text-orange-600">
                                    Pembatalan terkunci karena pesanan sudah diproses dapur ({{ str_replace('_', ' ', $order->status) }}).
                                </span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Bagian Semua Riwayat Pesanan -->
    <section aria-label="Semua Riwayat Pesanan">
        <h2 class="text-base font-bold text-slate-800 mb-3">Semua Riwayat Pesanan ({{ $orders->count() }})</h2>

        @if ($orders->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <p class="text-base font-bold text-slate-700">Anda belum memiliki riwayat pesanan</p>
                <p class="text-xs text-slate-500 mt-1 mb-4">Yuk mulai pesan makanan atau minuman favoritmu dari katalog KantinKuy.</p>
                <a href="{{ route('home') }}" class="inline-flex px-4 py-2 rounded-xl bg-orange-500 text-white text-xs font-bold">
                    Buka Katalog Menu
                </a>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3.5">Antrean</th>
                                <th class="px-5 py-3.5">Tanggal &amp; Pickup</th>
                                <th class="px-5 py-3.5">Item Pesanan</th>
                                <th class="px-5 py-3.5">Total</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach ($orders as $order)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-4 font-extrabold text-slate-900 whitespace-nowrap">
                                        {{ $order->kode_antrean }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="block text-xs font-semibold text-slate-700">{{ $order->tanggal_pesan->format('d M Y') }}</span>
                                        <span class="block text-xs text-slate-500">{{ $order->pickup_time }}</span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <ul class="text-xs text-slate-600 space-y-0.5">
                                            @foreach ($order->items as $item)
                                                <li>{{ $item->qty }}x {{ $item->menu?->nama_menu ?? 'Menu' }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="px-5 py-4 font-bold text-slate-900 whitespace-nowrap">
                                        Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        @php
                                            $badge = match ($order->status) {
                                                'diterima' => 'bg-slate-100 text-slate-700',
                                                'disiapkan' => 'bg-orange-100 text-orange-700',
                                                'siap_diambil' => 'bg-emerald-100 text-emerald-700',
                                                'selesai' => 'bg-emerald-600 text-white',
                                                'dibatalkan' => 'bg-red-100 text-red-700',
                                                default => 'bg-slate-100 text-slate-700',
                                            };
                                        @endphp
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $badge }}">
                                            {{ strtoupper(str_replace('_', ' ', $order->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        @if ($order->canBeCancelled())
                                            <form method="POST"
                                                  action="{{ route('orders.cancel', $order) }}"
                                                  class="inline"
                                                  onsubmit="return confirm('Batalkan pesanan {{ $order->kode_antrean }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 transition">
                                                    Batalkan
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
</div>
@endsection
