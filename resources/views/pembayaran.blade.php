
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Selesaikan Pembayaran</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

    @vite([
        'resources/css/global.css',
        'resources/css/pembayaran.css',
        'resources/js/global.js',
        'resources/js/pembayaran.js'
    ])
</head>

<body>
    @include('navbarafter')

    <main class="pembayaran-main">
        <div class="pembayaran-container">

            <div class="pembayaran-header">
                <h1>Selesaikan Pembayaran</h1>
                <p>Pilih metode pembayaran yang paling nyaman untuk kamu!</p>
            </div>

            @if (session('error'))
                <div style="background:#fdecea;color:#b71c1c;border:1px solid #f5c6cb;border-radius:12px;padding:14px 18px;margin-bottom:20px;font-size:14px;">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('pembayaran.store') }}" method="POST" class="pembayaran-grid">
                @csrf

                <input type="hidden" name="order_type" value="catalog">
                <input type="hidden" name="fulfillment_method" value="delivery">

                <!-- KOLOM KIRI: DETAIL PESANAN -->
                <div class="pembayaran-left">
                    <div class="card-box">
                        <h2 class="card-title">DETAIL PESANAN</h2>
                        <div class="card-divider"></div>

                        @foreach ($cart as $item)
                            <div class="detail-item">
                                <div class="detail-thumb">
                                    @if (!empty($item->img))
                                        <img src="{{ asset('images/' . $item->img) }}" alt="{{ $item->name }}">
                                    @endif
                                </div>

                                <div class="detail-info">
                                    <h3>{{ $item->name }} &times; {{ $item->qty }}</h3>
                                    <p class="detail-price">
                                        Rp {{ number_format($item->price * $item->qty, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        @endforeach

                        @if ($giftCount > 0)
                            <div class="detail-item">
                                <div class="detail-thumb">
                                    <span class="material-symbols-outlined" style="font-size:28px;color:#D81B60;">redeem</span>
                                </div>

                                <div class="detail-info">
                                    <h3>Kartu Ucapan &times; {{ $giftCount }}</h3>
                                    <p class="detail-price">
                                        Rp {{ number_format($giftTotal, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- KOLOM KANAN: RINGKASAN PESANAN -->
                <div class="pembayaran-right">
                    <div class="card-box">
                        <h2 class="card-title highlight-pink">RINGKASAN PESANAN</h2>
                        <div class="card-divider"></div>

                        <div class="summary-list">
                            @foreach ($cart as $item)
                                <div class="summary-row">
                                    <span>{{ $item->name }} &times; {{ $item->qty }}</span>
                                    <strong>
                                        Rp {{ number_format($item->price * $item->qty, 0, ',', '.') }}
                                    </strong>
                                </div>
                            @endforeach
                        </div>

                        <div class="card-divider"></div>

                        <div class="summary-list">
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong>
                            </div>

                            <div class="summary-row">
                                <span>Kartu Ucapan &times; {{ $giftCount }}</span>
                                <strong>Rp {{ number_format($giftTotal, 0, ',', '.') }}</strong>
                            </div>

                            <div class="summary-row">
                                <span>Ongkos Kirim</span>
                                <strong>Rp {{ number_format($shipping, 0, ',', '.') }}</strong>
                            </div>
                        </div>

                        <div class="card-divider"></div>

                        <div class="summary-total">
                            <span>Total</span>
                            <strong class="total-amount">
                                Rp {{ number_format($total, 0, ',', '.') }}
                            </strong>
                        </div>
                    </div>

                    <!-- TOMBOL AKSI -->
                    <div class="action-buttons">
                        <a href="{{ url('/keranjang') }}" class="btn-kembali">
                            &lt; Kembali ke keranjang
                        </a>

                        <button type="submit" class="btn-bayar">
                            Bayar
                        </button>
                    </div>
                </div>

                <!-- TOMBOL BAYAR KHUSUS MOBILE -->
                <div class="mobile-sticky-pay">
                    <div class="sticky-pay-info">
                        <span>Total Pembayaran</span>
                        <strong class="sticky-pay-amount">
                            Rp {{ number_format($total, 0, ',', '.') }}
                        </strong>
                    </div>

                    <button type="submit" class="btn-bayar-sticky">
                        Bayar
                    </button>
                </div>

            </form>
        </div>
    </main>

    @include('footer')
</body>
</html>