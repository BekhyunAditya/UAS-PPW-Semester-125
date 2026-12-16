import type { Metadata } from "next";
import Link from "next/link";
import { connection } from "next/server";
import { Suspense } from "react";
import { ArrowLeft, Pin, Settings2 } from "lucide-react";

import { NavbarAplikasi } from "@/components/features/navigasi/navbar-aplikasi";
import { PapanPoster } from "@/components/features/poster/papan-poster";
import { Footer } from "@/components/shared/footer";
import { MemuatKlass } from "@/components/shared/memuat-klass";
import { Navbar } from "@/components/shared/navbar";
import { listPosters } from "@/server/controllers/poster";
import { getMySession } from "@/server/controllers/session";
import type { PosterDto } from "@/types/api/poster";

export const metadata: Metadata = {
  title: "Papan Poster",
  description:
    "Moodboard dan pusat perhatian Klass berisi seluruh poster aktif terbaru — pengumuman acara, info kampus, dan kabar komunitas.",
};

const navigasiPublik = [
  { label: "Beranda", href: "/" },
  { label: "Poster", href: "/poster", aktif: true },
  { label: "Kelas", href: "/classes" },
];

const tautanFooter = [
  { label: "Beranda", href: "/" },
  { label: "Poster", href: "/poster" },
  { label: "Kelas", href: "/classes" },
  { label: "Masuk", href: "/login" },
];

/**
 * Halaman publik Papan Poster (`/poster`).
 *
 * Dapat diakses baik oleh pengunjung maupun pengguna yang sudah masuk.
 * Menampilkan seluruh poster aktif dari database dalam bentuk moodboard /
 * attention centre interaktif.
 */
export default function HalamanPoster() {
  return (
    <>
      <Suspense
        fallback={
          <Navbar merek="Klass" item={navigasiPublik} aksi={{ label: "Masuk", href: "/login" }} />
        }
      >
        <NavbarPoster />
      </Suspense>

      <main className="ds-kolom halaman-poster">
        <div className="container">
          <Suspense
            fallback={
              <MemuatKlass
                padat
                label="Menyiapkan papan poster…"
                catatan="Mengumpulkan seluruh poster aktif terbaru."
              />
            }
          >
            <IsiHalamanPoster />
          </Suspense>
        </div>
      </main>

      <Footer
        className="landing-footer"
        tagline="Satu tempat rapi untuk materi, jadwal, dan tugas kelas yang dikelola bersama."
        tautan={tautanFooter}
        hakCipta="© 2026 Klass · Komunitas Kelas"
        lencana="Paper & Folder Edition"
      />
    </>
  );
}

async function NavbarPoster() {
  const pengguna = await getMySession();

  if (pengguna) {
    return (
      <NavbarAplikasi
        aktif="poster"
        isSuperadmin={pengguna.isSuperadmin}
        pengguna={{ name: pengguna.name, image: pengguna.image }}
      />
    );
  }

  return <Navbar merek="Klass" item={navigasiPublik} aksi={{ label: "Masuk", href: "/login" }} />;
}

async function IsiHalamanPoster() {
  await connection();

  const [pengguna, hasilPoster] = await Promise.all([
    getMySession(),
    listPosters(new URLSearchParams({ status: "active", limit: "100" })).catch(() => ({
      items: [] as PosterDto[],
      meta: { page: 1, limit: 100, total: 0 },
    })),
  ]);

  return (
    <>
      <header className="halaman-poster__kepala">
        <div>
          <p className="halaman-poster__eyebrow">
            <Pin size={12} strokeWidth={2.4} aria-hidden="true" />
            Attention Centre · Papan Mading Klass
          </p>
          <h1 className="halaman-poster__judul">Papan Poster</h1>
          <p className="halaman-poster__sub">
            Semua poster pengumuman, agenda, dan info terbaru yang ditempel pengurus Klass tampil di
            satu papan. Klik poster mana saja untuk melihat ukuran penuh.
          </p>
        </div>

        <div className="halaman-poster__aksi">
          <Link href={pengguna ? "/dashboard" : "/"} className="btn btn--secondary btn--sm">
            <ArrowLeft size={14} aria-hidden="true" />
            {pengguna
              ? pengguna.isSuperadmin
                ? "Kembali ke Loket"
                : "Kembali ke Meja"
              : "Beranda"}
          </Link>

          {pengguna?.isSuperadmin ? (
            <Link href="/dashboard" className="btn btn--primary btn--sm">
              <Settings2 size={14} aria-hidden="true" />
              Kelola poster di Loket
            </Link>
          ) : null}
        </div>
      </header>

      <PapanPoster poster={hasilPoster.items} totalAktif={hasilPoster.meta.total} mode="halaman" />
    </>
  );
}
