function moveToLoginPage() {
    window.location.href = "/loginPJ.html";
}

const menuButton = document.getElementById("menuBtn");

if (menuButton) {
    const navigation = document.querySelector("header nav");
    navigation.id ||= "navigasi-utama";
    menuButton.setAttribute("aria-controls", navigation.id);

    function setNavigationOpen(open) {
        navigation.classList.toggle("open", open);
        menuButton.setAttribute("aria-expanded", String(open));
        menuButton.setAttribute("aria-label", open ? "Tutup navigasi" : "Buka navigasi");
    }

    setNavigationOpen(false);
    menuButton.addEventListener("click", () => {
        setNavigationOpen(!navigation.classList.contains("open"));
    });

    document.addEventListener("keydown", event => {
        if (event.key !== "Escape" || !navigation.classList.contains("open")) return;

        setNavigationOpen(false);
        menuButton.focus();
    });
}

document.querySelectorAll(".input").forEach(input => {
    const syncFocusState = () => {
        const isFocusedOrFilled = input === document.activeElement || input.value !== "";
        input.parentElement.classList.toggle("focus", isFocusedOrFilled);
    };

    input.addEventListener("focus", syncFocusState);
    input.addEventListener("blur", syncFocusState);
    syncFocusState();
});

const dashboardRoot = document.querySelector("#dashboardPJ, #dashboardAdmin");
const dashboardContent = document.getElementById("isiDashboard");
const dashboardRole = dashboardRoot?.id === "dashboardPJ" ? "PJ" : "ADMIN";

const pageTitles = {
    beranda: "Beranda",
    akun: "Akun Pengguna",
    matakuliah: "Mata Kuliah",
    dosen: "Dosen",
    fasilitas: "Daftar Fasilitas",
    penugasan: "Daftar Penugasan PJ",
    identitas: "Identitas & Akses",
    jadwal: "Jadwal & Pola Kelas",
    konfirmasi: "Konfirmasi & Pelepasan",
    monitor: "Monitoring Pertemuan",
    kalender: "Kalender Ruangan",
    "detail-ruang": "Detail Ruangan",
    cari: "Cari Ruang & Lab",
    ajukan: "Ajukan Peminjaman",
    pengajuan: "Pengajuan Saya",
    antrean: "Pengajuan & Riwayat",
    lapor: "Laporan Ketidaksesuaian",
    laporan: "Laporan Ketidaksesuaian",
    operasional: "Operasional Ruang",
    aktivitas: "Riwayat Aktivitas",
    password: "Ganti Password",
};

const pagesByRole = {
    ADMIN: [
        "beranda", "akun", "matakuliah", "dosen", "fasilitas", "penugasan", "jadwal",
        "monitor", "kalender", "detail-ruang", "antrean", "laporan", "operasional", "aktivitas", "password",
    ],
    PJ: [
        "beranda", "identitas", "konfirmasi", "cari", "kalender", "detail-ruang",
        "ajukan", "pengajuan", "lapor", "password",
    ],
};

function buildDashboardUrl(page, params = {}) {
    const base = dashboardRole === "ADMIN" ? "/dashboardAdmin.html" : "/dashboardPJ.html";
    const search = new URLSearchParams();
    for (const [key, value] of Object.entries(params || {})) {
        if (value !== "" && value !== null && value !== undefined) {
            search.set(key, String(value));
        }
    }
    const qs = search.toString();
    return `${base}${qs ? "?" + qs : ""}#${page}`;
}

function navigateDashboard(page, params = {}, options = {}) {
    const targetUrl = buildDashboardUrl(page, params);
    const currentFull = location.pathname + location.search + location.hash;
    if (options.replace) {
        history.replaceState({page, params}, "", targetUrl);
    } else if (targetUrl !== currentFull) {
        history.pushState({page, params}, "", targetUrl);
    }
    if (options.render !== false) {
        tampilkanHalaman();
    }
}

window.MatraDashboard = dashboardRoot ? {
    role: dashboardRole,
    basePath: dashboardRole === "ADMIN" ? "/dashboardAdmin.html" : "/dashboardPJ.html",
    url: buildDashboardUrl,
    navigate: navigateDashboard,
    render: () => tampilkanHalaman(),
} : null;

