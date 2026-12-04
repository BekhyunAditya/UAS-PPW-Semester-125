@extends('layouts.app')

@section('title', 'Kelola Menu — Admin KantinKuy Preorder')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 mb-1.5">
               Katalog Dapur
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Menu Kantin</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Total <strong>{{ $stats['total'] }}</strong> menu &bull;
                <span class="text-emerald-600 font-semibold">{{ $stats['tersedia'] }} tersedia</span> &bull;
                <span class="text-slate-500">{{ $stats['habis'] }} habis</span>
            </p>
        </div>

        <button type="button"
                onclick="openCreateMenuModal()"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold shadow-sm transition">
            + Tambah Menu Baru
        </button>
    </div>

    <!-- Error Validasi Global -->
    @if ($errors->any())
        <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
            <p class="font-bold mb-1">Validasi gagal, periksa input Anda:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Filter & Search -->
    <form method="GET" action="{{ route('admin.menus.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 flex flex-col sm:flex-row gap-3">
        <input type="search"
               name="q"
               value="{{ $keyword }}"
               placeholder="Cari nama menu atau deskripsi..."
               class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">

        <select name="kategori"
                class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-orange-500">
            <option value="Semua" {{ $selectedKategori === 'Semua' ? 'selected' : '' }}>Semua Kategori</option>
            @foreach ($kategoriList as $kat)
                <option value="{{ $kat }}" {{ $selectedKategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
            @endforeach
        </select>

        <button type="submit"
                class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition">
            Filter
        </button>
    </form>

    <!-- Tabel Daftar Menu -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Menu</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Harga</th>
                        <th class="px-5 py-3.5">Rating</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($menus as $menu)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 max-w-sm">
                                <p class="font-bold text-slate-900">{{ $menu->nama_menu }}</p>
                                <p class="text-xs text-slate-500 line-clamp-2 mt-0.5">{{ $menu->deskripsi }}</p>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $menu->kategori === 'Makanan' ? 'bg-orange-100 text-orange-700' : ($menu->kategori === 'Minuman' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700') }}">
                                    {{ $menu->kategori }}
                                </span>
                            </td>
                            <td class="px-5 py-4 font-extrabold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($menu->harga, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 text-xs font-semibold text-slate-700 whitespace-nowrap">
                                &#9733; {{ number_format((float) $menu->rating, 1) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.menus.toggle', $menu) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            title="Klik untuk ubah status tersedia/habis"
                                            class="px-3 py-1 rounded-full text-xs font-bold border transition {{ $menu->is_tersedia ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200' }}">
                                        {{ $menu->is_tersedia ? 'Tersedia' : 'Habis' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-1.5">
                                <button type="button"
                                        onclick='openEditMenuModal(@json($menu), @json(route("admin.menus.update", $menu)))'
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                    Edit
                                </button>
                                <form method="POST"
                                      action="{{ route('admin.menus.destroy', $menu) }}"
                                      class="inline"
                                      onsubmit="return confirm('Yakin ingin menghapus menu {{ addslashes($menu->nama_menu) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 hover:bg-red-100 text-red-600 transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">
                                Belum ada menu yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Menu -->
<div id="menu-form-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="menu-modal-title">
    <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <h2 id="menu-modal-title" class="text-base font-bold">Tambah Menu Baru</h2>
            <button type="button"
                    onclick="closeMenuModal()"
                    class="w-8 h-8 rounded-lg hover:bg-slate-800 text-slate-300 hover:text-white flex items-center justify-center">
                &times;
            </button>
        </div>

        <form id="menu-crud-form" method="POST" action="{{ route('admin.menus.store') }}" class="p-6 space-y-4">
            @csrf
            <input id="menu-form-method" type="hidden" name="_method" value="POST">

            <div>
                <label for="f-nama-menu" class="block text-xs font-bold text-slate-700 mb-1">Nama Menu</label>
                <input id="f-nama-menu" name="nama_menu" type="text" required maxlength="120"
                       placeholder="Contoh: Nasi Ayam Teriyaki"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="f-kategori" class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                    <select id="f-kategori" name="kategori" required
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat }}">{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-harga" class="block text-xs font-bold text-slate-700 mb-1">Harga (Rp)</label>
                    <input id="f-harga" name="harga" type="number" required min="500" step="500"
                           placeholder="15000"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label for="f-rating" class="block text-xs font-bold text-slate-700 mb-1">Rating (0–5)</label>
                    <input id="f-rating" name="rating" type="number" min="0" max="5" step="0.1" value="4.8"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
            </div>

            <div>
                <label for="f-deskripsi" class="block text-xs font-bold text-slate-700 mb-1">Deskripsi</label>
                <textarea id="f-deskripsi" name="deskripsi" rows="3" required maxlength="1000"
                          placeholder="Deskripsi singkat bahan dan porsi menu..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"></textarea>
            </div>

            <div>
                <label for="f-gambar" class="block text-xs font-bold text-slate-700 mb-1">URL Gambar <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="f-gambar" name="gambar" type="text" maxlength="255"
                       placeholder="Kosongkan untuk tampilan kartu default"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_tersedia" value="0">
                <input id="f-tersedia" name="is_tersedia" type="checkbox" value="1" checked
                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <label for="f-tersedia" class="text-xs font-semibold text-slate-700">Menu tersedia untuk dipesan</label>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeMenuModal()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    Batal
                </button>
                <button id="menu-modal-submit" type="submit"
                        class="px-5 py-2 rounded-xl text-xs font-bold bg-orange-500 hover:bg-orange-600 text-white shadow-xs transition">
                    Simpan Menu
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const menuModal = document.getElementById('menu-form-modal');
    const menuForm = document.getElementById('menu-crud-form');
    const methodInput = document.getElementById('menu-form-method');
    const modalTitle = document.getElementById('menu-modal-title');
    const submitBtn = document.getElementById('menu-modal-submit');
    const storeUrl = @json(route('admin.menus.store'));

    function openCreateMenuModal() {
        modalTitle.textContent = 'Tambah Menu Baru';
        submitBtn.textContent = 'Simpan Menu';
        menuForm.action = storeUrl;
        methodInput.value = 'POST';

        document.getElementById('f-nama-menu').value = '';
        document.getElementById('f-kategori').value = 'Makanan';
        document.getElementById('f-harga').value = '';
        document.getElementById('f-rating').value = '4.8';
        document.getElementById('f-deskripsi').value = '';
        document.getElementById('f-gambar').value = '';
        document.getElementById('f-tersedia').checked = true;

        menuModal.classList.remove('hidden');
        menuModal.classList.add('flex');
    }

    function openEditMenuModal(menu, updateUrl) {
        modalTitle.textContent = `Edit Menu: ${menu.nama_menu}`;
        submitBtn.textContent = 'Simpan Perubahan';
        menuForm.action = updateUrl;
        methodInput.value = 'PUT';

        document.getElementById('f-nama-menu').value = menu.nama_menu || '';
        document.getElementById('f-kategori').value = menu.kategori || 'Makanan';
        document.getElementById('f-harga').value = menu.harga || '';
        document.getElementById('f-rating').value = menu.rating || '4.8';
        document.getElementById('f-deskripsi').value = menu.deskripsi || '';
        document.getElementById('f-gambar').value = menu.gambar || '';
        document.getElementById('f-tersedia').checked = Boolean(menu.is_tersedia);

        menuModal.classList.remove('hidden');
        menuModal.classList.add('flex');
    }

    function closeMenuModal() {
        menuModal.classList.add('hidden');
        menuModal.classList.remove('flex');
    }

    menuModal?.addEventListener('click', (e) => {
        if (e.target === menuModal) closeMenuModal();
    });
</script>
@endpush
