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

                            <tr data-kategori="Makanan">
                                <td>
                                    <div class="produk-foto">
                                        <img src="/frontend/assets/bendahara/assets/produk/akademik.jpg"
                                            alt="Pizza"
                                            onerror="this.style.display='none'">
                                    </div>
                                </td>
                                <td>Pizza</td>
                                <td data-harga="5000">Rp 5.000</td>
                                <td data-stok="24">24</td>
                                <td>
                                    <button class="produk-edit-btn"
                                        onclick="editProduk(this)">
                                        Edit
                                    </button>
                                    <button class="produk-delete-btn"
                                        onclick="hapusProduk(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr data-kategori="Minuman">
                                <td>
                                    <div class="produk-foto">
                                        <img src="/frontend/assets/bendahara/assets/produk/sosial.jpg"
                                            alt="Program Sosial"
                                            onerror="this.style.display='none'">
                                    </div>
                                </td>
                                <td>Program Sosial</td>
                                <td data-harga="15000">Rp 15.000</td>
                                <td data-stok="12">12</td>
                                <td>
                                    <button class="produk-edit-btn"
                                        onclick="editProduk(this)">
                                        Edit
                                    </button>
                                    <button class="produk-delete-btn"
                                        onclick="hapusProduk(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr data-kategori="Merchandise">
                                <td>
                                    <div class="produk-foto">
                                        <img src="/frontend/assets/bendahara/assets/produk/kreatif.jpg"
                                            alt="Program Kreatif"
                                            onerror="this.style.display='none'">
                                    </div>
                                </td>
                                <td>Program Kreatif</td>
                                <td data-harga="70000">Rp 70.000</td>
                                <td data-stok="40">40</td>
                                <td>
                                    <button class="produk-edit-btn"
                                        onclick="editProduk(this)">
                                        Edit
                                    </button>
                                    <button class="produk-delete-btn"
                                        onclick="hapusProduk(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr data-kategori="Makanan">
                                <td>
                                    <div class="produk-foto">
                                        <img src="/frontend/assets/bendahara/assets/produk/pelatihan.jpg"
                                            alt="Pelatihan Teknologi"
                                            onerror="this.style.display='none'">
                                    </div>
                                </td>
                                <td>Pelatihan Teknologi</td>
                                <td data-harga="12000">Rp 12.000</td>
                                <td data-stok="8">8</td>
                                <td>
                                    <button class="produk-edit-btn"
                                        onclick="editProduk(this)">
                                        Edit
                                    </button>
                                    <button class="produk-delete-btn"
                                        onclick="hapusProduk(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr data-kategori="Merchandise">
                                <td>
                                    <div class="produk-foto">
                                        <img src="/frontend/assets/bendahara/assets/produk/kunjungan.jpg"
                                            alt="Kunjungan Industri"
                                            onerror="this.style.display='none'">
                                    </div>
                                </td>
                                <td>Kunjungan Industri</td>
                                <td data-harga="10000">Rp 10.000</td>
                                <td data-stok="60">60</td>
                                <td>
                                    <button class="produk-edit-btn"
                                        onclick="editProduk(this)">
                                        Edit
                                    </button>
                                    <button class="produk-delete-btn"
                                        onclick="hapusProduk(this)">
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
    <script src="/frontend/assets/js/danus-management.js" defer></script>
@endsection
