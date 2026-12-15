@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kritik & Saran | BEMP Ilmu Komputer</title>

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- CSS Utama -->
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')

@endsection

@section('header')
<x-frontend.public-header active-page="feedback" login-href="/login" />
@endsection

@section('content')
<!-- ================= HEADER ================= -->




    <!-- ================= BANNER ================= -->

    <section class="page-banner">

        <h1>Kritik & Saran</h1>

        <div class="breadcrumb">

            <a href="/">Beranda</a>
            &nbsp; › &nbsp;
            Kritik & Saran

        </div>

    </section>


    <!-- ================= FORM KRITIK DAN SARAN ================= -->

    <section class="feedback-section">

        <div class="feedback-container">


            <!-- BAGIAN KIRI -->

            <div class="feedback-description">

                <h2>Suarakan aspirasimu</h2>

                <p>
                    Sampaikan kritik, saran, atau masukan Anda untuk
                    kami agar BEMP menjadi lebih baik. Nama boleh
                    dikosongkan dan pesan hanya dapat dibaca oleh Admin.
                </p>

            </div>


            <!-- BAGIAN KANAN / FORM -->

            <div class="feedback-form-container">

                <form id="feedbackForm" action="/api/aduan" method="post">


                    <!-- KATEGORI -->

                    <div class="form-group">

                        <label for="kategori">
                            Kategori <span>*</span>
                        </label>

                        <select id="kategori" name="kategori" required>

                            <option value="" disabled selected>
                                Pilih kategori
                            </option>

                            <option value="Kritik">
                                Kritik
                            </option>

                            <option value="Saran">
                                Saran
                            </option>

                            <option value="Masukan">
                                Masukan
                            </option>

                            <option value="Lainnya">
                                Lainnya
                            </option>

                        </select>

                        <p class="aduan-error-text" data-aduan-error="kategori" hidden></p>

                    </div>


                    <!-- NAMA -->

                    <div class="form-group">

                        <label for="nama">
                            Nama (opsional)
                        </label>

                        <input
                            type="text"
                            id="nama"
                            name="nama"
                            placeholder="Masukkan nama Anda"
                        >

                    </div>


                    <!-- PESAN -->

                    <div class="form-group">

                        <label for="pesan">
                            Pesan <span>*</span>
                        </label>

                        <textarea
                            id="pesan"
                            name="pesan"
                            rows="6"
                            placeholder="Tulis pesan Anda..."
                            required
                        ></textarea>

                        <p class="aduan-error-text" data-aduan-error="pesan" hidden></p>

                    </div>


                    <p id="aduan-form-info" class="aduan-form-info" role="status" aria-live="polite"></p>

                    <!-- TOMBOL KIRIM -->
                    <div class="feedback-submit">

                        <button type="submit" class="btn-feedback">
                            Kirim Pesan →
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </section>

    <dialog id="aduan-result-dialog" class="account-dialog">
        <div class="account-form">
            <h2 id="aduan-result-title">Aduan Berhasil Terkirim</h2>
            <p id="aduan-result-text"></p>
            <div class="account-form-actions">
                <button class="staf-primary-btn" type="button" id="aduan-result-close">Mengerti</button>
            </div>
        </div>
    </dialog>

    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<script src="/frontend/assets/js/aduan-form.js" defer></script>
@endsection
