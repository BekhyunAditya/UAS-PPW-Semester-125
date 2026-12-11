const BOOKS = [
  {
    id: 1,
    img: "laskar-pelangi.jpg",
    col: ["#0f5c5c", "#3a9a86"],
    t: "Laskar Pelangi",
    a: "Andrea Hirata",
    c: "Fiksi",
    p: "Bentang Pustaka",
    y: 2005,
    g: "Novel",
    s: 5,
    d: "Kisah persahabatan dan semangat belajar anak-anak Belitung.",
  },
  {
    id: 2,
    img: "bumi-manusia.jpg",
    col: ["#8a2f1a", "#d6512a"],
    t: "Bumi Manusia",
    a: "Pramoedya A. Toer",
    c: "Sejarah",
    p: "Hasta Mitra",
    y: 1980,
    g: "Novel sejarah",
    s: 3,
    d: "Kisah Minke di masa kolonial Hindia Belanda.",
  },
  {
    id: 3,
    img: "filosofi-teras.jpg",
    col: ["#b97d0a", "#e8a61f"],
    t: "Filosofi Teras",
    a: "Henry Manampiring",
    c: "Pengembangan diri",
    p: "Kompas",
    y: 2018,
    g: "Filsafat populer",
    s: 7,
    d: "Pengantar Stoisisme untuk kehidupan modern.",
  },
  {
    id: 4,
    img: "negeri-5-menara.jpg",
    col: ["#1c4f7a", "#3b8fc4"],
    t: "Negeri 5 Menara",
    a: "Ahmad Fuadi",
    c: "Fiksi",
    p: "Gramedia",
    y: 2009,
    g: "Novel",
    s: 4,
    d: "Enam santri dengan mimpi besar.",
  },
  {
    id: 5,
    img: "sapiens.jpg",
    col: ["#5a2e5e", "#b2528f"],
    t: "Sapiens",
    a: "Yuval Noah Harari",
    c: "Sejarah",
    p: "KPG",
    y: 2017,
    g: "Non-fiksi",
    s: 0,
    d: "Sejarah singkat umat manusia.",
  },
  {
    id: 6,
    img: "dasar-pemrograman-web.jpg",
    col: ["#2f6b34", "#7fb36f"],
    t: "Dasar Pemrograman Web",
    a: "Kristianto Haryodi",
    c: "Pendidikan",
    p: "Informatika",
    y: 2022,
    g: "Buku teks",
    s: 6,
    d: "Dasar HTML, CSS, JS, dan PHP.",
  },
];
const $ = (s, r = document) => r.querySelector(s),
  $$ = (s, r = document) => [...r.querySelectorAll(s)];
const store = {
  get: () => JSON.parse(sessionStorage.getItem("pn_user") || "null"),
  set: (u) => sessionStorage.setItem("pn_user", JSON.stringify(u)),
  clear: () => sessionStorage.removeItem("pn_user"),
};
const HOME = {
  anggota: "beranda.html",
  petugas: "dashboard-petugas.html",
  admin: "dashboard-petugas.html",
};
function toast(m) {
  let t = $("#toast");
  if (!t) {
    t = document.createElement("div");
    t.id = "toast";
    document.body.append(t);
  }
  t.textContent = m;
  t.style.display = "block";
  clearTimeout(t._x);
  t._x = setTimeout(() => (t.style.display = "none"), 2600);
}
function flash(m, to) {
  sessionStorage.setItem("pn_flash", m);
  if (to) location.href = to;
}
const cover = (b, x = "") =>
  `<div class="cover ${b.img ? "has-img" : ""} ${x}" style="--c1:${b.col[0]};--c2:${b.col[1]}">${b.img ? `<img src="assets/img/books/${b.img}" alt="Sampul ${b.t}" onerror="this.parentNode.classList.remove('has-img');this.remove()">` : ""}<span>${b.t}</span><small>${b.a}</small></div>`;
