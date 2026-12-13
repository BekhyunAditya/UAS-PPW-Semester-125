<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Lapangan | MainYuk!</title>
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
        @include('partials.navbar', ['activeMenu' => 'lapangan'])

        <main class="page-body">
            <h1 class="title">Pilih Lapangan</h1>
            <p class="subtitle">Pilih Lapangan yang Sesuai Dengan Kebutuhanmu!</p>

            <label class="search">
                <svg class="search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                    aria-hidden="true">
                    <circle cx="10.5" cy="10.5" r="6.5" />
                    <path d="M15.5 15.5L21 21" stroke-linecap="round" />
                </svg>
                <input type="search" id="cari" placeholder="Cari dan sewa lapangan...">
            </label>

            <div class="filters" role="group" aria-label="Filter olahraga">
                <button class="chip {{ ($jenis ?? 'semua') === 'semua' ? 'is-active' : '' }}" type="button"
                    data-filter="semua">Semua</button>
                <button class="chip {{ strtolower($jenis ?? '') === 'futsal' ? 'is-active' : '' }}" type="button"
                    data-filter="futsal">Futsal</button>
                <button class="chip {{ strtolower($jenis ?? '') === 'badminton' ? 'is-active' : '' }}" type="button"
                    data-filter="badminton">Badminton</button>
                <button class="chip {{ strtolower($jenis ?? '') === 'padel' ? 'is-active' : '' }}" type="button"
                    data-filter="padel">Padel</button>
                <button
                    class="chip {{ in_array(strtolower($jenis ?? ''), ['minisoccer', 'mini soccer'], true) ? 'is-active' : '' }}"
                    type="button" data-filter="minisoccer">Mini Soccer</button>
            </div>

            <section class="grid" id="daftar" aria-label="Daftar lapangan"></section>
            <p class="empty" id="kosong">Lapangan tidak ditemukan.</p>

            <div id="pagination"
                style="display:flex; justify-content:center; align-items:center; gap:12px; margin-top:26px;"></div>
        </main>

    </div>

    <footer class="footer">
        <img src="{{ asset('images/logo-2.jpeg') }}" alt="Logo MainYuk!">
        <p>Main lebih seru bersama MainYuk!</p>
    </footer>

    <script>
    const IMAGE_BASE = "{{ asset('images') }}";
    const FORM_BOOKING_URL = "{{ route('form-booking') }}";
    const API_LAPANGAN_URL = "{{ url('/api/lapangan') }}";

    const chips = document.querySelectorAll(".chip");
    const daftar = document.getElementById("daftar");
    const cari = document.getElementById("cari");
    const kosong = document.getElementById("kosong");
    const paginationEl = document.getElementById("pagination");

    let aktif = @json(strtolower($jenis ?? 'semua'));
    if (aktif === "mini soccer") aktif = "minisoccer";
    let currentPage = 1;
    let allItemsOnPage = [];
    let searchTimer = null;

    function resolveCourtImage(item) {
        const namaJenis = (item.jenis_olahraga?.nama_jenis || "").toLowerCase();
        const isCabang2 = (item.lokasi || "").toLowerCase().includes("2");
        const suffix = isCabang2 ? "2.jpeg" : "1.jpeg";

        if (namaJenis.includes("badminton")) return `${IMAGE_BASE}/badmin-${suffix}`;
        if (namaJenis.includes("padel")) return `${IMAGE_BASE}/padel-${suffix}`;
        if (namaJenis.includes("mini")) return `${IMAGE_BASE}/minsoc-${suffix}`;
        return `${IMAGE_BASE}/futsal-${suffix}`;
    }

    function formatRupiah(n) {
        return "Rp " + Number(n).toLocaleString("id-ID");
    }

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text ?? "";
        return div.innerHTML;
    }

    function renderCards() {
        if (allItemsOnPage.length === 0) {
            daftar.innerHTML = "";
            kosong.style.display = "block";
            return;
        }

        kosong.style.display = "none";
        daftar.innerHTML = allItemsOnPage.map(item => `
      <article class="court" data-sport="${escapeHtml((item.jenis_olahraga?.nama_jenis || '').toLowerCase().replace(/\s+/g, ''))}">
        <img class="court__img" src="${resolveCourtImage(item)}" alt="${escapeHtml(item.nama_lapangan)}">
        <div class="court__body">
          <h2 class="court__name">${escapeHtml(item.nama_lapangan)}</h2>
          <p class="court__meta">
            <svg class="star" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg>
            <span><strong>${escapeHtml(item.jenis_olahraga?.nama_jenis || '-')}</strong> (${escapeHtml(item.status)})</span>
          </p>
          <p class="court__meta">
            <svg class="pin" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 10-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
            <span>${escapeHtml(item.lokasi)}</span>
          </p>
          <div class="court__footer">
            <p class="court__price">${formatRupiah(item.harga_per_jam)}/jam</p>
            <a href="${FORM_BOOKING_URL}?id_lapangan=${encodeURIComponent(item.id_lapangan)}" class="btn">Pesan</a>
          </div>
        </div>
      </article>
    `).join("");
    }

    function renderPagination(meta) {
        if (!meta || meta.last_page <= 1) {
            paginationEl.innerHTML = "";
            return;
        }

        paginationEl.innerHTML = `
      <button type="button" class="chip" ${meta.current_page <= 1 ? "disabled" : ""} onclick="loadLapangan(${meta.current_page - 1})">Sebelumnya</button>
      <span style="font-size:14px;color:var(--grey);">Halaman ${meta.current_page} dari ${meta.last_page}</span>
      <button type="button" class="chip" ${meta.current_page >= meta.last_page ? "disabled" : ""} onclick="loadLapangan(${meta.current_page + 1})">Berikutnya</button>
    `;
    }

    async function loadLapangan(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            limit: "6",
            page: String(page)
        });
        if (aktif && aktif !== "semua") {
            params.set("jenis", aktif);
        }
        const q = cari.value.trim();
        if (q) {
            params.set("q", q);
        }

        try {
            const res = await fetch(`${API_LAPANGAN_URL}?${params.toString()}`, {
                headers: {
                    "Accept": "application/json"
                }
            });
            const json = await res.json();
            allItemsOnPage = json.data?.data || [];
            renderCards();
            renderPagination(json.data);
        } catch (err) {
            daftar.innerHTML = "";
            kosong.textContent = "Gagal memuat daftar lapangan.";
            kosong.style.display = "block";
        }
    }

    chips.forEach(ch => ch.addEventListener("click", () => {
        chips.forEach(x => x.classList.remove("is-active"));
        ch.classList.add("is-active");
        aktif = ch.dataset.filter;
        loadLapangan(1);
    }));

    cari.addEventListener("input", () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadLapangan(1), 250);
    });

    loadLapangan(1);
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