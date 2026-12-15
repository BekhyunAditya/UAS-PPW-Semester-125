window.MatraUI = (() => {
    const escape = value => String(value ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;", "<":"&lt;", ">":"&gt;", '"':"&quot;", "'":"&#39;"})[c]);
    const labels = {PENDING_CONFIRMATION:"Menunggu konfirmasi", CONFIRMED:"Dikonfirmasi", AVAILABLE:"Tersedia", RESERVED:"Dipesan", IN_PROGRESS:"Sedang berlangsung", COMPLETED:"Selesai", PENDING:"Menunggu keputusan", APPROVED:"Disetujui", REJECTED:"Ditolak", CANCELLED:"Dibatalkan"};
    const colors = {PENDING_CONFIRMATION:"belum", CONFIRMED:"sudah", AVAILABLE:"tersedia", RESERVED:"dialokasikan", IN_PROGRESS:"dialokasikan", COMPLETED:"sudah", PENDING:"menunggu", APPROVED:"disetujui", REJECTED:"ditolak", CANCELLED:"dibatalkan"};
    const days = ["", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"];
    function today() {
        const parts = new Intl.DateTimeFormat("en-CA", {timeZone:"Asia/Jakarta", year:"numeric", month:"2-digit", day:"2-digit"}).formatToParts(new Date());
        const value = type => parts.find(part => part.type === type).value;
        return `${value("year")}-${value("month")}-${value("day")}`;
    }
    function addDays(value, amount) {
        const date = new Date(value + "T12:00:00Z");
        date.setUTCDate(date.getUTCDate() + amount);
        return date.toISOString().slice(0,10);
    }
    const date = value => value ? new Date(value + "T00:00:00+07:00").toLocaleDateString("id-ID", {timeZone:"Asia/Jakarta", day:"numeric", month:"short", year:"numeric"}) : "-";
    const stamp = value => value ? new Date(value).toLocaleString("id-ID", {timeZone:"Asia/Jakarta", dateStyle:"medium", timeStyle:"short"}) + " WIB" : "Belum diproses";
    const time = value => String(value || "").slice(0,5);
    const interval = row => `${escape(date(row.occurrence_date))}<small>${escape(time(row.start_time))}–${escape(time(row.end_time))} WIB</small>`;
    const badge = status => `<span class="dash-lencana ${colors[status] || "belum"}">${escape(labels[status] || status)}</span>`;
    const empty = text => `<p class="dash-kosong">${escape(text)}</p>`;
    const button = (label, action, id = "", primary = false) => `<button type="button" class="${primary ? "dash-tombol-utama" : "dash-tombol-garis"}" data-live-action="${action}" data-id="${escape(id)}">${escape(label)}</button>`;
    const table = (columns, rows, message = "Belum ada data yang sesuai dengan filter. Ubah filter atau tambahkan data melalui Admin.") => rows.length
        ? `<div class="dash-tabel-wadah"><table class="dash-tabel"><thead><tr>${columns.map(label=>`<th scope="col">${escape(label)}</th>`).join("")}</tr></thead><tbody>${rows.map(row=>`<tr>${row.map(cell=>`<td>${cell}</td>`).join("")}</tr>`).join("")}</tbody></table></div>` : empty(message);
    function field(name, label, value = "", type = "text", attrs = "") {
        return `<div class="master-field"><label for="live-${name}">${escape(label)}</label><input id="live-${name}" name="${name}" type="${type}" value="${escape(value)}" ${attrs}></div>`;
    }
    function select(name, label, options, value = "", attrs = "") {
        return `<div class="master-field"><label for="live-${name}">${escape(label)}</label><select id="live-${name}" name="${name}" ${attrs}>${options.map(([key,label])=>`<option value="${escape(key)}" ${String(key) === String(value) ? "selected" : ""}>${escape(label)}</option>`).join("")}</select></div>`;
    }
    function query(path, params = {}) {
        const search = new URLSearchParams(Object.entries(params).filter(([,value])=>value !== "" && value !== null && value !== undefined));
        return path + (search.size ? (path.includes("?") ? "&" : "?") + search : "");
    }
    async function all(path, params = {}) {
        const rows = [];
        let page = 1, result;
        do {
            result = await MatraAuth.request(query(path, {...params, page}));
            rows.push(...result.data);
            page++;
        } while (page <= result.last_page);
        return rows;
    }
    function error(error) {
        return Object.values(error.errors || {}).flat().join(" ") || error.message;
    }
    function enhanceDateTime(root = document) {
        if (!root || root.dataset?.matraDatetimeBound === "1") return;
        if (root.dataset) root.dataset.matraDatetimeBound = "1";
        let lastPickerAt = 0;
        root.addEventListener("click", event => {
            const input = event.target.closest('input[type="date"], input[type="time"]');
            if (!input || input.disabled || input.readOnly || input.dataset.mpEnhanced) return;
            // Skip synthetic/keyboard clicks (detail === 0) so keyboard editing stays natural.
            if (event.detail === 0) return;
            if (typeof input.showPicker !== "function") return;
            const now = Date.now();
            if (now - lastPickerAt < 250) return;
            // Avoid double-invoking if user clicked directly on the right-edge native indicator icon.
            const rect = input.getBoundingClientRect();
            if (event.clientX >= rect.right - 34) return;
            lastPickerAt = now;
            try {
                input.showPicker();
            } catch {
                // Fallback to native inline/manual editing.
            }
        });
    }
    function validateTimeRange(startEl, endEl, errorBox = null) {
        if (!startEl || !endEl) return true;
        const start = startEl.value;
        const end = endEl.value;
        const invalid = Boolean(start && end && end <= start);
        const message = invalid ? "Waktu selesai harus setelah waktu mulai (WIB)." : "";
        endEl.setCustomValidity(message);
        if (errorBox && invalid) errorBox.textContent = message;
        else if (errorBox && !invalid && errorBox.textContent === "Waktu selesai harus setelah waktu mulai (WIB).") errorBox.textContent = "";
        return !invalid;
    }
    function validateDateRange(fromEl, toEl, maxDays = null, errorBox = null) {
        if (!fromEl || !toEl) return true;
        const from = fromEl.value;
        const to = toEl.value;
        let message = "";
        if (from) toEl.min = from;
        if (from && maxDays) toEl.max = addDays(from, maxDays);
        if (from && to && to < from) {
            message = "Tanggal akhir harus sama atau setelah tanggal mulai (WIB).";
        } else if (from && to && maxDays && to > addDays(from, maxDays)) {
            message = `Rentang tanggal maksimal ${maxDays + 1} hari (WIB).`;
        }
        toEl.setCustomValidity(message);
        if (errorBox && message) errorBox.textContent = message;
        else if (errorBox && !message && errorBox.textContent.includes("(WIB).")) errorBox.textContent = "";
        return !message;
    }
    function bindForm(form, handler, options = {}) {
        let saving = false;
        const savingLabel = options.savingLabel || "Menyimpan...";
        form.addEventListener("submit", async event => {
            event.preventDefault();
            if (saving) return;
            saving = true;
            const buttons = [...form.querySelectorAll("button")];
            const submitButton = form.querySelector('button[type="submit"], button:not([type])');
            const submitLabelEl = submitButton ? (submitButton.querySelector("[data-submit-label]") || submitButton) : null;
            const originalLabel = submitLabelEl ? submitLabelEl.textContent : "";
            const errorBox = form.querySelector('[role="alert"]');
            if (errorBox) errorBox.textContent = "";
            form.setAttribute("aria-busy", "true");
            buttons.forEach(button=>{ button.disabled = true; });
            if (submitLabelEl && options.showSaving !== false) {
                submitLabelEl.textContent = savingLabel;
            }
            let keepDisabled = false;
            try {
                const res = await handler(Object.fromEntries(new FormData(form)));
                if (res && res.keepDisabled) keepDisabled = true;
            } catch (failure) {
                if (errorBox) errorBox.textContent = error(failure);
            } finally {
                saving = false;
                if (!keepDisabled) {
                    buttons.forEach(button=>{ button.disabled = false; });
                    if (submitLabelEl && options.showSaving !== false) {
                        submitLabelEl.textContent = originalLabel;
                    }
                }
                form.setAttribute("aria-busy", "false");
            }
        });
        return () => saving;
    }
    function dialog(title, body, submitLabel, handler, description = "") {
        const element = document.getElementById("dialogDashboard");
        element.setAttribute("aria-labelledby", "live-dialog-title");
        element.innerHTML = `<h2 id="live-dialog-title">${escape(title)}</h2>${description ? `<p>${escape(description)}</p>` : ""}<form class="dash-form live-form">${body}<p class="penuh master-error" role="alert"></p><div class="dash-baris-tombol penuh"><button type="submit" class="dash-tombol-utama">${escape(submitLabel)}</button><button type="button" class="dash-tombol-garis" data-live-cancel>Batal</button></div></form>`;
        const form = element.querySelector("form");
        const isSaving = bindForm(form, async data => {
            await handler(data);
            element.close();
        });
        element.oncancel = event => { if (isSaving()) event.preventDefault(); };
        element.querySelector("[data-live-cancel]").onclick = () => element.close();
        element.showModal();
        return element;
    }
    function pager(host, data, change) {
        host.innerHTML = `<div class="dash-baris-tombol"><button type="button" class="dash-tombol-garis" data-page="${data.current_page-1}" ${data.current_page <= 1 ? "disabled" : ""}>Sebelumnya</button><span>Halaman ${data.current_page} dari ${data.last_page} (${data.total} data)</span><button type="button" class="dash-tombol-garis" data-page="${data.current_page+1}" ${data.current_page >= data.last_page ? "disabled" : ""}>Berikutnya</button></div>`;
        host.querySelectorAll("[data-page]").forEach(button=>button.onclick=()=>change(Number(button.dataset.page)));
    }
    document.addEventListener("DOMContentLoaded", () => enhanceDateTime(document.documentElement));
    return {escape, labels, days, today, addDays, date, stamp, time, interval, badge, empty, button, table, field, select, query, all, error, enhanceDateTime, validateTimeRange, validateDateRange, bindForm, dialog, pager};
})();