const avail = (b) =>
  b.s > 0
    ? '<span class="badge b-ok">Tersedia</span>'
    : '<span class="badge b-bad">Habis</span>';
const card = (b) =>
  `<div class="card">${cover(b)}<h3>${b.t}</h3><div class="sub">${b.a}</div>${avail(b)} <a href="detail.html?id=${b.id}">Lihat detail →</a></div>`;
const BADGE = {
  Aktif: "b-ok",
  Lunas: "b-ok",
  Menunggu: "b-wait",
  Dikembalikan: "b-done",
  "Belum lunas": "b-bad",
};
function badges() {
  $$("td").forEach((td) => {
    const t = td.textContent.trim();
    if (!td.children.length && BADGE[t])
      td.innerHTML = `<span class="badge ${BADGE[t]}">${t}</span>`;
  });
}
function guard() {
  const need = document.body.dataset.access,
    u = store.get();
  if (!need) return;
  if (!u) {
    location.href = "masuk.html";
    return;
  }
  if (
    (need === "member" && u.role !== "anggota") ||
    (need === "staff" && u.role === "anggota")
  ) {
    location.href = HOME[u.role];
  }
  const r = $("#role");
  if (r) r.textContent = u.role.toUpperCase();
  $$("[data-admin]").forEach((e) => {
    if (u.role !== "admin") e.remove();
  });
  $$("[data-petugas]").forEach((e) => {
    if (u.role === "admin") e.remove();
  });
  $$("[data-name]").forEach((e) => (e.textContent = u.name));
}
function init() {
  guard();
  badges();
  const ft = document.createElement("footer");
  ft.textContent = "Perpustakaan Nusantara · Proyek PPW";
  document.body.append(ft);
  const f = sessionStorage.getItem("pn_flash");
  if (f) {
    toast(f);
    sessionStorage.removeItem("pn_flash");
  }
  $$("[data-logout]").forEach(
    (a) =>
      (a.onclick = (e) => {
        e.preventDefault();
        store.clear();
        location.href = "masuk.html";
      }),
  );
  // login
  const fl = $("#formLogin");
  if (fl)
    fl.onsubmit = (e) => {
      e.preventDefault();
      const em = $("#email").value.trim(),
        pw = $("#pw").value,
        m = $("#msg");
      if (!/^\S+@\S+\.\S+$/.test(em) || pw.length < 4) {
        m.textContent = "Email atau kata sandi tidak sesuai.";
        return;
      }
      const role = em.startsWith("admin")
        ? "admin"
        : em.startsWith("petugas")
          ? "petugas"
          : "anggota";
      store.set({
        email: em,
        role,
        name:
          role === "anggota" ? "Rani" : role === "admin" ? "Admin" : "Petugas",
      });
      location.href = HOME[role];
    };
  // register
  const fd = $("#formDaftar");
  if (fd)
    fd.onsubmit = (e) => {
      e.preventDefault();
      const m = $("#msg"),
        v = (id) => $("#" + id).value.trim();
      if (["nama", "email", "telp", "alamat", "pw", "pw2"].some((i) => !v(i)))
        return (m.textContent = "Semua data wajib diisi.");
      if (!/^\S+@\S+\.\S+$/.test(v("email")))
        return (m.textContent = "Format email tidak benar.");
      if (v("pw") !== v("pw2"))
        return (m.textContent = "Kedua kata sandi harus sama.");
      flash("Pendaftaran berhasil. Silakan masuk.", "masuk.html");
    };
  // catalog
  const g = $("[data-books]");
  if (g) {
    const lim = +g.dataset.books || 99;
    let cat = "Semua kategori",
      q = "";
    const draw = () => {
      const l = BOOKS.filter(
        (b) =>
          (cat === "Semua kategori" || b.c === cat) &&
          (b.t + b.a).toLowerCase().includes(q),
      ).slice(0, lim);
      g.innerHTML = l.length
        ? l.map(card).join("")
        : "<p>Hasil kosong. Ubah kata kunci atau reset filter.</p>";
      const c = $("#count");
      if (c)
        c.textContent = `Menampilkan ${l.length} dari ${BOOKS.length} buku • ${cat}`;
    };
    $$("[data-cat]").forEach(
      (b) =>
        (b.onclick = () => {
          cat = b.dataset.cat;
          $$("[data-cat]").forEach((x) => x.classList.toggle("on", x === b));
          draw();
        }),
    );
    const s = $("#q");
    if (s) {
      $("#cari").onclick = () => {
        q = s.value.toLowerCase();
        draw();
      };
      s.onkeyup = (e) => {
        if (e.key === "Enter") $("#cari").click();
      };
      $("#reset").onclick = () => {
        s.value = "";
        q = "";
        cat = "Semua kategori";
        $$("[data-cat]").forEach((x, i) => x.classList.toggle("on", !i));
        draw();
      };
    }
    draw();
  }
  // detail
  const dt = $("#detail");
  if (dt) {
    const b =
      BOOKS.find(
        (x) => x.id == new URLSearchParams(location.search).get("id"),
      ) || BOOKS[0];
    dt.innerHTML = `<p class="sub"><a href="katalog.html">Katalog buku</a> / ${b.c} / ${b.t}</p><div class="grid g2">${cover(b, "big")}<div><h1>${b.t}</h1><p>${b.a}</p><p>${avail(b)} ${b.s > 0 ? b.s + " eksemplar" : ""}</p><p>Kategori: ${b.c}<br>Penerbit: ${b.p}<br>Tahun terbit: ${b.y}<br>Genre: ${b.g}</p></div></div><h2>Tentang buku</h2><p>${b.d}<br>Pilih pinjam untuk meninjau pengajuan sebelum dikirim ke petugas.</p><div class="row"><a class="btn o" href="katalog.html">Kembali</a><button class="btn" ${b.s ? "" : "disabled"} onclick="location.href='konfirmasi.html?id=${b.id}'">Pinjam buku →</button></div>`;
  }
  const kb = $("#bukuPilih");
  if (kb) {
    const b =
      BOOKS.find(
        (x) => x.id == new URLSearchParams(location.search).get("id"),
      ) || BOOKS[0];
    kb.textContent = b.t + " · " + b.a;
    $("#back").href = "detail.html?id=" + b.id;
  }
  const aj = $("#ajukan");
  if (aj)
    aj.onclick = () =>
      flash(
        "Pengajuan terkirim. Menunggu persetujuan petugas.",
        "peminjaman.html",
      );
  // loan tabs
  $$("[data-filter]").forEach(
    (b) =>
      (b.onclick = () => {
        $$("[data-filter]").forEach((x) => x.classList.toggle("on", x === b));
        $$("[data-status]").forEach(
          (r) =>
            (r.hidden =
              b.dataset.filter !== "all" &&
              r.dataset.status !== b.dataset.filter),
        );
      }),
  );
  // generic actions
  $$("[data-toast]").forEach(
    (b) =>
      (b.onclick = (e) => {
        e.preventDefault();
        toast(b.dataset.toast);
      }),
  );
  $$("[data-confirm]").forEach(
    (b) =>
      (b.onclick = (e) => {
        e.preventDefault();
        if (confirm(b.dataset.confirm)) {
          const r = b.closest("tr");
          if (r) r.remove();
          toast("Berhasil dihapus.");
        }
      }),
  );
  $$("[data-go]").forEach(
    (b) => (b.onclick = () => flash(b.dataset.msg, b.dataset.go)),
  );
  $$("form[data-demo]").forEach(
    (f) =>
      (f.onsubmit = (e) => {
        e.preventDefault();
        toast(f.dataset.demo);
      }),
  );
}
document.addEventListener("DOMContentLoaded", init);
