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
    <!-- JAVASCRIPT -->
    <script>

        function tambahKategori() {
            let nama = prompt("Masukkan nama kategori:");

            if (nama === null || nama.trim() === "") {
                return;
            }

            let jenis = prompt(
                "Pilih jenis kategori:\n1. Pemasukan\n2. Pengeluaran"
            );

            if (jenis === null) return;

            jenis = jenis.trim();

            if (jenis !== "1" && jenis !== "2") {
                alert("Pilihan jenis tidak valid!");
                return;
            }

            let namaJenis = jenis === "1"
                ? "Pemasukan"
                : "Pengeluaran";

            let kelas = jenis === "1"
                ? "pemasukan"
                : "pengeluaran";

            let tabel = document.getElementById("kategoriTable");

            let baris = tabel.insertRow();

            baris.innerHTML = `
                <td>${escapeHTML(nama.trim())}</td>
                <td>
                    <span class="jenis-badge ${kelas}">
                        ${namaJenis}
                    </span>
                </td>
                <td>
                    <button class="kategori-edit-btn"
                        onclick="editKategori(this)">Edit</button>

                    <button class="kategori-delete-btn"
                        onclick="hapusKategori(this)">Hapus</button>
                </td>
            `;

            alert("Kategori berhasil ditambahkan!");
        }

        function editKategori(button) {
            let baris = button.closest("tr");

            let namaLama = baris.cells[0].textContent;

            let namaBaru = prompt(
                "Ubah nama kategori:",
                namaLama
            );

            if (namaBaru === null || namaBaru.trim() === "") {
                return;
            }

            let jenisLama = baris.cells[1]
                .querySelector("span").textContent;

            let pilihan = prompt(
                "Pilih jenis:\n1. Pemasukan\n2. Pengeluaran",
                jenisLama === "Pemasukan" ? "1" : "2"
            );

            if (pilihan === null) return;

            pilihan = pilihan.trim();

            if (pilihan !== "1" && pilihan !== "2") {
                alert("Pilihan jenis tidak valid!");
                return;
            }

            let jenis = pilihan === "1"
                ? "Pemasukan"
                : "Pengeluaran";

            let kelas = pilihan === "1"
                ? "pemasukan"
                : "pengeluaran";

            baris.cells[0].textContent = namaBaru.trim();

            baris.cells[1].innerHTML = `
                <span class="jenis-badge ${kelas}">
                    ${jenis}
                </span>
            `;

            alert("Kategori berhasil diperbarui!");
        }

        function hapusKategori(button) {
            let konfirmasi = confirm(
                "Apakah kamu yakin ingin menghapus kategori ini?"
            );

            if (konfirmasi) {
                button.closest("tr").remove();
                alert("Kategori berhasil dihapus!");
            }
        }

        function escapeHTML(teks) {
            return teks.replace(/[&<>"']/g, function (karakter) {
                return {
                    "&": "&amp;",
                    "<": "&lt;",
                    ">": "&gt;",
                    '"': "&quot;",
                    "'": "&#039;"
                }[karakter];
            });
        }

    </script>

@endsection
