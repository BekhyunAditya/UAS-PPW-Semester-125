<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Booking | MainYuk!</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    @include('component.loading')
    <div class="site-card site-card--full-chrome">
        <main class="page-body">
            <h1 class="title">Riwayat Booking</h1>
            <p class="subtitle">Riwayat Booking Lapangan Akun Kamu</p>

            <div class="filters" role="group" aria-label="Filter status booking">
                <button class="chip is-active" type="button" data-status="">Semua</button>
                <button class="chip" type="button" data-status="Menunggu">Menunggu</button>
                <button class="chip" type="button" data-status="Dikonfirmasi">Dikonfirmasi</button>
                <button class="chip" type="button" data-status="Selesai">Selesai</button>
                <button class="chip" type="button" data-status="Dibatalkan">Dibatalkan</button>
            </div>

            <div id="pesanError"
                style="display:none; margin-top:16px; padding:12px 16px; border-radius:14px; background:#fee2e2; color:#991b1b; font-size:14px;">
            </div>

            <div id="daftarPesanan" style="margin-top:22px; display:flex; flex-direction:column; gap:16px;"></div>

            <p class="empty" id="kosongPesanan">Kamu belum punya riwayat booking.</p>

        </main>
    </div>
    @include('partials.footer')
    <script>
    const API_BOOKING_URL = "{{ url('/api/booking') }}";
    const PAYMENT_BASE_URL = "{{ url('/pembayaran') }}";
    // Riwayat hanya untuk akun yang sedang login.
    const ID_USER = @json($loggedInUser['id_user'] ?? null);

    const chips = document.querySelectorAll(".chip");
    const daftarEl = document.getElementById("daftarPesanan");
    const kosongEl = document.getElementById("kosongPesanan");
    const errorEl = document.getElementById("pesanError");
    let activeStatus = "";

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text ?? "";
        return div.innerHTML;
    }

    function formatRupiah(n) {
        return "Rp " + Number(n).toLocaleString("id-ID");
    }

    async function loadPesanan() {
        errorEl.style.display = "none";

        const params = new URLSearchParams({
            limit: "20"
        });
        if (ID_USER) params.set("id_user", ID_USER);
        if (activeStatus) params.set("status", activeStatus);

        try {
            const res = await fetch(`${API_BOOKING_URL}?${params.toString()}`);
            const json = await res.json();
            const items = json.data?.data || [];

            if (items.length === 0) {
                daftarEl.innerHTML = "";
                kosongEl.style.display = "block";
                return;
            }
            kosongEl.style.display = "none";

            daftarEl.innerHTML = items.map(b => {
                const tgl = String(b.tanggal).slice(0, 10);
                const jam = `${String(b.jam_mulai).slice(0, 5)} - ${String(b.jam_selesai).slice(0, 5)}`;
                const pay = b.latest_pembayaran;
                const payLabel = pay ?
                    (pay.status === "success" ? "Lunas (QRIS)" : `${pay.status.toUpperCase()} (QRIS)`) :
                    "Belum Dibayar";

                return `
            <div class="detail" style="margin:0; max-width:none;">
                <div class="row"><span class="k">Kode Booking</span><span class="v"><strong>${escapeHtml(b.id_booking)}</strong></span></div>
                <div class="row"><span class="k">Pemesan</span><span class="v">${escapeHtml(b.user?.nama_user || b.id_user)}</span></div>
                <div class="row"><span class="k">Lapangan</span><span class="v">${escapeHtml(b.lapangan?.nama_lapangan || b.id_lapangan)} (${escapeHtml(b.lapangan?.jenis_olahraga?.nama_jenis || '-')})</span></div>
                <div class="row"><span class="k">Jadwal</span><span class="v">${escapeHtml(tgl)} | ${escapeHtml(jam)}</span></div>
                <div class="row"><span class="k">Total Harga</span><span class="v">${formatRupiah(b.total_harga)}</span></div>
                <div class="row"><span class="k">Status</span><span class="v"><strong>${escapeHtml(b.status)}</strong></span></div>
                <div class="row"><span class="k">Pembayaran</span><span class="v">${escapeHtml(payLabel)}</span></div>
                ${b.status === "Menunggu" && pay?.status !== "success" ? `
                <div style="display:flex; flex-wrap:wrap; gap:10px; padding:12px 0;">
                    <a class="btn" href="${PAYMENT_BASE_URL}/${encodeURIComponent(b.id_booking)}">Bayar QRIS</a>
                </div>` : ""}
            </div>`;
            }).join("");
        } catch (err) {
            daftarEl.innerHTML = "";
            kosongEl.textContent = "Gagal memuat riwayat booking.";
            kosongEl.style.display = "block";
        }
    }

    chips.forEach(ch => ch.addEventListener("click", () => {
        chips.forEach(x => x.classList.remove("is-active"));
        ch.classList.add("is-active");
        activeStatus = ch.dataset.status;
        loadPesanan();
    }));
    loadPesanan();
    document.addEventListener("DOMContentLoaded", function () {
        const loader = document.getElementById("page-loader");

        if (!loader) return;

        window.addEventListener("load", function () {
            setTimeout(function () {
                loader.classList.add("hide");
            }, 2000);
        });
    });
        document.addEventListener("DOMContentLoaded", function () {
            const loader = document.getElementById("page-loader");

            if (!loader) return;

            window.addEventListener("load", function () {
                setTimeout(function () {
                    loader.classList.add("hide");
                }, 2000);
            });
        });
    </script>
</body>

</html>