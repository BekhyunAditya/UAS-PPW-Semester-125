"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { Check, Palette, Sparkles } from "lucide-react";

import { Dialog } from "@/components/shared/dialog";
import { EditorFoto } from "@/components/shared/editor-foto";
import { Field, FieldError, FieldInput, FieldLabel } from "@/components/shared/form";
import { MedanFoto } from "@/components/shared/medan-foto";
import { ToastRegion, useToast } from "@/components/shared/toast";
import { TombolKertas } from "@/components/shared/tombol-kertas";
import {
  propsEditorFoto,
  useEditorFoto,
  type OpsiEditorFoto,
} from "@/components/shared/use-editor-foto";
import { api, ApiError } from "@/lib/api-client";
import { contrastRatio, type ClassDto, type ClassStyle } from "@/types/api/class";
import { MAX_IMAGE_SIZE } from "@/types/api/image";

import { pesanField } from "./bantuan";
import type { KelasInfo } from "./tipe";

const OPSI_LOGO: OpsiEditorFoto = {
  rasio: 1,
  lebarOutput: 512,
  judul: "Potong logo kelas (1:1)",
  maksUkuranHasil: MAX_IMAGE_SIZE,
};

const OPSI_BANNER: OpsiEditorFoto = {
  rasio: 3,
  pilihanRasio: [
    { label: "3:1", nilai: 3 },
    { label: "2:1", nilai: 2 },
    { label: "16:9", nilai: 16 / 9 },
  ],
  lebarOutput: 1600,
  formatOutput: "webp",
  judul: "Potong banner hero",
  maksUkuranHasil: MAX_IMAGE_SIZE,
};

const OPSI_LATAR: OpsiEditorFoto = {
  rasio: 16 / 9,
  pilihanRasio: [
    { label: "16:9", nilai: 16 / 9 },
    { label: "3:2", nilai: 3 / 2 },
    { label: "4:3", nilai: 4 / 3 },
  ],
  lebarOutput: 1920,
  formatOutput: "webp",
  judul: "Potong latar halaman",
  maksUkuranHasil: MAX_IMAGE_SIZE,
};

const PRESET_TEMA = [
  { nama: "Kuning Klass", color: "#F5C542", textColor: "#1C1917" },
  { nama: "Biru Langit", color: "#7EB8DA", textColor: "#1C1917" },
  { nama: "Lila Map", color: "#DDD6FE", textColor: "#1C1917" },
  { nama: "Hijau Hutan", color: "#2F855A", textColor: "#FFFDF8" },
  { nama: "Tinta Malam", color: "#1C1917", textColor: "#FFFDF8" },
] as const;

const HEX_REGEX = /^#[0-9a-fA-F]{6}$/;

function teksOtomatis(hexLatar: string): string {
  if (!HEX_REGEX.test(hexLatar)) return "#1C1917";
  const gelap = contrastRatio(hexLatar, "#1C1917");
  const terang = contrastRatio(hexLatar, "#FFFDF8");
  return gelap >= terang ? "#1C1917" : "#FFFDF8";
}

function terjemahUrlZod(pesan: string | null, label: string): string | null {
  if (!pesan) return null;
  return /invalid url/i.test(pesan) ? `${label} harus alamat http atau https yang lengkap.` : pesan;
}

/**
 * Tombol + dialog "Atur tema kelas" (PRD F6).
 *
 * Mengikuti aturan `docs/keputusan.md`: `PATCH /api/v1/classes/{classId}/theme`
 * selalu mengganti seluruh 5 field tema sekaligus (`color`, `textColor`,
 * `logoUrl`, `backgroundUrl`, `bannerUrl`), dan memeriksa kontras WCAG 2.1 >= 4,5:1.
 */
