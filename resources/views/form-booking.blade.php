<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Form Booking | MainYuk!</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
    .booking-page,
    .booking-page * {
        box-sizing: border-box
    }

    :root {
        --navy: #1E3A5F;
        --blue: #1565C0;
        --gray-bg: #F5F5F5;
        --border: #5B5B5B;
        --green: #22C55E;
        --red: #E11D2A;
        --red-bg: #FDE2E4;
        --sel-bg: #AFD3FA;
        --total-bg: #D6E4F7;
    }

    .booking-page {
        max-width: 840px;
        margin: 0 auto;
        padding: 0 40px 60px
    }

    /* HEADER */
    .booking-page .back {
        display: inline-block;
        margin: 28px 0 0 24px;
        cursor: pointer
    }

    .booking-page .back svg {
        width: 48px;
        height: 48px
    }

    .booking-page h1 {
        font-size: 60px;
        font-weight: 800;
        color: var(--navy);
        margin: 20px 0 0 16px;
        line-height: 1.2
    }

    .booking-page .subtitle {
        font-size: 21px;
        margin: 12px 0 8px 18px
    }

    /* CARD LAPANGAN */
    .booking-page .card {
        display: flex;
        background: var(--gray-bg);
        border-radius: 10px;
        overflow: hidden;
        margin-left: 16px;
        width: calc(100% - 26px)
    }

    .booking-page .card img {
        width: 50%;
        height: 274px;
        object-fit: cover;
        background: #cfd8d3
    }

    .booking-page .card-info {
        padding: 52px 16px;
        display: flex;
        flex-direction: column;
        gap: 22px
    }

    .booking-page .card-info h3 {
        font-size: 22px;
        font-weight: 700;
        color: var(--navy)
    }

    .booking-page .info-row {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 20px
    }

    .booking-page .info-row svg {
        width: 26px;
        height: 26px
    }

    /* SECTION */
    .booking-page .section {
        display: flex;
        gap: 18px;
        margin: 14px 0 0 26px
    }

    .booking-page .section svg.ic {
        width: 40px;
        height: 40px;
        flex-shrink: 0
    }

    .booking-page .section h4 {
        font-size: 22px;
        font-weight: 700;
        color: var(--navy)
    }

    .booking-page .section small {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #9A9A9A;
        margin-top: 4px
    }

    .booking-page .section-body .booking-page .date-input {
        margin-top: 6px;
        width: 100%;
        height: 54px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: #F8F8F8;
        font-family: 'Poppins', sans-serif;
        font-size: 19px;
        color: #A8A8A8;
        padding: 0 16px;
        cursor: pointer;
        outline: none
    }

    .booking-page .date-input.filled {
        color: var(--navy)
    }

    .booking-page .date-input:focus {
        border-color: var(--blue)
    }

    /* SLOT JAM */
    .booking-page .slots {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px 10px;
        margin: 24px 10px 0 26px
    }

    .booking-page .slot {
        display: flex;
        align-items: center;
        justify-content: space-around;
        height: 41px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: #F9F9F9;
        font-family: 'Poppins', sans-serif;
        font-size: 14px;
        font-weight: 700;
        color: var(--navy);
        cursor: pointer;
        transition: background .15s
    }

    .booking-page .slot .st {
        color: var(--green);
        font-weight: 600
    }

    .booking-page .slot .st::before {
        content: "•";
        margin-right: 8px
    }

    .booking-page .slot:hover:not(.full) {
        background: #EEF5FD
    }

    .booking-page .slot.full {
        background: var(--red-bg);
        cursor: not-allowed
    }

    .booking-page .slot.full .st {
        color: var(--red)
    }

    .booking-page .slot.selected {
        background: var(--sel-bg)
    }

    .booking-page .slot.selected .st {
        color: var(--blue)
    }

    /* PESAN ERROR */
    .booking-page .error {
        display: none;
        margin: 18px 10px 0 26px;
        padding: 10px 16px;
        border-radius: 10px;
        background: var(--red-bg);
        color: var(--red);
        font-size: 14px;
        font-weight: 600;
        border: 1px solid #F5B5BB
    }

    .booking-page .error.show {
        display: block
    }

    /* TOTAL & BUTTON */
    .booking-page .total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--total-bg);
        border-radius: 10px;
        padding: 14px 36px 14px 26px;
        margin-top: 46px;
        color: var(--navy)
    }

    .booking-page .total span:first-child {
        font-size: 28px;
        font-weight: 700
    }

    .booking-page .total span:last-child {
        font-size: 22px;
        font-weight: 700
    }

    .booking-page .durasi {
        font-size: 13px;
        color: #6b7c93;
        margin: 8px 4px 0;
        text-align: right
    }

    .booking-page .btn {
        width: 100%;
        margin-top: 22px;
        height: 68px;
        border: none;
        border-radius: 10px;
        background: var(--navy);
        color: #fff;
        font-family: 'Poppins', sans-serif;
        font-size: 23px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 20px;
        cursor: pointer
    }

    .booking-page .btn:hover {
        background: #17304f
    }

    .booking-page .btn svg {
        width: 34px;
        height: 34px
    }

    .booking-page :focus-visible {
        outline: 2px solid var(--blue);
        outline-offset: 2px
    }

    @media (max-width:700px) {
        .booking-page {
            padding: 0 16px 40px
        }

        .booking-page h1 {
            font-size: 40px
        }

        .booking-page .card {
            flex-direction: column
        }

        .booking-page .card img {
            width: 100%;
            height: 200px
        }

        .booking-page .card-info {
            padding: 24px 16px
        }

        .booking-page .slots {
            grid-template-columns: repeat(2, 1fr);
            margin-left: 0
        }

        .booking-page .section {
            margin-left: 0
        }
    }

    .booking-page .slot:disabled {
        opacity: 1
    }

    .booking-page .slot.full {
        background: var(--red-bg);
        cursor: not-allowed
    }

    .booking-page .btn:disabled {
        opacity: .65;
        cursor: wait
    }

    .booking-page .booking-alert {
        display: none;
        margin: 18px 10px 0 26px;
        padding: 10px 16px;
        border-radius: 10px;
        background: #FDE2E4;
        color: #E11D2A;
        font-size: 14px;
        font-weight: 600;
        border: 1px solid #F5B5BB
    }

    .booking-page .booking-alert.show {
        display: block
    }

    .booking-page .availability-note {
        margin: 12px 10px 0 26px;
        color: #64748b;
        font-size: 13px
    }
    </style>
