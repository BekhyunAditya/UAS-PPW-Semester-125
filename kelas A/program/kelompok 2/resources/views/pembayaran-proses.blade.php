<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Memproses Pembayaran</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <script
        src="{{ $isProduction ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ $clientKey }}"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #fff5f8;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 24px;
        }
        .pay-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(216, 27, 96, .12);
            max-width: 440px; width: 100%;
            padding: 40px 32px; text-align: center;
        }
        .pay-logo { width: 72px; height: 72px; object-fit: contain; margin-bottom: 16px; }
        .pay-card h1 { font-size: 22px; color: #D81B60; margin-bottom: 8px; }
        .pay-card p { color: #666; font-size: 15px; line-height: 1.6; margin-bottom: 8px; }
        .order-id {
            display: inline-block; margin: 12px 0 24px;
            background: #fce4ec; color: #D81B60;
            padding: 6px 16px; border-radius: 999px;
            font-weight: 700; letter-spacing: .5px;
        }
        .total { font-size: 28px; font-weight: 800; color: #222; margin-bottom: 24px; }
        .btn {
            display: inline-block; width: 100%;
            background: #D81B60; color: #fff; border: none;
            padding: 14px; border-radius: 12px;
            font-size: 16px; font-weight: 700; cursor: pointer;
            text-decoration: none; transition: background .2s;
        }
        .btn:hover { background: #ad1457; }
        .btn-ghost {
            background: transparent; color: #888;
            margin-top: 12px; font-weight: 600; font-size: 14px;
        }
        .btn-ghost:hover { background: #f5f5f5; color: #555; }
        .warn {
            background: #fff3cd; color: #856404;
            border: 1px solid #ffeaa7; border-radius: 12px;
            padding: 14px; font-size: 14px; text-align: left; margin-bottom: 20px;
        }
        .spinner {
            width: 40px; height: 40px; margin: 0 auto 16px;
            border: 4px solid #fce4ec; border-top-color: #D81B60;
            border-radius: 50%; animation: spin 1s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="pay-card">
        <img src="{{ asset('images/Florea-logo.png') }}" alt="Florea" class="pay-logo">

        @php
            $keyBelumDiisi = empty($clientKey) || str_contains((string) $clientKey, 'xxxx');
        @endphp

        @if ($keyBelumDiisi)
            <h1>Konfigurasi belum lengkap</h1>
            <div class="warn">
                <strong>MIDTRANS_CLIENT_KEY</strong> belum diisi di file <code>.env</code>.
                Isi dulu Client Key &amp; Server Key dari dashboard Midtrans Sandbox,
                lalu jalankan <code>php artisan config:clear</code>.
            </div>
            <a href="{{ route('beranda') }}" class="btn">Kembali ke Beranda</a>
        @else
            <div class="spinner" id="spinner"></div>
            <h1>Memproses Pembayaran</h1>
            <p>Pesanan kamu menunggu pembayaran.</p>
            <span class="order-id">{{ $order->id_order }}</span>
            <div class="total">Rp {{ number_format($order->total_price, 0, ',', '.') }}</div>

            <button class="btn" id="btn-pay">Bayar Sekarang</button>
            <!-- <a href="{{ route('beranda') }}" class="btn btn-ghost">Bayar nanti</a> -->
        @endif
    </div>

    @unless ($keyBelumDiisi)
    <script>
        const snapToken  = @json($order->snap_token);
        const successUrl = @json(route('pembayaran.success', $order->id_order));

        function startPayment() {
            if (!window.snap) {
                alert('Gagal memuat Midtrans. Periksa koneksi internet kamu.');
                return;
            }
            window.snap.pay(snapToken, {
                onSuccess: function () { window.location.href = successUrl; },
                onPending: function () { window.location.href = successUrl; },
                onError: function () {
                    alert('Pembayaran gagal. Silakan coba lagi.');
                },
                onClose: function () {
                    document.getElementById('spinner').style.display = 'none';
                }
            });
        }

        document.getElementById('btn-pay').addEventListener('click', startPayment);

        // Buka popup otomatis saat halaman siap.
        window.addEventListener('load', startPayment);
    </script>
    @endunless
</body>
</html>
