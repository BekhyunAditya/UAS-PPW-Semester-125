import { Pin } from "lucide-react";

import { PapanPoster } from "@/components/features/poster/papan-poster";
import { Lencana } from "@/components/shared/lencana";
import { cn } from "@/lib/utils";
import type { PosterDto } from "@/types/api/poster";

import { KepalaBab } from "./bab";

/**
 * Papan pengumuman: moodboard poster aktif (attention centre) sebagai pusat
 * perhatian utama, diikuti tiga kartu siaran satu arah di bawahnya.
 */
export type SiaranLanding = {
  varian: "info" | "success" | "warning";
  label: string;
  judul: string;
  pesan: string;
  sumber: string;
};

export function PapanKabar({
  siaran,
  poster = [],
  totalPoster,
}: {
  siaran: SiaranLanding[];
  poster?: PosterDto[];
  totalPoster?: number;
}) {
  return (
    <section className="section section--rapat papan-kabar-section" id="broadcast">
      <div className="section__inner">
        <KepalaBab
          nomor="05"
          label="Papan pengumuman"
          judul={
            <>
              Papan poster &amp; <span className="sorot">kabar terbaru.</span>
            </>
          }
        />

        <div className="papan-kabar papan-kabar--mading">
          <PapanPoster poster={poster} totalAktif={totalPoster ?? poster.length} mode="landing" />

          <div className="papan-kabar__siaran">
            <div className="papan-kabar__kepala">
              <span>Siaran / 03</span>
              <span>satu arah</span>
            </div>

            <ul className="siaran-list siaran-list--jajar">
              {siaran.map((item) => (
                <li key={`${item.label}-${item.judul}`}>
                  <article className={cn("siaran", `siaran--${item.varian}`)}>
                    <span className="siaran__pin" aria-hidden="true">
                      <Pin size={13} strokeWidth={2.2} />
                    </span>
                    <div className="siaran__kepala">
                      <Lencana variant={item.varian}>{item.label}</Lencana>
                      <span className="siaran__sumber">{item.sumber}</span>
                    </div>
                    <h3>{item.judul}</h3>
                    <p>{item.pesan}</p>
                  </article>
                </li>
              ))}
            </ul>
          </div>
        </div>
      </div>
    </section>
  );
}
