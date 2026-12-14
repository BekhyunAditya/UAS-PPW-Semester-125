@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran - BEMP Ilmu Komputer</title>
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')

@endsection

@section('header')
<x-frontend.public-header active-page="recruitment" login-href="/login" />
@endsection

@section('content')
<!-- HEADER -->



    <!-- BANNER JUDUL -->
    <section class="registration-banner">
        <div class="registration-banner-container">
            <h1>Formulir Pendaftaran Kabinet BEMP 2026</h1>

            <div class="registration-breadcrumb">
                <a href="/">Beranda</a>
                <span>›</span>
                <a href="/open-recruitment">Open Recruitment</a>
                <span>›</span>
                <span>Formulir</span>
            </div>
        </div>
    </section>


    <!-- FORMULIR PENDAFTARAN -->
    <main class="registration-page">

        <section class="registration-container">

            <div class="registration-card">

                <!-- INDIKATOR TAHAP -->
                <div class="registration-progress">

                    <div class="progress-step active">
                        <span>1</span>
                        <p>Data Diri</p>
                    </div>

                    <div class="progress-step">
                        <span>2</span>
                        <p>Dokumen & Divisi</p>
                    </div>

                    <div class="progress-step">
                        <span>3</span>
                        <p>Konfirmasi</p>
                    </div>

                </div>


                <!-- INFORMASI FORM -->
                <div class="registration-notice">
                    Divisi 1 wajib diisi, divisi 2 opsional dan tidak boleh
                    sama dengan divisi 1. Satu NIM hanya dapat mendaftar
                    satu kali per periode.
                </div>


                <!-- FORM -->
                <form id="registrationForm">

                    <div class="registration-form-grid">

                        <!-- NAMA -->
                        <div class="registration-field">
                            <label for="namaLengkap">
                                Nama Lengkap <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="namaLengkap"
                                name="namaLengkap"
                                placeholder="Masukkan nama lengkap"
                                required
                            >
                        </div>


                        <!-- NIM -->
                        <div class="registration-field">
                            <label for="nim">
                                NIM <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="nim"
                                name="nim"
                                placeholder="Masukkan NIM"
                                required
                            >
                        </div>


                        <!-- PROGRAM STUDI -->
                        <div class="registration-field">
                            <label for="programStudi">
                                Program Studi <span>*</span>
                            </label>
                            <select id="programStudi" name="programStudi" required>
                                <option value="">Pilih program studi</option>
                                <option value="Ilmu Komputer">Ilmu Komputer</option>
                            </select>
                        </div>


                        <!-- WHATSAPP -->
                        <div class="registration-field">
                            <label for="whatsapp">
                                No. WhatsApp <span>*</span>
                            </label>
                            <input
                                type="tel"
                                id="whatsapp"
                                name="whatsapp"
                                placeholder="08xxxxxxxxxx"
                                required
                            >
                        </div>


                        <!-- EMAIL -->
                        <div class="registration-field full-width">
                            <label for="email">
                                Email <span>*</span>
                            </label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="nama@mhs.unj.ac.id"
                                required
                            >
                        </div>


                        <!-- DIVISI 1 -->
                        <div class="registration-field">
                            <label for="divisi1">
                                Divisi 1 <span>*</span>
                            </label>
                            <select id="divisi1" name="divisi1" required>
                                <option value="">Pilih divisi</option>
                                <option value="Humas">Humas</option>
                                <option value="Akademik">Akademik</option>
                                <option value="Kewirausahaan">Kewirausahaan</option>
                                <option value="Media Kreatif">Media Kreatif</option>
                            </select>
                        </div>


                        <!-- DIVISI 2 -->
                        <div class="registration-field">
                            <label for="divisi2">
                                Divisi 2 <small>(opsional)</small>
                            </label>
                            <select id="divisi2" name="divisi2">
                                <option value="">Pilih divisi</option>
                                <option value="Humas">Humas</option>
                                <option value="Akademik">Akademik</option>
                                <option value="Kewirausahaan">Kewirausahaan</option>
                                <option value="Media Kreatif">Media Kreatif</option>
                            </select>
                        </div>


                        <!-- MOTIVASI -->
                        <div class="registration-field full-width">
                            <label for="motivasi">
                                Motivasi <span>*</span>
                            </label>
                            <textarea
                                id="motivasi"
                                name="motivasi"
                                rows="5"
                                placeholder="Tuliskan motivasi bergabung dengan BEMP..."
                                required
                            ></textarea>
                        </div>


                        <!-- UPLOAD DOKUMEN -->
                        <div class="registration-field full-width">

                            <div class="registration-upload">

                                <h3>Unggah dokumen (CV & KRS)</h3>

                                <p>PDF, maksimal 2 MB per berkas</p>

                                <div class="registration-file-grid">

                                    <div class="registration-file-item">
                                        <label for="fileCV">Upload CV (PDF) *</label>
                                        <input
                                            type="file"
                                            id="fileCV"
                                            name="fileCV"
                                            accept=".pdf,application/pdf"
                                            required
                                        >
                                    </div>

                                    <div class="registration-file-item">
                                        <label for="fileKRS">Upload KRS (PDF) *</label>
                                        <input
                                            type="file"
                                            id="fileKRS"
                                            name="fileKRS"
                                            accept=".pdf,application/pdf"
                                            required
                                        >
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- PESAN VALIDASI -->
                    <p id="registrationMessage" class="registration-message"></p>


                    <!-- TOMBOL -->
                    <div class="registration-actions">

                        <a href="/open-recruitment" class="btn-registration-cancel">
                            Batal
                        </a>

                        <button type="submit" class="btn-registration-submit">
                            Kirim Pendaftaran →
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>


    <!-- FOOTER -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<!-- JAVASCRIPT -->
    <script>
        const registrationForm = document.getElementById("registrationForm");
        const registrationMessage = document.getElementById("registrationMessage");

        const divisi1 = document.getElementById("divisi1");
        const divisi2 = document.getElementById("divisi2");

        // DIVISI 2 TIDAK BOLEH SAMA DENGAN DIVISI 1
        function checkDivision() {
            if (divisi1.value && divisi1.value === divisi2.value) {
                registrationMessage.textContent =
                    "Divisi 2 tidak boleh sama dengan Divisi 1.";

                registrationMessage.className =
                    "registration-message error";

                divisi2.value = "";
            } else {
                registrationMessage.textContent = "";
                registrationMessage.className = "registration-message";
            }
        }

        divisi1.addEventListener("change", checkDivision);
        divisi2.addEventListener("change", checkDivision);


        // VALIDASI FILE PDF MAKSIMAL 2 MB
        function validatePDF(input) {
            const file = input.files[0];

            if (!file) return true;

            const maxSize = 2 * 1024 * 1024;
            const isPDF = file.type === "application/pdf" ||
                          file.name.toLowerCase().endsWith(".pdf");

            if (!isPDF) {
                alert("File harus berformat PDF.");
                input.value = "";
                return false;
            }

            if (file.size > maxSize) {
                alert("Ukuran file maksimal 2 MB.");
                input.value = "";
                return false;
            }

            return true;
        }

        document.getElementById("fileCV").addEventListener("change", function() {
            validatePDF(this);
        });

        document.getElementById("fileKRS").addEventListener("change", function() {
            validatePDF(this);
        });


        // PROSES KIRIM FORM
        registrationForm.addEventListener("submit", function(event) {
            event.preventDefault();

            checkDivision();

            if (divisi1.value === divisi2.value && divisi2.value !== "") {
                return;
            }

            const cvValid = validatePDF(document.getElementById("fileCV"));
            const krsValid = validatePDF(document.getElementById("fileKRS"));

            if (!cvValid || !krsValid) {
                return;
            }

            registrationMessage.textContent =
                "Data berhasil divalidasi. Formulir siap dikirim setelah sistem pendaftaran terhubung.";

            registrationMessage.className =
                "registration-message success";
        });
    </script>
@endsection
