@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran | BEMP Ilmu Komputer</title>
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')
class="verification-page staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
<!-- LAYOUT -->
<div class="staf-layout">

    <!-- SIDEBAR -->
    <x-frontend.dashboard-sidebar active="payment-verification" />

    <!-- MAIN -->
    <main class="verification-main">

        <!-- TITLE -->
        <section class="verification-title">
            <h1>Verifikasi Pembayaran</h1>
            <p>Beranda › Dashboard › Verifikasi Pembayaran</p>
        </section>

        <!-- CONTENT -->
        <section class="verification-content">

            <div class="verification-card">

                <h2>Verifikasi Pembayaran</h2>

                <!-- TOOLBAR -->
                <div class="verification-toolbar">

                    <div class="verification-tabs">
                        <button class="verification-tab active"
                            onclick="filterPembayaran('Menunggu', this)">
                            Menunggu
                        </button>

                        <button class="verification-tab"
                            onclick="filterPembayaran('Terverifikasi', this)">
                            Terverifikasi
                        </button>

                        <button class="verification-tab"
                            onclick="filterPembayaran('Ditolak', this)">
                            Ditolak
                        </button>
                    </div>

                    <div class="verification-search">
                        <input
                            type="text"
                            id="searchPayment"
                            placeholder="Cari..."
                            oninput="cariPembayaran()">
                        <span>⌕</span>
                    </div>

                </div>

                <!-- TABLE -->
                <div class="verification-table-wrapper">

                    <table class="verification-table">

                        <thead>
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Bukti Bayar</th>
                                <th>Total</th>
                                <th>Aksi (Terima/Tolak)</th>
                            </tr>
                        </thead>

                        <tbody id="paymentBody">

                            <tr data-status="Menunggu">
                                <td>#DN-0101</td>
                                <td>
                                    <div class="payment-proof"
                                        onclick="lihatBukti(this)"
                                        title="Lihat bukti pembayaran">
                                    </div>
                                </td>
                                <td>Rp 25.000</td>
                                <td class="verification-actions">
                                    <button class="accept-btn"
                                        onclick="terimaPembayaran(this)">
                                        Terima
                                    </button>
                                    <button class="reject-btn"
                                        onclick="tolakPembayaran(this)">
                                        Tolak
                                    </button>
                                </td>
                            </tr>

                            <tr data-status="Menunggu">
                                <td>#DN-0102</td>
                                <td>
                                    <div class="payment-proof"
                                        onclick="lihatBukti(this)">
                                    </div>
                                </td>
                                <td>Rp 70.000</td>
                                <td class="verification-actions">
                                    <button class="accept-btn"
                                        onclick="terimaPembayaran(this)">
                                        Terima
                                    </button>
                                    <button class="reject-btn"
                                        onclick="tolakPembayaran(this)">
                                        Tolak
                                    </button>
                                </td>
                            </tr>

                            <tr data-status="Menunggu">
                                <td>#DN-0103</td>
                                <td>
                                    <div class="payment-proof"
                                        onclick="lihatBukti(this)">
                                    </div>
                                </td>
                                <td>Rp 15.000</td>
                                <td class="verification-actions">
                                    <button class="accept-btn"
                                        onclick="terimaPembayaran(this)">
                                        Terima
                                    </button>
                                    <button class="reject-btn"
                                        onclick="tolakPembayaran(this)">
                                        Tolak
                                    </button>
                                </td>
                            </tr>

                            <tr data-status="Menunggu">
                                <td>#DN-0104</td>
                                <td>
                                    <div class="payment-proof"
                                        onclick="lihatBukti(this)">
                                    </div>
                                </td>
                                <td>Rp 95.000</td>
                                <td class="verification-actions">
                                    <button class="accept-btn"
                                        onclick="terimaPembayaran(this)">
                                        Terima
                                    </button>
                                    <button class="reject-btn"
                                        onclick="tolakPembayaran(this)">
                                        Tolak
                                    </button>
                                </td>
                            </tr>

                            <tr data-status="Menunggu">
                                <td>#DN-0105</td>
                                <td>
                                    <div class="payment-proof"
                                        onclick="lihatBukti(this)">
                                    </div>
                                </td>
                                <td>Rp 12.000</td>
                                <td class="verification-actions">
                                    <button class="accept-btn"
                                        onclick="terimaPembayaran(this)">
                                        Terima
                                    </button>
                                    <button class="reject-btn"
                                        onclick="tolakPembayaran(this)">
                                        Tolak
                                    </button>
                                </td>
                            </tr>

                        </tbody>

                    </table>

                    <div id="emptyPayment" class="verification-empty"
                        style="display:none">
                        Tidak ada pembayaran ditemukan.
                    </div>

                </div>

            </div>

        </section>

    </main>

</div>

<!-- FOOTER -->
<!-- JAVASCRIPT -->
<script>
    let filterAktif = "Menunggu";

    function filterPembayaran(status, tombol) {
        filterAktif = status;

        document.querySelectorAll(".verification-tab").forEach(btn => {
            btn.classList.remove("active");
        });

        tombol.classList.add("active");
        tampilkanPembayaran();
    }

    function tampilkanPembayaran() {
        const rows = document.querySelectorAll("#paymentBody tr");
        const keyword = document.getElementById("searchPayment")
            .value.toLowerCase();

        let jumlah = 0;

        rows.forEach(row => {
            const cocokStatus = row.dataset.status === filterAktif;
            const cocokCari = row.innerText.toLowerCase()
                .includes(keyword);

            if (cocokStatus && cocokCari) {
                row.style.display = "";
                jumlah++;
            } else {
                row.style.display = "none";
            }
        });

        document.getElementById("emptyPayment").style.display =
            jumlah === 0 ? "block" : "none";
    }

    function cariPembayaran() {
        tampilkanPembayaran();
    }

    function terimaPembayaran(button) {
        const row = button.closest("tr");
        const nomor = row.cells[0].innerText;

        if (confirm("Terima pembayaran " + nomor + "?")) {
            row.dataset.status = "Terverifikasi";
            tampilkanPembayaran();
            alert("Pembayaran berhasil diverifikasi!");
        }
    }

    function tolakPembayaran(button) {
        const row = button.closest("tr");
        const nomor = row.cells[0].innerText;

        if (confirm("Tolak pembayaran " + nomor + "?")) {
            row.dataset.status = "Ditolak";
            tampilkanPembayaran();
            alert("Pembayaran berhasil ditolak!");
        }
    }

    function lihatBukti(element) {
        alert("Bukti pembayaran belum dihubungkan dengan file gambar.");
    }

    tampilkanPembayaran();
</script>

@endsection