function syncSidebar() {
    if (!dashboardRoot) return;
    const isMobile = innerWidth <= 850;
    const sidebar = dashboardRoot.querySelector("aside");
    const contentWrap = dashboardRoot.querySelector(".dash-isi");
    const mobileMenuButton = document.getElementById("tombolSidebarMobile");
    const sidebarButton = document.getElementById("tombolSidebar");
    const tirai = document.getElementById("tirai");

    if (!isMobile && dashboardRoot.classList.contains("buka")) {
        dashboardRoot.classList.remove("buka");
    }

    const isMobileOpen = isMobile && dashboardRoot.classList.contains("buka");
    const isCollapsed = !isMobile && dashboardRoot.classList.contains("ciut");

    sidebar.inert = isMobile && !isMobileOpen;
    contentWrap.inert = isMobileOpen;

    if (tirai) {
        tirai.hidden = !isMobileOpen;
    }
    if (mobileMenuButton) {
        mobileMenuButton.setAttribute("aria-expanded", String(isMobileOpen));
        mobileMenuButton.setAttribute("aria-label", isMobileOpen ? "Tutup sidebar" : "Buka sidebar");
    }
    if (sidebarButton) {
        sidebarButton.setAttribute("aria-expanded", String(isMobile ? isMobileOpen : !isCollapsed));
        sidebarButton.setAttribute(
            "aria-label",
            isMobile
                ? (isMobileOpen ? "Tutup sidebar" : "Buka sidebar")
                : (isCollapsed ? "Perluas sidebar" : "Ciutkan sidebar"),
        );
    }
}

function tampilkanHalaman() {
    if (!dashboardContent || !MatraAuth.user) return;

    const pageRole = MatraAuth.user.role;
    const allowedPages = pagesByRole[pageRole === "ADMIN" ? "ADMIN" : "PJ"];
    let page = location.hash.slice(1) || "beranda";

    if (!allowedPages.includes(page)) page = "beranda";

    const params = new URLSearchParams(location.search);
    const navPage = page === "detail-ruang"
        ? (params.get("asal") === "cari" && pageRole === "PJ" ? "cari" : "kalender")
        : page;

    document.querySelectorAll(".dash-submenu").forEach(submenu => {
        const activeLink = submenu.querySelector(`a[href="#${navPage}"]`);
        const parentButton = document.querySelector(`[aria-controls="${submenu.id}"]`);

        submenu.querySelectorAll("a").forEach(link => {
            const isActive = link === activeLink;
            link.classList.toggle("aktif", isActive);

            if (isActive) link.setAttribute("aria-current", "page");
            else link.removeAttribute("aria-current");
        });

        if (activeLink) {
            submenu.hidden = false;
            parentButton.setAttribute("aria-expanded", "true");
        }

        parentButton.classList.toggle("aktif", Boolean(activeLink));
    });

    const headerCalendar = document.querySelector(".dash-tombol-kalender");
    if (headerCalendar) {
        headerCalendar.classList.toggle("aktif", page === "kalender");
        if (page === "kalender") headerCalendar.setAttribute("aria-current", "page");
        else headerCalendar.removeAttribute("aria-current");
    }

    document.title = `MATRA - ${pageTitles[page] || "Dashboard"}`;

    dashboardContent.innerHTML = `<h1 class="dash-judul-subhalaman">${pageTitles[page]}</h1>`
        + `<p class="dash-keterangan-halaman">Data terhubung ke server MATRA. Waktu ditampilkan dalam WIB.</p>`;

    if (MatraMaster.handles(page, pageRole)) MatraMaster.render(dashboardContent, page);
    else MatraWorkflow.render(dashboardContent, page);

    dashboardRoot.classList.remove("buka");
    syncSidebar();
}

async function periksaSesiDashboard(background = false) {
    const previousUser = MatraAuth.user;

    if (!background) {
        dashboardContent.setAttribute("aria-busy", "true");
        dashboardContent.innerHTML = '<p role="status">Memeriksa sesi...</p>';
    }

    try {
        const user = await MatraAuth.currentUser();

        if (!user) {
            location.replace(dashboardRole === "ADMIN" ? "/loginAdmin.html" : "/loginPJ.html");
            return;
        }

        if (user.role !== dashboardRole) {
            location.replace(MatraAuth.dashboardUrl(user.role));
            return;
        }

        document.querySelector(".dash-portal-nama").textContent = user.name;
        dashboardContent.querySelector("[data-session-error]")?.remove();

        if (background && previousUser?.id === user.id) return;

        const dialog = document.getElementById("dialogDashboard");
        if (dialog.open) dialog.close();
        tampilkanHalaman();
    } catch (error) {
        if (!background) {
            dashboardContent.innerHTML = '<p role="alert" data-session-error></p>'
                + '<button type="button" class="dash-tombol-utama" onclick="periksaSesiDashboard()">Coba lagi</button>';
        }

        let message = dashboardContent.querySelector("[data-session-error]");
        if (!message) {
            message = document.createElement("p");
            message.dataset.sessionError = "";
            message.setAttribute("role", "alert");
            dashboardContent.prepend(message);
        }

        message.textContent = error.message;
    } finally {
        dashboardContent.setAttribute("aria-busy", "false");
    }
}