</head>

<body>
    <div class="site-card site-card--full-chrome">
        @include('partials.navbar', ['activeMenu' => 'lapangan'])
        <main class="page-body">
            <div class="booking-page">
                <a class="back" href="{{ route('pilih-lapangan') }}" aria-label="Kembali ke pilihan lapangan">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="2.2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M20 12H4M11 5l-7 7 7 7" />
                    </svg>
                </a>

                <h1>Form Booking</h1>
                <p class="subtitle">Lengkapi Detail Pemesanan Kamu</p>

                <div class="card">
                    <img id="lFoto" src="{{ asset('images/futsal-1.jpeg') }}" alt="Foto lapangan">
                    <div class="card-info">
                        <h3 id="lNama">Memuat lapangan...</h3>
                        <div class="info-row">
                            <svg viewBox="0 0 24 24" fill="#000" aria-hidden="true">
                                <path
                                    d="M3 6a2 2 0 0 1 2-2h12a1 1 0 0 1 1 1v2h1a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6zm14 6a1.5 1.5 0 1 0 0 3h2v-3h-2z" />
                            </svg>
                            <span id="lHarga">Memuat harga...</span>
                        </div>
                        <div class="info-row">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.6" aria-hidden="true">
                                <path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z" />
                                <circle cx="12" cy="9.5" r="2.5" />
                            </svg>
                            <span id="lLokasi">-</span>
                        </div>
                    </div>
                </div>

                <div class="section">
                    <svg class="ic" viewBox="0 0 40 40" fill="none" stroke="#000" stroke-width="1.6" aria-hidden="true">
                        <rect x="3" y="6" width="34" height="31" rx="6" />
                        <path d="M3 14h34M12 3v6M28 3v6M11 21h.5M11 28h.5M17 21h12M17 28h12" stroke-linecap="round" />
                    </svg>
                    <div class="section-body">
                        <h4>Tanggal Booking</h4>
                        <input type="date" id="tanggal" name="tanggal" class="date-input" required>
                    </div>
                </div>

                <div class="section">
                    <svg class="ic" viewBox="0 0 40 40" fill="none" stroke="#000" stroke-width="1.6" aria-hidden="true">
                        <circle cx="20" cy="20" r="18" />
                        <path d="M19 10v11l6 5" stroke-linecap="round" />
                    </svg>
                    <div class="section-body">
                        <h4>Ketersediaan Jam</h4>
                        <small>Pilih jam bermainmu (07:00 - 22:00). Pilih jam yang berurutan.</small>
                    </div>
                </div>

                <div id="slots" class="slots" aria-label="Pilihan jam booking"></div>
                <div id="error" class="booking-alert" role="alert"></div>
                <div id="jadwalInfo" class="availability-note">Pilih tanggal untuk melihat ketersediaan jam.</div>

                <div class="total">
                    <span>Total Harga</span>
                    <span id="total">Rp 0</span>
                </div>
                <p class="durasi" id="durasi">Belum ada jam dipilih</p>

                <input type="hidden" id="id_user" value="{{ $loggedInUser['id_user'] ?? '' }}">
                <button class="btn" id="konfirmasi" type="button">
                    <span id="buttonText">Konfirmasi Booking</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 12h16M13 5l7 7-7 7" />
                    </svg>
                </button>
            </div>
        </main>
    </div>

    <script>
    (() => {
        const ID_LAPANGAN = @json($idLapangan);
        const ID_USER = @json($loggedInUser['id_user'] ?? null);
        const API_LAPANGAN_DETAIL = "{{ url('/api/lapangan') }}/" + encodeURIComponent(ID_LAPANGAN);
        const API_BOOKING_URL = "{{ url('/api/booking') }}";
        const PAYMENT_BASE_URL = "{{ url('/pembayaran') }}";
        const IMAGE_BASE = "{{ asset('images') }}";

        const slotsEl = document.getElementById('slots');
        const errorEl = document.getElementById('error');
        const tanggalEl = document.getElementById('tanggal');
        const totalEl = document.getElementById('total');
        const durasiEl = document.getElementById('durasi');
        const jadwalInfoEl = document.getElementById('jadwalInfo');
        const konfirmasiBtn = document.getElementById('konfirmasi');
        const buttonText = document.getElementById('buttonText');

        let hargaPerJam = 0;
        let bookings = [];
        let availabilityLoaded = false;
        let mulai = null;
        let akhir = null;
        const tombol = {};

        const labelJam = jam => String(jam).padStart(2, '0') + ':00';
        const rupiah = nilai => 'Rp ' + Number(nilai || 0).toLocaleString('id-ID');

        function jamKeAngka(waktu) {
            if (!waktu) return 0;
            const bagian = String(waktu).slice(0, 5).split(':');
            return Number(bagian[0]) + (Number(bagian[1] || 0) / 60);
        }

        function slotTerisi(jam) {
            const slotMulai = jam;
            const slotSelesai = jam + 1;
            return bookings.some(booking => {
                const status = String(booking.status || '').toLowerCase();
                if (status === 'dibatalkan') return false;
                const bookingMulai = jamKeAngka(booking.jam_mulai);
                const bookingSelesai = jamKeAngka(booking.jam_selesai);
                return slotMulai < bookingSelesai && slotSelesai > bookingMulai;
            });
        }

        function tampilkanError(pesan) {
            errorEl.textContent = pesan;
            errorEl.classList.add('show');
        }

        function sembunyikanError() {
            errorEl.classList.remove('show');
            errorEl.textContent = '';
        }

        function renderSlots() {
            slotsEl.innerHTML = '';
            for (let jam = 7; jam <= 22; jam++) {
                const penuh = availabilityLoaded && slotTerisi(jam);
                const belumDimuat = !availabilityLoaded;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'slot' + (penuh || belumDimuat ? ' full' : '');
                button.disabled = penuh || belumDimuat;
                button.innerHTML =
                    `<span>${labelJam(jam)}</span><span class="st">${belumDimuat ? 'MEMUAT' : (penuh ? 'PENUH' : 'Tersedia')}</span>`;
                if (!penuh) {
                    button.addEventListener('click', () => pilihJam(jam));
                }
                tombol[jam] = button;
                slotsEl.appendChild(button);
            }
            updatePilihan();
        }

        function pilihJam(jam) {
            sembunyikanError();

            if (mulai === null) {
                mulai = akhir = jam;
            } else if (mulai === akhir && jam === mulai) {
                mulai = akhir = null;
            } else if (jam === mulai - 1 && !slotTerisi(jam)) {
                mulai = jam;
            } else if (jam === akhir + 1 && !slotTerisi(jam)) {
                akhir = jam;
            } else if (jam === mulai && mulai < akhir) {
                mulai++;
            } else if (jam === akhir && mulai < akhir) {
                akhir--;
            } else {
                tampilkanError('Jam yang dipilih harus berurutan dan tidak boleh melewati jam yang penuh.');
                return;
            }

            if (mulai !== null && akhir !== null) {
                for (let h = mulai; h <= akhir; h++) {
                    if (slotTerisi(h)) {
                        mulai = akhir = null;
                        tampilkanError(
                            'Rentang jam pilihan melewati jadwal yang sudah dibooking. Silakan pilih rentang lain.'
                            );
                        break;
                    }
                }
            }
            updatePilihan();
        }

        function updatePilihan() {
            Object.keys(tombol).forEach(key => {
                const jam = Number(key);
                const button = tombol[jam];
                if (!button || button.disabled) return;
                const dipilih = mulai !== null && jam >= mulai && jam <= akhir;
                button.classList.toggle('selected', dipilih);
                button.querySelector('.st').textContent = dipilih ? 'DIPILIH' : 'Tersedia';
            });

            const jumlahJam = mulai === null ? 0 : akhir - mulai + 1;
            totalEl.textContent = rupiah(jumlahJam * hargaPerJam);
            durasiEl.textContent = jumlahJam ?
                `Durasi: ${jumlahJam} jam (${labelJam(mulai)} - ${labelJam(akhir + 1)})` :
                'Belum ada jam dipilih';
        }

        function resolveCourtImage(lapangan) {
            const jenis = String(lapangan.jenis_olahraga?.nama_jenis || '').toLowerCase();
            const lokasi = String(lapangan.lokasi || '').toLowerCase();
            const cabang = lokasi.includes('2') ? '2' : '1';
            if (jenis.includes('badminton')) return `${IMAGE_BASE}/badmin-${cabang}.jpeg`;
            if (jenis.includes('padel')) return `${IMAGE_BASE}/padel-${cabang}.jpeg`;
            if (jenis.includes('mini')) return `${IMAGE_BASE}/minsoc-${cabang}.jpeg`;
            return `${IMAGE_BASE}/futsal-${cabang}.jpeg`;
        }

        async function loadDetail(tanggal) {
            sembunyikanError();
            mulai = akhir = null;
            hargaPerJam = 0;
            bookings = [];
            availabilityLoaded = false;
            renderSlots();

            try {
                const url = `${API_LAPANGAN_DETAIL}?tanggal=${encodeURIComponent(tanggal)}`;
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const json = await response.json();

                if (!response.ok || !json.data) {
                    throw new Error(json.message || 'Lapangan tidak ditemukan.');
                }

                const lapangan = json.data;
                hargaPerJam = Number(lapangan.harga_per_jam || 0);
                bookings = Array.isArray(lapangan.booking) ? lapangan.booking : [];
                availabilityLoaded = true;

                document.getElementById('lNama').textContent = lapangan.nama_lapangan || 'Nama lapangan';
                document.getElementById('lFoto').src = resolveCourtImage(lapangan);
                document.getElementById('lHarga').textContent = `${rupiah(hargaPerJam)}/jam`;
                document.getElementById('lLokasi').textContent = lapangan.lokasi || '-';

                const jumlahBooking = bookings.filter(b => String(b.status || '').toLowerCase() !==
                    'dibatalkan').length;
                jadwalInfoEl.textContent = jumlahBooking ?
                    `${jumlahBooking} jadwal sudah terisi pada tanggal ${tanggal}. Slot penuh ditandai merah.` :
                    `Belum ada booking pada tanggal ${tanggal}. Semua slot tersedia.`;

                renderSlots();
            } catch (error) {
                availabilityLoaded = false;
                renderSlots();
                tampilkanError(error.message || 'Gagal memuat ketersediaan lapangan.');
                jadwalInfoEl.textContent = 'Ketersediaan jam belum dapat dimuat.';
            }
        }

        const today = new Date();
        const todayLocal = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        tanggalEl.min = todayLocal;
        tanggalEl.value = todayLocal;

        tanggalEl.addEventListener('change', () => {
            if (tanggalEl.value) {
                loadDetail(tanggalEl.value);
            } else {
                availabilityLoaded = false;
                bookings = [];
                mulai = akhir = null;
                renderSlots();
                jadwalInfoEl.textContent = 'Pilih tanggal untuk melihat ketersediaan jam.';
            }
        });

        konfirmasiBtn.addEventListener('click', async () => {
            sembunyikanError();

            if (!ID_USER) {
                tampilkanError('Silakan login terlebih dahulu sebelum melakukan booking.');
                return;
            }
            if (!tanggalEl.value) {
                tampilkanError('Silakan pilih tanggal booking terlebih dahulu.');
                return;
            }
            if (mulai === null || akhir === null) {
                tampilkanError('Silakan pilih minimal satu jam bermain.');
                return;
            }

            const jamMulai = labelJam(mulai);
            const jamSelesai = labelJam(akhir + 1);

            konfirmasiBtn.disabled = true;
            buttonText.textContent = 'Memproses Booking...';

            try {
                const response = await fetch(API_BOOKING_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        id_user: ID_USER,
                        id_lapangan: ID_LAPANGAN,
                        tanggal: tanggalEl.value,
                        jam_mulai: jamMulai,
                        jam_selesai: jamSelesai
                    })
                });

                const json = await response.json();
                if (!response.ok) {
                    throw new Error(json.message || 'Gagal membuat booking. Silakan coba lagi.');
                }

                window.location.href =
                `${PAYMENT_BASE_URL}/${encodeURIComponent(json.data.id_booking)}`;
            } catch (error) {
                const pesanError = error.message || 'Terjadi kesalahan koneksi saat mengirim booking.';
                await loadDetail(tanggalEl.value);
                tampilkanError(pesanError);
            } finally {
                konfirmasiBtn.disabled = false;
                buttonText.textContent = 'Konfirmasi Booking';
            }
        });

        loadDetail(todayLocal);
    })();
    </script>

</body>

</html>