<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Pembayaran Berhasil</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite(['resources/css/global.css', 'resources/js/global.js'])
</head>
<body style="background:#FCE4EC;">
    @include('navbarafter')

    @php
        $subtotal = 0;
        foreach ($order->details as $d) {
            $subtotal += $d->item_price * $d->item_qty;
        }
        $ongkir = (int) ($order->shipping_cost ?? 0);
        // sisa dari total setelah subtotal & ongkir = kartu ucapan
        $gift = max($order->total_price - $subtotal - $ongkir, 0);
    @endphp

    <main style="max-width:600px;margin:60px auto;padding:0 20px;">
        <div style="background:#fff;border-radius:16px;padding:40px;text-align:center;box-shadow:0 4px 16px rgba(43,25,34,0.06);">
            <div style="width:84px;height:84px;border-radius:50%;background:#1B7A43;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                <span class="material-symbols-outlined" style="color:#fff;font-size:46px;">check</span>
            </div>
            <h1 style="color:#2B1922;margin:0 0 8px;">Pembayaran Berhasil!</h1>
            <p style="color:#6E5D65;margin:0 0 28px;">Terima kasih, pesananmu sedang kami proses.</p>

            <div style="text-align:left;border:1px solid #F0E6EB;border-radius:12px;padding:20px;margin-bottom:24px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                    <span style="color:#6E5D65;">No. Pesanan</span><strong>{{ $order->id_order }}</strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                    <span style="color:#6E5D65;">Metode Pembayaran</span><strong>{{ strtoupper($order->payment_method) }}</strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                    <span style="color:#6E5D65;">Status</span><strong style="color:#1B7A43;">Lunas</strong>
                </div>

                <hr style="border:none;border-top:1px solid #F0E6EB;margin:16px 0;">

                <p style="margin:0 0 12px;font-weight:700;color:#2B1922;font-size:14px;letter-spacing:.3px;">DETAIL PESANAN</p>
                @foreach ($order->details as $d)
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:14px;color:#2B1922;">
                        <span>{{ $d->product->name_product ?? 'Buket Custom' }} &times; {{ $d->item_qty }}</span>
                        <span>Rp {{ number_format($d->item_price * $d->item_qty, 0, ',', '.') }}</span>
                    </div>
                @endforeach

                <hr style="border:none;border-top:1px solid #F0E6EB;margin:16px 0;">

                <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:14px;">
                    <span style="color:#6E5D65;">Subtotal</span>
                    <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                @if ($gift > 0)
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:14px;">
                        <span style="color:#6E5D65;">Kartu Ucapan</span>
                        <span>Rp {{ number_format($gift, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:14px;">
                    <span style="color:#6E5D65;">Ongkos Kirim</span>
                    <span>Rp {{ number_format($ongkir, 0, ',', '.') }}</span>
                </div>

                <hr style="border:none;border-top:1px solid #F0E6EB;margin:16px 0;">
                <div style="display:flex;justify-content:space-between;">
                    <strong>Total</strong>
                    <strong style="color:#D81B60;">Rp {{ number_format($order->total_price, 0, ',', '.') }}</strong>
                </div>
            </div>

            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="{{ route('profile') }}?tab=riwayat" style="padding:10px 22px;border:1.5px solid #D81B60;border-radius:999px;color:#D81B60;text-decoration:none;font-weight:600;">Lihat Pesanan</a>
                <a href="{{ url('/beranda') }}" style="padding:10px 22px;background:#D81B60;border-radius:999px;color:#fff;text-decoration:none;font-weight:600;">Kembali ke Beranda</a>
            </div>
        </div>
    </main>

    <script>
        ['floreaKeranjang', 'floreaCheckoutData', 'floreaCheckoutForm']
            .forEach(k => localStorage.removeItem(k));
    </script>
    
    @include('footer')
</body>
</html>