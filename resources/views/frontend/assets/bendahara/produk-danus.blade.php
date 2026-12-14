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
    <!-- JAVASCRIPT -->
    <script>

        let kategoriAktif = "Semua";

        function formatRupiah(angka) {
            return "Rp " + Number(angka).toLocaleString("id-ID");
        }

        function filterProduk(kategori, tombol) {
            kategoriAktif = kategori;

            document.querySelectorAll(".filter-btn").forEach(btn => {
                btn.classList.remove("active");
            });

            tombol.classList.add("active");
            tampilkanProduk();
        }

        function cariProduk() {
            tampilkanProduk();
        }

        function tampilkanProduk() {
            let pencarian = document.getElementById("cariProduk")
                .value.toLowerCase();

            let baris = document.querySelectorAll("#produkTable tr");

            baris.forEach(row => {
                let nama = row.cells[1].textContent.toLowerCase();
                let kategori = row.dataset.kategori;

                let cocokKategori =
                    kategoriAktif === "Semua" ||
                    kategori === kategoriAktif;

                let cocokPencarian = nama.includes(pencarian);

                row.style.display =
                    cocokKategori && cocokPencarian ? "" : "none";
            });
        }

        function tambahProduk() {
            let nama = prompt("Masukkan nama produk:");

            if (!nama || !nama.trim()) return;

            let harga = prompt("Masukkan harga produk:");

            if (harga === null || harga.trim() === "") return;

            let stok = prompt("Masukkan jumlah stok:");

            if (stok === null || stok.trim() === "") return;

            let kategori = prompt(
                "Pilih kategori:\n1. Makanan\n2. Minuman\n3. Merchandise"
            );

            let daftarKategori = {
                "1": "Makanan",
                "2": "Minuman",
                "3": "Merchandise"
            };

            kategori = daftarKategori[kategori];

            harga = Number(harga);
            stok = Number(stok);

            if (!kategori || !Number.isFinite(harga) ||
                harga <= 0 || !Number.isInteger(stok) || stok < 0) {
                alert("Data produk tidak valid!");
                return;
            }

            let tabel = document.getElementById("produkTable");
            let baris = tabel.insertRow();

            baris.dataset.kategori = kategori;

            let fotoCell = baris.insertCell();
            let foto = document.createElement("div");
            foto.className = "produk-foto";
            fotoCell.appendChild(foto);

            let namaCell = baris.insertCell();
            namaCell.textContent = nama.trim();

            let hargaCell = baris.insertCell();
            hargaCell.dataset.harga = harga;
            hargaCell.textContent = formatRupiah(harga);

            let stokCell = baris.insertCell();
            stokCell.dataset.stok = stok;
            stokCell.textContent = stok;

            let aksiCell = baris.insertCell();

            let editBtn = document.createElement("button");
            editBtn.className = "produk-edit-btn";
            editBtn.textContent = "Edit";
            editBtn.onclick = function () {
                editProduk(this);
            };

            let hapusBtn = document.createElement("button");
            hapusBtn.className = "produk-delete-btn";
            hapusBtn.textContent = "Hapus";
            hapusBtn.onclick = function () {
                hapusProduk(this);
            };

            aksiCell.append(editBtn, hapusBtn);

            tampilkanProduk();
            alert("Produk berhasil ditambahkan!");
        }

        function editProduk(button) {
            let row = button.closest("tr");

            let nama = prompt(
                "Ubah nama produk:",
                row.cells[1].textContent
            );

            if (nama === null || !nama.trim()) return;

            let harga = prompt(
                "Ubah harga produk:",
                row.cells[2].dataset.harga
            );

            if (harga === null || harga.trim() === "") return;

            let stok = prompt(
                "Ubah jumlah stok:",
                row.cells[3].dataset.stok
            );

            if (stok === null || stok.trim() === "") return;

            let hargaAngka = Number(harga);
            let stokAngka = Number(stok);

            if (!Number.isFinite(hargaAngka) || hargaAngka <= 0 ||
                !Number.isInteger(stokAngka) || stokAngka < 0) {
                alert("Harga atau stok tidak valid!");
                return;
            }

            row.cells[1].textContent = nama.trim();

            row.cells[2].dataset.harga = hargaAngka;
            row.cells[2].textContent = formatRupiah(hargaAngka);

            row.cells[3].dataset.stok = stokAngka;
            row.cells[3].textContent = stokAngka;

            tampilkanProduk();
            alert("Produk berhasil diperbarui!");
        }

        function hapusProduk(button) {
            if (confirm("Yakin ingin menghapus produk ini?")) {
                button.closest("tr").remove();
                alert("Produk berhasil dihapus!");
            }
        }

    </script>

@endsection
