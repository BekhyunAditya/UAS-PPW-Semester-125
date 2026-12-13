"use client";

import { Crop, Image as ImageIcon, Trash2, Upload } from "lucide-react";
import { useRef, useState } from "react";

import { formatUkuranBerkas } from "@/lib/berkas";
import { cn } from "@/lib/utils";

import { Field, FieldError, FieldHint, FieldLabel } from "./form";
import { TombolKertas } from "./tombol-kertas";
import type { KontrolFoto } from "./use-editor-foto";

export type BentukMedanFoto = "lingkaran" | "persegi" | "poster" | "lebar" | "latar";

export type MedanFotoProps = {
  id: string;
  label: string;
  kontrol: KontrolFoto;
  /** Alamat gambar yang sudah tersimpan, dipakai bila belum ada pratinjau baru. */
  urlAwal?: string | null;
  hint?: React.ReactNode;
  labelPilih?: string;
  labelGanti?: string;
  bentuk?: BentukMedanFoto;
  bisaHapus?: boolean;
  nonaktif?: boolean;
  className?: string;
};

/**
 * Satu medan unggah gambar: pratinjau, tombol pilih/ganti, potong ulang, dan
 * hapus. Semua keadaan berkas dikelola `useEditorFoto`; komponen ini hanya
 * menampilkan dan meneruskan aksi.
 */
export function MedanFoto({
  id,
  label,
  kontrol,
  urlAwal = null,
  hint,
  labelPilih = "Pilih gambar",
  labelGanti = "Ganti gambar",
  bentuk = "persegi",
  bisaHapus = true,
  nonaktif = false,
  className,
}: MedanFotoProps) {
  const inputRef = useRef<HTMLInputElement>(null);
  const [gagalUrl, setGagalUrl] = useState<string | null>(null);
  const gambar = kontrol.hapus ? null : (kontrol.pratinjauUrl ?? urlAwal);
  const gagalMuat = Boolean(gambar) && gagalUrl === gambar;

  function pilihBerkas(event: React.ChangeEvent<HTMLInputElement>) {
    const berkas = event.target.files?.[0] ?? null;
    event.target.value = "";
    kontrol.pilihBerkas(berkas);
  }

  return (
    <Field salah={Boolean(kontrol.salah)} className={className}>
      <FieldLabel htmlFor={id}>{label}</FieldLabel>

      <input
        ref={inputRef}
        id={id}
        type="file"
        accept={kontrol.tipeDiizinkan.join(",")}
        className="sr-only"
        disabled={nonaktif}
        onChange={pilihBerkas}
      />

      <div className="medan-foto">
        <div
          className={cn(
            "medan-foto__pratinjau",
            `medan-foto__pratinjau--${bentuk}`,
            !gambar && "medan-foto__pratinjau--kosong",
          )}
        >
          {gambar && !gagalMuat ? (
            // eslint-disable-next-line @next/next/no-img-element -- pratinjau blob/URL pengguna
            <img src={gambar} alt="" onError={() => setGagalUrl(gambar)} />
          ) : (
            <span className="medan-foto__kosong">
              <ImageIcon size={22} strokeWidth={1.8} aria-hidden="true" />
              {gambar && gagalMuat ? "Gambar tidak bisa dimuat" : "Belum ada gambar"}
            </span>
          )}
        </div>

        <div className="medan-foto__isi">
          <div className="medan-foto__tombol">
            <TombolKertas
              type="button"
              variant="secondary"
              size="sm"
              disabled={nonaktif}
              onClick={() => inputRef.current?.click()}
            >
              <Upload size={14} strokeWidth={2.2} aria-hidden="true" />
              {gambar ? labelGanti : labelPilih}
            </TombolKertas>

            {kontrol.berkasMentah ? (
              <TombolKertas
                type="button"
                variant="secondary"
                size="sm"
                disabled={nonaktif}
                onClick={kontrol.potongUlang}
              >
                <Crop size={13} strokeWidth={2.2} aria-hidden="true" />
                Potong ulang
              </TombolKertas>
            ) : null}

            {gambar && bisaHapus ? (
              <button
                type="button"
                className="medan-foto__hapus"
                disabled={nonaktif}
                onClick={kontrol.tandaiHapus}
              >
                <Trash2 size={13} aria-hidden="true" />
                Hapus gambar
              </button>
            ) : null}
          </div>

          {kontrol.berkasSiap ? (
            <p className="medan-foto__berkas">
              Siap diunggah: <strong>{kontrol.berkasSiap.name}</strong> (
              {formatUkuranBerkas(kontrol.berkasSiap.size)})
            </p>
          ) : null}

          {kontrol.salah ? (
            <FieldError>{kontrol.salah}</FieldError>
          ) : hint ? (
            <FieldHint>{hint}</FieldHint>
          ) : null}
        </div>
      </div>
    </Field>
  );
}
