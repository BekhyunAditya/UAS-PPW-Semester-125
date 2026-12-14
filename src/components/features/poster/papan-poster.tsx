"use client";

import Link from "next/link";
import { useCallback, useEffect, useMemo, useState } from "react";
import {
  ArrowUpRight,
  ChevronLeft,
  ChevronRight,
  LayoutGrid,
  Pin,
  Search,
  Sparkles,
  X,
  ZoomIn,
} from "lucide-react";

import { TombolKertas } from "@/components/shared/tombol-kertas";
import { cn } from "@/lib/utils";
import type { PosterDto } from "@/types/api/poster";

type ModePapan = "landing" | "halaman";
type TataLetak = "moodboard" | "grid";

type GayaTempel = "selotip-kuning" | "pin-merah" | "selotip-merahmuda" | "pin-biru" | "pin-hijau";

const POLA_TEMPEL: GayaTempel[] = [
  "selotip-kuning",
  "pin-merah",
  "selotip-merahmuda",
  "pin-biru",
  "selotip-kuning",
  "pin-hijau",
];

function formatTanggalPoster(iso: string): string {
  const tanggal = new Date(iso);
  if (Number.isNaN(tanggal.getTime())) return "";
  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
    timeZone: "Asia/Jakarta",
  }).format(tanggal);
}

/**
 * Papan Poster (Moodboard / Attention Centre).
 *
 * Menampilkan seluruh poster aktif secara visual di atas papan mading bergaya
 * kertas & pin/selotip, lengkap dengan lightbox resolusi penuh + navigasi
 * tombol panah keyboard.
 *
 * - `mode="landing"`: ringkas untuk beranda, disertai tautan ke `/poster`.
 * - `mode="halaman"`: penuh untuk `/poster`, dilengkapi pencarian & ganti tata letak.
 */
