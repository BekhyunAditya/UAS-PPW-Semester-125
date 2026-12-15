@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori Kas | BEMP Ilmu Komputer</title>
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')
class="kategori-page staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
    <!-- LAYOUT -->
    <div class="staf-layout">

        <!-- SIDEBAR -->
        <x-frontend.dashboard-sidebar active="cash-categories" />

        <!-- MAIN CONTENT -->
        <main class="kategori-main">

            <!-- PAGE TITLE -->
            <section class="kategori-title">
                <div>
                    <h1>Kelola Kategori Kas</h1>
                    <p>Beranda › Dashboard › Kelola Kategori Kas</p>
                </div>
            </section>

            <!-- CONTENT -->
            <section class="kategori-content">

                <div class="kategori-content-heading">
                    <h2>Kategori Kas</h2>

                    <button class="kategori-add-btn"
                        onclick="tambahKategori()">
                        + Tambah Kategori
                    </button>
                </div>

                <!-- TABLE -->
                <div class="kategori-table-container">

                    <table class="kategori-table">
                        <thead>
                            <tr>
                                <th>Nama Kategori</th>
                                <th>Jenis</th>
                                <th>Aksi (Edit/Hapus)</th>
                            </tr>
                        </thead>

                        <tbody id="kategoriTable">
                            <tr><td colspan="3">Memuat...</td></tr>
                        </tbody>
                    </table>

                </div>

            </section>

        </main>
    </div>

    <dialog id="kategoriModal" class="order-modal" aria-labelledby="kategoriModalTitle"
        style="width: 100%; height: 100%; max-width: none; max-height: none; border: 0; box-sizing: border-box;">
        <div class="order-modal-content" style="max-width: 480px; max-height: 100%; overflow-y: auto;">
            <button type="button" class="order-modal-close" aria-label="Tutup">&times;</button>
            <h2 id="kategoriModalTitle">Tambah Kategori</h2>
            <p class="modal-subtitle">Tentukan nama dan jenis kategori kas.</p>

            <form id="kategoriForm" novalidate>
                <div class="admin-form-grid">
                    <div class="staf-form-group admin-form-full">
                        <label for="kategoriNama">Nama kategori</label>
                        <input class="staf-form-control" id="kategoriNama" name="nama_kategori" required maxlength="80" autofocus>
                    </div>
                    <div class="staf-form-group admin-form-full">
                        <label for="kategoriJenis">Jenis</label>
                        <select class="staf-form-control" id="kategoriJenis" name="jenis" required>
                            <option value="MASUK">Pemasukan</option>
                            <option value="KELUAR">Pengeluaran</option>
                        </select>
                    </div>
                </div>
                <p id="kategoriError" role="alert" style="color: #b42318;" hidden></p>
                <div class="admin-form-actions">
                    <button type="button" class="staf-outline-btn" id="kategoriBatal">Batal</button>
                    <button type="submit" class="staf-primary-btn">Simpan</button>
                </div>
            </form>
        </div>
    </dialog>

    <script src="/frontend/assets/js/kas-management.js" defer></script>
@endsection
