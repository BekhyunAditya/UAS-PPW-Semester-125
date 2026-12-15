@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk Danus | BEMP Ilmu Komputer</title>
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')
class="produk-page staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
    <!-- LAYOUT -->
    <div class="staf-layout">

        <!-- SIDEBAR -->
        <x-frontend.dashboard-sidebar active="fundraising-products" />

        <!-- MAIN CONTENT -->
        <main class="produk-main">

            <!-- TITLE -->
            <section class="produk-title">
                <h1>Kelola Produk Danus</h1>
                <p>Beranda › Dashboard › Kelola Produk Danus</p>
            </section>

            <!-- CONTENT -->
            <section class="produk-content">

                <div class="produk-heading">
                    <h2>Produk Danus</h2>

                    <button class="produk-add-btn"
                        onclick="tambahProduk()">
                        + Tambah Produk
                    </button>
                </div>

                <!-- FILTER -->
                <div class="produk-filter">

                    <div class="produk-filter-buttons">
                        <button class="filter-btn active"
                            onclick="filterProduk('Semua', this)">
                            Semua
                        </button>

                        <button class="filter-btn"
                            onclick="filterProduk('Makanan', this)">
                            Makanan
                        </button>

                        <button class="filter-btn"
                            onclick="filterProduk('Minuman', this)">
                            Minuman
                        </button>

                        <button class="filter-btn"
                            onclick="filterProduk('Merchandise', this)">
                            Merchandise
                        </button>
                    </div>

                    <input
                        type="text"
                        id="cariProduk"
                        placeholder="Cari..."
                        oninput="cariProduk()"
                    >

                </div>

                <!-- TABLE -->
                <div class="produk-table-container">

                    <table class="produk-table">

                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nama Program</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Aksi (Edit/Hapus)</th>
                            </tr>
                        </thead>

                        <tbody id="produkTable">
                            <tr><td colspan="5">Memuat produk...</td></tr>
                        </tbody>

                    </table>

                </div>

            </section>
        </main>
    </div>

    <dialog id="produkModal" class="order-modal" aria-labelledby="produkModalTitle"
        style="width: 100%; height: 100%; max-width: none; max-height: none; border: 0; box-sizing: border-box;">
        <div class="order-modal-content" style="max-width: 480px; max-height: 100%; overflow-y: auto;">
            <button type="button" class="order-modal-close" aria-label="Tutup">&times;</button>
            <h2 id="produkModalTitle">Tambah Produk</h2>
            <p class="modal-subtitle">Lengkapi informasi produk untuk katalog Danus.</p>

            <form id="produkForm" novalidate>
                <div class="admin-form-grid">
                    <div class="staf-form-group admin-form-full">
                        <label for="produkNama">Nama produk</label>
                        <input class="staf-form-control" id="produkNama" name="nama_produk" required maxlength="120" autofocus>
                    </div>
                    <div class="staf-form-group">
                        <label for="produkKategori">Kategori</label>
                        <select class="staf-form-control" id="produkKategori" name="kategori" required>
                            <option value="MAKANAN">Makanan</option>
                            <option value="MINUMAN">Minuman</option>
                            <option value="MERCHANDISE">Merchandise</option>
                        </select>
                    </div>
                    <div class="staf-form-group">
                        <label for="produkSatuan">Satuan</label>
                        <input class="staf-form-control" id="produkSatuan" name="satuan" value="pcs" maxlength="20">
                    </div>
                    <div class="staf-form-group">
                        <label for="produkHarga">Harga (Rp)</label>
                        <input class="staf-form-control" id="produkHarga" name="harga" type="number" min="1" required>
                    </div>
                    <div class="staf-form-group">
                        <label for="produkStok">Stok</label>
                        <input class="staf-form-control" id="produkStok" name="stok" type="number" min="0" required>
                    </div>
                    <div class="staf-form-group admin-form-full">
                        <label for="produkDeskripsi">Deskripsi (opsional)</label>
                        <textarea class="staf-form-control admin-textarea" id="produkDeskripsi" name="deskripsi" rows="3"></textarea>
                    </div>
                    <div class="staf-form-group admin-form-full">
                        <label for="produkFoto">Foto (opsional, JPG/PNG, maks. 2 MB)</label>
                        <input class="staf-form-control" id="produkFoto" name="foto" type="file" accept="image/jpeg,image/png">
                        <small id="produkFotoHint" hidden>kosongkan jika foto tidak diganti</small>
                    </div>
                </div>
                <p id="produkError" role="alert" style="color: #b42318;" hidden></p>
                <div class="admin-form-actions">
                    <button type="button" class="staf-outline-btn" id="produkBatal">Batal</button>
                    <button type="submit" class="staf-primary-btn">Simpan</button>
                </div>
            </form>
        </div>
    </dialog>

    <script src="/frontend/assets/js/danus-management.js" defer></script>
@endsection
