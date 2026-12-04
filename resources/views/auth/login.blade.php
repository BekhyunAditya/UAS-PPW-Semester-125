@extends('layouts.app')

@section('title', 'Masuk — KantinKuy Preorder')

@section('content')
<section class="max-w-md mx-auto px-4 py-12 sm:py-16">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 text-white font-extrabold text-xl flex items-center justify-center mx-auto mb-3 shadow-sm">
                K
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Masuk ke KantinKuy</h1>
            <p class="text-sm text-slate-500 mt-1">Gunakan akun Pembeli atau Admin Dapur Anda.</p>
        </div>

        @if ($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       placeholder="nama@kantinkuy.test"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                <input id="password"
                       name="password"
                       type="password"
                       required
                       placeholder="Masukkan password"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-semibold text-sm shadow-sm transition">
                Masuk Sekarang
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Belum punya akun pembeli?
            <a href="{{ route('register') }}" class="font-semibold text-orange-600 hover:text-orange-700">
                Daftar di sini
            </a>
        </p>

        <!-- Akun Demo untuk Pengujian UAS -->
        <div class="mt-6 pt-5 border-t border-slate-200">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Akun Demo Pengujian</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <button type="button"
                        onclick="fillDemoLogin('pembeli@kantinkuy.test', 'pembeli123')"
                        class="text-left p-3 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200 hover:border-orange-200 transition">
                    <span class="block font-bold text-slate-800">Pembeli Demo</span>
                    <span class="block text-slate-500 truncate">pembeli@kantinkuy.test</span>
                    <span class="block text-orange-600 font-medium mt-0.5">Pass: pembeli123</span>
                </button>
                <button type="button"
                        onclick="fillDemoLogin('admin@kantinkuy.test', 'admin123')"
                        class="text-left p-3 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 transition">
                    <span class="block font-bold text-slate-800">Admin Dapur</span>
                    <span class="block text-slate-500 truncate">admin@kantinkuy.test</span>
                    <span class="block text-emerald-600 font-medium mt-0.5">Pass: admin123</span>
                </button>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function fillDemoLogin(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
        window.showToast('Kredensial demo diisikan ke form login.', 'info');
    }
</script>
@endpush
