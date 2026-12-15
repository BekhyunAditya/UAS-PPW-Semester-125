window.MatraExtras = (() => {
    const ui = MatraUI;

    const ACTION_LABELS = {
        LOGIN: "Masuk",
        LOGOUT: "Keluar",
        CREATE: "Tambah data",
        UPDATE: "Ubah data",
        DELETE: "Hapus data",
        PASSWORD_CHANGE: "Ganti password",
        PASSWORD_RESET: "Reset password",
        APPROVE: "Setujui pengajuan",
        REJECT: "Tolak pengajuan",
        CANCEL: "Batalkan",
        CONFIRM: "Konfirmasi pertemuan",
        RELEASE: "Lepas ruangan",
    };

    const OBJECT_LABELS = {
        User: "Akun Pengguna",
        Subject: "Mata Kuliah",
        Lecturer: "Dosen",
        Room: "Ruangan",
        Pj: "Penugasan PJ",
        AcademicSchedule: "Jadwal Akademik",
        ScheduleOccurrence: "Pertemuan Jadwal",
        BookingRequest: "Pengajuan Peminjaman",
    };

    const FIELD_LABELS = {
        name: "Nama",
        role: "Peran",
        room_code: "Kode ruang",
        subject_code: "Kode mata kuliah",
        lecturer_code: "Kode dosen",
        pj_code: "Kode penugasan",
        user_id: "ID pengguna",
        day_of_week: "Hari",
        effective_from: "Mulai berlaku",
        effective_to: "Akhir berlaku",
        occurrence_date: "Tanggal pertemuan",
        start_time: "Waktu mulai",
        end_time: "Waktu selesai",
        academic_schedule_id: "ID jadwal akademik",
        status: "Status",
        confirmed_by: "Dikonfirmasi oleh (ID)",
        confirmed_at: "Waktu konfirmasi",
        confirmation_deadline: "Tenggat konfirmasi",
        occurrence_id: "ID pertemuan",
        requested_by: "Pemohon (ID)",
        reviewed_by: "Peninjau (ID)",
        reviewed_at: "Waktu ditinjau",
        cancelled_at: "Waktu dibatalkan",
        cancelled_by: "Dibatalkan oleh (ID)",
        cancellation_reason: "Alasan pembatalan",
        rejection_reason: "Alasan penolakan",
        type: "Jenis ruang",
        building: "Gedung",
        floor: "Lantai",
        capacity: "Kapasitas",
        facilities: "Fasilitas",
        purpose: "Tujuan penggunaan",
    };

    const SENSITIVE_KEY_RE = /password|token|cookie|secret|hash/i;

    function translateAction(action) {
        return ACTION_LABELS[action] || String(action || "-");
    }

    function translateObject(type, id) {
        const label = OBJECT_LABELS[type] || String(type || "Objek");
        return id ? `${label} #${id}` : label;
    }

    function translateField(key) {
        return FIELD_LABELS[key] || String(key).replace(/_/g, " ");
    }

    function formatAuditValue(key, value) {
        if (value === null || value === undefined || value === "") return "Kosong";
        if (typeof value === "boolean") return value ? "Ya" : "Tidak";
        if (typeof value === "number") {
            if (key === "day_of_week" && ui.days[value]) return ui.days[value];
            return String(value);
        }
        if (Array.isArray(value)) {
            if (!value.length) return "Kosong";
            return value.map(item => formatAuditValue("", item)).join(", ");
        }
        if (typeof value === "object") {
            const parts = Object.entries(value)
                .filter(([k]) => !SENSITIVE_KEY_RE.test(k))
                .map(([k, v]) => `${translateField(k)}: ${formatAuditValue(k, v)}`);
            return parts.length ? parts.join("; ") : "Kosong";
        }
        const str = String(value);
        if (key === "status" && ui.labels[str]) return ui.labels[str];
        if (key === "role") return str === "ADMIN" ? "Admin" : str === "PJ" ? "PJ" : str;
        if (key === "day_of_week" && ui.days[Number(str)]) return ui.days[Number(str)];
        if ((key.endsWith("_at") || key === "confirmation_deadline") && !Number.isNaN(Date.parse(str))) {
            return ui.stamp(str);
        }
        if ((key.endsWith("_date") || key.startsWith("effective_")) && /^\d{4}-\d{2}-\d{2}/.test(str)) {
            return ui.date(str.slice(0, 10));
        }
        if ((key === "start_time" || key === "end_time") && /^\d{2}:\d{2}/.test(str)) {
            return `${ui.time(str)} WIB`;
        }
        return str;
    }

    function valuesEqual(a, b) {
        return JSON.stringify(a ?? null) === JSON.stringify(b ?? null);
    }

    function renderAuditDetails(row) {
        const before = row.before && typeof row.before === "object" ? row.before : null;
        const after = row.after && typeof row.after === "object" ? row.after : null;

        if (!before && !after) {
            return '<span class="audit-empty">Tidak ada rincian perubahan</span>';
        }

        const changes = [];
        const isCreate = !before && Boolean(after);
        const isDelete = Boolean(before) && !after;

        let keys;
        if (isCreate) {
            keys = Object.keys(after);
        } else if (isDelete) {
            keys = Object.keys(before);
        } else {
            const hinted = Array.isArray(after.changed_fields) ? after.changed_fields : [];
            const allKeys = [...new Set([...hinted, ...Object.keys(before), ...Object.keys(after)])];
            keys = allKeys.filter(key => {
                if (key === "changed_fields" || SENSITIVE_KEY_RE.test(key)) return false;
                return hinted.includes(key) || !valuesEqual(before[key], after[key]);
            });
        }

        for (const key of keys) {
            if (key === "changed_fields" || SENSITIVE_KEY_RE.test(key)) continue;
            const beforeText = isCreate ? "-" : formatAuditValue(key, before ? before[key] : null);
            const afterText = isDelete ? "Dihapus" : formatAuditValue(key, after ? after[key] : null);
            changes.push([translateField(key), beforeText, afterText]);
        }

        if (!changes.length) {
            return '<span class="audit-empty">Tidak ada rincian perubahan</span>';
        }

        const bodyRows = changes.map(([col, oldVal, newVal]) =>
            `<tr><th scope="row">${ui.escape(col)}</th><td>${ui.escape(oldVal)}</td><td>${ui.escape(newVal)}</td></tr>`
        ).join("");

        return `<details class="audit-details"><summary>Lihat detail (${changes.length} kolom)</summary>`
            + `<div class="audit-table-wrap"><table class="audit-detail-table"><thead><tr><th scope="col">Kolom</th><th scope="col">Sebelum</th><th scope="col">Sesudah</th></tr></thead><tbody>${bodyRows}</tbody></table></div>`
            + `</details>`;
    }

    function password(view) {
        const fields = [
            ui.field("current_password", "Password saat ini", "", "password", 'required autocomplete="current-password"'),
            ui.field("password", "Password baru (minimal 8 karakter)", "", "password", 'required minlength="8" maxlength="72" autocomplete="new-password"'),
            ui.field("password_confirmation", "Konfirmasi password baru", "", "password", 'required minlength="8" maxlength="72" autocomplete="new-password"'),
        ].join("");

        view.innerHTML = '<section class="dash-panel">'
            + '<h2>Ganti password</h2>'
            + '<p class="dash-keterangan">Masukkan password saat ini lalu tentukan password baru. Setelah berhasil, sesi saat ini akan diakhiri dan Anda akan diarahkan untuk login kembali.</p>'
            + `<form class="dash-form live-form dash-form-password">${fields}`
            + '<p class="master-error" role="alert"></p>'
            + '<p class="dash-status-sukses" role="status" data-password-status></p>'
            + '<div class="dash-baris-tombol"><button type="submit" class="dash-tombol-utama">Simpan password</button></div>'
            + '</form></section>';

        const form = view.querySelector("form");
        const statusBox = view.querySelector("[data-password-status]");
        const targetLogin = MatraAuth.user?.role === "ADMIN" ? "/loginAdmin.html" : "/loginPJ.html";

        ui.bindForm(form, async values => {
            if (statusBox) statusBox.textContent = "";
            if (values.password !== values.password_confirmation) {
                throw new Error("Konfirmasi password tidak sesuai.");
            }
            if (values.password === values.current_password) {
                throw new Error("Password baru harus berbeda dari password saat ini.");
            }

            const response = await MatraAuth.request("/api/change-password", {method: "POST", body: values});
            if (statusBox) {
                statusBox.textContent = (response?.message || "Password berhasil diubah.") + " Mengarahkan ke halaman login...";
            }
            setTimeout(() => {
                location.replace(targetLogin);
            }, 900);
            return {keepDisabled: true};
        }, {savingLabel: "Menyimpan password..."});
    }

    function audit(view) {
        view.innerHTML = '<section class="dash-panel">'
            + '<h2>Riwayat aktivitas</h2>'
            + '<p class="dash-keterangan">Aktivitas penting tercatat dalam bahasa Indonesia tanpa password atau token keamanan.</p>'
            + '<div class="dash-baris-tombol"><button type="button" class="dash-tombol-garis" data-audit-refresh>Perbarui</button></div>'
            + '<div data-audit-results></div><div data-audit-pager></div></section>';

        const results = view.querySelector("[data-audit-results]");
        let requestSequence = 0;

        async function load(page = 1) {
            const requestId = ++requestSequence;
            results.textContent = "Memuat riwayat...";

            try {
                const response = await MatraAuth.request(ui.query("/api/audit-logs", {page}));
                if (!view.isConnected || requestId !== requestSequence) return;

                const rows = response.data.map(row => [
                    ui.escape(ui.stamp(row.created_at)),
                    ui.escape(row.actor_name || "Sistem"),
                    ui.escape(translateAction(row.action)),
                    ui.escape(translateObject(row.object_type, row.object_id)),
                    renderAuditDetails(row),
                ]);

                results.innerHTML = ui.table(["Waktu (WIB)", "Pengguna", "Aktivitas", "Objek", "Perubahan"], rows, "Belum ada riwayat aktivitas.");
                ui.pager(view.querySelector("[data-audit-pager]"), response, load);
            } catch (error) {
                if (view.isConnected && requestId === requestSequence) {
                    results.textContent = ui.error(error);
                }
            }
        }

        view.querySelector("[data-audit-refresh]").onclick = () => load();
        load();
    }

    function calendar(view) {
        const params = new URLSearchParams(location.search);
        const initialDate = /^\d{4}-\d{2}-\d{2}$/.test(params.get("date") || "") ? params.get("date") : ui.today();
        const initialRoom = params.get("ruang") || "";

        const dailyCalendar = document.createElement("section");
        dailyCalendar.className = "dash-panel";
        const dateId = "admin-daily-date-" + Math.random().toString(36).slice(2, 7);
        const roomId = "admin-daily-room-" + Math.random().toString(36).slice(2, 7);
        dailyCalendar.innerHTML = '<h2>Kalender konflik harian</h2>'
            + '<p class="dash-keterangan">Memuat jadwal, reservasi, dan pengajuan yang bersaing. Konflik potensial bukan alokasi ganda yang sudah disetujui.</p>'
            + '<div class="mp-search-panel">'
            + '<form class="mp-search-form" data-admin-conflict-form>'
            + '<div class="mp-cal-grid mp-cal-grid-daily">'
            + `<div class="mp-field"><label class="mp-label" for="${dateId}">Tanggal (WIB)</label><input id="${dateId}" name="date" type="date" value="${ui.escape(initialDate)}" required></div>`
            + `<div class="mp-field"><label class="mp-label" for="${roomId}">Ruangan</label><select id="${roomId}" name="room_code"><option value="">Semua ruangan</option></select></div>`
            + '<div class="mp-submit-col"><span class="mp-label">Pemeriksaan harian</span><button type="submit" class="mp-submit-btn"><span data-submit-label>Periksa konflik</span></button></div>'
            + '</div><p role="alert" class="mp-form-alert"></p>'
            + '</form></div><div data-conflict-results></div>';

        view.append(dailyCalendar);

        const form = dailyCalendar.querySelector("form");
        const dateInput = form.elements.namedItem("date");
        const roomSelect = form.elements.namedItem("room_code");
        const alertBox = form.querySelector('[role="alert"]');
        const results = dailyCalendar.querySelector("[data-conflict-results]");
        form.autocomplete = "off";

        let roomPicker = null;
        if (window.MatraPickers) {
            form.noValidate = true;
            window.MatraPickers.enhanceDate(dateInput, {ariaLabel: "Tanggal pemeriksaan konflik"});
            roomPicker = window.MatraPickers.enhanceSelect(roomSelect, {ariaPrefix: "Ruangan"});
        }

        let requestSequence = 0;

        async function load(values) {
            if (window.MatraPickers) window.MatraPickers.closeActive(false);
            if (!/^\d{4}-\d{2}-\d{2}$/.test(values.date || "")) {
                (dateInput._mpApi?.trigger || dateInput).focus();
                throw new Error("Pilih tanggal pemeriksaan konflik (WIB) terlebih dahulu.");
            }
            const requestId = ++requestSequence;
            const activeDate = values.date;
            results.textContent = "Memuat kalender...";

            try {
                const response = await MatraAuth.request(ui.query("/api/calendar", values));
                if (!view.isConnected || requestId !== requestSequence) return;

                const rowMap = new Map();
                const rows = response.data.map(row => {
                    rowMap.set(String(row.id), row);
                    const detailHref = MatraRooms.detailUrl("ADMIN", {
                        ruang: row.room_code,
                        date: activeDate,
                        start: ui.time(row.start_time),
                        end: ui.time(row.end_time),
                        slot: row.id,
                        asal: "kalender",
                        cal_from: activeDate,
                        cal_room: values.room_code || "",
                    });
                    return [
                        ui.escape(row.room_code),
                        `<button type="button" class="calendar-slot-link mp-slot-btn" data-admin-slot-open="${ui.escape(row.id)}">${ui.escape(ui.time(row.start_time))}–${ui.escape(ui.time(row.end_time))} WIB</button>`,
                        `${ui.escape(row.subject)}<small>${ui.escape(row.lecturer || "")}</small>`,
                        ui.badge(row.status),
                        String(Number(row.pending)),
                        row.conflicts.length
                            ? `<strong class="master-error">${row.conflicts.map(ui.escape).join("<br>")}</strong>`
                            : "Tidak ada",
                        `<a class="dash-lihat-semua" href="${ui.escape(detailHref)}">Lihat ruang</a>`,
                    ];
                });

                results.innerHTML = ui.table(
                    ["Ruang", "Waktu", "Mata kuliah / kegiatan", "Status", "Pengajuan", "Konflik", "Detail"],
                    rows,
                );

                results.querySelectorAll("[data-admin-slot-open]").forEach(btn => {
                    btn.addEventListener("click", () => {
                        const row = rowMap.get(btn.dataset.adminSlotOpen);
                        if (!row || !window.MatraRooms?.openSlotModal) return;
                        MatraRooms.openSlotModal(
                            {...row, occurrence_date: activeDate, subject_name: row.subject},
                            "ADMIN",
                            btn,
                            {
                                date: activeDate,
                                lecturer: row.lecturer,
                                conflicts: row.conflicts,
                                pending: row.pending,
                                cal_from: activeDate,
                                cal_room: values.room_code || "",
                            },
                        );
                    });
                });
            } catch (error) {
                if (view.isConnected && requestId === requestSequence) {
                    results.textContent = ui.error(error);
                }
            }
        }

        dateInput.addEventListener("change", () => {
            if (/^\d{4}-\d{2}-\d{2}$/.test(dateInput.value || "")) alertBox.textContent = "";
        });

        ui.bindForm(form, load, {savingLabel: "Memeriksa..."});
        ui.all("/api/public/rooms")
            .then(rooms => {
                if (!view.isConnected) return;
                const pairs = [["", "Semua ruangan"], ...rooms.map(room => [room.room_code, room.room_code])];
                if (roomPicker) {
                    roomPicker.setOptions(pairs, initialRoom);
                } else {
                    roomSelect.innerHTML = pairs.map(([val, label]) =>
                        `<option value="${ui.escape(val)}"${String(val) === String(initialRoom) ? " selected" : ""}>${ui.escape(label)}</option>`
                    ).join("");
                }
            })
            .catch(error => {
                alertBox.textContent = ui.error(error);
            });

        load({date: initialDate, room_code: initialRoom});

        const weeklyCalendar = document.createElement("section");
        weeklyCalendar.innerHTML = "<h2>Kalender mingguan</h2>";
        view.append(weeklyCalendar);
        MatraRooms.mountCalendar(weeklyCalendar, {context: "ADMIN", roomCode: initialRoom});
    }

    return {password, audit, calendar};
})();
