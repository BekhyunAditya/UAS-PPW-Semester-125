@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan Danus | BEMP Ilmu Komputer</title>

    <link rel="stylesheet" href="/frontend/style.css">
    <link rel="stylesheet" href="pesanan-danus.css">
@endsection

@section('body-attributes')
class="orders-page staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
    <!-- LAYOUT -->
    <div class="staf-layout">

        <!-- SIDEBAR -->
        <x-frontend.dashboard-sidebar active="fundraising-orders" />

        <!-- MAIN -->
        <main class="orders-main">

            <!-- TITLE -->
            <section class="orders-title">
                <h1>Kelola Pesanan Danus</h1>
                <p>
                    <a href="/">Beranda</a>
                    › Dashboard › Kelola Pesanan Danus
                </p>
            </section>

            <!-- CONTENT -->
            <section class="orders-content">

                <div class="orders-card">

                    <h2>Pesanan Danus</h2>

                    <!-- FILTER DAN SEARCH -->
                    <div class="orders-toolbar">

                        <div class="orders-tabs">
                            <button class="order-tab active"
                                onclick="filterPesanan('Semua', this)">
                                Semua
                            </button>

                            <button class="order-tab"
                                onclick="filterPesanan('Baru', this)">
                                Baru
                            </button>

                            <button class="order-tab"
                                onclick="filterPesanan('Diproses', this)">
                                Diproses
                            </button>

                            <button class="order-tab"
                                onclick="filterPesanan('Selesai', this)">
                                Selesai
                            </button>
                        </div>

                        <div class="orders-search">
                            <input
                                type="text"
                                id="searchOrder"
                                placeholder="Cari..."
                                oninput="cariPesanan()"
                            >
                            <span>⌕</span>
                        </div>

                    </div>

                    <!-- TABLE -->
                    <div class="orders-table-wrapper">

                        <table class="orders-table">

                            <thead>
                                <tr>
                                    <th>No. Pesanan</th>
                                    <th>Pemesan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Detail</th>
                                </tr>
                            </thead>

                            <tbody id="ordersBody">

                                <tr data-status="Diterima">
                                    <td>#DN-0101</td>
                                    <td>Aisyah R.</td>
                                    <td>Rp 25.000</td>
                                    <td>
                                        <span class="order-status diterima">
                                            Diterima
                                        </span>
                                    </td>
                                    <td>
                                        <button class="order-detail-btn"
                                            onclick="lihatDetail(this)">
                                            Lihat
                                        </button>
                                    </td>
                                </tr>

                                <tr data-status="Menunggu">
                                    <td>#DN-0102</td>
                                    <td>Budi S.</td>
                                    <td>Rp 70.000</td>
                                    <td>
                                        <span class="order-status menunggu">
                                            Menunggu
                                        </span>
                                    </td>
                                    <td>
                                        <button class="order-detail-btn"
                                            onclick="lihatDetail(this)">
                                            Lihat
                                        </button>
                                    </td>
                                </tr>

                                <tr data-status="Selesai">
                                    <td>#DN-0103</td>
                                    <td>Citra L.</td>
                                    <td>Rp 15.000</td>
                                    <td>
                                        <span class="order-status selesai">
                                            Selesai
                                        </span>
                                    </td>
                                    <td>
                                        <button class="order-detail-btn"
                                            onclick="lihatDetail(this)">
                                            Lihat
                                        </button>
                                    </td>
                                </tr>

                                <tr data-status="Ditolak">
                                    <td>#DN-0104</td>
                                    <td>Dewi A.</td>
                                    <td>Rp 95.000</td>
                                    <td>
                                        <span class="order-status ditolak">
                                            Ditolak
                                        </span>
                                    </td>
                                    <td>
                                        <button class="order-detail-btn"
                                            onclick="lihatDetail(this)">
                                            Lihat
                                        </button>
                                    </td>
                                </tr>

                                <tr data-status="Proses">
                                    <td>#DN-0105</td>
                                    <td>Eko P.</td>
                                    <td>Rp 12.000</td>
                                    <td>
                                        <span class="order-status proses">
                                            Proses
                                        </span>
                                    </td>
                                    <td>
                                        <button class="order-detail-btn"
                                            onclick="lihatDetail(this)">
                                            Lihat
                                        </button>
                                    </td>
                                </tr>

                            </tbody>

                        </table>

                        <div class="orders-empty" id="ordersEmpty">
                            Pesanan tidak ditemukan.
                        </div>

                    </div>

                </div>

            </section>

        </main>

    </div>

    <!-- MODAL DETAIL -->
    <div class="order-modal" id="orderModal">

        <div class="order-modal-content">

            <button class="order-modal-close"
                onclick="tutupDetail()">&times;</button>

            <h2>Detail Pesanan</h2>
            <p class="modal-subtitle">
                Informasi lengkap pesanan Danus
            </p>

            <div class="order-detail-info">

                <div>
                    <span>Nomor Pesanan</span>
                    <strong id="detailNomor">-</strong>
                </div>

                <div>
                    <span>Nama Pemesan</span>
                    <strong id="detailPemesan">-</strong>
                </div>

                <div>
                    <span>Total Pembayaran</span>
                    <strong id="detailTotal">-</strong>
                </div>

                <div>
                    <span>Status Pesanan</span>
                    <strong id="detailStatus">-</strong>
                </div>

            </div>

            <button class="modal-close-button"
                onclick="tutupDetail()">
                Tutup
            </button>

        </div>

    </div>

    <!-- FOOTER -->
    <!-- JAVASCRIPT -->
    <script>

        let filterAktif = "Semua";

        function filterPesanan(status, tombol) {

            filterAktif = status;

            document.querySelectorAll(".order-tab").forEach(btn => {
                btn.classList.remove("active");
            });

            tombol.classList.add("active");

            tampilkanPesanan();
        }

        function tampilkanPesanan() {

            const rows = document.querySelectorAll("#ordersBody tr");

            const keyword = document.getElementById("searchOrder")
                .value.toLowerCase();

            let jumlahTampil = 0;

            rows.forEach(row => {

                const status = row.dataset.status;

                let cocokStatus = filterAktif === "Semua";

                if (filterAktif === "Baru") {
                    cocokStatus = status === "Menunggu";
                }

                if (filterAktif === "Diproses") {
                    cocokStatus = status === "Diterima" ||
                                  status === "Proses";
                }

                if (filterAktif === "Selesai") {
                    cocokStatus = status === "Selesai";
                }

                const cocokCari = row.innerText
                    .toLowerCase()
                    .includes(keyword);

                const tampil = cocokStatus && cocokCari;

                row.style.display = tampil ? "" : "none";

                if (tampil) {
                    jumlahTampil++;
                }

            });

            document.getElementById("ordersEmpty").style.display =
                jumlahTampil === 0 ? "block" : "none";
        }

        function cariPesanan() {
            tampilkanPesanan();
        }

        function lihatDetail(button) {

            const row = button.closest("tr");

            document.getElementById("detailNomor").innerText =
                row.cells[0].innerText;

            document.getElementById("detailPemesan").innerText =
                row.cells[1].innerText;

            document.getElementById("detailTotal").innerText =
                row.cells[2].innerText;

            document.getElementById("detailStatus").innerText =
                row.dataset.status;

            document.getElementById("orderModal")
                .classList.add("show");
        }

        function tutupDetail() {

            document.getElementById("orderModal")
                .classList.remove("show");
        }

        document.getElementById("orderModal")
            .addEventListener("click", function(event) {

                if (event.target === this) {
                    tutupDetail();
                }

            });

    </script>

@endsection
