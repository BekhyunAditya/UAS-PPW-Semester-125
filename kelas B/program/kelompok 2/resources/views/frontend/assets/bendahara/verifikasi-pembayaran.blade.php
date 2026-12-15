@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran | BEMP Ilmu Komputer</title>
    <link rel="stylesheet" href="/frontend/style.css">

    <!-- STYLE MODAL KONFIRMASI -->
    <style>
        .verification-modal {
            display: none;
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.55);
            justify-content: center;
            align-items: center;
            padding: 20px;
            z-index: 9999;
        }

        .verification-modal.show { display: flex; }

        .verification-modal-card {
            position: relative;
            background: #ffffff;
            width: 100%;
            max-width: 430px;
            padding: 30px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.18);
            animation: modalMasuk 0.25s ease;
        }

        @keyframes modalMasuk {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-close {
            position: absolute;
            top: 12px;
            right: 17px;
            border: none;
            background: none;
            font-size: 27px;
            color: #718080;
            cursor: pointer;
        }

        .modal-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 17px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 27px;
            font-weight: bold;
            background: #e5f4f2;
            color: #006b68;
        }

        .modal-icon.success { background: #e4f5ed; color: #168354; }
        .modal-icon.danger { background: #fdeaea; color: #d94343; }

        .verification-modal-card h2 { color: #004c4b; font-size: 21px; margin-bottom: 10px; }

        .verification-modal-card > p {
            color: #718080;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 22px;
        }

        .modal-detail {
            background: #f3f8f8;
            padding: 17px;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            text-align: left;
            margin-bottom: 22px;
        }

        .modal-detail div {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .modal-detail span { color: #718080; font-size: 13px; }
        .modal-detail strong { color: #193b3a; font-size: 13px; text-align: right; }

        .modal-actions { display: flex; gap: 12px; }

        .modal-actions button {
            flex: 1;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .modal-actions button:disabled { opacity: .6; cursor: not-allowed; }

        .modal-cancel { background: #ffffff; color: #006b68; border: 1px solid #006b68; }
        .modal-cancel:hover { background: #f0f7f7; }

        .modal-confirm { background: #006b68; color: #ffffff; border: none; }
        .modal-confirm:hover { background: #004c4b; }
        .modal-confirm.success { background: #168354; }
        .modal-confirm.success:hover { background: #116b44; }
        .modal-confirm.danger { background: #d94343; }
        .modal-confirm.danger:hover { background: #b83232; }

        .modal-error { color: #d94343; font-size: 13px; margin: -8px 0 16px; }

        @media (max-width: 480px) {
            .verification-modal { padding: 15px; }
            .verification-modal-card { padding: 25px 18px; }
            .verification-modal-card h2 { font-size: 19px; }
            .modal-detail div { align-items: flex-start; }
            .modal-actions { flex-direction: column-reverse; }
        }
    </style>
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

                <p id="payment-message" class="account-message" role="status" aria-live="polite" hidden></p>

                <!-- TOOLBAR -->
                <div class="verification-toolbar">

                    <div class="verification-tabs">
                        <button type="button" class="verification-tab active" data-status-filter="MENUNGGU">
                            Menunggu
                        </button>

                        <button type="button" class="verification-tab" data-status-filter="LUNAS">
                            Terverifikasi
                        </button>

                        <button type="button" class="verification-tab" data-status-filter="DITOLAK">
                            Ditolak
                        </button>
                    </div>

                    <div class="verification-search">
                        <input
                            type="text"
                            id="searchPayment"
                            placeholder="Cari pesanan..."
                            autocomplete="off">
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

                        <tbody id="paymentBody"></tbody>

                    </table>

                    <div id="emptyPayment" class="verification-empty" hidden>
                        Tidak ada pembayaran ditemukan.
                    </div>

                </div>

            </div>

        </section>

    </main>

</div>

<!-- MODAL KONFIRMASI -->
<div class="verification-modal" id="paymentModal" aria-hidden="true">

    <div class="verification-modal-card" role="dialog" aria-modal="true" aria-labelledby="modalTitle">

        <button type="button" class="modal-close" id="modalClose" aria-label="Tutup">
            &times;
        </button>

        <div class="modal-icon" id="modalIcon">?</div>

        <h2 id="modalTitle">Konfirmasi Pembayaran</h2>

        <p id="modalMessage">
            Apakah Anda yakin ingin memproses pembayaran ini?
        </p>

        <div class="modal-detail">

            <div>
                <span>Nomor Pesanan</span>
                <strong id="modalNomor">-</strong>
            </div>

            <div>
                <span>Total Pembayaran</span>
                <strong id="modalTotal">-</strong>
            </div>

            <div>
                <span>Status Baru</span>
                <strong id="modalStatus">-</strong>
            </div>

        </div>

        <textarea id="modalAlasan" rows="2" maxlength="255" hidden
            placeholder="Alasan penolakan (opsional)"
            style="width:100%;margin:-8px 0 16px;padding:10px;border:1px solid #c9d8d8;border-radius:8px;font-family:inherit;font-size:13px;resize:vertical;"></textarea>

        <p class="modal-error" id="modalError" role="alert" hidden></p>

        <div class="modal-actions">

            <button type="button" class="modal-cancel" id="modalCancel">
                Batal
            </button>

            <button type="button" class="modal-confirm" id="btnKonfirmasi">
                Konfirmasi
            </button>

        </div>

    </div>

</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/verifikasi-pembayaran.js" defer></script>
@endsection
