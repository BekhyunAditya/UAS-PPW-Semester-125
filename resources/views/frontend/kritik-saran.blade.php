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

                <form id="feedbackForm">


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

                    </div>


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


    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<!-- ================= JAVASCRIPT FORM ================= -->

    <script>

        const feedbackForm = document.getElementById("feedbackForm");

        feedbackForm.addEventListener("submit", function(event) {

            event.preventDefault();

            const kategori = document.getElementById("kategori").value;
            const nama = document.getElementById("nama").value;
            const pesan = document.getElementById("pesan").value;

            if (kategori === "" || pesan.trim() === "") {

                alert("Mohon lengkapi kategori dan pesan!");

                return;

            }

            alert(
                "Terima kasih atas kritik dan saran Anda!\n\n" +
                "Kategori: " + kategori +
                "\nNama: " + (nama || "Anonim") +
                "\nPesan berhasil divalidasi."
            );

            feedbackForm.reset();

        });

    </script>
@endsection
