window.MatraPickers = (() => {
    const MONTHS = [
        "Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember",
    ];
    const WEEKDAYS = ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"];
    const PRESETS = [
        "07:45", "08:00", "09:00", "10:00",
        "10:15", "11:00", "12:30", "13:00",
        "13:15", "14:45", "15:30", "17:15",
    ];
    const BASE_MINUTES = ["00", "05", "10", "15", "20", "25", "30", "35", "40", "45", "50", "55"];

    const ICONS = {
        chevron: '<svg class="mp-icon mp-icon-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>',
        check: '<svg class="mp-check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
        calendar: '<svg class="mp-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
        clock: '<svg class="mp-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
        prev: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>',
        next: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>',
        search: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>',
    };

    let uidCounter = 0;
    let activeSession = null;

    function nextId(prefix) {
        uidCounter += 1;
        return `mp-${prefix}-${uidCounter}`;
    }

    function escapeHtml(value) {
        return String(value ?? "").replace(/[&<>"']/g, ch => ({
            "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
        })[ch]);
    }

    function todayJakarta() {
        if (window.MatraUI && typeof window.MatraUI.today === "function") {
            return window.MatraUI.today();
        }
        const parts = new Intl.DateTimeFormat("en-CA", {
            timeZone: "Asia/Jakarta", year: "numeric", month: "2-digit", day: "2-digit",
        }).formatToParts(new Date());
        const pick = t => parts.find(p => p.type === t).value;
        return `${pick("year")}-${pick("month")}-${pick("day")}`;
    }

    function parseIsoDate(iso) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(iso || "")) return null;
        const [y, m, d] = iso.split("-").map(Number);
        const dt = new Date(Date.UTC(y, m - 1, d, 12, 0, 0));
        if (dt.getUTCFullYear() !== y || dt.getUTCMonth() !== m - 1 || dt.getUTCDate() !== d) return null;
        return {year: y, month: m - 1, day: d};
    }

    function toIsoDate(year, monthIndex, day) {
        const dt = new Date(Date.UTC(year, monthIndex, day, 12, 0, 0));
        return `${dt.getUTCFullYear()}-${String(dt.getUTCMonth() + 1).padStart(2, "0")}-${String(dt.getUTCDate()).padStart(2, "0")}`;
    }

    function formatDisplayDate(iso) {
        const parsed = parseIsoDate(iso);
        if (!parsed) return "";
        return `${String(parsed.day).padStart(2, "0")}/${String(parsed.month + 1).padStart(2, "0")}/${parsed.year}`;
    }

    function parseClock(value) {
        const m = /^([01]\d|2[0-3]):([0-5]\d)$/.exec(String(value || "").slice(0, 5));
        if (!m) return null;
        return {hour: m[1], minute: m[2], value: `${m[1]}:${m[2]}`};
    }

    function formatDisplayClock(value) {
        const parsed = parseClock(value);
        if (!parsed) return "";
        return `${parsed.hour}.${parsed.minute}`;
    }

    function dispatchChange(el) {
        el.dispatchEvent(new Event("input", {bubbles: true}));
        el.dispatchEvent(new Event("change", {bubbles: true}));
    }

    function closeActive(restoreFocus = false) {
        if (!activeSession) return;
        const session = activeSession;
        activeSession = null;
        session.cleanup();
        session.popover.remove();
        session.trigger.setAttribute("aria-expanded", "false");
        if (restoreFocus && session.trigger.isConnected) {
            session.trigger.focus();
        }
    }

    function positionPopover(trigger, popover, preferredWidth) {
        if (!trigger.isConnected || !popover.isConnected) {
            closeActive(false);
            return;
        }
        const rect = trigger.getBoundingClientRect();
        const margin = 12;
        const gap = 8;
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const width = Math.min(preferredWidth || Math.max(rect.width, 240), vw - margin * 2);
        popover.style.width = `${Math.round(width)}px`;

        const popRect = popover.getBoundingClientRect();
        const popHeight = Math.min(popRect.height || 360, vh - margin * 2);

        const spaceBelow = vh - rect.bottom - margin;
        const spaceAbove = rect.top - margin;
        const openAbove = spaceBelow < popHeight + gap && spaceAbove > spaceBelow;

        let top = openAbove ? rect.top - popHeight - gap : rect.bottom + gap;
        top = Math.max(margin, Math.min(top, vh - popHeight - margin));

        let left = rect.left;
        if (left + width > vw - margin) {
            left = Math.max(margin, rect.right - width);
        }
        left = Math.max(margin, Math.min(left, vw - width - margin));

        popover.style.top = `${Math.round(top)}px`;
        popover.style.left = `${Math.round(left)}px`;
        popover.dataset.placement = openAbove ? "top" : "bottom";
    }

    function openPopover(trigger, popover, options = {}) {
        const wasSame = activeSession && activeSession.trigger === trigger;
        closeActive(false);
        if (wasSame) return null;

        const host = trigger.closest("dialog") || document.body;
        host.append(popover);
        trigger.setAttribute("aria-expanded", "true");

        const reposition = () => positionPopover(trigger, popover, options.width);
        reposition();
        requestAnimationFrame(reposition);

        const onPointerDown = event => {
            if (!trigger.isConnected) {
                closeActive(false);
                return;
            }
            if (popover.contains(event.target) || trigger.contains(event.target)) return;
            const fieldWrap = trigger.closest(".mp-control");
            if (fieldWrap && fieldWrap.contains(event.target)) return;
            closeActive(false);
        };

        const onKeyDown = event => {
            if (event.key === "Escape") {
                event.preventDefault();
                event.stopPropagation();
                closeActive(true);
            }
        };

        const onDialogCancel = event => {
            event.preventDefault();
            closeActive(true);
        };

        const onViewportChange = () => reposition();

        const observer = new MutationObserver(() => {
            if (!trigger.isConnected) closeActive(false);
        });
        observer.observe(document.body, {childList: true, subtree: true});

        document.addEventListener("pointerdown", onPointerDown, true);
        document.addEventListener("keydown", onKeyDown, true);
        if (host.tagName === "DIALOG") host.addEventListener("cancel", onDialogCancel);
        window.addEventListener("resize", onViewportChange);
        window.addEventListener("scroll", onViewportChange, true);

        const session = {
            trigger,
            popover,
            reposition,
            cleanup() {
                document.removeEventListener("pointerdown", onPointerDown, true);
                document.removeEventListener("keydown", onKeyDown, true);
                if (host.tagName === "DIALOG") host.removeEventListener("cancel", onDialogCancel);
                window.removeEventListener("resize", onViewportChange);
                window.removeEventListener("scroll", onViewportChange, true);
                observer.disconnect();
            },
        };
        activeSession = session;
        return session;
    }

    function bindLabelToTrigger(nativeEl, trigger) {
        if (!nativeEl.id) nativeEl.id = nextId("native");
        const scope = nativeEl.closest("form") || document;
        const label = scope.querySelector(`label[for="${CSS.escape(nativeEl.id)}"]`);
        if (label) {
            if (!label.id) label.id = nextId("label");
            trigger.setAttribute("aria-labelledby", `${label.id} ${trigger.id}`);
            if (label.dataset.mpLabelBound !== trigger.id) {
                label.dataset.mpLabelBound = trigger.id;
                label.addEventListener("click", event => {
                    if (!trigger.isConnected) return;
                    event.preventDefault();
                    trigger.focus();
                    trigger.click();
                });
            }
        }
    }

    function enhanceSelect(selectEl, options = {}) {
        if (!selectEl || selectEl.dataset.mpEnhanced === "select") {
            return selectEl?._mpApi || null;
        }
        selectEl.dataset.mpEnhanced = "select";
        const wrap = document.createElement("div");
        wrap.className = "mp-control mp-control-select" + (options.compact ? " mp-compact" : "");
        selectEl.parentNode.insertBefore(wrap, selectEl);
        wrap.append(selectEl);
        selectEl.classList.add("mp-native-hidden");
        selectEl.tabIndex = -1;
        selectEl.setAttribute("aria-hidden", "true");

        const trigger = document.createElement("button");
        trigger.type = "button";
        trigger.id = nextId("sel-btn");
        trigger.className = "mp-trigger mp-trigger-select" + (options.compact ? " mp-trigger-compact" : "");
        trigger.setAttribute("aria-haspopup", "listbox");
        trigger.setAttribute("aria-expanded", "false");
        wrap.append(trigger);

        function syncLabel() {
            const selected = selectEl.selectedOptions[0] || selectEl.options[0];
            const text = selected ? selected.textContent.trim() : (options.placeholder || "Pilih opsi");
            const isPlaceholder = !selected || (options.dimEmpty && selected.value === "");
            trigger.innerHTML = `<span class="mp-value${isPlaceholder ? " mp-placeholder" : ""}">${escapeHtml(text)}</span>${ICONS.chevron}`;
            trigger.setAttribute("aria-label", `${options.ariaPrefix || "Pilih opsi"}: ${text}`);
            trigger.disabled = selectEl.disabled;
        }

        function buildPopover() {
            const listId = nextId("listbox");
            const popover = document.createElement("div");
            popover.className = "mp-popover mp-popover-options";
            popover.setAttribute("role", "presentation");

            const list = document.createElement("div");
            list.id = listId;
            list.className = "mp-option-scroll";
            list.setAttribute("role", "listbox");

            const items = [...selectEl.options];
            items.forEach((opt, idx) => {
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "mp-option" + (opt.value === selectEl.value ? " is-selected" : "");
                btn.setAttribute("role", "option");
                btn.setAttribute("aria-selected", String(opt.value === selectEl.value));
                btn.dataset.value = opt.value;
                btn.dataset.index = String(idx);
                btn.innerHTML = `<span>${escapeHtml(opt.textContent.trim())}</span>${opt.value === selectEl.value ? ICONS.check : ""}`;
                btn.addEventListener("click", () => {
                    if (selectEl.value !== opt.value) {
                        selectEl.value = opt.value;
                        syncLabel();
                        dispatchChange(selectEl);
                    }
                    closeActive(true);
                });
                list.append(btn);
            });

            list.addEventListener("keydown", event => {
                const buttons = [...list.querySelectorAll(".mp-option")];
                const cur = buttons.indexOf(document.activeElement);
                if (event.key === "ArrowDown") {
                    event.preventDefault();
                    buttons[(cur + 1 + buttons.length) % buttons.length]?.focus();
                } else if (event.key === "ArrowUp") {
                    event.preventDefault();
                    buttons[(cur - 1 + buttons.length) % buttons.length]?.focus();
                } else if (event.key === "Home") {
                    event.preventDefault();
                    buttons[0]?.focus();
                } else if (event.key === "End") {
                    event.preventDefault();
                    buttons.at(-1)?.focus();
                }
            });

            popover.append(list);
            const width = options.popoverWidth || Math.max(trigger.getBoundingClientRect().width, 220);
            const session = openPopover(trigger, popover, {width});
            if (session) {
                trigger.setAttribute("aria-controls", listId);
                const selectedBtn = list.querySelector(".mp-option.is-selected") || list.querySelector(".mp-option");
                if (selectedBtn) {
                    selectedBtn.scrollIntoView({block: "nearest"});
                    selectedBtn.focus();
                }
            }
        }

        trigger.addEventListener("click", buildPopover);
        trigger.addEventListener("keydown", event => {
            if (event.key === "ArrowDown" || event.key === "ArrowUp") {
                event.preventDefault();
                buildPopover();
            }
        });
        selectEl.addEventListener("change", syncLabel);
        bindLabelToTrigger(selectEl, trigger);
        syncLabel();

        const api = {
            trigger,
            refresh: syncLabel,
            setOptions(pairs, selectedValue) {
                selectEl.innerHTML = pairs.map(([val, label]) =>
                    `<option value="${escapeHtml(val)}"${String(val) === String(selectedValue) ? " selected" : ""}>${escapeHtml(label)}</option>`
                ).join("");
                if (selectedValue !== undefined && selectedValue !== null) {
                    selectEl.value = String(selectedValue);
                }
                syncLabel();
            },
        };
        selectEl._mpApi = api;
        return api;
    }

    function enhanceDate(inputEl, options = {}) {
        if (!inputEl || inputEl.dataset.mpEnhanced === "date") {
            return inputEl?._mpApi || null;
        }
        inputEl.dataset.mpEnhanced = "date";
        const wrap = document.createElement("div");
        wrap.className = "mp-control mp-control-date";
        inputEl.parentNode.insertBefore(wrap, inputEl);
        wrap.append(inputEl);
        inputEl.classList.add("mp-native-hidden");
        inputEl.tabIndex = -1;
        inputEl.setAttribute("aria-hidden", "true");

        const trigger = document.createElement("button");
        trigger.type = "button";
        trigger.id = nextId("date-btn");
        trigger.className = "mp-trigger mp-trigger-date";
        trigger.setAttribute("aria-haspopup", "dialog");
        trigger.setAttribute("aria-expanded", "false");
        wrap.append(trigger);

        const placeholder = options.placeholder || "Pilih tanggal";

        function syncLabel() {
            const display = formatDisplayDate(inputEl.value);
            trigger.innerHTML = display
                ? `<span class="mp-value mp-tabular">${escapeHtml(display)}</span>${ICONS.calendar}`
                : `<span class="mp-value mp-placeholder">${escapeHtml(placeholder)}</span>${ICONS.calendar}`;
            trigger.setAttribute("aria-label", `${options.ariaLabel || "Pilih tanggal"}: ${display || placeholder}`);
            trigger.disabled = inputEl.disabled;
        }

        function openCalendar() {
            const todayIso = todayJakarta();
            const current = parseIsoDate(inputEl.value) || parseIsoDate(todayIso);
            let viewYear = current.year;
            let viewMonth = current.month;

            const dialogId = nextId("date-dlg");
            const popover = document.createElement("div");
            popover.id = dialogId;
            popover.className = "mp-popover mp-popover-date";
            popover.setAttribute("role", "dialog");
            popover.setAttribute("aria-modal", "false");
            popover.setAttribute("aria-label", "Pilih tanggal");

            function renderMonth(focusIso = null) {
                const selectedIso = inputEl.value;
                const firstOfMonth = new Date(Date.UTC(viewYear, viewMonth, 1, 12, 0, 0));
                const mondayOffset = (firstOfMonth.getUTCDay() + 6) % 7; // 0 = Senin .. 6 = Minggu

                const cells = [];
                for (let i = 0; i < 42; i++) {
                    const cellDayOffset = i - mondayOffset + 1;
                    const cellDate = new Date(Date.UTC(viewYear, viewMonth, cellDayOffset, 12, 0, 0));
                    const iso = toIsoDate(cellDate.getUTCFullYear(), cellDate.getUTCMonth(), cellDate.getUTCDate());
                    const outside = cellDate.getUTCMonth() !== viewMonth;
                    const isSelected = iso === selectedIso;
                    const isToday = iso === todayIso;
                    const classes = [
                        "mp-date-cell",
                        outside ? "is-outside" : "",
                        isSelected ? "is-selected" : "",
                        isToday && !isSelected ? "is-today" : "",
                    ].filter(Boolean).join(" ");
                    const ariaFull = `${cellDate.getUTCDate()} ${MONTHS[cellDate.getUTCMonth()]} ${cellDate.getUTCFullYear()}`;
                    cells.push(
                        `<button type="button" class="${classes}" data-iso="${iso}" aria-label="${escapeHtml(ariaFull)}" aria-pressed="${isSelected ? "true" : "false"}">${cellDate.getUTCDate()}</button>`
                    );
                }

                popover.innerHTML = `
                    <div class="mp-date-head">
                        <span class="mp-date-title">${MONTHS[viewMonth]} ${viewYear}</span>
                        <div class="mp-date-nav">
                            <button type="button" class="mp-picker-icon" data-month-nav="-1" aria-label="Bulan sebelumnya">${ICONS.prev}</button>
                            <button type="button" class="mp-picker-icon" data-month-nav="1" aria-label="Bulan berikutnya">${ICONS.next}</button>
                        </div>
                    </div>
                    <div class="mp-date-weekdays" aria-hidden="true">${WEEKDAYS.map(w => `<span>${w}</span>`).join("")}</div>
                    <div class="mp-date-grid">${cells.join("")}</div>
                    <div class="mp-date-footer">
                        <button type="button" class="mp-date-today" data-date-action="today">Hari ini</button>
                        <button type="button" class="mp-date-clear" data-date-action="clear">Hapus pilihan</button>
                    </div>`;

                popover.querySelectorAll("[data-month-nav]").forEach(btn => {
                    btn.addEventListener("click", () => {
                        const delta = Number(btn.dataset.monthNav);
                        const next = new Date(Date.UTC(viewYear, viewMonth + delta, 1, 12, 0, 0));
                        viewYear = next.getUTCFullYear();
                        viewMonth = next.getUTCMonth();
                        renderMonth();
                        popover.querySelector(`[data-month-nav="${delta}"]`)?.focus();
                    });
                });

                popover.querySelectorAll(".mp-date-cell").forEach(cell => {
                    cell.addEventListener("click", () => {
                        inputEl.value = cell.dataset.iso;
                        syncLabel();
                        dispatchChange(inputEl);
                        closeActive(true);
                    });
                });

                popover.querySelector('[data-date-action="today"]').addEventListener("click", () => {
                    inputEl.value = todayJakarta();
                    syncLabel();
                    dispatchChange(inputEl);
                    closeActive(true);
                });

                popover.querySelector('[data-date-action="clear"]').addEventListener("click", () => {
                    inputEl.value = "";
                    syncLabel();
                    dispatchChange(inputEl);
                    closeActive(true);
                });

                const grid = popover.querySelector(".mp-date-grid");
                grid.addEventListener("keydown", event => {
                    const activeCell = document.activeElement?.closest?.(".mp-date-cell");
                    if (!activeCell) return;
                    const stepMap = {ArrowRight: 1, ArrowLeft: -1, ArrowDown: 7, ArrowUp: -7};
                    if (event.key in stepMap) {
                        event.preventDefault();
                        const base = parseIsoDate(activeCell.dataset.iso);
                        const moved = new Date(Date.UTC(base.year, base.month, base.day + stepMap[event.key], 12, 0, 0));
                        viewYear = moved.getUTCFullYear();
                        viewMonth = moved.getUTCMonth();
                        renderMonth(toIsoDate(viewYear, viewMonth, moved.getUTCDate()));
                    } else if (event.key === "PageDown" || event.key === "PageUp") {
                        event.preventDefault();
                        const delta = event.key === "PageDown" ? 1 : -1;
                        const next = new Date(Date.UTC(viewYear, viewMonth + delta, 1, 12, 0, 0));
                        viewYear = next.getUTCFullYear();
                        viewMonth = next.getUTCMonth();
                        renderMonth(toIsoDate(viewYear, viewMonth, 1));
                    }
                });

                if (focusIso) {
                    popover.querySelector(`.mp-date-cell[data-iso="${focusIso}"]`)?.focus();
                }
            }

            renderMonth();
            const trigWidth = trigger.getBoundingClientRect().width;
            const session = openPopover(trigger, popover, {width: Math.max(314, Math.min(trigWidth, 356))});
            if (session) {
                trigger.setAttribute("aria-controls", dialogId);
                const focusTarget = popover.querySelector(".mp-date-cell.is-selected")
                    || popover.querySelector(".mp-date-cell.is-today")
                    || popover.querySelector(".mp-date-cell:not(.is-outside)");
                focusTarget?.focus();
            }
        }

        trigger.addEventListener("click", openCalendar);
        trigger.addEventListener("keydown", event => {
            if (event.key === "ArrowDown") {
                event.preventDefault();
                openCalendar();
            }
        });
        inputEl.addEventListener("change", syncLabel);
        bindLabelToTrigger(inputEl, trigger);
        syncLabel();

        const api = {
            trigger,
            refresh: syncLabel,
            setValue(iso) {
                inputEl.value = iso || "";
                syncLabel();
            },
        };
        inputEl._mpApi = api;
        return api;
    }

    function enhanceTime(inputEl, options = {}) {
        if (!inputEl || inputEl.dataset.mpEnhanced === "time") {
            return inputEl?._mpApi || null;
        }
        inputEl.dataset.mpEnhanced = "time";
        const wrap = document.createElement("div");
        wrap.className = "mp-control mp-control-time";
        inputEl.parentNode.insertBefore(wrap, inputEl);
        wrap.append(inputEl);
        inputEl.classList.add("mp-native-hidden");
        inputEl.tabIndex = -1;
        inputEl.setAttribute("aria-hidden", "true");

        const trigger = document.createElement("button");
        trigger.type = "button";
        trigger.id = nextId("time-btn");
        trigger.className = "mp-trigger mp-trigger-time";
        trigger.setAttribute("aria-haspopup", "dialog");
        trigger.setAttribute("aria-expanded", "false");
        wrap.append(trigger);

        const placeholder = options.placeholder || "Pilih waktu";

        function syncLabel() {
            const formatted = formatDisplayClock(inputEl.value);
            trigger.innerHTML = formatted
                ? `<span class="mp-value mp-time-value"><span class="mp-tabular">${escapeHtml(formatted)}</span><span class="mp-wib">WIB</span></span>${ICONS.clock}`
                : `<span class="mp-value mp-placeholder">${escapeHtml(placeholder)}</span>${ICONS.clock}`;
            trigger.setAttribute("aria-label", `${options.ariaLabel || "Pilih waktu"}: ${formatted ? formatted + " WIB" : placeholder}`);
            trigger.disabled = inputEl.disabled;
        }

        function openTimePopover() {
            const parsed = parseClock(inputEl.value);
            let selectedHour = parsed ? parsed.hour : "09";
            let selectedMinute = parsed ? parsed.minute : "00";

            const dialogId = nextId("time-dlg");
            const popover = document.createElement("div");
            popover.id = dialogId;
            popover.className = "mp-popover mp-popover-time";
            popover.setAttribute("role", "dialog");
            popover.setAttribute("aria-modal", "false");
            popover.setAttribute("aria-label", "Pilih waktu (WIB)");

            const minutesList = BASE_MINUTES.includes(selectedMinute)
                ? [...BASE_MINUTES]
                : [...BASE_MINUTES, selectedMinute].sort((a, b) => Number(a) - Number(b));

            const hoursHtml = Array.from({length: 24}, (_, h) => {
                const hh = String(h).padStart(2, "0");
                const active = parsed && hh === selectedHour;
                return `<button type="button" class="mp-time-choice${active ? " is-selected" : ""}" data-hour="${hh}" aria-pressed="${active ? "true" : "false"}">${hh}</button>`;
            }).join("");

            const minutesHtml = minutesList.map(mm => {
                const active = parsed && mm === selectedMinute;
                return `<button type="button" class="mp-time-choice${active ? " is-selected" : ""}" data-minute="${mm}" aria-pressed="${active ? "true" : "false"}">${mm}</button>`;
            }).join("");

            const presetsHtml = PRESETS.map(preset => {
                const display = preset.replace(":", ".");
                const active = parsed && parsed.value === preset;
                return `<button type="button" class="mp-time-preset${active ? " is-selected" : ""}" data-preset="${preset}" aria-pressed="${active ? "true" : "false"}">${display}</button>`;
            }).join("");

            popover.innerHTML = `
                <div class="mp-time-title">Pilih waktu (WIB)</div>
                <div class="mp-time-cols">
                    <div class="mp-time-col">
                        <div class="mp-time-col-head">Jam</div>
                        <div class="mp-time-scroll" data-scroll-hour role="group" aria-label="Pilih jam">${hoursHtml}</div>
                    </div>
                    <div class="mp-time-col">
                        <div class="mp-time-col-head">Menit</div>
                        <div class="mp-time-scroll" data-scroll-minute role="group" aria-label="Pilih menit">${minutesHtml}</div>
                    </div>
                </div>
                <div class="mp-time-presets-wrap">
                    <div class="mp-time-presets-head">Pilihan cepat</div>
                    <div class="mp-time-presets">${presetsHtml}</div>
                </div>
                <details class="mp-exact-time">
                    <summary>Masukkan menit tepat</summary>
                    <div class="mp-exact-row">
                        <input type="text" inputmode="numeric" class="mp-exact-input" value="${escapeHtml(parsed ? parsed.value : `${selectedHour}:${selectedMinute}`)}" placeholder="HH:mm" maxlength="5" aria-label="Waktu tepat format HH:mm">
                        <button type="button" class="mp-exact-apply">Terapkan</button>
                    </div>
                    <p class="mp-exact-err" role="alert"></p>
                </details>`;

            function updateHighlights() {
                const cur = `${selectedHour}:${selectedMinute}`;
                popover.querySelectorAll("[data-hour]").forEach(btn => {
                    const isSel = btn.dataset.hour === selectedHour;
                    btn.classList.toggle("is-selected", isSel);
                    btn.setAttribute("aria-pressed", String(isSel));
                });
                popover.querySelectorAll("[data-minute]").forEach(btn => {
                    const isSel = btn.dataset.minute === selectedMinute;
                    btn.classList.toggle("is-selected", isSel);
                    btn.setAttribute("aria-pressed", String(isSel));
                });
                popover.querySelectorAll("[data-preset]").forEach(btn => {
                    const isSel = btn.dataset.preset === cur;
                    btn.classList.toggle("is-selected", isSel);
                    btn.setAttribute("aria-pressed", String(isSel));
                });
                const exactInput = popover.querySelector(".mp-exact-input");
                if (exactInput) exactInput.value = cur;
            }

            function commit(hh, mm, closeAfter) {
                selectedHour = hh;
                selectedMinute = mm;
                inputEl.value = `${hh}:${mm}`;
                syncLabel();
                updateHighlights();
                dispatchChange(inputEl);
                if (closeAfter) closeActive(true);
            }

            popover.querySelectorAll("[data-hour]").forEach(btn => {
                btn.addEventListener("click", () => {
                    // Clicking hour keeps the current minute and leaves popover open
                    commit(btn.dataset.hour, selectedMinute, false);
                });
            });

            popover.querySelectorAll("[data-minute]").forEach(btn => {
                btn.addEventListener("click", () => {
                    commit(selectedHour, btn.dataset.minute, true);
                });
            });

            popover.querySelectorAll("[data-preset]").forEach(btn => {
                btn.addEventListener("click", () => {
                    const [hh, mm] = btn.dataset.preset.split(":");
                    commit(hh, mm, true);
                });
            });

            const exactDetails = popover.querySelector(".mp-exact-time");
            const exactInput = popover.querySelector(".mp-exact-input");
            const exactApply = popover.querySelector(".mp-exact-apply");
            const exactErr = popover.querySelector(".mp-exact-err");

            function applyExact() {
                const normalized = exactInput.value.trim().replace(".", ":");
                const valid = parseClock(normalized);
                if (!valid) {
                    exactErr.textContent = "Gunakan format HH:mm (00:00–23:59).";
                    return;
                }
                exactErr.textContent = "";
                commit(valid.hour, valid.minute, true);
            }

            exactApply.addEventListener("click", applyExact);
            exactInput.addEventListener("keydown", event => {
                if (event.key === "Enter") {
                    event.preventDefault();
                    applyExact();
                }
            });
            exactDetails.addEventListener("toggle", () => {
                if (activeSession) activeSession.reposition();
            });

            function bindColumnArrows(scrollEl) {
                scrollEl.addEventListener("keydown", event => {
                    const btns = [...scrollEl.querySelectorAll(".mp-time-choice")];
                    const idx = btns.indexOf(document.activeElement);
                    if (event.key === "ArrowDown") {
                        event.preventDefault();
                        const next = btns[(idx + 1 + btns.length) % btns.length];
                        next?.focus();
                        next?.scrollIntoView({block: "nearest"});
                    } else if (event.key === "ArrowUp") {
                        event.preventDefault();
                        const prev = btns[(idx - 1 + btns.length) % btns.length];
                        prev?.focus();
                        prev?.scrollIntoView({block: "nearest"});
                    }
                });
            }
            const hourScroll = popover.querySelector("[data-scroll-hour]");
            const minScroll = popover.querySelector("[data-scroll-minute]");
            bindColumnArrows(hourScroll);
            bindColumnArrows(minScroll);

            const trigWidth = trigger.getBoundingClientRect().width;
            const session = openPopover(trigger, popover, {width: Math.max(314, Math.min(trigWidth, 356))});
            if (session) {
                trigger.setAttribute("aria-controls", dialogId);
                requestAnimationFrame(() => {
                    const activeH = hourScroll.querySelector(".mp-time-choice.is-selected");
                    const activeM = minScroll.querySelector(".mp-time-choice.is-selected");
                    if (activeH) hourScroll.scrollTop = Math.max(0, activeH.offsetTop - hourScroll.clientHeight / 2 + activeH.clientHeight / 2);
                    if (activeM) minScroll.scrollTop = Math.max(0, activeM.offsetTop - minScroll.clientHeight / 2 + activeM.clientHeight / 2);
                    (activeH || hourScroll.querySelector(".mp-time-choice"))?.focus();
                });
            }
        }

        trigger.addEventListener("click", openTimePopover);
        trigger.addEventListener("keydown", event => {
            if (event.key === "ArrowDown") {
                event.preventDefault();
                openTimePopover();
            }
        });
        inputEl.addEventListener("change", syncLabel);
        bindLabelToTrigger(inputEl, trigger);
        syncLabel();

        const api = {
            trigger,
            refresh: syncLabel,
            setValue(clock) {
                inputEl.value = clock || "";
                syncLabel();
            },
        };
        inputEl._mpApi = api;
        return api;
    }

    return {
        enhanceSelect,
        enhanceDate,
        enhanceTime,
        closeActive,
        formatDisplayDate,
        formatDisplayClock,
        ICONS,
    };
})();
