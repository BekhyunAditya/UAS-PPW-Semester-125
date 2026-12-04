<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KantinKuy Preorder — Pemesanan & Antrean Kantin')</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Palet Slate, Orange, Emerald) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>

    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        @keyframes toastSlideIn {
            from { opacity: 0; transform: translateY(12px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .toast-enter { animation: toastSlideIn 0.22s ease-out forwards; }
    </style>

    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">
    @php
        $authUser = auth()->user();
        $headerActiveCount = 0;
        if ($authUser && $authUser->isPembeli()) {
            $headerActiveCount = \App\Models\Order::where('user_id', $authUser->id)
                ->whereIn('status', [
                    \App\Models\Order::STATUS_DITERIMA,
                    \App\Models\Order::STATUS_DISIAPKAN,
                    \App\Models\Order::STATUS_SIAP_DIAMBIL,
                ])->count();
        }
    @endphp

    <!-- Semantic Header & Navigation -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-3">
                <!-- Brand -->
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 text-white flex items-center justify-center font-extrabold shadow-sm group-hover:scale-105 transition">
                        K
                    </div>
                    <div class="leading-tight">
                        <span class="block text-base sm:text-lg font-extrabold tracking-tight text-slate-900">
                            Kantin<span class="text-orange-500">Kuy</span>
                        </span>
                        <span class="hidden sm:block text-[11px] font-medium text-slate-500 -mt-0.5">
                            Preorder &amp; Live Queue
                        </span>
                    </div>
                </a>

                <!-- Primary Navigation -->
                <nav class="flex items-center gap-1.5 sm:gap-2.5" aria-label="Navigasi Utama">
                    @guest
                        <a href="{{ route('home') }}"
                           class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('home') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-100' }}">
                            Katalog
                        </a>
                        <a href="{{ route('login') }}"
                           class="px-3.5 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}"
                           class="px-3.5 py-2 rounded-lg text-sm font-semibold bg-orange-500 hover:bg-orange-600 text-white shadow-sm transition">
                            Daftar
                        </a>
                    @else
                        @if ($authUser->isAdmin())
                            <a href="{{ route('admin.dashboard') }}"
                               class="px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-100' }}">
                                Dashboard Antrean
                            </a>
                            <a href="{{ route('admin.menus.index') }}"
                               class="px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('admin.menus.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-100' }}">
                                Kelola Menu
                            </a>
                            <a href="{{ route('home') }}"
                               class="hidden md:inline-flex px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('home') ? 'bg-slate-100 text-slate-900' : 'text-slate-500 hover:bg-slate-100' }}">
                                Lihat Katalog
                            </a>
                        @else
                            <a href="{{ route('home') }}"
                               class="hidden sm:inline-flex px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('home') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-100' }}">
                                Katalog
                            </a>
                            <a href="{{ route('orders.history') }}"
                               class="px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('orders.history') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-100' }}">
                                Riwayat
                            </a>

                            <!-- Live Queue Indicator Button -->
                            <button type="button"
                                    id="open-live-queue-btn"
                                    data-live-queue-url="{{ route('orders.active') }}"
                                    class="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition">
                                <span class="relative flex h-2.5 w-2.5">
                                    <span id="live-queue-ping" class="{{ $headerActiveCount > 0 ? 'animate-ping' : 'hidden' }} absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                                </span>
                                <span class="hidden sm:inline">Live Queue</span>
                                <span id="header-active-queue-count"
                                      class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-xs font-bold bg-emerald-600 text-white">
                                    {{ $headerActiveCount }}
                                </span>
                            </button>
                        @endif

                        <!-- User Profile Badge & Logout -->
                        <div class="hidden lg:flex items-center gap-2 pl-2 ml-1 border-l border-slate-200">
                            <div class="text-right leading-tight">
                                <p class="text-xs font-bold text-slate-800 max-w-[140px] truncate">{{ $authUser->nama }}</p>
                                <p class="text-[11px] font-medium {{ $authUser->isAdmin() ? 'text-orange-600' : 'text-slate-500' }}">
                                    {{ $authUser->isAdmin() ? 'Admin Dapur' : $authUser->nomor_induk }}
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-red-600 hover:bg-red-50 transition">
                                Keluar
                            </button>
                        </form>
                    @endguest
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 w-full">
        @yield('content')
    </main>

    <!-- Semantic Footer -->
    <footer class="bg-white border-t border-slate-200 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p class="font-medium text-slate-600">
                &copy; {{ date('Y') }} <strong class="text-slate-800">KantinKuy Preorder</strong> — Sistem Pemesanan &amp; Antrean Kantin Berbasis Web.
            </p>
        </div>
    </footer>

    <!-- Live Queue Modal (Khusus Pembeli Terautentikasi) -->
    @if ($authUser && $authUser->isPembeli())
        <div id="live-queue-modal"
             class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4"
             role="dialog"
             aria-modal="true"
             aria-labelledby="live-queue-title">
            <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh]">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                        <div>
                            <h2 id="live-queue-title" class="text-base font-bold">Live Queue — Antrean Aktif Anda</h2>
                            <p class="text-xs text-slate-300">Pembaruan status real-time dari dapur KantinKuy</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                id="refresh-live-queue-btn"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 transition">
                            Muat Ulang
                        </button>
                        <button type="button"
                                id="close-live-queue-btn"
                                class="w-8 h-8 rounded-lg hover:bg-slate-800 flex items-center justify-center text-slate-300 hover:text-white transition"
                                aria-label="Tutup modal Live Queue">
                            &times;
                        </button>
                    </div>
                </div>

                <div id="live-queue-body" class="p-6 overflow-y-auto space-y-4 bg-slate-50">
                    <p class="text-sm text-slate-500 text-center py-6">Memuat data antrean...</p>
                </div>

                <div class="px-6 py-3.5 bg-white border-t border-slate-200 flex items-center justify-between">
                    <a href="{{ route('orders.history') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700">
                        Lihat Semua Riwayat Pesanan &rarr;
                    </a>
                    <button type="button"
                            id="close-live-queue-footer-btn"
                            class="px-4 py-2 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Global Toast Notification Container -->
    <div id="toast-container"
         class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2.5 max-w-sm w-[calc(100%-2.5rem)] pointer-events-none"
         aria-live="polite"
         aria-atomic="true"></div>

    <!-- Vanilla ES6+ Core Script -->
    <script src="{{ asset('js/kantinkuy.js') }}"></script>

    <!-- Trigger Toast otomatis untuk Laravel Session Flash Messages -->
    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                window.showToast(@json(session('success')), 'success');
            });
        </script>
    @endif
    @if (session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                window.showToast(@json(session('error')), 'error');
            });
        </script>
    @endif

    @stack('scripts')
</body>
</html>
