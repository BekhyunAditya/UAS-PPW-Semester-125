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

                            <tr data-type="Pemasukan">
                                <td>15 Jun 2026</td>
                                <td>Open Recruitment</td>
                                <td>Pemasukan</td>
                                <td>Rp 450.000</td>
                                <td>
                                    <button class="action-btn"
                                        onclick="editTransaksi(this)">Edit</button>
                                    <button class="action-btn delete"
                                        onclick="hapusTransaksi(this)">Hapus</button>
                                </td>
                            </tr>

                            <tr data-type="Pemasukan">
                                <td>10 Jun 2026</td>
                                <td>Rapat</td>
                                <td>Pemasukan</td>
                                <td>Rp 1.200.000</td>
                                <td>
                                    <button class="action-btn"
                                        onclick="editTransaksi(this)">Edit</button>
                                    <button class="action-btn delete"
                                        onclick="hapusTransaksi(this)">Hapus</button>
                                </td>
                            </tr>

                            <tr data-type="Pengeluaran">
                                <td>5 Jun 2026</td>
                                <td>Kegiatan</td>
                                <td>Pengeluaran</td>
                                <td>Rp 275.000</td>
                                <td>
                                    <button class="action-btn"
                                        onclick="editTransaksi(this)">Edit</button>
                                    <button class="action-btn delete"
                                        onclick="hapusTransaksi(this)">Hapus</button>
                                </td>
                            </tr>

                            <tr data-type="Pemasukan">
                                <td>1 Jun 2026</td>
                                <td>Akademik</td>
                                <td>Pemasukan</td>
                                <td>Rp 800.000</td>
                                <td>
                                    <button class="action-btn"
                                        onclick="editTransaksi(this)">Edit</button>
                                    <button class="action-btn delete"
                                        onclick="hapusTransaksi(this)">Hapus</button>
                                </td>
                            </tr>

                            <tr data-type="Pengeluaran">
                                <td>28 Mei 2026</td>
                                <td>Sosial</td>
                                <td>Pengeluaran</td>
                                <td>Rp 150.000</td>
                                <td>
                                    <button class="action-btn"
                                        onclick="editTransaksi(this)">Edit</button>
                                    <button class="action-btn delete"
                                        onclick="hapusTransaksi(this)">Hapus</button>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

            </section>
        </main>

    </div>

    <!-- FOOTER -->
    <script src="/frontend/assets/js/kas-management.js" defer></script>
@endsection
