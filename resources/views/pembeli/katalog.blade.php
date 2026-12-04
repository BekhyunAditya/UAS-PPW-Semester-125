@extends('layouts.app')

@section('title', 'Katalog Menu — KantinKuy Preorder')

@section('content')
@php
    $user = auth()->user();
    $isPembeli = $user && $user->isPembeli();
    $isGuest = ! $user;
@endphp

<div id="kantinkuy-catalog-app"
     data-menus='@json($menus)'
     data-is-pembeli="{{ $isPembeli ? 'true' : 'false' }}"
     data-is-guest="{{ $isGuest ? 'true' : 'false' }}"
     data-user-id="{{ $user?->id ?? 'guest' }}"
     data-checkout-url="{{ route('orders.store') }}"
     data-menus-api-url="{{ route('api.menus.index') }}"
     class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 pb-28 lg:pb-12">

    <!-- Hero Banner -->
    <section class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white p-6 sm:p-8 mb-7 shadow-sm relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
            <div class="max-w-xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-orange-500/20 text-orange-300 border border-orange-400/30 mb-3">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                    Preorder Kantin Tanpa Antre Lama
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                    Pesan Sekarang, Ambil Saat Jam Istirahat!
                </h1>
                <p class="text-sm text-slate-300 mt-2 leading-relaxed">
                    Pilih menu favoritmu, tentukan jadwal ambil (Istirahat 1, Istirahat 2, atau Jam Pulang), dan pantau progres masakan langsung lewat <strong class="text-emerald-300">Live Queue</strong>.
                </p>
            </div>

            <!-- Live Search Bar -->
            <div class="w-full md:w-80 shrink-0">
                <label for="menu-search" class="sr-only">Cari menu berdasarkan nama atau deskripsi</label>
                <div class="relative">
                    <input id="menu-search"
                           type="search"
                           placeholder="Cari nasi goreng, es teh, risol..."
                           class="w-full pl-4 pr-10 py-3 rounded-xl bg-white text-slate-800 placeholder-slate-400 text-sm font-medium shadow-md focus:outline-none focus:ring-2 focus:ring-orange-400">
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none">&#128269;</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Layout 2 Kolom: Katalog (Kiri) + Sticky Cart Sidebar (Kanan di Desktop) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        <!-- Kolom Katalog Menu -->
        <section class="lg:col-span-8" aria-label="Daftar Katalog Menu">
            <!-- Filter Tab Kategori -->
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter Kategori Menu">
                    @foreach ($kategoriList as $kat)
                        <button type="button"
                                role="tab"
                                data-kategori="{{ $kat }}"
                                class="js-category-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $loop->first ? 'bg-orange-500 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100' }}">
                            {{ $kat }}
                        </button>
                    @endforeach
                </div>
                <span id="menu-count-label" class="text-xs font-medium text-slate-500">
                    {{ $menus->count() }} menu ditampilkan
                </span>
            </div>

            <!-- Grid Kartu Menu (dirender & diperbarui real-time oleh Vanilla JS) -->
            <div id="menu-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4"></div>

            <!-- Empty State Pencarian -->
            <div id="menu-empty-state" class="hidden bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <p class="text-base font-bold text-slate-700">Menu tidak ditemukan</p>
                <p class="text-xs text-slate-500 mt-1">Coba kata kunci lain atau pilih tab kategori "Semua".</p>
            </div>
        </section>

        <!-- Kolom Sticky Sidebar Keranjang (Desktop) -->
        <aside class="hidden lg:block lg:col-span-4 sticky top-24" aria-label="Keranjang Belanja Desktop">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold">Keranjang Preorder</h2>
                        <p class="text-[11px] text-slate-300">Harga dihitung otomatis &amp; diverifikasi server</p>
                    </div>
                    <span id="desktop-cart-count" class="inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full text-xs font-extrabold bg-orange-500 text-white">
                        0
                    </span>
                </div>

                <div class="p-5">
                    <div id="desktop-cart-items" class="max-h-64 overflow-y-auto pr-1"></div>

                    <div class="mt-4 pt-4 border-t border-slate-200 flex items-center justify-between">
                        <span class="text-sm font-semibold text-slate-600">Total Estimasi</span>
                        <span id="desktop-cart-total" class="text-lg font-extrabold text-orange-600">Rp 0</span>
                    </div>

                    <!-- Form Checkout Desktop -->
                    @if ($isPembeli)
                        <form id="desktop-checkout-form" class="mt-4 space-y-3.5">
                            <div>
                                <label for="desktop-pickup-time" class="block text-xs font-bold text-slate-700 mb-1">
                                    Jadwal Pengambilan (Pickup Time)
                                </label>
                                <select id="desktop-pickup-time"
                                        name="pickup_time"
                                        required
                                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-medium bg-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                                    @foreach ($pickupTimes as $slot)
                                        <option value="{{ $slot }}">{{ $slot }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="desktop-catatan" class="block text-xs font-bold text-slate-700 mb-1">
                                    Catatan Dapur <span class="font-normal text-slate-400">(opsional)</span>
                                </label>
                                <textarea id="desktop-catatan"
                                          name="catatan"
                                          rows="2"
                                          maxlength="500"
                                          placeholder="Contoh: Sambal dipisah, es sedikit..."
                                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-orange-500"></textarea>
                            </div>

                            <button id="desktop-checkout-btn"
                                    type="submit"
                                    disabled
                                    class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-bold text-sm shadow-sm transition">
                                Buat Pesanan Preorder
                            </button>
                        </form>
                    @elseif ($isGuest)
                        <div class="mt-4 p-3.5 rounded-xl bg-orange-50 border border-orange-200 text-center">
                            <p class="text-xs font-medium text-slate-700 mb-2.5">
                                Masuk atau daftar akun Pembeli untuk menyelesaikan pesanan.
                            </p>
                            <div class="grid grid-cols-2 gap-2">
                                <a href="{{ route('login') }}"
                                   class="py-2 rounded-lg text-xs font-bold bg-orange-500 hover:bg-orange-600 text-white transition">
                                    Masuk
                                </a>
                                <a href="{{ route('register') }}"
                                   class="py-2 rounded-lg text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition">
                                    Daftar
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="mt-4 p-3.5 rounded-xl bg-slate-100 text-xs text-slate-600 text-center">
                            Anda login sebagai <strong>Admin Dapur</strong>. Gunakan <a href="{{ route('admin.dashboard') }}" class="text-orange-600 font-bold underline">Dashboard Antrean</a> untuk mengelola pesanan.
                        </div>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    <!-- Floating Bottom Bar (Mobile Only) -->
    <div id="mobile-cart-bar"
         class="hidden lg:hidden fixed bottom-4 left-4 right-4 z-30 items-center justify-between bg-slate-900 text-white px-4 py-3.5 rounded-2xl shadow-xl border border-slate-700">
        <div>
            <span id="mobile-bar-count" class="block text-[11px] text-slate-300 font-medium">0 item</span>
            <span id="mobile-bar-total" class="text-base font-extrabold text-orange-400">Rp 0</span>
        </div>
        <button id="open-mobile-cart-btn"
                type="button"
                class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold shadow-sm transition">
            Lihat Keranjang &rarr;
        </button>
    </div>

    <!-- Slide-Over Cart Drawer (Mobile Only) -->
    <div id="mobile-cart-drawer" class="hidden fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Keranjang Belanja Mobile">
        <div id="mobile-cart-backdrop" class="absolute inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

        <div class="absolute right-0 top-0 bottom-0 w-full max-w-sm bg-white shadow-2xl flex flex-col">
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold">Keranjang Preorder</h2>
                    <span id="mobile-cart-count" class="px-2 py-0.5 rounded-full text-xs font-bold bg-orange-500 text-white">0</span>
                </div>
                <button id="close-mobile-cart-btn"
                        type="button"
                        class="w-8 h-8 rounded-lg hover:bg-slate-800 text-slate-300 hover:text-white flex items-center justify-center"
                        aria-label="Tutup keranjang">
                    &times;
                </button>
            </div>

            <div class="p-5 flex-1 overflow-y-auto">
                <div id="mobile-cart-items"></div>
            </div>

            <div class="p-5 border-t border-slate-200 bg-slate-50">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-semibold text-slate-600">Total Estimasi</span>
                    <span id="mobile-cart-total" class="text-lg font-extrabold text-orange-600">Rp 0</span>
                </div>

                @if ($isPembeli)
                    <form id="mobile-checkout-form" class="space-y-3">
                        <div>
                            <label for="mobile-pickup-time" class="block text-xs font-bold text-slate-700 mb-1">Pickup Time</label>
                            <select id="mobile-pickup-time"
                                    name="pickup_time"
                                    required
                                    class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-medium bg-white">
                                @foreach ($pickupTimes as $slot)
                                    <option value="{{ $slot }}">{{ $slot }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="mobile-catatan" class="block text-xs font-bold text-slate-700 mb-1">Catatan Dapur (opsional)</label>
                            <textarea id="mobile-catatan"
                                      name="catatan"
                                      rows="2"
                                      maxlength="500"
                                      placeholder="Contoh: Tidak pedas..."
                                      class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white"></textarea>
                        </div>

                        <button id="mobile-checkout-btn"
                                type="submit"
                                disabled
                                class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-400 text-white font-bold text-sm transition">
                            Buat Pesanan Preorder
                        </button>
                    </form>
                @elseif ($isGuest)
                    <a href="{{ route('login') }}"
                       class="block w-full text-center py-2.5 rounded-xl bg-orange-500 text-white text-sm font-bold">
                        Masuk untuk Checkout
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