export function AturTemaKelas({ kelas }: { kelas: KelasInfo }) {
  const [terbuka, setTerbuka] = useState(false);
  const { daftar, tampilkan, tutup } = useToast();

  return (
    <>
      <TombolKertas variant="secondary" size="sm" onClick={() => setTerbuka(true)}>
        <Palette size={14} aria-hidden="true" />
        Atur tema
      </TombolKertas>

      <Dialog terbuka={terbuka} saatTutup={() => setTerbuka(false)} judul="Tema kelas (F6)">
        {terbuka ? (
          <FormTemaKelas
            kelas={kelas}
            saatSelesai={(pesan) => {
              setTerbuka(false);
              tampilkan(pesan, "sukses");
            }}
            saatBatal={() => setTerbuka(false)}
          />
        ) : null}
      </Dialog>

      <ToastRegion daftar={daftar} saatTutup={tutup} />
    </>
  );
}

export function FormTemaKelas({
  kelas,
  saatSelesai,
  saatBatal,
  modeInline = false,
  nonaktif = false,
}: {
  kelas: KelasInfo;
  saatSelesai: (pesan: string) => void;
  saatBatal?: () => void;
  modeInline?: boolean;
  nonaktif?: boolean;
}) {
  const router = useRouter();
  const awal: ClassStyle | null = kelas.style;

  const logo = useEditorFoto(OPSI_LOGO);
  const banner = useEditorFoto(OPSI_BANNER);
  const background = useEditorFoto(OPSI_LATAR);
  const logoAwal = awal?.logoUrl ?? null;
  const bannerAwal = awal?.bannerUrl ?? null;
  const backgroundAwal = awal?.backgroundUrl ?? null;
  const [urlTersimpan, setUrlTersimpan] = useState({
    logo: logoAwal,
    banner: bannerAwal,
    background: backgroundAwal,
  });

  const [color, setColor] = useState(awal?.color ?? "#F5C542");
  const [textColor, setTextColor] = useState(awal?.textColor ?? "#1C1917");
  const [menyimpan, setMenyimpan] = useState(false);
  const [galat, setGalat] = useState<string | null>(null);
  const [salahColor, setSalahColor] = useState<string | null>(null);
  const [salahTextColor, setSalahTextColor] = useState<string | null>(null);

  const hexValid = HEX_REGEX.test(color) && HEX_REGEX.test(textColor);
  const rasio = hexValid ? contrastRatio(color, textColor) : 0;
  const kontrasLolos = hexValid && rasio >= 4.5;

  /**
   * Satu permintaan untuk seluruh tema: warna, gambar baru, dan gambar lama yang
   * dipertahankan atau dihapus. Server menyimpan semuanya dalam satu transaksi, jadi
   * menutup dialog tanpa menyimpan tidak mengubah gambar apa pun.
   */
  function buatFormTema(): FormData {
    const form = new FormData();
    form.append("color", color);
    form.append("textColor", textColor);

    const gambar = [
      { kind: "logo", field: "logoUrl", kontrol: logo, url: urlTersimpan.logo },
      { kind: "banner", field: "bannerUrl", kontrol: banner, url: urlTersimpan.banner },
      {
        kind: "background",
        field: "backgroundUrl",
        kontrol: background,
        url: urlTersimpan.background,
      },
    ] as const;

    for (const { kind, field, kontrol, url } of gambar) {
      if (kontrol.berkasSiap) form.append(kind, kontrol.berkasSiap);
      else if (!kontrol.hapus && url) form.append(field, url);
      // Tidak dikirim sama sekali = gambar dihapus.
    }
    return form;
  }

  async function simpan(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (!kontrasLolos || nonaktif) return;

    setMenyimpan(true);
    setGalat(null);
    setSalahColor(null);
    setSalahTextColor(null);
    logo.setSalah(null);
    banner.setSalah(null);
    background.setSalah(null);

    try {
      const { data } = await api<ClassDto>(`/classes/${kelas.id}/theme`, {
        method: "PATCH",
        body: buatFormTema(),
      });

      setUrlTersimpan({
        logo: data.style?.logoUrl ?? null,
        banner: data.style?.bannerUrl ?? null,
        background: data.style?.backgroundUrl ?? null,
      });
      logo.reset();
      banner.reset();
      background.reset();

      router.refresh();
      saatSelesai("Tema kelas disimpan dan langsung diterapkan.");
    } catch (kesalahan) {
      if (kesalahan instanceof ApiError) {
        const d = kesalahan.details;
        const pColor = pesanField(d, "color");
        const pText = pesanField(d, "textColor");
        // Galat berkas memakai nama jenis (`logo`), galat alamat memakai nama field (`logoUrl`).
        const pLogo = pesanField(d, "logo") ?? terjemahUrlZod(pesanField(d, "logoUrl"), "URL logo");
        const pBanner =
          pesanField(d, "banner") ?? terjemahUrlZod(pesanField(d, "bannerUrl"), "URL banner");
        const pBg =
          pesanField(d, "background") ??
          terjemahUrlZod(pesanField(d, "backgroundUrl"), "URL latar belakang");

        if (pColor) setSalahColor(pColor);
        if (pText) setSalahTextColor(pText);
        if (pLogo) logo.setSalah(pLogo);
        if (pBanner) banner.setSalah(pBanner);
        if (pBg) background.setSalah(pBg);
        if (!pColor && !pText && !pLogo && !pBanner && !pBg) {
          setGalat(kesalahan.message);
        }
      } else {
        setGalat("Tidak bisa menghubungi server. Coba lagi.");
      }
    } finally {
      setMenyimpan(false);
    }
  }

  const cropAktif = logo.berkasCrop
    ? { berkas: logo.berkasCrop, opsi: OPSI_LOGO, kontrol: logo }
    : banner.berkasCrop
      ? { berkas: banner.berkasCrop, opsi: OPSI_BANNER, kontrol: banner }
      : background.berkasCrop
        ? { berkas: background.berkasCrop, opsi: OPSI_LATAR, kontrol: background }
        : null;

  if (cropAktif) {
    return (
      <EditorFoto
        key={`${cropAktif.berkas.name}-${cropAktif.berkas.size}-${cropAktif.berkas.lastModified}`}
        berkas={cropAktif.berkas}
        {...propsEditorFoto(cropAktif.opsi)}
        saatSelesai={cropAktif.kontrol.selesaiCrop}
        saatBatal={cropAktif.kontrol.batalCrop}
      />
    );
  }

  return (
    <form className="kelas-dialog-form" onSubmit={simpan}>
      {/* Pratinjau mini langsung agar admin melihat efek warna & kontras */}
      <div className="kelas-tema-pratinjau">
        <span
          className="kelas-tema-pratinjau__pita"
          style={{ backgroundColor: HEX_REGEX.test(color) ? color : "var(--ds-color-primary)" }}
          aria-hidden="true"
        />
        <div className="kelas-tema-pratinjau__isi">
          <span
            className="kelas-tema-pratinjau__tab"
            style={{
              backgroundColor: HEX_REGEX.test(color) ? color : "var(--ds-color-primary)",
              color: HEX_REGEX.test(textColor) ? textColor : "var(--ds-color-ink)",
            }}
          >
            {kelas.isListed ? "Kelas terdaftar" : "Kelas privat"}
          </span>
          <strong className="kelas-tema-pratinjau__nama">{kelas.name}</strong>
          <span className={`kelas-tema-pratinjau__rasio ${kontrasLolos ? "is-lolos" : "is-gagal"}`}>
            {hexValid ? (
              <>
                {kontrasLolos ? <Check size={12} aria-hidden="true" /> : null}
                Kontras {rasio.toFixed(1).replace(".", ",")}:1 ·{" "}
                {kontrasLolos ? "Lolos keterbacaan (≥ 4,5:1)" : "Kurang kontras (min 4,5:1)"}
              </>
            ) : (
              "Format warna harus #RRGGBB"
            )}
          </span>
        </div>
      </div>

      {/* Preset cepat Klass */}
      <div className="kelas-tema-preset" role="group" aria-label="Preset warna Klass">
        {PRESET_TEMA.map((preset) => (
          <button
            key={preset.nama}
            type="button"
            className="kelas-tema-preset__chip"
            disabled={nonaktif}
            onClick={() => {
              setColor(preset.color);
              setTextColor(preset.textColor);
              setSalahColor(null);
              setSalahTextColor(null);
            }}
          >
            <span
              className="kelas-tema-preset__titik"
              style={{ backgroundColor: preset.color }}
              aria-hidden="true"
            />
            {preset.nama}
          </button>
        ))}
      </div>

      <div className="kelas-dialog-dua-kolom">
        <Field salah={Boolean(salahColor)}>
          <FieldLabel htmlFor="tema-color">Warna aksen</FieldLabel>
          <div className="kelas-tema-warna-input">
            <input
              type="color"
              aria-label="Pilih warna aksen"
              className="kelas-tema-swatch"
              disabled={nonaktif}
              value={HEX_REGEX.test(color) ? color : "#F5C542"}
              onChange={(e) => setColor(e.target.value.toUpperCase())}
            />
            <FieldInput
              id="tema-color"
              value={color}
              maxLength={7}
              disabled={nonaktif}
              onChange={(e) => setColor(e.target.value.toUpperCase())}
            />
          </div>
          {salahColor ? <FieldError>{salahColor}</FieldError> : null}
        </Field>

        <Field salah={Boolean(salahTextColor)}>
          <FieldLabel htmlFor="tema-text-color">Warna teks aksen</FieldLabel>
          <div className="kelas-tema-warna-input">
            <input
              type="color"
              aria-label="Pilih warna teks aksen"
              className="kelas-tema-swatch"
              disabled={nonaktif}
              value={HEX_REGEX.test(textColor) ? textColor : "#1C1917"}
              onChange={(e) => setTextColor(e.target.value.toUpperCase())}
            />
            <FieldInput
              id="tema-text-color"
              value={textColor}
              maxLength={7}
              disabled={nonaktif}
              onChange={(e) => setTextColor(e.target.value.toUpperCase())}
            />
          </div>
          {salahTextColor ? <FieldError>{salahTextColor}</FieldError> : null}
        </Field>
      </div>

      {!kontrasLolos && HEX_REGEX.test(color) && !nonaktif ? (
        <div className="kelas-aksi-baris">
          <TombolKertas variant="ghost" size="sm" onClick={() => setTextColor(teksOtomatis(color))}>
            <Sparkles size={13} aria-hidden="true" />
            Sesuaikan warna teks otomatis
          </TombolKertas>
        </div>
      ) : null}

      <MedanFoto
        id="tema-logo"
        label="Logo kelas (1:1)"
        kontrol={logo}
        urlAwal={urlTersimpan.logo}
        bentuk="persegi"
        nonaktif={nonaktif}
        hint="Tampil di hero kelas dan kartu kelas. Klik Hapus gambar bila tidak ingin memakai logo."
      />

      <MedanFoto
        id="tema-banner"
        label="Banner hero"
        kontrol={banner}
        urlAwal={urlTersimpan.banner}
        bentuk="lebar"
        nonaktif={nonaktif}
        hint="Pita gambar di bagian atas hero kelas. Rasio 3:1 disarankan."
      />

      <MedanFoto
        id="tema-bg"
        label="Latar halaman"
        kontrol={background}
        urlAwal={urlTersimpan.background}
        bentuk="latar"
        nonaktif={nonaktif}
        hint="Ditampilkan sangat halus di balik kertas agar keterbacaan teks tetap terjaga."
      />

      {galat ? <FieldError>{galat}</FieldError> : null}

      {!nonaktif ? (
        <div
          className={modeInline ? "kelas-setelan-aksi" : "modal__footer kelas-dialog-form__aksi"}
        >
          {!modeInline && saatBatal ? (
            <TombolKertas variant="secondary" size="sm" onClick={saatBatal}>
              Batal
            </TombolKertas>
          ) : null}
          <TombolKertas
            type="submit"
            variant="primary"
            size="sm"
            sedangMemproses={menyimpan}
            disabled={!kontrasLolos}
          >
            Simpan tema
          </TombolKertas>
        </div>
      ) : null}
    </form>
  );
}