export function PapanPoster({
  poster,
  totalAktif,
  mode = "landing",
}: {
  poster: PosterDto[];
  totalAktif?: number;
  mode?: ModePapan;
}) {
  const [kueri, setKueri] = useState("");
  const [tataLetak, setTataLetak] = useState<TataLetak>("moodboard");
  const [indeksAktif, setIndeksAktif] = useState<number | null>(null);

  const jumlahTotal = totalAktif ?? poster.length;

  const posterTampil = useMemo(() => {
    if (mode !== "halaman") return poster;
    const kata = kueri.trim().toLowerCase();
    if (!kata) return poster;
    return poster.filter((item) => item.title.toLowerCase().includes(kata));
  }, [mode, poster, kueri]);

  const posterTerpilih =
    indeksAktif !== null && indeksAktif >= 0 && indeksAktif < posterTampil.length
      ? posterTampil[indeksAktif]
      : null;

  const tutupLightbox = useCallback(() => setIndeksAktif(null), []);

  const geserLightbox = useCallback(
    (arah: -1 | 1) => {
      setIndeksAktif((sebelum) => {
        if (sebelum === null || posterTampil.length <= 1) return sebelum;
        return (sebelum + arah + posterTampil.length) % posterTampil.length;
      });
    },
    [posterTampil.length],
  );

  useEffect(() => {
    if (!posterTerpilih) return;

    function saatTombol(e: KeyboardEvent) {
      if (e.key === "Escape") tutupLightbox();
      else if (e.key === "ArrowLeft") geserLightbox(-1);
      else if (e.key === "ArrowRight") geserLightbox(1);
    }

    const overflowAsli = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    window.addEventListener("keydown", saatTombol);

    return () => {
      document.body.style.overflow = overflowAsli;
      window.removeEventListener("keydown", saatTombol);
    };
  }, [posterTerpilih, tutupLightbox, geserLightbox]);

  const adalahMoodboard = mode === "landing" || tataLetak === "moodboard";

  return (
    <div className={cn("papan-poster-wrap", mode === "halaman" && "papan-poster-wrap--halaman")}>
      {mode === "halaman" && poster.length > 0 ? (
        <div className="papan-poster__kontrol" role="region" aria-label="Kontrol papan poster">
          <label className="papan-poster__cari">
            <Search size={15} aria-hidden="true" />
            <input
              type="search"
              value={kueri}
              onChange={(e) => {
                setKueri(e.target.value);
                setIndeksAktif(null);
              }}
              placeholder="Cari judul poster di papan…"
              aria-label="Cari judul poster"
            />
          </label>

          <div className="papan-poster__tampilan" role="group" aria-label="Tata letak poster">
            <button
              type="button"
              className={cn("papan-poster__mode-btn", tataLetak === "moodboard" && "is-active")}
              aria-pressed={tataLetak === "moodboard"}
              onClick={() => setTataLetak("moodboard")}
            >
              <Pin size={14} aria-hidden="true" />
              Moodboard
            </button>
            <button
              type="button"
              className={cn("papan-poster__mode-btn", tataLetak === "grid" && "is-active")}
              aria-pressed={tataLetak === "grid"}
              onClick={() => setTataLetak("grid")}
            >
              <LayoutGrid size={14} aria-hidden="true" />
              Grid rapi
            </button>
          </div>
        </div>
      ) : null}

      <div className="papan-poster" role="region" aria-label="Papan poster aktif">
        <span className="papan-poster__paku papan-poster__paku--tl" aria-hidden="true" />
        <span className="papan-poster__paku papan-poster__paku--tr" aria-hidden="true" />
        <span className="papan-poster__paku papan-poster__paku--bl" aria-hidden="true" />
        <span className="papan-poster__paku papan-poster__paku--br" aria-hidden="true" />

        <div className="papan-poster__kepala">
          <div className="papan-poster__kepala-kiri">
            <span className="papan-poster__label-mading">
              <Pin size={12} strokeWidth={2.4} aria-hidden="true" />
              Papan Poster · Attention Centre
            </span>
            <span className="papan-poster__hitung">
              {jumlahTotal > 0
                ? `${String(jumlahTotal).padStart(2, "0")} poster aktif`
                : "Belum ada poster"}
            </span>
          </div>

          {mode === "landing" ? (
            <Link href="/poster" className="papan-poster__tautan-penuh">
              Buka semua poster
              <ArrowUpRight size={14} aria-hidden="true" />
            </Link>
          ) : (
            <span className="papan-poster__petunjuk">Klik poster untuk memperbesar</span>
          )}
        </div>

        {posterTampil.length > 0 ? (
          <ul
            className={cn(
              "papan-poster__grid",
              adalahMoodboard ? "papan-poster__grid--moodboard" : "papan-poster__grid--rapi",
              posterTampil.length === 1 && "papan-poster__grid--tunggal",
              posterTampil.length === 2 && "papan-poster__grid--dua",
            )}
          >
            {posterTampil.map((item, indeks) => {
              const gayaTempel = POLA_TEMPEL[indeks % POLA_TEMPEL.length];
              const sorotan = adalahMoodboard && indeks === 0 && posterTampil.length >= 3;
              const tanggal = formatTanggalPoster(item.createdAt);

              return (
                <li
                  key={item.id}
                  className={cn(
                    "papan-poster__slot",
                    sorotan && "papan-poster__slot--utama",
                    `papan-poster__slot--rot-${(indeks % 6) + 1}`,
                  )}
                >
                  <button
                    type="button"
                    className={cn(
                      "kartu-poster",
                      sorotan && "kartu-poster--utama",
                      `kartu-poster--${gayaTempel}`,
                    )}
                    onClick={() => setIndeksAktif(indeks)}
                    aria-label={`Perbesar poster: ${item.title}`}
                  >
                    <span className="kartu-poster__tempel" aria-hidden="true" />

                    <div className="kartu-poster__bingkai">
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      <img
                        src={item.imageUrl}
                        alt={item.title}
                        loading={indeks < 3 ? "eager" : "lazy"}
                      />

                      {indeks === 0 ? (
                        <span className="kartu-poster__lencana-baru">
                          <Sparkles size={11} aria-hidden="true" />
                          Terbaru
                        </span>
                      ) : null}

                      <span className="kartu-poster__zoom" aria-hidden="true">
                        <ZoomIn size={14} />
                        Lihat penuh
                      </span>
                    </div>

                    <div className="kartu-poster__meta">
                      <span className="kartu-poster__nomor">
                        #{String(indeks + 1).padStart(2, "0")}
                      </span>
                      <h3 className="kartu-poster__judul">{item.title}</h3>
                      {tanggal ? <span className="kartu-poster__tanggal">{tanggal}</span> : null}
                    </div>
                  </button>
                </li>
              );
            })}
          </ul>
        ) : poster.length > 0 ? (
          <div className="papan-poster__kosong">
            <span className="papan-poster__kosong-tape" aria-hidden="true" />
            <p className="papan-poster__kosong-eyebrow">Pencarian kosong</p>
            <h3>Tidak ada poster yang cocok dengan &ldquo;{kueri}&rdquo;.</h3>
            <p>Coba kata kunci lain atau bersihkan pencarian untuk melihat seluruh papan.</p>
            <TombolKertas variant="secondary" size="sm" onClick={() => setKueri("")}>
              Tampilkan semua poster
            </TombolKertas>
          </div>
        ) : (
          <div className="papan-poster__kosong">
            <span className="papan-poster__kosong-tape" aria-hidden="true" />
            <p className="papan-poster__kosong-eyebrow">Papan mading siap ditempel</p>
            <h3>Belum ada poster aktif saat ini.</h3>
            <p>
              Pengumuman acara, info kampus, dan kabar penting dari pengurus Klass akan tampil di
              sini begitu dipasang lewat Loket.
            </p>
          </div>
        )}

        {mode === "landing" && jumlahTotal > poster.length ? (
          <div className="papan-poster__kaki">
            <span>
              Menampilkan {poster.length} dari {jumlahTotal} poster aktif terbaru.
            </span>
            <Link href="/poster" className="papan-poster__kaki-tautan">
              Lihat {jumlahTotal - poster.length} poster lainnya di /poster
              <ArrowUpRight size={14} aria-hidden="true" />
            </Link>
          </div>
        ) : null}
      </div>

      {posterTerpilih && indeksAktif !== null ? (
        <div
          className="poster-lightbox"
          role="dialog"
          aria-modal="true"
          aria-label={`Pratinjau poster: ${posterTerpilih.title}`}
          onClick={tutupLightbox}
        >
          <div className="poster-lightbox__kotak" onClick={(e) => e.stopPropagation()}>
            <header className="poster-lightbox__kepala">
              <div className="poster-lightbox__info">
                <span className="poster-lightbox__nomor">
                  Poster {String(indeksAktif + 1).padStart(2, "0")} /{" "}
                  {String(posterTampil.length).padStart(2, "0")}
                </span>
                <h3 className="poster-lightbox__judul">{posterTerpilih.title}</h3>
              </div>
              <button
                type="button"
                className="poster-lightbox__tutup"
                onClick={tutupLightbox}
                aria-label="Tutup pratinjau poster"
              >
                <X size={18} />
              </button>
            </header>

            <div className="poster-lightbox__media">
              {posterTampil.length > 1 ? (
                <button
                  type="button"
                  className="poster-lightbox__nav poster-lightbox__nav--kiri"
                  onClick={() => geserLightbox(-1)}
                  aria-label="Poster sebelumnya"
                >
                  <ChevronLeft size={20} />
                </button>
              ) : null}

              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={posterTerpilih.imageUrl} alt={posterTerpilih.title} />

              {posterTampil.length > 1 ? (
                <button
                  type="button"
                  className="poster-lightbox__nav poster-lightbox__nav--kanan"
                  onClick={() => geserLightbox(1)}
                  aria-label="Poster berikutnya"
                >
                  <ChevronRight size={20} />
                </button>
              ) : null}
            </div>

            <footer className="poster-lightbox__kaki">
              <span>
                Dipasang {formatTanggalPoster(posterTerpilih.createdAt) || "oleh superadmin Klass"}
              </span>
              {posterTampil.length > 1 ? (
                <span className="poster-lightbox__hint">Gunakan tombol ← / → atau Esc</span>
              ) : null}
            </footer>
          </div>
        </div>
      ) : null}
    </div>
  );
}
