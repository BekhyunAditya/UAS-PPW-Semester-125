window.MatraMaster = (() => {
    const escape = (value) => String(value ?? "").replace(/[&<>"']/g, (c) => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
    })[c]);
    const codePattern = String.raw`pattern="[A-Za-z0-9_\-]+" title="Gunakan huruf, angka, tanda hubung, atau garis bawah."`;
    const configs = {
        akun: {resource: "users", key: "id", title: "Akun pengguna", singular: "akun", columns: ["Nama", "Email", "Role"]},
        matakuliah: {resource: "subjects", key: "subject_code", title: "Mata kuliah", singular: "mata kuliah", columns: ["Kode", "Nama mata kuliah"]},
        dosen: {resource: "lecturers", key: "lecturer_code", title: "Dosen", singular: "dosen", columns: ["Kode", "Nama dosen"]},
        fasilitas: {resource: "rooms", key: "room_code", title: "Ruangan", singular: "ruangan", columns: ["Kode ruang", "Jenis", "Gedung / lantai", "Kapasitas", "Fasilitas"]},
        penugasan: {resource: "pjs", key: "pj_code", title: "Penugasan PJ", singular: "penugasan PJ", columns: ["Kode tugas", "Akun PJ", "Mata kuliah", "Periode berlaku"]},
    };

    function handles(page, role) {
        return role === "ADMIN" ? Object.hasOwn(configs, page) : role === "PJ" && page === "identitas";
    }

    async function all(resource) {
        const rows = [];
        let page = 1;
        let result;
        do {
            result = await MatraAuth.request(`/api/${resource}?page=${page}`);
            rows.push(...result.data);
            page++;
        } while (page <= result.last_page);
        return rows;
    }

    function input(name, label, value = "", type = "text", attrs = "") {
        return `<label for="master-${name}">${label}</label><input id="master-${name}" name="${name}" type="${type}" value="${escape(value)}" ${attrs}>`;
    }

    function field(content) {
        return `<div class="master-field">${content}</div>`;
    }

    function select(name, label, options, value = "") {
        return `<label for="master-${name}">${label}</label><select id="master-${name}" name="${name}" required><option value="">Pilih ${label.toLowerCase()}</option>${options.map(([key, text]) => `<option value="${escape(key)}" ${String(key) === String(value) ? "selected" : ""}>${escape(text)}</option>`).join("")}</select>`;
    }

    function period(row) {
        return `${escape(row.effective_from)} sampai ${row.effective_to ? escape(row.effective_to) : "tanpa tanggal akhir"}`;
    }

    function formNote(page, editing) {
        if (page === "akun") return editing
            ? "Perbarui nama, email, dan nomor telepon. Role serta password mengikuti akun yang sudah dibuat."
            : "Isi identitas dan password awal akun. Akun PJ memerlukan penugasan mata kuliah agar bisa mengelola jadwalnya.";
        if (page === "penugasan") return editing
            ? "Perbarui periode tugas. Kode, akun PJ, dan mata kuliah mengikuti penugasan awal."
            : "Pilih akun PJ dan mata kuliah yang sudah dicatat, lalu tentukan periode tugasnya. Kode memakai huruf, angka, tanda hubung, atau garis bawah.";
        return editing
            ? "Kode dan informasi lainnya dapat diperbarui. Relasi jadwal, penugasan, atau peminjaman terkait akan ikut menyesuaikan jika skema mendukung."
            : "Kode memakai huruf, angka, tanda hubung, atau garis bawah.";
    }

    function cells(page, row) {
        switch (page) {
            case "akun": return [escape(row.name), escape(row.email), escape(row.role)];
            case "matakuliah": return [escape(row.subject_code), escape(row.name)];
            case "dosen": return [escape(row.lecturer_code), escape(row.name)];
            case "fasilitas": return [escape(row.room_code), escape(row.type), `${escape(row.building || "-")}<small>Lantai ${escape(row.floor ?? "-")}</small>`, `${escape(row.capacity)} orang`, row.facilities?.length ? row.facilities.map(escape).join(", ") : "Belum dicatat"];
            default: return [escape(row.pj_code), escape(row.user?.name || `Akun #${row.user_id}`), `${escape(row.subject?.name || row.subject_code)}<small>${escape(row.subject_code)}</small>`, period(row)];
        }
    }

    function render(container, page) {
        const mine = page === "identitas";
        const config = mine ? {resource: "my-assignments", title: "Identitas & penugasan saya"} : configs[page];
        const view = document.createElement("section");
        view.className = "dash-panel master-data";
        view.dataset.masterPage = page;
        view.innerHTML = `<div class="dash-panel-kepala"><h2 class="dash-panel-judul">${config.title}</h2><div class="master-actions"><button type="button" class="dash-tombol-garis" data-master-action="refresh">Perbarui data</button>${mine ? "" : `<button type="button" class="dash-tombol-utama" data-master-action="create">Tambah ${config.singular}</button>`}</div></div>
            <p class="dash-keterangan">${mine ? "Admin menentukan mata kuliah dan periode tugas Anda. Kewenangan berlaku pada tanggal pertemuan yang tercakup dalam periode tersebut." : "Data pada halaman ini tersimpan di database dan digunakan oleh jadwal serta peminjaman MATRA."}</p>
            ${mine ? `<div class="dash-identitas"><span>Nama</span><strong>${escape(MatraAuth.user.name)}</strong></div><div class="dash-identitas"><span>Role</span><strong>${escape(MatraAuth.user.role)}</strong></div>` : ""}
            <p data-master-feedback role="status" aria-live="polite"></p>
            <div data-master-results aria-busy="true"></div>
            <div class="dash-baris-tombol" data-master-pagination></div>`;
        container.append(view);
        const results = view.querySelector("[data-master-results]");
        const feedback = view.querySelector("[data-master-feedback]");
        const pagination = view.querySelector("[data-master-pagination]");
        let pageNumber = 1;
        let loading = false;
        let opening = false;
        let sequence = 0;
        const active = () => view.isConnected;

        function errorText(error) {
            if (error.status === 401) {
                window.location.replace(MatraAuth.user?.role === "ADMIN" ? "/loginAdmin.html" : "/loginPJ.html");
                return "Sesi telah berakhir. Silakan login kembali.";
            }
            return Object.values(error.errors || {}).flat().join(" ") || error.message;
        }

        async function load() {
            const requestNumber = ++sequence;
            loading = true;
            results.setAttribute("aria-busy", "true");
            results.innerHTML = '<p role="status">Memuat data dari server...</p>';
            pagination.replaceChildren();
            try {
                const data = await MatraAuth.request(`/api/${config.resource}?page=${pageNumber}`);
                if (!active() || requestNumber !== sequence) return;
                if (!data.data.length && pageNumber > 1) {
                    pageNumber--;
                    await load();
                    return;
                }
                if (!data.data.length) {
                    results.innerHTML = `<p class="dash-kosong">${mine ? "Anda belum memiliki penugasan mata kuliah. Hubungi Admin untuk mendapatkan penugasan." : `Belum ada ${config.singular}. Gunakan tombol Tambah ${config.singular} untuk mencatat data pertama.`}</p>`;
                } else {
                    const columns = mine ? ["Kode tugas", "Mata kuliah", "Periode berlaku"] : [...config.columns, "Tindakan"];
                    results.innerHTML = `<div class="dash-tabel-wadah"><table class="dash-tabel"><thead><tr>${columns.map((label) => `<th scope="col">${label}</th>`).join("")}</tr></thead><tbody>${data.data.map((row) => {
                        const values = mine ? [escape(row.pj_code), `${escape(row.subject?.name || row.subject_code)}<small>${escape(row.subject_code)}</small>`, period(row)] : cells(page, row);
                        if (!mine) {
                            const id = escape(row[config.key]);
                            values.push(`<div class="master-actions"><button type="button" class="dash-tombol-garis" data-master-action="edit" data-id="${id}">Ubah</button>${page === "akun" && row.role === "ADMIN" ? '<span>Akun Admin dilindungi</span>' : `<button type="button" class="dash-tombol-merah" data-master-action="delete" data-id="${id}">Hapus</button>`}</div>`);
                        }
                        return `<tr>${values.map((value) => `<td>${value}</td>`).join("")}</tr>`;
                    }).join("")}</tbody></table></div>`;
                }
                pagination.innerHTML = `<button type="button" class="dash-tombol-garis" data-master-action="previous" ${data.current_page <= 1 ? "disabled" : ""}>Sebelumnya</button><span>Halaman ${data.current_page} dari ${data.last_page} (${data.total} data)</span><button type="button" class="dash-tombol-garis" data-master-action="next" ${data.current_page >= data.last_page ? "disabled" : ""}>Berikutnya</button>`;
            } catch (error) {
                if (!active() || requestNumber !== sequence) return;
                results.innerHTML = `<p role="alert">${escape(errorText(error))}</p><button type="button" class="dash-tombol-garis" data-master-action="retry">Muat ulang data</button>`;
            } finally {
                if (requestNumber === sequence) {
                    loading = false;
                    results.setAttribute("aria-busy", "false");
                }
            }
        }

        async function edit(id) {
            if (opening) return;
            opening = true;
            feedback.textContent = "Menyiapkan formulir...";
            try {
                const [result, users, subjects] = await Promise.all([
                    id ? MatraAuth.request(`/api/${config.resource}/${encodeURIComponent(id)}`) : Promise.resolve({data: {}}),
                    page === "penugasan" && !id ? all("users") : Promise.resolve([]),
                    page === "penugasan" && !id ? all("subjects") : Promise.resolve([]),
                ]);
                if (!active()) return;
                const row = result.data;
                const fields = [];
                if (page === "akun") {
                    fields.push(input("name", "Nama", row.name, "text", 'required maxlength="255" autocomplete="name"'));
                    fields.push(input("email", "Email", row.email, "email", 'required maxlength="255" autocomplete="off"'));
                    fields.push(input("phone", "Nomor telepon (opsional)", row.phone, "tel", 'maxlength="255"'));
                    if (!id) {
                        fields.push(input("password", "Password awal (minimal 8 karakter)", "", "password", 'required minlength="8" maxlength="72" autocomplete="new-password"'));
                        fields.push(select("role", "Role", [["PJ", "PJ"], ["ADMIN", "ADMIN"]], "PJ"));
                    }
                } else if (page === "matakuliah" || page === "dosen") {
                    fields.push(input(config.key, "Kode", row[config.key], "text", `required maxlength="255" ${codePattern}`));
                    fields.push(input("name", page === "dosen" ? "Nama dosen" : "Nama mata kuliah", row.name, "text", 'required maxlength="255"'));
                } else if (page === "fasilitas") {
                    fields.push(input("room_code", "Kode ruang", row.room_code, "text", `required maxlength="255" ${codePattern}`));
                    fields.push(select("type", "Jenis ruang", [["Ruang Kelas", "Ruang Kelas"], ["Lab Komputer", "Lab Komputer"]], row.type));
                    fields.push(input("building", "Gedung (opsional)", row.building, "text", 'maxlength="255"'));
                    fields.push(input("floor", "Lantai (opsional)", row.floor, "number", 'min="0" max="100" step="1"'));
                    fields.push(input("capacity", "Kapasitas orang", row.capacity, "number", 'required min="1" max="4294967295" step="1"'));
                    fields.push(`<label for="master-facilities">Fasilitas (satu per baris, opsional)</label><textarea id="master-facilities" name="facilities" rows="4">${escape((row.facilities || []).join("\n"))}</textarea>`);
                } else {
                    fields.push(input("pj_code", "Kode penugasan", row.pj_code, "text", `required maxlength="255" ${codePattern} ${id ? "readonly" : ""}`));
                    if (!id) {
                        fields.push(select("user_id", "Akun PJ", users.filter((user) => user.role === "PJ").map((user) => [user.id, `${user.name} (${user.email})`])));
                        fields.push(select("subject_code", "Mata kuliah", subjects.map((subject) => [subject.subject_code, `${subject.subject_code} · ${subject.name}`])));
                    }
                    fields.push(input("effective_from", "Mulai berlaku", row.effective_from, "date", "required"));
                    fields.push(input("effective_to", "Akhir berlaku (opsional)", row.effective_to, "date"));
                }
                const dialog = document.getElementById("dialogDashboard");
                dialog.setAttribute("aria-labelledby", "master-dialog-title");
                dialog.innerHTML = `<h2 id="master-dialog-title">${id ? "Ubah" : "Tambah"} ${config.singular}</h2><p>${formNote(page, Boolean(id))}</p><form class="dash-form master-form">${fields.map(field).join("")}<p class="penuh master-error" role="alert" data-master-form-error></p><div class="dash-baris-tombol penuh"><button type="submit" class="dash-tombol-utama">Simpan</button><button type="button" class="dash-tombol-garis" data-master-cancel>Batal</button></div></form>`;
                feedback.textContent = "";
                dialog.showModal();
                const form = dialog.querySelector("form");
                const from = form.elements.namedItem("effective_from");
                const to = form.elements.namedItem("effective_to");
                if (from && to) {
                    to.min = from.value;
                    from.addEventListener("input", () => { to.min = from.value; });
                }
                bindMutation(dialog, form, async () => {
                    const body = Object.fromEntries(new FormData(form));
                    const editableCodePages = ["matakuliah", "dosen", "fasilitas"];
                    if (id && !editableCodePages.includes(page)) {
                        delete body[config.key];
                    } else if (Object.hasOwn(body, config.key)) {
                        body[config.key] = String(body[config.key]).trim();
                    }
                    if (Object.hasOwn(body, "phone")) body.phone = body.phone.trim() || null;
                    if (Object.hasOwn(body, "floor")) body.floor = body.floor === "" ? null : Number(body.floor);
                    if (Object.hasOwn(body, "building")) body.building = body.building.trim() || null;
                    if (Object.hasOwn(body, "capacity")) body.capacity = Number(body.capacity);
                    if (Object.hasOwn(body, "user_id")) body.user_id = Number(body.user_id);
                    if (Object.hasOwn(body, "facilities")) body.facilities = body.facilities.split(/\r?\n/).map((value) => value.trim()).filter(Boolean);
                    if (Object.hasOwn(body, "effective_to")) body.effective_to = body.effective_to || null;
                    const saved = await MatraAuth.request(`/api/${config.resource}${id ? "/" + encodeURIComponent(id) : ""}`, {method: id ? "PATCH" : "POST", body});
                    const updatedCode = saved?.data?.[config.key];
                    if (id && editableCodePages.includes(page) && updatedCode && updatedCode !== id) {
                        return `${config.title} berhasil disimpan (kode diperbarui dari ${id} menjadi ${updatedCode}).`;
                    }
                    return `${config.title} berhasil disimpan.`;
                });
            } catch (error) {
                if (active()) feedback.textContent = errorText(error);
            } finally {
                opening = false;
            }
        }

        function bindMutation(dialog, form, mutate) {
            let saving = false;
            dialog.oncancel = (event) => { if (saving) event.preventDefault(); };
            const errorBox = form.querySelector("[data-master-form-error]");
            form.querySelector("[data-master-cancel]").onclick = () => dialog.close();
            form.onsubmit = async (event) => {
                event.preventDefault();
                if (saving) return;
                saving = true;
                errorBox.textContent = "";
                form.setAttribute("aria-busy", "true");
                form.querySelectorAll("button").forEach((button) => { button.disabled = true; });
                const submit = form.querySelector('[type="submit"]');
                const label = submit.textContent;
                submit.textContent = "Menyimpan...";
                try {
                    const message = await mutate();
                    dialog.close();
                    if (active()) {
                        feedback.textContent = message;
                        await load();
                        if (page === "akun") {
                            const user = await MatraAuth.currentUser();
                            if (user) document.querySelector(".dash-portal-nama").textContent = user.name;
                        }
                    }
                } catch (error) {
                    errorBox.textContent = errorText(error);
                } finally {
                    saving = false;
                    form.setAttribute("aria-busy", "false");
                    form.querySelectorAll("button").forEach((button) => { button.disabled = false; });
                    submit.textContent = label;
                }
            };
        }

        function remove(id) {
            const dialog = document.getElementById("dialogDashboard");
            dialog.setAttribute("aria-labelledby", "master-dialog-title");
            dialog.innerHTML = `<h2 id="master-dialog-title">Hapus ${config.singular}?</h2><p>Kode atau ID: <strong>${escape(id)}</strong>. ${page === "penugasan" ? "Penugasan ini akan dihapus dan kewenangan PJ dari penugasan tersebut dicabut." : "Penghapusan ditolak jika data masih digunakan oleh jadwal, penugasan, atau peminjaman."}</p><form><p class="master-error" role="alert" data-master-form-error></p><div class="dash-baris-tombol"><button type="submit" class="dash-tombol-merah">Hapus data</button><button type="button" class="dash-tombol-garis" data-master-cancel>Batal</button></div></form>`;
            dialog.showModal();
            dialog.querySelector("[data-master-cancel]").focus();
            bindMutation(dialog, dialog.querySelector("form"), async () => {
                await MatraAuth.request(`/api/${config.resource}/${encodeURIComponent(id)}`, {method: "DELETE"});
                return `${config.title} berhasil dihapus.`;
            });
        }

        view.addEventListener("click", (event) => {
            const button = event.target.closest("[data-master-action]");
            if (!button || button.disabled) return;
            const action = button.dataset.masterAction;
            if (action === "create" || action === "edit") edit(button.dataset.id);
            if (action === "delete") remove(button.dataset.id);
            if (action === "retry" || action === "refresh") load();
            if (!loading && (action === "next" || action === "previous")) {
                pageNumber += action === "next" ? 1 : -1;
                load();
            }
        });
        load();
    }

    return {handles, render};
})();
