@extends('layouts.app')

@section('title', 'Daftar Akun Pembeli — KantinKuy Preorder')

@section('content')
    <section class="max-w-md mx-auto px-4 py-12 sm:py-16">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Daftar Akun Pembeli</h1>
                <p class="text-sm text-slate-500 mt-1">Pesan makanan lebih awal dan ambil tanpa antre lama.</p>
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

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="nama" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required autofocus
                        placeholder="Contoh: Siti Rahmawati"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label for="nomor_induk" class="block text-sm font-semibold text-slate-700 mb-1.5">NIM/NIP </label>
                    <input id="nomor_induk" name="nomor_induk" type="text" value="{{ old('nomor_induk') }}" required
                        placeholder="Contoh: 230101045"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                        placeholder="budi@gmail.com"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                    <input id="password" name="password" type="password" required minlength="6"
                        placeholder="Minimal 6 karakter"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">Konfirmasi
                        Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6"
                        placeholder="Ulangi password"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                </div>

                <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-semibold text-sm shadow-sm transition">
                    Buat Akun Pembeli
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-orange-600 hover:text-orange-700">
                    Masuk di sini
                </a>
            </p>
        </div>
    </section>
@endsection