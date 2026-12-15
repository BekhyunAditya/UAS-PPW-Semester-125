window.MatraRooms = (() => {
    const U = MatraUI;
    const CLOCK_RE = /^([01][0-9]|2[0-3]):[0-5][0-9]$/;
    const ISO_DATE_RE = /^\d{4}-\d{2}-\d{2}$/;
    const CALENDAR_PAGE_SIZE = 25;
    let fieldUid = 0;

    function nextFieldId(prefix) {
        fieldUid += 1;
        return `mp-field-${prefix}-${fieldUid}`;
    }

    function searchIconSvg() {
        if (window.MatraPickers?.ICONS?.search) return window.MatraPickers.ICONS.search;
        return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>';
    }

    function normalizeContext(options = {}) {
        if (options.context === "ADMIN" || options.context === "PJ" || options.context === "PUBLIC") {
            return options.context;
        }
        if (options.admin) return "ADMIN";
        if (options.privateView) return "PJ";
        return "PUBLIC";
    }

    function dashboardPath(context) {
        return context === "ADMIN" ? "/dashboardAdmin.html" : "/dashboardPJ.html";
    }

    function searchUrl(context, params = {}) {
        const clean = {
            type: params.type && params.type !== "all" ? params.type : undefined,
            date: params.date || undefined,
            start: params.start || undefined,
            end: params.end || undefined,
        };
        if (context === "PJ") return U.query(dashboardPath("PJ"), clean) + "#cari";
        if (context === "ADMIN") return U.query(dashboardPath("ADMIN"), {date: params.date || undefined}) + "#kalender";
        return U.query("/cariRuang&Lab.html", clean);
    }

    function calendarUrl(context, params = {}) {
        const clean = {
            date: params.date || undefined,
            ruang: params.ruang || undefined,
            jam: params.jam || undefined,
            page: params.page && Number(params.page) > 1 ? Number(params.page) : undefined,
        };
        if (context === "PUBLIC") return U.query("/jadwalRuangan.html", clean);
        return U.query(dashboardPath(context), clean) + "#kalender";
    }

    function detailUrl(context, params = {}) {
        const clean = {
            ruang: params.ruang || undefined,
            type: params.type || undefined,
            date: params.date || undefined,
            start: params.start || undefined,
            end: params.end || undefined,
            slot: params.slot || undefined,
            asal: context === "PUBLIC" ? undefined : (params.asal || undefined),
            cal_from: context === "PUBLIC" ? undefined : (params.cal_from || undefined),
            cal_room: context === "PUBLIC" ? undefined : (params.cal_room || undefined),
            cal_jam: context === "PUBLIC" ? undefined : (params.cal_jam || undefined),
            cal_page: context === "PUBLIC" ? undefined : (params.cal_page && Number(params.cal_page) > 1 ? Number(params.cal_page) : undefined),
        };
        if (context === "PUBLIC") return U.query("/detailRuang.html", clean);
        return U.query(dashboardPath(context), clean) + "#detail-ruang";
    }

    function roomImage(type) {
        const file = type === "Lab Komputer" ? "lab-komputer.webp" : "ruang-kuliah.webp";
        return `<img class="room-illustration" src="/assets/images/${file}" alt="" width="1200" height="800">`;
    }

    function isValidIsoDate(value) {
        if (!ISO_DATE_RE.test(value || "")) return false;
        const parsed = new Date(value + "T12:00:00Z");
        return Number.isFinite(parsed.getTime()) && parsed.toISOString().slice(0, 10) === value;
    }

    function readDate(value) {
        return isValidIsoDate(value) ? value : U.today();
    }

    function readClock(value, fallback) {
        return CLOCK_RE.test(value || "") ? value : fallback;
    }

    function longDateId(iso) {
        if (!isValidIsoDate(iso)) return iso || "-";
        return new Date(iso + "T00:00:00+07:00").toLocaleDateString("id-ID", {
            timeZone: "Asia/Jakarta", day: "numeric", month: "long", year: "numeric",
        });
    }

    function bookingLink(slot, context) {
        if (context === "ADMIN") return null;
        return context === "PJ"
            ? U.query("/dashboardPJ.html", {occurrence: slot.id, date: slot.occurrence_date}) + "#ajukan"
            : U.query("/loginPJ.html", {occurrence: slot.id, date: slot.occurrence_date});
    }

    function freeLink(room, filters, context) {
        if (context === "ADMIN") return null;
        return U.query(context === "PJ" ? "/dashboardPJ.html" : "/loginPJ.html", {
            room: room.room_code, date: filters.date, start: filters.start, end: filters.end,
        }) + (context === "PJ" ? "#ajukan" : "");
    }

    function coversInterval(slot, filters) {
        return slot.bookable && slot.start_time.slice(0, 5) <= filters.start && slot.end_time.slice(0, 5) >= filters.end;
    }

    function syncUrlParams(updates, preserveHash = true) {
        const url = new URL(location.href);
        for (const [key, value] of Object.entries(updates)) {
            if (value === "" || value === null || value === undefined) url.searchParams.delete(key);
            else url.searchParams.set(key, String(value));
        }
        if (!preserveHash) url.hash = "";
        history.replaceState(history.state, "", url);
    }

    function focusField(nativeEl) {
        const target = nativeEl?._mpApi?.trigger || nativeEl;
        if (target && typeof target.focus === "function") target.focus();
    }

    function roomStatus(slots, bookable, future) {
        if (bookable) return ["open", "Tersedia"];
        if (slots.some(slot => slot.status === "IN_PROGRESS")) return ["allocated", "Berlangsung"];
        if (!future) return ["closed", "Ditutup"];
        if (slots.some(slot => slot.status === "RESERVED")) return ["allocated", "Dipesan"];
        if (slots.some(slot => ["CONFIRMED", "PENDING_CONFIRMATION"].includes(slot.status))) {
            return ["allocated", "Dialokasikan"];
        }
        return ["closed", "Tidak tersedia"];
    }

    function slotStatusDescription(status, bookable) {
        if (bookable || status === "AVAILABLE") {
            return "Slot ini tersedia untuk diajukan oleh PJ sesuai interval asal hingga waktu mulai. Persetujuan Admin tetap diperlukan.";
        }
        if (status === "COMPLETED") {
            return "Pertemuan pada slot ini telah selesai dilaksanakan.";
        }
        if (status === "IN_PROGRESS") {
            return "Ruangan sedang digunakan pada interval ini.";
        }
        if (status === "RESERVED") {
            return "Slot telah dipesan melalui pengajuan peminjaman yang disetujui Admin.";
        }
        return "Slot digunakan atau dialokasikan oleh jadwal aktif / peminjaman yang disetujui.";
    }

    function ensureSlotDialog() {
        let dlg = document.getElementById("matraSlotModal");
        if (!dlg) {
            dlg = document.createElement("dialog");
            dlg.id = "matraSlotModal";
            dlg.className = "mp-slot-dialog";
            document.body.append(dlg);
        }
        return dlg;
    }

    function openSlotModal(slot, context, triggerEl = null, extra = {}) {
        const P = window.MatraPickers;
        if (P) P.closeActive(false);

        const dlg = ensureSlotDialog();
        const isAdmin = context === "ADMIN";
        const isPj = context === "PJ";
        const startText = U.time(slot.start_time);
        const endText = U.time(slot.end_time);
        const dateIso = slot.occurrence_date || extra.date || "";
        const dateLong = longDateId(dateIso);
        const titleId = "mp-slot-dialog-title";
        dlg.setAttribute("aria-labelledby", titleId);

        const detailHref = extra.detailHref || detailUrl(context, {
            ruang: slot.room_code,
            date: dateIso,
            start: startText,
            end: endText,
            slot: slot.id,
            asal: context === "PUBLIC" ? "" : "kalender",
            cal_from: extra.cal_from || dateIso,
            cal_room: extra.cal_room || "",
            cal_jam: extra.cal_jam || "",
            cal_page: extra.cal_page || 1,
        });

        const bookHref = !isAdmin && slot.bookable ? bookingLink(slot, context) : null;
        const subjectName = slot.subject_name || slot.subject || "Peminjaman mandiri";
        const subjectCode = slot.subject_code || "";
        const sourceLabel = slot.independent ? "Peminjaman mandiri" : "Jadwal akademik";
        const lecturerText = isAdmin && extra.lecturer ? extra.lecturer : "";
        const conflicts = isAdmin && Array.isArray(extra.conflicts) ? extra.conflicts : [];
        const pendingCount = isAdmin && Number.isFinite(Number(extra.pending)) ? Number(extra.pending) : null;

        const metaItems = [
            `<div><strong>Ruang terjadwal:</strong> ${U.escape(slot.room_code)}</div>`,
            `<div><strong>Digunakan sampai:</strong> ${U.escape(endText)} WIB</div>`,
            subjectCode
                ? `<div><strong>Kode mata kuliah:</strong> ${U.escape(subjectCode)}</div>`
                : `<div><strong>Sumber jadwal:</strong> ${U.escape(sourceLabel)}</div>`,
            lecturerText
                ? `<div><strong>Dosen:</strong> ${U.escape(lecturerText)}</div>`
                : `<div><strong>Nomor slot:</strong> #${U.escape(slot.id)}</div>`,
        ];
        if (pendingCount !== null) {
            metaItems.push(`<div><strong>Pengajuan menunggu:</strong> ${pendingCount}</div>`);
        }

        const conflictBlock = conflicts.length
            ? `<div class="mp-slot-conflict-note"><strong>Catatan konflik (Admin):</strong> ${conflicts.map(U.escape).join("; ")}</div>`
            : "";

        dlg.innerHTML = `
            <div class="mp-slot-dialog-head">
                <h2 id="${titleId}">Detail slot ruangan</h2>
                <button type="button" class="mp-slot-close" data-slot-close aria-label="Tutup detail slot">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <p class="mp-slot-subtitle">${U.escape(slot.room_code)} · ${U.escape(dateLong)} · ${U.escape(startText)}–${U.escape(endText)} WIB</p>
            <div class="mp-slot-status-box">
                <span class="mp-slot-status-label">Status ketersediaan</span>
                ${U.badge(slot.status)}
            </div>
            <p class="mp-slot-desc">${U.escape(slotStatusDescription(slot.status, slot.bookable))}</p>
            <h3 class="mp-slot-section-title">Informasi penggunaan pada interval ini</h3>
            <div class="mp-slot-detail-card">
                <div class="mp-slot-detail-top">
                    <p class="mp-slot-subject">${U.escape(subjectName)}</p>
                    <span class="mp-slot-time-pill">${U.escape(startText)}–${U.escape(endText)} WIB</span>
                </div>
                <div class="mp-slot-meta-grid">${metaItems.join("")}</div>
                ${conflictBlock}
            </div>
            <p class="mp-slot-footnote">Daftar jadwal lengkap ruangan untuk tanggal ini tersedia di halaman detail ruangan.</p>
            <div class="mp-slot-dialog-footer">
                <div class="mp-slot-dialog-links">
                    <a class="dash-tombol-garis" href="${U.escape(detailHref)}" data-slot-nav>Lihat detail ruang</a>
                    ${bookHref ? `<a class="dash-tombol-utama" href="${U.escape(bookHref)}" data-slot-nav>${isPj ? "Ajukan slot ini" : "Ajukan melalui PJ"}</a>` : ""}
                </div>
                <button type="button" class="mp-slot-done" data-slot-close>Selesai</button>
            </div>`;

        const restore = () => {
            if (triggerEl && triggerEl.isConnected && typeof triggerEl.focus === "function") {
                triggerEl.focus();
            }
        };

        dlg.onclose = restore;
        dlg.onclick = event => {
            if (event.target === dlg) dlg.close();
        };
        dlg.querySelectorAll("[data-slot-close]").forEach(btn => {
            btn.addEventListener("click", () => dlg.close());
        });
        dlg.querySelectorAll("[data-slot-nav]").forEach(link => {
            link.addEventListener("click", () => {
                dlg.onclose = null;
                dlg.close();
            });
        });

        if (dlg.open) dlg.close();
        dlg.showModal();
        dlg.querySelector(".mp-slot-done")?.focus();
    }

    function cards(rooms, slots, filters, context = "PUBLIC") {
        const isPj = context === "PJ";
        const isAdmin = context === "ADMIN";
        const eligible = slot => coversInterval(slot, filters);
        const future = Date.parse(filters.date + "T" + filters.start + ":00+07:00") > Date.now();
        const records = rooms.map(room => ({room, slots: slots.filter(slot => slot.room_code === room.room_code)}));
        records.sort((a, b) => Number(b.slots.some(eligible) || (future && !b.slots.length)) - Number(a.slots.some(eligible) || (future && !a.slots.length)));
        if (!records.length) return U.empty("Belum ada ruangan yang sesuai. Admin perlu mencatat data ruang terlebih dahulu.");
        const interval = `${U.date(filters.date)} · ${filters.start}–${filters.end} WIB`;
        const calendar = calendarUrl(context, {date: filters.date});
        const items = records.map(({room, slots}) => {
            const available = slots.filter(eligible);
            const free = future && !slots.length;
            const detail = detailUrl(context, {
                ruang: room.room_code, type: filters.type, date: filters.date, start: filters.start, end: filters.end,
                asal: context === "PUBLIC" ? "" : "cari",
            });
            const [tone, label] = roomStatus(slots, free || available.length, future);
            const actions = [];
            if (free && !isAdmin) {
                const href = freeLink(room, filters, context);
                if (href) {
                    actions.push(`<a class="room-book" href="${U.escape(href)}">
                        ${isPj ? "Ajukan ruang kosong" : "Login PJ untuk mengajukan"}
                    </a>`);
                }
            }
            if (!isAdmin) {
                for (const slot of available) {
                    const hours = U.time(slot.start_time) + "–" + U.time(slot.end_time);
                    const href = bookingLink(slot, context);
                    if (href) {
                        actions.push(`<a class="room-book" href="${U.escape(href)}">
                            ${isPj ? "Ajukan slot" : "Login PJ untuk mengajukan slot"} ${U.escape(hours)} WIB
                        </a>`);
                    }
                }
            }
            return `<article class="room-card">
                <a class="room-detail-link" href="${U.escape(detail)}">
                    <div class="room-art">${roomImage(room.type)}</div>
                    <div class="room-info">
                        <div class="room-kind">${room.type === "Ruang Kelas" ? "Ruang Kuliah" : U.escape(room.type)}
                            <span class="room-state ${tone}">${label}</span>
                        </div>
                        <h3>${U.escape(room.room_code)}</h3>
                        <p>${U.escape(room.building || "Gedung belum dicatat")}</p>
                        <p class="room-location">
                            ${room.floor == null ? "" : `<svg width="16" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                            </svg>Lantai ${U.escape(room.floor)} · `}${U.escape(room.capacity)} orang
                        </p>
                        <p class="room-time">${U.escape(interval)}</p>
                        <span class="room-more">Lihat detail <span aria-hidden="true">→</span></span>
                    </div>
                </a>
                ${actions.join("")}
            </article>`;
        });
        return `<div class="room-results-head">
            <div><h2>${rooms.length} ${filters.type === "lab" ? "lab komputer" : filters.type === "kelas" ? "ruang kuliah" : "ruangan"} ditemukan</h2>
            <p>${U.escape(interval)}</p></div>
            <a class="dash-tombol-garis" href="${U.escape(calendar)}">
                <svg width="16" height="16" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 11h18"/>
                </svg> Lihat kalender
            </a>
        </div><div class="room-grid">${items.join("")}</div>`;
    }

    function searchForm(filters) {
        const typeId = nextFieldId("type");
        const dateId = nextFieldId("date");
        const startId = nextFieldId("start");
        const endId = nextFieldId("end");
        const typeOptions = [
            ["all", "Semua fasilitas"],
            ["kelas", "Ruang Kuliah"],
            ["lab", "Lab Komputer"],
        ].map(([val, label]) =>
            `<option value="${U.escape(val)}"${val === filters.type ? " selected" : ""}>${U.escape(label)}</option>`
        ).join("");

        return `<form class="mp-search-form" data-room-search>
            <div class="mp-search-grid">
                <div class="mp-field">
                    <label class="mp-label" for="${typeId}">Jenis fasilitas</label>
                    <select id="${typeId}" name="type">${typeOptions}</select>
                </div>
                <div class="mp-field">
                    <label class="mp-label" for="${dateId}">Tanggal</label>
                    <input id="${dateId}" name="date" type="date" value="${U.escape(filters.date)}" required>
                </div>
                <div class="mp-field">
                    <label class="mp-label" for="${startId}">Waktu mulai</label>
                    <input id="${startId}" name="start" type="time" value="${U.escape(filters.start)}" required>
                </div>
                <div class="mp-field">
                    <label class="mp-label" for="${endId}">Waktu selesai</label>
                    <input id="${endId}" name="end" type="time" value="${U.escape(filters.end)}" required>
                </div>
                <div class="mp-submit-col">
                    <span class="mp-label">Temukan slot yang sesuai</span>
                    <button class="mp-submit-btn" type="submit"><span data-submit-label>Cari ketersediaan</span>${searchIconSvg()}</button>
                </div>
            </div>
            <p class="mp-form-alert" role="alert"></p>
        </form>`;
    }

    function mountHomeSearch(container) {
        const form = container.querySelector("form[data-home-search]");
        if (!form || form.dataset.mpMounted === "1") return;
        form.dataset.mpMounted = "1";
        form.autocomplete = "off";

        const dateInput = form.elements.namedItem("date");
        const startInput = form.elements.namedItem("start");
        const endInput = form.elements.namedItem("end");
        const alertBox = form.querySelector('[role="alert"]');

        if (dateInput && !isValidIsoDate(dateInput.value)) dateInput.value = U.today();
        if (startInput && !CLOCK_RE.test(startInput.value)) startInput.value = "09:00";
        if (endInput && !CLOCK_RE.test(endInput.value)) endInput.value = "11:00";

        if (window.MatraPickers) {
            form.noValidate = true;
            window.MatraPickers.enhanceDate(dateInput, {ariaLabel: "Tanggal"});
            window.MatraPickers.enhanceTime(startInput, {ariaLabel: "Waktu mulai"});
            window.MatraPickers.enhanceTime(endInput, {ariaLabel: "Waktu selesai"});
        }

        function syncValidation() {
            if (!alertBox) return true;
            if (startInput.value && endInput.value && endInput.value <= startInput.value) {
                alertBox.textContent = "Waktu selesai harus setelah waktu mulai (WIB).";
                return false;
            }
            if (dateInput.value && isValidIsoDate(dateInput.value)) {
                alertBox.textContent = "";
            }
            return true;
        }

        form.addEventListener("change", syncValidation);
        form.addEventListener("submit", event => {
            event.preventDefault();
            if (window.MatraPickers) window.MatraPickers.closeActive(false);
            if (!isValidIsoDate(dateInput.value)) {
                alertBox.textContent = "Pilih tanggal pencarian (WIB) terlebih dahulu.";
                focusField(dateInput);
                return;
            }
            if (!CLOCK_RE.test(startInput.value) || !CLOCK_RE.test(endInput.value)) {
                alertBox.textContent = "Pilih waktu mulai dan waktu selesai (WIB).";
                focusField(!CLOCK_RE.test(startInput.value) ? startInput : endInput);
                return;
            }
            if (endInput.value <= startInput.value) {
                alertBox.textContent = "Waktu selesai harus setelah waktu mulai (WIB).";
                focusField(endInput);
                return;
            }
            alertBox.textContent = "";
            location.href = searchUrl("PUBLIC", {
                date: dateInput.value,
                start: startInput.value,
                end: endInput.value,
            });
        });
    }

    function mountSearch(container, options = {}) {
        const context = normalizeContext(options);
        const params = new URLSearchParams(location.search);
        const filters = {
            type: ["kelas", "lab"].includes(params.get("type")) ? params.get("type") : "all",
            date: readDate(params.get("date")),
            start: readClock(params.get("start"), "09:00"),
            end: readClock(params.get("end"), "11:00"),
        };
        const view = document.createElement("section");
        view.className = "live-data room-search";
        view.innerHTML = `<div class="mp-search-panel">
            <p class="mp-search-intro">Pilih ruang kosong atau slot yang dilepas. Slot yang dilepas dipinjam sesuai interval asal; ruang kosong dapat diajukan sesuai interval pilihan. Persetujuan Admin tetap diperlukan.</p>
            ${searchForm(filters)}
        </div><div data-room-results aria-busy="true"></div>`;
        container.append(view);

        const form = view.querySelector("form");
        const results = view.querySelector("[data-room-results]");
        const alertBox = form.querySelector('[role="alert"]');
        const typeSelect = form.elements.namedItem("type");
        const dateInput = form.elements.namedItem("date");
        const startInput = form.elements.namedItem("start");
        const endInput = form.elements.namedItem("end");
        form.autocomplete = "off";

        if (window.MatraPickers) {
            form.noValidate = true;
            window.MatraPickers.enhanceSelect(typeSelect, {ariaPrefix: "Jenis fasilitas"});
            window.MatraPickers.enhanceDate(dateInput, {ariaLabel: "Tanggal"});
            window.MatraPickers.enhanceTime(startInput, {ariaLabel: "Waktu mulai"});
            window.MatraPickers.enhanceTime(endInput, {ariaLabel: "Waktu selesai"});
        }

        let sequence = 0;

        function checkInlineErrors() {
            if (startInput.value && endInput.value && endInput.value <= startInput.value) {
                alertBox.textContent = "Waktu selesai harus setelah waktu mulai (WIB).";
                return false;
            }
            if (alertBox.textContent.includes("Waktu selesai") && startInput.value && endInput.value && endInput.value > startInput.value) {
                alertBox.textContent = "";
            }
            if (alertBox.textContent.includes("tanggal") && isValidIsoDate(dateInput.value)) {
                alertBox.textContent = "";
            }
            return true;
        }

        form.addEventListener("change", checkInlineErrors);

        async function search(values) {
            if (window.MatraPickers) window.MatraPickers.closeActive(false);
            if (!isValidIsoDate(values.date)) {
                focusField(dateInput);
                throw new Error("Pilih tanggal pencarian (WIB) terlebih dahulu.");
            }
            if (!CLOCK_RE.test(values.start || "") || !CLOCK_RE.test(values.end || "")) {
                focusField(!CLOCK_RE.test(values.start || "") ? startInput : endInput);
                throw new Error("Pilih waktu mulai dan waktu selesai (WIB).");
            }
            if (values.end <= values.start) {
                focusField(endInput);
                throw new Error("Waktu selesai harus setelah waktu mulai (WIB).");
            }
            syncUrlParams({
                type: values.type && values.type !== "all" ? values.type : null,
                date: values.date,
                start: values.start,
                end: values.end,
            }, true);
            const requestNumber = ++sequence;
            results.setAttribute("aria-busy", "true");
            results.innerHTML = '<p role="status">Memuat ruangan dan status slot dari server...</p>';
            try {
                const type = {kelas: "Ruang Kelas", lab: "Lab Komputer"}[values.type];
                const [rooms, slots] = await Promise.all([
                    U.all("/api/public/rooms", {type}),
                    U.all("/api/public/occurrences", {date: values.date, start_time: values.start, end_time: values.end}),
                ]);
                if (!view.isConnected || requestNumber !== sequence) return;
                results.innerHTML = cards(rooms, slots, values, context);
            } catch (error) {
                if (!view.isConnected || requestNumber !== sequence) return;
                results.innerHTML = U.empty("Data belum berhasil dimuat. Periksa koneksi, lalu tekan Cari ketersediaan untuk mencoba lagi.");
                throw error;
            } finally {
                if (requestNumber === sequence) results.setAttribute("aria-busy", "false");
            }
        }

        U.bindForm(form, search, {savingLabel: "Mencari..."});
        search(filters).catch(error => {
            alertBox.textContent = U.error(error);
        });
    }

    function mountCalendar(container, roomCodeOrOptions = "") {
        const opts = typeof roomCodeOrOptions === "string"
            ? {roomCode: roomCodeOrOptions, context: "PUBLIC"}
            : (roomCodeOrOptions || {});
        const context = normalizeContext(opts);
        const params = new URLSearchParams(location.search);
        const view = document.createElement("section");
        view.className = "dash-panel live-data";
        container.append(view);

        let from = readDate(params.get("date") || params.get("cal_from"));
        let room = params.get("ruang") ?? params.get("cal_room") ?? opts.roomCode ?? "";
        let jam = params.get("jam") ?? params.get("cal_jam") ?? "";
        let page = Math.max(1, Number.parseInt(params.get("page") || params.get("cal_page") || "1", 10) || 1);
        let sequence = 0;
        let weekSlots = [];

        const fromId = nextFieldId("cal-from");
        const roomId = nextFieldId("cal-room");
        const jamId = nextFieldId("cal-jam");

        view.innerHTML = `<div class="mp-search-panel">
            <form class="mp-search-form" data-calendar-form>
                <div class="mp-cal-grid">
                    <div class="mp-field">
                        <label class="mp-label" for="${fromId}">Awal pekan (WIB)</label>
                        <input id="${fromId}" name="from" type="date" value="${U.escape(from)}" required>
                    </div>
                    <div class="mp-field">
                        <label class="mp-label" for="${roomId}">Ruangan</label>
                        <select id="${roomId}" name="room_code"><option value="">Semua ruangan</option></select>
                    </div>
                    <div class="mp-field">
                        <label class="mp-label" for="${jamId}">Filter jam tercatat</label>
                        <select id="${jamId}" name="jam"><option value="">Semua jam tercatat</option></select>
                    </div>
                </div>
                <p class="mp-form-alert" role="alert"></p>
                <div class="mp-cal-actions">
                    <div class="dash-baris-tombol">
                        <button type="button" class="dash-tombol-garis" data-week="-1">Pekan sebelumnya</button>
                        <button type="submit" class="dash-tombol-utama"><span data-submit-label>Tampilkan jadwal</span></button>
                        <button type="button" class="dash-tombol-garis" data-week="1">Pekan berikutnya</button>
                    </div>
                </div>
            </form>
        </div>
        <div class="mp-cal-period-bar">
            <p class="dash-keterangan" data-calendar-period></p>
            <p class="dash-keterangan" data-calendar-summary></p>
        </div>
        <div data-calendar-results></div>
        <div data-calendar-pagination></div>`;

        const form = view.querySelector("form");
        const alertBox = form.querySelector('[role="alert"]');
        const fromInput = form.elements.namedItem("from");
        const roomSelect = form.elements.namedItem("room_code");
        const jamSelect = form.elements.namedItem("jam");
        const results = view.querySelector("[data-calendar-results]");
        const pagination = view.querySelector("[data-calendar-pagination]");
        const periodEl = view.querySelector("[data-calendar-period]");
        const summaryEl = view.querySelector("[data-calendar-summary]");
        form.autocomplete = "off";

        let fromPicker = null;
        let roomPicker = null;
        let jamPicker = null;

        if (window.MatraPickers) {
            form.noValidate = true;
            fromPicker = window.MatraPickers.enhanceDate(fromInput, {ariaLabel: "Awal pekan"});
            roomPicker = window.MatraPickers.enhanceSelect(roomSelect, {ariaPrefix: "Ruangan"});
            jamPicker = window.MatraPickers.enhanceSelect(jamSelect, {ariaPrefix: "Filter jam tercatat"});
        }

        function setSelectOptions(selectEl, pickerApi, pairs, selectedVal) {
            if (pickerApi) {
                pickerApi.setOptions(pairs, selectedVal);
            } else {
                selectEl.innerHTML = pairs.map(([val, label]) =>
                    `<option value="${U.escape(val)}"${String(val) === String(selectedVal) ? " selected" : ""}>${U.escape(label)}</option>`
                ).join("");
                selectEl.value = String(selectedVal ?? "");
            }
        }

        function slotIntervalKey(slot) {
            return `${U.time(slot.start_time)}-${U.time(slot.end_time)}`;
        }

        function slotIntervalLabel(key) {
            const [s, e] = key.split("-");
            return `${s}–${e} WIB`;
        }

        function renderCurrentView(pushUrl = false) {
            const filtered = jam
                ? weekSlots.filter(slot => slotIntervalKey(slot) === jam)
                : weekSlots;

            const total = filtered.length;
            const lastPage = Math.max(1, Math.ceil(total / CALENDAR_PAGE_SIZE));
            if (page > lastPage) page = lastPage;
            const startIdx = (page - 1) * CALENDAR_PAGE_SIZE;
            const pageItems = filtered.slice(startIdx, startIdx + CALENDAR_PAGE_SIZE);

            if (pushUrl) {
                syncUrlParams({
                    date: from,
                    ruang: room || null,
                    jam: jam || null,
                    page: page > 1 ? page : null,
                }, true);
            }

            periodEl.textContent = `${U.date(from)} sampai ${U.date(U.addDays(from, 6))}, WIB`;
            summaryEl.textContent = jam
                ? `Menampilkan ${total} jadwal pada interval ${slotIntervalLabel(jam)}`
                : `${total} jadwal tercatat pada pekan ini`;

            const slotMap = new Map();
            const rows = pageItems.map(slot => {
                slotMap.set(String(slot.id), slot);
                const slotDetailHref = detailUrl(context, {
                    ruang: slot.room_code,
                    date: slot.occurrence_date,
                    start: U.time(slot.start_time),
                    end: U.time(slot.end_time),
                    slot: slot.id,
                    asal: context === "PUBLIC" ? "" : "kalender",
                    cal_from: from,
                    cal_room: room,
                    cal_jam: jam,
                    cal_page: page,
                });
                return [
                    U.escape(slot.room_code),
                    U.escape(slot.subject_name),
                    `<button type="button" class="calendar-slot-link mp-slot-btn" data-slot-open="${U.escape(slot.id)}">${U.interval(slot)}</button>`,
                    U.badge(slot.status),
                    `<a class="dash-lihat-semua" href="${U.escape(slotDetailHref)}">Lihat ruang</a>`,
                ];
            });

            results.innerHTML = U.table(
                ["Ruang", "Mata kuliah / kegiatan", "Tanggal dan waktu", "Status", "Detail"],
                rows,
                jam
                    ? "Belum ada jadwal pada interval jam pilihan. Pilih Semua jam tercatat atau ubah pekan/ruangan."
                    : "Belum ada jadwal pada pekan dan ruangan pilihan. Ubah pekan atau ruang untuk melihat jadwal lain.",
            );

            results.querySelectorAll("[data-slot-open]").forEach(btn => {
                btn.addEventListener("click", () => {
                    const chosen = slotMap.get(btn.dataset.slotOpen);
                    if (!chosen) return;
                    openSlotModal(chosen, context, btn, {
                        cal_from: from,
                        cal_room: room,
                        cal_jam: jam,
                        cal_page: page,
                    });
                });
            });

            if (total > 0) {
                U.pager(pagination, {current_page: page, last_page: lastPage, total}, next => {
                    page = next;
                    renderCurrentView(true);
                });
            } else {
                pagination.replaceChildren();
            }
        }

        async function load(pushUrl = false) {
            const requestNumber = ++sequence;
            if (pushUrl) {
                syncUrlParams({
                    date: from,
                    ruang: room || null,
                    jam: jam || null,
                    page: page > 1 ? page : null,
                }, true);
            }
            results.setAttribute("aria-busy", "true");
            results.innerHTML = '<p role="status">Memuat jadwal tujuh hari...</p>';
            pagination.replaceChildren();
            try {
                const allSlots = await U.all("/api/public/occurrences", {
                    from,
                    to: U.addDays(from, 6),
                    room_code: room,
                });
                if (!view.isConnected || requestNumber !== sequence) return;
                weekSlots = allSlots;

                const uniqueIntervals = [...new Set(weekSlots.map(slotIntervalKey))]
                    .sort((a, b) => a.localeCompare(b));
                if (jam && !uniqueIntervals.includes(jam)) {
                    jam = "";
                }
                const jamPairs = [
                    ["", "Semua jam tercatat"],
                    ...uniqueIntervals.map(key => [key, slotIntervalLabel(key)]),
                ];
                setSelectOptions(jamSelect, jamPicker, jamPairs, jam);
                renderCurrentView(pushUrl);
            } catch (error) {
                if (view.isConnected && requestNumber === sequence) {
                    results.innerHTML = `<p role="alert">${U.escape(U.error(error))}</p><button class="dash-tombol-garis" type="button" data-calendar-retry>Muat ulang jadwal</button>`;
                    results.querySelector("[data-calendar-retry]")?.addEventListener("click", () => load(false));
                }
            } finally {
                if (requestNumber === sequence) results.setAttribute("aria-busy", "false");
            }
        }

        U.bindForm(form, async values => {
            if (window.MatraPickers) window.MatraPickers.closeActive(false);
            if (!isValidIsoDate(values.from)) {
                focusField(fromInput);
                throw new Error("Pilih tanggal awal pekan (WIB) terlebih dahulu.");
            }
            from = values.from;
            if (fromPicker) fromPicker.setValue(from);
            else fromInput.value = from;
            room = values.room_code || "";
            jam = values.jam || "";
            page = 1;
            await load(true);
        }, {savingLabel: "Memuat..."});

        view.querySelectorAll("[data-week]").forEach(button => {
            button.addEventListener("click", () => {
                if (window.MatraPickers) window.MatraPickers.closeActive(false);
                if (!isValidIsoDate(fromInput.value)) {
                    alertBox.textContent = "Pilih tanggal awal pekan (WIB) terlebih dahulu.";
                    focusField(fromInput);
                    return;
                }
                alertBox.textContent = "";
                from = U.addDays(fromInput.value, Number(button.dataset.week) * 7);
                if (fromPicker) fromPicker.setValue(from);
                else fromInput.value = from;
                room = roomSelect.value;
                page = 1;
                load(true);
            });
        });

        fromInput.addEventListener("change", () => {
            if (isValidIsoDate(fromInput.value)) alertBox.textContent = "";
        });

        roomSelect.addEventListener("change", () => {
            room = roomSelect.value;
            page = 1;
            load(true);
        });

        jamSelect.addEventListener("change", () => {
            jam = jamSelect.value;
            page = 1;
            renderCurrentView(true);
        });

        U.all("/api/public/rooms").then(rooms => {
            if (!view.isConnected) return;
            const pairs = [["", "Semua ruangan"], ...rooms.map(r => [r.room_code, r.room_code])];
            setSelectOptions(roomSelect, roomPicker, pairs, room);
        }).catch(error => {
            if (!view.isConnected) return;
            alertBox.textContent = U.error(error);
            setSelectOptions(roomSelect, roomPicker, [["", "Semua ruangan"]], "");
        });

        load(false);
    }

    async function mountDetail(container, options = {}) {
        const context = normalizeContext(options);
        const isPublic = context === "PUBLIC";
        const isPj = context === "PJ";
        const isAdmin = context === "ADMIN";
        const params = new URLSearchParams(location.search);
        const code = params.get("ruang") || "";
        const date = readDate(params.get("date"));
        const highlightSlot = params.get("slot") || "";
        const asal = params.get("asal") || (isPj ? "cari" : "kalender");

        const backUrl = isPublic
            ? searchUrl("PUBLIC", {type: params.get("type") || "all", date, start: params.get("start"), end: params.get("end")})
            : asal === "cari" && isPj
                ? searchUrl("PJ", {type: params.get("type") || "all", date, start: params.get("start"), end: params.get("end")})
                : calendarUrl(context, {
                    date: params.get("cal_from") || date,
                    ruang: params.get("cal_room") || "",
                    jam: params.get("cal_jam") || "",
                    page: params.get("cal_page") || 1,
                });
        const backLabel = isPublic
            ? "Kembali ke pencarian"
            : asal === "cari" && isPj
                ? "Kembali ke Cari Ruang & Lab"
                : isAdmin ? "Kembali ke Kalender & Konflik" : "Kembali ke Kalender Ruangan";

        container.classList.add("live-data");
        container.setAttribute("aria-busy", "true");
        container.innerHTML = '<p role="status">Memuat detail ruangan...</p>';

        try {
            if (!code) throw new Error("Pilih ruangan melalui halaman pencarian atau kalender terlebih dahulu.");
            const [roomResult, slots] = await Promise.all([
                MatraAuth.request('/api/public/rooms/' + encodeURIComponent(code)),
                U.all('/api/public/occurrences', {date, room_code: code}),
            ]);
            if (!container.isConnected) return;
            const room = roomResult.data;
            document.title = "MATRA - " + room.room_code;
            const start = params.get("start");
            const end = params.get("end");
            const hasInterval = CLOCK_RE.test(start || "") && CLOCK_RE.test(end || "") && start < end && params.get("date") === date;
            const filters = {date, type: params.get("type") || "all"};
            const lab = room.type === "Lab Komputer";
            const kind = lab ? "Lab Komputer" : "Ruang Kuliah";
            const day = longDateId(date);

            let status = "";
            let action = "";
            if (!isAdmin) {
                action = '<a class="tombol-ruang-utama" href="#room-schedule" data-scroll-schedule>Lihat jadwal tanggal ini</a>';
            }
            if (hasInterval) {
                Object.assign(filters, {start, end});
                const matches = slots.filter(slot => slot.start_time.slice(0, 5) < end && slot.end_time.slice(0, 5) > start);
                const future = Date.parse(date + "T" + start + ":00+07:00") > Date.now();
                const released = matches.find(slot => coversInterval(slot, filters));
                const url = isAdmin
                    ? null
                    : released ? bookingLink(released, context)
                        : future && !matches.length ? freeLink(room, filters, context) : null;
                const [tone, label] = roomStatus(matches, Boolean(released || (future && !matches.length)), future);
                status = `<div class="baris-status">Ketersediaan <span class="room-state ${tone}">${label}</span></div>`;
                if (!isAdmin) {
                    const actionLabel = isPj
                        ? (released ? "Ajukan slot ini" : "Ajukan ruang kosong")
                        : "Ajukan melalui PJ";
                    action = url
                        ? `<a class="tombol-ruang-utama" href="${U.escape(url)}">${actionLabel}</a>`
                        : `<button class="tombol-ruang-utama" type="button" disabled>${actionLabel}</button>`;
                }
            }

            const targetCalendarUrl = calendarUrl(context, {date, ruang: code});
            const breadcrumbHtml = isPublic
                ? `<p class="breadcrumb">
                    <a class="breadcrumb-link" href="index.html">Beranda</a> /
                    <a class="breadcrumb-link" href="${U.escape(searchUrl("PUBLIC", filters))}">${kind}</a> /
                    <span class="current">${U.escape(room.room_code)}</span>
                </p>`
                : `<div class="dash-detail-nav">
                    <a class="dash-tombol-garis" href="${U.escape(backUrl)}">← ${U.escape(backLabel)}</a>
                    <p class="breadcrumb dash-breadcrumb">
                        <a class="breadcrumb-link" href="#beranda">${isAdmin ? "Dashboard Admin" : "Dashboard PJ"}</a> /
                        <a class="breadcrumb-link" href="${U.escape(backUrl)}">${asal === "cari" && isPj ? "Cari Ruang & Lab" : "Kalender"}</a> /
                        <span class="current">${U.escape(room.room_code)}</span>
                    </p>
                </div>`;

            const slotColumns = isAdmin
                ? ["Slot", "Mata kuliah / kegiatan", "Waktu", "Status"]
                : ["Slot", "Mata kuliah / kegiatan", "Waktu", "Status", "Tindakan"];

            const slotRows = slots.map(slot => {
                const isSelected = highlightSlot && String(slot.id) === String(highlightSlot);
                const slotIdCell = isSelected ? `<strong>#${slot.id} (Dipilih)</strong>` : "#" + slot.id;
                const rowCells = [
                    slotIdCell,
                    U.escape(slot.subject_name),
                    `${U.escape(U.time(slot.start_time))}–${U.escape(U.time(slot.end_time))} WIB`,
                    U.badge(slot.status),
                ];
                if (!isAdmin) {
                    const slotBookHref = slot.bookable ? bookingLink(slot, context) : null;
                    rowCells.push(slotBookHref
                        ? `<a class="dash-tombol-utama" href="${U.escape(slotBookHref)}">${isPj ? "Ajukan slot" : "Ajukan melalui PJ"}</a>`
                        : "Pengajuan ditutup");
                }
                return rowCells;
            });

            container.innerHTML = `
                ${breadcrumbHtml}
                <section class="bagian-detail ${isPublic ? "" : "dash-panel"}">
                    <div class="teks-detail">
                        <h1 class="judul-detail">${lab ? "Lab" : "Ruang"} ${U.escape(room.room_code)}</h1>
                        <p class="lokasi-detail">
                            <svg width="13" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M12 23S3 13 3 9a9 9 0 1 1 18 0c0 4-9 14-9 14ZM9 9a3 3 0 1 0 6 0 3 3 0 1 0-6 0"/>
                            </svg>
                            ${U.escape(room.building || "Gedung belum dicatat")}${room.floor == null ? "" : " · Lantai " + U.escape(room.floor)}
                        </p>
                        <p class="keterangan-status">${day}${hasInterval ? ` · ${start}–${end} WIB` : ""}</p>
                        <div class="info-detail"><span>Kapasitas:</span><span>${U.escape(room.capacity)} ${lab ? "orang" : "kursi"}</span></div>
                        <p class="catatan-detail">${room.facilities?.length ? "Fasilitas ruangan: " + U.escape(room.facilities.join(", ")) + "." : "Fasilitas belum dicatat."} Gunakan kalender untuk memeriksa pemakaian.</p>
                        ${status}
                        <div class="room-detail-actions">
                            <a class="tombol-ruang-utama" href="${U.escape(targetCalendarUrl)}">
                                <svg width="16" height="16" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 11h18"/>
                                </svg>Lihat kalender
                            </a>
                            ${action}
                        </div>
                    </div>
                    <div class="gambar-detail">
                        ${roomImage(room.type)}
                        <span class="label-gambar"><span class="titik"></span>${kind}</span>
                    </div>
                </section>
                <details id="room-schedule" ${hasInterval && !highlightSlot ? "" : "open"}>
                    <summary>Jadwal ${day}</summary>
                    ${U.table(slotColumns, slotRows, "Belum ada jadwal pada tanggal ini.")}
                </details>`;

            const scrollLink = container.querySelector("[data-scroll-schedule]");
            if (scrollLink) {
                scrollLink.addEventListener("click", event => {
                    event.preventDefault();
                    const detailsEl = container.querySelector("#room-schedule");
                    if (detailsEl) {
                        detailsEl.open = true;
                        detailsEl.scrollIntoView({behavior: "smooth", block: "start"});
                    }
                });
            }
        } catch (error) {
            if (!container.isConnected) return;
            container.innerHTML = `<section class="${isPublic ? "" : "dash-panel"}"><h1 class="judul-detail">Detail ruangan belum tersedia</h1><p role="alert">${U.escape(error.status === 404 ? "Ruangan tidak ditemukan." : U.error(error))}</p><div class="dash-baris-tombol"><button type="button" class="dash-tombol-garis" data-detail-retry>Coba lagi</button><a class="dash-tombol-garis" href="${U.escape(backUrl)}">${U.escape(backLabel)}</a></div></section>`;
            container.querySelector("[data-detail-retry]").onclick = () => mountDetail(container, {context});
        } finally {
            container.setAttribute("aria-busy", "false");
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        const homeSearch = document.getElementById("homeSearch");
        if (homeSearch) mountHomeSearch(homeSearch);
        const search = document.getElementById("publicSearch");
        if (search) mountSearch(search, {context: "PUBLIC"});
        const detailView = document.getElementById("detailRuang");
        if (detailView) mountDetail(detailView, {context: "PUBLIC"});
        const calendar = document.getElementById("publicCalendar");
        if (calendar) mountCalendar(calendar, {roomCode: new URLSearchParams(location.search).get("ruang") || "", context: "PUBLIC"});
    });

    return {mountHomeSearch, mountSearch, mountCalendar, mountDetail, openSlotModal, detailUrl, calendarUrl, searchUrl};
})();
