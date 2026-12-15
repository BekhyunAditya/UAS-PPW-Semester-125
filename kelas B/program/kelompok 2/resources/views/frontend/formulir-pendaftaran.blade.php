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
                    <p id="registrationPeriodInfo">Memeriksa periode pendaftaran...</p>
                </div>


                <!-- FORM -->
                <form id="registrationForm" enctype="multipart/form-data">
                    <input type="hidden" id="idPeriode" name="id_periode">

                    <div class="registration-form-grid">

                        <!-- NAMA -->
                        <div class="registration-field">
                            <label for="namaLengkap">
                                Nama Lengkap <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="namaLengkap"
                                name="nama"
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
                                maxlength="20"
                                required
                            >
                        </div>

                        <div class="registration-field">
                            <label for="angkatan">Angkatan <span>*</span></label>
                            <select id="angkatan" name="angkatan" required>
                                <option value="">Pilih angkatan</option>
                                @php($angkatanTerbaru = now()->year)
                                @for ($angkatan = $angkatanTerbaru; $angkatan >= $angkatanTerbaru - 2; $angkatan--)
                                    <option value="{{ $angkatan }}">{{ $angkatan }}</option>
                                @endfor
                            </select>
                        </div>


                        <!-- PROGRAM STUDI -->
                        <div class="registration-field">
                            <label for="programStudi">Program Studi</label>
                            <input id="programStudi" type="text" value="Ilmu Komputer" disabled>
                        </div>


                        <!-- WHATSAPP -->
                        <div class="registration-field">
                            <label for="whatsapp">
                                No. WhatsApp <span>*</span>
                            </label>
                            <input
                                type="tel"
                                id="whatsapp"
                                name="no_whatsapp"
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
                            <select id="divisi1" name="id_divisi_1" required>
                                <option value="">Pilih divisi</option>
                            </select>
                        </div>


                        <!-- DIVISI 2 -->
                        <div class="registration-field">
                            <label for="divisi2">
                                Divisi 2 <small>(opsional)</small>
                            </label>
                            <select id="divisi2" name="id_divisi_2">
                                <option value="">Pilih divisi</option>
                            </select>
                        </div>


                        <!-- MOTIVASI -->
                        <div class="registration-field full-width">
                            <label for="motivasi">
                                Motivasi <span>*</span>
                            </label>
                            <textarea
                                id="motivasi"
                                name="alasan"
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
                                            name="berkas_cv"
                                            accept=".pdf,application/pdf"
                                            required
                                        >
                                    </div>

                                    <div class="registration-file-item">
                                        <label for="fileKRS">Upload KRS (PDF) *</label>
                                        <input
                                            type="file"
                                            id="fileKRS"
                                            name="berkas_krs"
                                            accept=".pdf,application/pdf"
                                            required
                                        >
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- PESAN VALIDASI -->
                    <p id="registrationMessage" class="registration-message" role="alert" aria-live="polite"></p>


                    <!-- TOMBOL -->
                    <div class="registration-actions">

                        <a href="/open-recruitment" class="btn-registration-cancel">
                            Batal
                        </a>

                        <button type="submit" class="btn-registration-submit" disabled>
                            Kirim Pendaftaran →
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>

    <dialog id="registration-success-dialog" class="account-dialog">
        <div class="account-form">
            <h2>Pendaftaran Berhasil</h2>
            <p>Pendaftaran Anda telah kami terima. Berikut ringkasannya:</p>
            <dl class="applicant-detail-list">
                <dt>Nomor Pendaftaran</dt><dd data-field="nomor"></dd>
                <dt>Nama</dt><dd data-field="nama"></dd>
                <dt>NIM</dt><dd data-field="nim"></dd>
                <dt>Periode</dt><dd data-field="periode"></dd>
                <dt>Divisi Pilihan 1</dt><dd data-field="divisi1"></dd>
                <dt>Divisi Pilihan 2</dt><dd data-field="divisi2"></dd>
            </dl>
            <div class="account-form-actions">
                <button type="button" class="staf-primary-btn" id="registration-success-back">Kembali ke Open Recruitment</button>
            </div>
        </div>
    </dialog>


    <!-- FOOTER -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<script src="/frontend/assets/js/recruitment.js" defer></script>
@endsection
