<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran QRIS | MainYuk!</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
    .pay-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
        margin-top: 22px;
        align-items: start;
    }

    .pay-card {
        border: 1px solid var(--line);
        border-radius: 22px;
        padding: 22px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(30, 58, 90, .06);
    }

    .pay-card h2 {
        font-family: var(--font-head);
        font-size: 20px;
        font-weight: 800;
        color: var(--navy);
        margin-bottom: 14px;
    }

    .pay-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
    }

    .pay-badge--pending {
        background: #fef3c7;
        color: #92400e;
    }

    .pay-badge--success {
        background: #dcfce7;
        color: #166534;
    }

    .pay-badge--expired,
    .pay-badge--failed {
        background: #fee2e2;
        color: #991b1b;
    }

    .pay-badge--sandbox {
        background: #dbeafe;
        color: #1e40af;
        margin-top: 10px;
    }

    .qris-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 14px;
        padding: 18px;
        border-radius: 18px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
    }

    .qris-box img {
        width: 240px;
        height: 240px;
        object-fit: contain;
        border-radius: 14px;
        background: #fff;
        padding: 10px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, .08);
    }

    .qris-amount {
        font-family: var(--font-head);
        font-size: 26px;
        font-weight: 800;
        color: var(--navy);
    }

    .qris-hint {
        font-size: 13px;
        color: var(--grey);
        line-height: 1.5;
    }

    .pay-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: 16px;
    }

    .pay-alert {
        margin-top: 16px;
        padding: 12px 16px;
        border-radius: 14px;
        font-size: 14px;
        line-height: 1.5;
    }

    .pay-alert--error {
        background: #fee2e2;
        color: #991b1b;
    }

    .pay-alert--info {
        background: #dbeafe;
        color: #1e3a8a;
    }

    .pay-alert--success {
        background: #dcfce7;
        color: #166534;
    }

    @media (max-width: 820px) {
        .pay-layout {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>

<body>

    <div class="site-card site-card--full-chrome">
        @include('partials.navbar', ['activeMenu' => 'pesanan'])

        <main class="page-body">
            <a class="back" href="{{ route('pesanan') }}" aria-label="Kembali ke pesanan">
                <svg viewBox="0 0 75 68" fill="none" stroke="#000" stroke-width="7" stroke-linecap="round"
                    stroke-linejoin="round">
                    <path d="M72 34H6M34 5L5 34l29 29" />
                </svg>
            </a>
            <h1 class="title">Pembayaran QRIS</h1>
            <p class="subtitle">Scan kode QRIS untuk menyelesaikan booking lapangan kamu</p>

            @if($isTestMode)
            <div><span class="pay-badge pay-badge--sandbox">Mode Sandbox (Uji Coba) Aktif</span></div>
            @endif

            @if(!$gatewayConfigured)
            <div class="pay-alert pay-alert--info">
                <strong>Konfigurasi BuatQris diperlukan:</strong> Isi <code>BUATQRIS_ACCOUNT_ID</code> dan
                <code>BUATQRIS_SECRET_TOKEN</code> pada file <code>.env</code> untuk mengaktifkan pembuatan QRIS melalui
                <a href="https://www.buatqris.site/" target="_blank" rel="noopener"
                    style="text-decoration:underline;">BuatQris</a>.
            </div>
            @endif

            <div id="payError" class="pay-alert pay-alert--error" style="display:none;"></div>
            <div id="payInfo" class="pay-alert pay-alert--info" style="display:none;"></div>
            <div id="paySuccess" class="pay-alert pay-alert--success" style="display:none;"></div>

            <div class="pay-layout">
                <section class="pay-card">
                    <h2>Ringkasan Booking</h2>
                    <div class="detail" style="margin:0; max-width:none;">
                        <div class="row"><span class="k">Nomor Booking</span><span
                                class="v"><strong>{{ $booking->id_booking }}</strong></span></div>
                        <div class="row"><span class="k">Pemesan</span><span
                                class="v">{{ $booking->user->nama_user ?? $booking->id_user }}</span></div>
                        <div class="row"><span class="k">Lapangan</span><span
                                class="v">{{ $booking->lapangan->nama_lapangan ?? $booking->id_lapangan }}</span></div>
                        <div class="row"><span class="k">Cabang Olahraga</span><span
                                class="v">{{ $booking->lapangan->jenisOlahraga->nama_jenis ?? '-' }}</span></div>
                        <div class="row"><span class="k">Tanggal</span><span
                                class="v">{{ \Carbon\Carbon::parse($booking->tanggal)->locale('id')->translatedFormat('d F Y') }}</span>
                        </div>
                        <div class="row"><span class="k">Jam</span><span
                                class="v">{{ substr($booking->jam_mulai, 0, 5) }} -
                                {{ substr($booking->jam_selesai, 0, 5) }}</span></div>
                        <div class="row"><span class="k">Status Booking</span><span class="v"
                                id="bookingStatusText"><strong>{{ $booking->status }}</strong></span></div>
                        <div class="row"><span class="k">Harga Booking</span><span class="v"><strong>Rp
                                    {{ number_format($booking->total_harga, 0, ',', '.') }}</strong></span></div>
                    </div>
                </section>

                <section class="pay-card" id="qrisSection">
                    <div
                        style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:14px;">
                        <h2 style="margin:0;">QRIS BuatQris</h2>
                        <span id="paymentBadge" class="pay-badge pay-badge--{{ $pembayaran?->status ?? 'pending' }}">
                            @if(($pembayaran?->status ?? '') === 'success')
                            Lunas
                            @elseif(($pembayaran?->status ?? '') === 'expired')
                            Kedaluwarsa
                            @elseif(($pembayaran?->status ?? '') === 'failed')
                            Gagal
                            @elseif($pembayaran)
                            Menunggu Pembayaran
                            @else
                            Belum Dibuat
                            @endif
                        </span>
                    </div>

                    <div id="qrisContainer">
                        @if($booking->status === 'Dibatalkan')
                        <p class="qris-hint">Booking ini sudah dibatalkan sehingga tidak memerlukan pembayaran.</p>
                        @elseif($pembayaran && $pembayaran->status === 'success')
                        <div class="qris-box">
                            <div style="font-weight:700; color:#166534; font-size:18px;">Pembayaran Berhasil Diterima!
                            </div>
                            <div class="qris-amount">Rp
                                {{ number_format($pembayaran->total_amount ?? $pembayaran->amount, 0, ',', '.') }}</div>
                            <p class="qris-hint">
                                ID Transaksi: <strong>{{ $pembayaran->transaction_id }}</strong><br>
                                Dibayar pada:
                                {{ $pembayaran->paid_at ? $pembayaran->paid_at->timezone('Asia/Jakarta')->format('d M Y H:i') : '-' }}
                            </p>
                        </div>
                        <div class="pay-actions">
                            <a class="btn btn--block"
                                href="{{ route('booking-berhasil', ['id_booking' => $booking->id_booking]) }}">Lihat
                                Bukti Booking</a>
                            <a class="btn btn--outline btn--block" href="{{ route('pesanan') }}">Daftar Pesanan</a>
                        </div>
                        @elseif($pembayaran && $pembayaran->status === 'pending')
                        <div class="qris-box">
                            <img id="qrisImage" src="{{ $pembayaran->qr_url ?: $pembayaran->qris_image }}"
                                alt="Kode QRIS Pembayaran {{ $booking->id_booking }}"
                                onerror="if (this.dataset.fallback) { this.onerror = null; this.src = this.dataset.fallback; }"
                                data-fallback="{{ $pembayaran->qris_image ?? '' }}">
                            <div class="qris-amount" id="totalBayarText">Rp
                                {{ number_format($pembayaran->total_amount ?? $pembayaran->amount, 0, ',', '.') }}</div>
                            <p class="qris-hint" id="trxMetaText">
                                ID Transaksi: <strong>{{ $pembayaran->transaction_id }}</strong><br>
                                Scan QRIS di atas melalui e-wallet (GoPay, OVO, DANA, ShopeePay) atau m-banking apa
                                saja.
                            </p>
                        </div>
                        <div class="pay-actions">
                            <button type="button" class="btn btn--block" id="btnCheckStatus">Cek Status
                                Pembayaran</button>
                            @if($pembayaran->payment_url)
                            <a class="btn btn--outline btn--block" id="btnPaymentUrl"
                                href="{{ $pembayaran->payment_url }}" target="_blank" rel="noopener">
                                Buka Halaman Bayar BuatQris
                            </a>
                            @endif
                        </div>
                        @else
                        <div class="qris-box">
                            <p class="qris-hint" id="emptyQrisHint">
                                @if($pembayaran && in_array($pembayaran->status, ['expired', 'failed'], true))
                                Transaksi QRIS sebelumnya berstatus <strong>{{ $pembayaran->status }}</strong>. Klik
                                tombol di bawah untuk membuat kode QRIS baru.
                                @else
                                Klik tombol di bawah untuk menghasilkan kode QRIS dinamis sesuai nominal booking kamu.
                                @endif
                            </p>
                        </div>
                        <div class="pay-actions">
                            <button type="button" class="btn btn--block" id="btnCreateQris">Buat Kode QRIS
                                Sekarang</button>
                        </div>
                        @endif
                    </div>
                </section>
            </div>
        </main>
    </div>

    @include('partials.footer')

    <script>
    const ID_BOOKING = @json($booking -> id_booking);
    const BOOKING_STATUS = @json($booking -> status);
    const GATEWAY_CONFIGURED = @json($gatewayConfigured);
    const INITIAL_PAYMENT_STATUS = @json($pembayaran ?-> status);
    const API_CREATE_QRIS = "{{ url('/api/payment/qris') }}";
    const API_CHECK_STATUS = "{{ url('/api/payment') }}/" + encodeURIComponent(ID_BOOKING) + "/check";
    const SUCCESS_URL = "{{ route('booking-berhasil', ['id_booking' => $booking->id_booking]) }}";

    const errorBox = document.getElementById("payError");
    const infoBox = document.getElementById("payInfo");
    const successBox = document.getElementById("paySuccess");
    const badgeEl = document.getElementById("paymentBadge");
    const containerEl = document.getElementById("qrisContainer");
    const bookingStatusEl = document.getElementById("bookingStatusText");

    let cooldownTimer = null;
    let pollTimer = null;

    function rupiah(n) {
        return "Rp " + Number(n || 0).toLocaleString("id-ID");
    }

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text ?? "";
        return div.innerHTML;
    }

    function clearAlerts() {
        errorBox.style.display = "none";
        infoBox.style.display = "none";
        successBox.style.display = "none";
    }

    function showError(msg) {
        clearAlerts();
        errorBox.textContent = msg;
        errorBox.style.display = "block";
    }

    function showInfo(msg) {
        clearAlerts();
        infoBox.textContent = msg;
        infoBox.style.display = "block";
    }

    function showSuccess(msg) {
        clearAlerts();
        successBox.textContent = msg;
        successBox.style.display = "block";
    }

    function updateBadge(status) {
        const map = {
            pending: ["Menunggu Pembayaran", "pay-badge pay-badge--pending"],
            success: ["Lunas", "pay-badge pay-badge--success"],
            expired: ["Kedaluwarsa", "pay-badge pay-badge--expired"],
            failed: ["Gagal", "pay-badge pay-badge--failed"],
        };
        const [label, cls] = map[status] || ["Belum Dibuat", "pay-badge pay-badge--pending"];
        badgeEl.textContent = label;
        badgeEl.className = cls;
    }

    function renderQrisData(pay) {
        updateBadge(pay.status);

        if (pay.status === "success") {
            if (pollTimer) clearInterval(pollTimer);
            bookingStatusEl.innerHTML = "<strong>Dikonfirmasi</strong>";
            containerEl.innerHTML = `
        <div class="qris-box">
          <div style="font-weight:700; color:#166534; font-size:18px;">Pembayaran Berhasil Diterima!</div>
          <div class="qris-amount">${rupiah(pay.total_amount || pay.amount)}</div>
          <p class="qris-hint">ID Transaksi: <strong>${escapeHtml(pay.transaction_id)}</strong></p>
        </div>
        <div class="pay-actions">
          <a class="btn btn--block" href="${SUCCESS_URL}">Lihat Bukti Booking</a>
          <a class="btn btn--outline btn--block" href="{{ route('pesanan') }}">Daftar Pesanan</a>
        </div>
      `;
            showSuccess("Pembayaran QRIS berhasil! Status booking otomatis berubah menjadi Dikonfirmasi.");
            return;
        }

        if (pay.status === "expired" || pay.status === "failed") {
            if (pollTimer) clearInterval(pollTimer);
            containerEl.innerHTML = `
        <div class="qris-box">
          <p class="qris-hint">Transaksi QRIS berstatus <strong>${escapeHtml(pay.status)}</strong>. Silakan buat kode QRIS baru.</p>
        </div>
        <div class="pay-actions">
          <button type="button" class="btn btn--block" id="btnCreateQris">Buat Kode QRIS Baru</button>
        </div>
      `;
            document.getElementById("btnCreateQris")?.addEventListener("click", () => createQris(true));
            return;
        }

        const imgSrc = pay.qr_url || pay.qris_image || "";
        const fallbackAttr = pay.qris_image ? `data-fallback="${escapeHtml(pay.qris_image)}"` : "";
        const paymentLink = pay.payment_url ?
            `<a class="btn btn--outline btn--block" href="${escapeHtml(pay.payment_url)}" target="_blank" rel="noopener">Buka Halaman Bayar BuatQris</a>` :
            "";

        containerEl.innerHTML = `
      <div class="qris-box">
        <img id="qrisImage" src="${escapeHtml(imgSrc)}" ${fallbackAttr} alt="Kode QRIS Pembayaran"
          onerror="if (this.dataset.fallback) { this.onerror = null; this.src = this.dataset.fallback; }">
        <div class="qris-amount">${rupiah(pay.total_amount || pay.amount)}</div>
        <p class="qris-hint">
          ID Transaksi: <strong>${escapeHtml(pay.transaction_id)}</strong><br>
          Scan QRIS di atas melalui e-wallet (GoPay, OVO, DANA, ShopeePay) atau m-banking apa saja.
        </p>
      </div>
      <div class="pay-actions">
        <button type="button" class="btn btn--block" id="btnCheckStatus">Cek Status Pembayaran</button>
        ${paymentLink}
      </div>
    `;

        document.getElementById("btnCheckStatus")?.addEventListener("click", () => checkStatus(false));
        startAutoPoll();
    }

    function startCooldown(seconds) {
        const btn = document.getElementById("btnCheckStatus");
        if (!btn) return;

        if (cooldownTimer) clearInterval(cooldownTimer);
        let remaining = Math.max(1, Number(seconds || 20));
        btn.disabled = true;
        btn.textContent = `Tunggu ${remaining} detik...`;

        cooldownTimer = setInterval(() => {
            remaining -= 1;
            if (remaining <= 0) {
                clearInterval(cooldownTimer);
                btn.disabled = false;
                btn.textContent = "Cek Status Pembayaran";
            } else {
                btn.textContent = `Tunggu ${remaining} detik...`;
            }
        }, 1000);
    }

    async function createQris(forceNew = false) {
        clearAlerts();
        const btn = document.getElementById("btnCreateQris");
        if (btn) {
            btn.disabled = true;
            btn.textContent = "Membuat QRIS...";
        }

        try {
            const res = await fetch(API_CREATE_QRIS, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                },
                body: JSON.stringify({
                    id_booking: ID_BOOKING,
                    force_new: forceNew,
                }),
            });
            const json = await res.json();

            if (!res.ok || !json.data) {
                showError(json.message || "Gagal membuat transaksi QRIS.");
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = "Buat Kode QRIS Sekarang";
                }
                return;
            }

            renderQrisData(json.data);
        } catch (err) {
            showError("Terjadi kesalahan koneksi saat membuat QRIS.");
            if (btn) {
                btn.disabled = false;
                btn.textContent = "Buat Kode QRIS Sekarang";
            }
        }
    }

    async function checkStatus(silent = false) {
        if (!silent) clearAlerts();
        const btn = document.getElementById("btnCheckStatus");
        if (btn && !silent) {
            btn.disabled = true;
            btn.textContent = "Mengecek status...";
        }

        try {
            const res = await fetch(API_CHECK_STATUS, {
                method: "POST",
                headers: {
                    "Accept": "application/json"
                },
            });
            const json = await res.json();

            if (res.status === 429) {
                if (!silent) {
                    showInfo(json.message || "Terlalu sering cek status. Silakan tunggu sebentar.");
                }
                startCooldown(json.retry_after || 20);
                return;
            }

            if (!res.ok || !json.data) {
                if (!silent) showError(json.message || "Gagal mengecek status pembayaran.");
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = "Cek Status Pembayaran";
                }
                return;
            }

            renderQrisData(json.data);
            if (json.data.status === "pending" && !silent) {
                showInfo("Pembayaran masih menunggu. Selesaikan pembayaran di aplikasi e-wallet/bank kamu.");
            }
        } catch (err) {
            if (!silent) showError("Terjadi kesalahan koneksi saat mengecek status.");
            if (btn) {
                btn.disabled = false;
                btn.textContent = "Cek Status Pembayaran";
            }
        }
    }

    function startAutoPoll() {
        if (pollTimer) clearInterval(pollTimer);
        // BuatQris rate limit api_check_status = 1x / 20 detik; poll aman tiap 25 detik.
        pollTimer = setInterval(() => {
            if (document.visibilityState === "visible") {
                checkStatus(true);
            }
        }, 25000);
    }

    document.getElementById("btnCreateQris")?.addEventListener("click", () => createQris(INITIAL_PAYMENT_STATUS ===
        "expired" || INITIAL_PAYMENT_STATUS === "failed"));
    document.getElementById("btnCheckStatus")?.addEventListener("click", () => checkStatus(false));

    if (INITIAL_PAYMENT_STATUS === "pending") {
        startAutoPoll();
    } else if (!INITIAL_PAYMENT_STATUS && BOOKING_STATUS === "Menunggu" && GATEWAY_CONFIGURED) {
        createQris(false);
    }
    </script>
</body>

</html>