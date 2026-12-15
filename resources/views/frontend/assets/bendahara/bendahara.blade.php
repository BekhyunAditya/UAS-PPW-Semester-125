@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Catatan Kas | BEMP Ilmu Komputer</title>
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')
class="bendahara-page staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
    <!-- LAYOUT DASHBOARD -->
    <div class="staf-layout">

        <!-- SIDEBAR -->
        <x-frontend.dashboard-sidebar active="cash-records" />

        <!-- MAIN CONTENT -->
        <main class="bendahara-main">

            <!-- TITLE -->
            <section class="bendahara-title">
                <h1>Kelola Catatan Kas</h1>
                <p>Beranda › Dashboard › Kelola Catatan Kas</p>
            </section>

            <!-- CONTENT -->
            <section class="bendahara-content">

                <div class="content-heading">
                    <h3>Catatan Kas</h3>
                    <button class="primary-btn" onclick="tambahTransaksi()">
                        + Tambah Transaksi
                    </button>
                </div>

                <!-- FILTER -->
                <div class="transaction-toolbar">

                    <div class="filter-buttons">
                        <button class="filter-btn active"
                            onclick="filterTransaksi('Semua', this)">
                            Semua
                        </button>

                        <button class="filter-btn"
                            onclick="filterTransaksi('Pemasukan', this)">
                            Pemasukan
                        </button>

                        <button class="filter-btn"
                            onclick="filterTransaksi('Pengeluaran', this)">
                            Pengeluaran
                        </button>
                    </div>

                    <input
                        type="text"
                        id="searchTransaction"
                        placeholder="Cari..."
                        oninput="cariTransaksi()"
                    >

                </div>

                <!-- TABLE -->
                <div class="table-container">
                    <table class="transaction-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Jenis</th>
                                <th>Nominal</th>
                                <th>Aksi (Edit/Hapus)</th>
                            </tr>
                        </thead>

                        <tbody id="transactionBody">
                            <tr><td colspan="5">Memuat...</td></tr>
                        </tbody>
                    </table>
                </div>

            </section>
        </main>

    </div>

    <dialog id="transaksiModal" class="order-modal" aria-labelledby="transaksiModalTitle"
        style="width: 100%; height: 100%; max-width: none; max-height: none; border: 0; box-sizing: border-box;">
        <div class="order-modal-content" style="max-width: 480px; max-height: 100%; overflow-y: auto;">
            <button type="button" class="order-modal-close" aria-label="Tutup">&times;</button>
            <h2 id="transaksiModalTitle">Tambah Transaksi</h2>
            <p class="modal-subtitle">Lengkapi rincian pemasukan atau pengeluaran kas.</p>

            <form id="transaksiForm" novalidate>
                <div class="admin-form-grid">
                    <div class="staf-form-group">
                        <label for="transaksiTanggal">Tanggal</label>
                        <input class="staf-form-control" id="transaksiTanggal" name="tanggal" type="date" required autofocus>
                    </div>
                    <div class="staf-form-group">
                        <label for="transaksiJenis">Jenis</label>
                        <select class="staf-form-control" id="transaksiJenis" name="jenis" required>
                            <option value="MASUK">Pemasukan</option>
                            <option value="KELUAR">Pengeluaran</option>
                        </select>
                    </div>
                    <div class="staf-form-group admin-form-full">
                        <label for="transaksiKategori">Kategori</label>
                        <select class="staf-form-control" id="transaksiKategori" name="id_kategori" required>
                            <option value="">Pilih kategori</option>
                        </select>
                    </div>
                    <div class="staf-form-group admin-form-full">
                        <label for="transaksiKeterangan">Keterangan</label>
                        <input class="staf-form-control" id="transaksiKeterangan" name="keterangan" required maxlength="255">
                    </div>
                    <div class="staf-form-group admin-form-full">
                        <label for="transaksiJumlah">Jumlah (tanpa titik atau Rp)</label>
                        <input class="staf-form-control" id="transaksiJumlah" name="jumlah" type="number" min="1" step="1" required>
                    </div>
                </div>
                <p id="transaksiError" role="alert" style="color: #b42318;" hidden></p>
                <div class="admin-form-actions">
                    <button type="button" class="staf-outline-btn" id="transaksiBatal">Batal</button>
                    <button type="submit" class="staf-primary-btn">Simpan</button>
                </div>
            </form>
        </div>
    </dialog>

    <script src="/frontend/assets/js/kas-management.js" defer></script>
@endsection