async function keluarDashboard() {
    const buttons = document.querySelectorAll('[onclick="keluarDashboard()"]');
    buttons.forEach(button => {
        button.disabled = true;
    });

    try {
        await MatraAuth.logout();
        location.replace(dashboardRole === "ADMIN" ? "/loginAdmin.html" : "/loginPJ.html");
    } catch (error) {
        let message = document.querySelector("[data-session-error]");

        if (!message) {
            message = document.createElement("p");
            message.dataset.sessionError = "";
            message.setAttribute("role", "alert");
            dashboardContent.prepend(message);
        }

        message.textContent = error.message;
        buttons.forEach(button => {
            button.disabled = false;
        });
    }
}

if (dashboardRoot) {
    const mobileMenuButton = document.getElementById("tombolSidebarMobile");
    const sidebar = dashboardRoot.querySelector("aside");
    const sidebarButton = document.getElementById("tombolSidebar");

    sidebar.id = "sidebarDashboard";
    mobileMenuButton.setAttribute("aria-controls", sidebar.id);
    sidebarButton.setAttribute("aria-controls", sidebar.id);

    const toggleSidebar = () => {
        if (innerWidth <= 850) {
            const isOpen = dashboardRoot.classList.toggle("buka");
            syncSidebar();
            (isOpen ? sidebarButton : mobileMenuButton).focus();
        } else {
            dashboardRoot.classList.toggle("ciut");
            syncSidebar();
        }
    };

    sidebarButton.addEventListener("click", toggleSidebar);
    mobileMenuButton.addEventListener("click", toggleSidebar);
    document.getElementById("tirai").onclick = () => {
        dashboardRoot.classList.remove("buka");
        syncSidebar();
        mobileMenuButton.focus();
    };

    document.addEventListener("keydown", event => {
        if (!dashboardRoot.classList.contains("buka")) return;

        if (event.key === "Escape") {
            dashboardRoot.classList.remove("buka");
            syncSidebar();
            mobileMenuButton.focus();
        }

        if (event.key === "Tab") {
            const controls = [...sidebar.querySelectorAll("button,a[href]")]
                .filter(element => element.offsetParent && !element.disabled);
            const first = controls[0];
            const last = controls.at(-1);

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    window.addEventListener("resize", syncSidebar);
    syncSidebar();

    document.querySelectorAll(".dash-menu-induk").forEach(button => {
        button.onclick = () => {
            const submenu = document.getElementById(button.getAttribute("aria-controls"));
            if (!submenu) return;

            if (innerWidth > 850 && dashboardRoot.classList.contains("ciut")) {
                dashboardRoot.classList.remove("ciut");
                document.querySelectorAll(".dash-submenu").forEach(other => {
                    const isTarget = other === submenu;
                    other.hidden = !isTarget;
                    const otherBtn = document.querySelector(`[aria-controls="${other.id}"]`);
                    if (otherBtn) otherBtn.setAttribute("aria-expanded", String(isTarget));
                });
                syncSidebar();
                const firstLink = submenu.querySelector("a[href]");
                if (firstLink) firstLink.focus();
                return;
            }

            submenu.hidden = !submenu.hidden;
            button.setAttribute("aria-expanded", String(!submenu.hidden));
        };
    });

    // Intercept internal dashboard links so same-hash query changes re-render without full reload
    // and sidebar/header shortcuts clean stale query parameters.
    dashboardRoot.addEventListener("click", event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest("a[href]");
        if (!link || link.target === "_blank" || link.hasAttribute("download")) return;

        let target;
        try {
            target = new URL(link.getAttribute("href"), location.href);
        } catch {
            return;
        }
        if (target.origin !== location.origin || target.pathname !== location.pathname || !target.hash) return;

        const targetPage = target.hash.slice(1);
        const allowedPages = pagesByRole[dashboardRole];
        if (!allowedPages.includes(targetPage)) return;

        event.preventDefault();
        const isPlainHash = link.getAttribute("href").startsWith("#");
        const nextUrl = isPlainHash
            ? `${location.pathname}#${targetPage}`
            : `${target.pathname}${target.search}${target.hash}`;

        if (nextUrl !== location.pathname + location.search + location.hash) {
            history.pushState({page: targetPage}, "", nextUrl);
        }
        tampilkanHalaman();
    });

    periksaSesiDashboard();
    window.addEventListener("hashchange", tampilkanHalaman);
    window.addEventListener("popstate", tampilkanHalaman);
    window.addEventListener("pageshow", event => {
        if (event.persisted) periksaSesiDashboard();
    });
    document.addEventListener("visibilitychange", () => {
        if (!document.hidden) periksaSesiDashboard(true);
    });
    window.addEventListener("matra-session-expired", () => {
        location.replace(dashboardRole === "ADMIN" ? "/loginAdmin.html" : "/loginPJ.html");
    });
}
