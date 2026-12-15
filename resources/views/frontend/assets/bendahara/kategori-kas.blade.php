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

                            <tr>
                                <td>Penjualan Danus</td>
                                <td>
                                    <span class="jenis-badge pemasukan">
                                        Pemasukan
                                    </span>
                                </td>
                                <td>
                                    <button class="kategori-edit-btn"
                                        onclick="editKategori(this)">
                                        Edit
                                    </button>

                                    <button class="kategori-delete-btn"
                                        onclick="hapusKategori(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr>
                                <td>Iuran Anggota</td>
                                <td>
                                    <span class="jenis-badge pemasukan">
                                        Pemasukan
                                    </span>
                                </td>
                                <td>
                                    <button class="kategori-edit-btn"
                                        onclick="editKategori(this)">
                                        Edit
                                    </button>

                                    <button class="kategori-delete-btn"
                                        onclick="hapusKategori(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr>
                                <td>Konsumsi</td>
                                <td>
                                    <span class="jenis-badge pengeluaran">
                                        Pengeluaran
                                    </span>
                                </td>
                                <td>
                                    <button class="kategori-edit-btn"
                                        onclick="editKategori(this)">
                                        Edit
                                    </button>

                                    <button class="kategori-delete-btn"
                                        onclick="hapusKategori(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr>
                                <td>Sponsor</td>
                                <td>
                                    <span class="jenis-badge pemasukan">
                                        Pemasukan
                                    </span>
                                </td>
                                <td>
                                    <button class="kategori-edit-btn"
                                        onclick="editKategori(this)">
                                        Edit
                                    </button>

                                    <button class="kategori-delete-btn"
                                        onclick="hapusKategori(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr>
                                <td>Operasional</td>
                                <td>
                                    <span class="jenis-badge pengeluaran">
                                        Pengeluaran
                                    </span>
                                </td>
                                <td>
                                    <button class="kategori-edit-btn"
                                        onclick="editKategori(this)">
                                        Edit
                                    </button>

                                    <button class="kategori-delete-btn"
                                        onclick="hapusKategori(this)">
                                        Hapus
                                    </button>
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
