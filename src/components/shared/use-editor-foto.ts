"use client";

import { useEffect, useRef, useState } from "react";

import { ALLOWED_IMAGE_TYPES } from "@/types/api/image";

import type { EditorFotoProps, PilihanRasio } from "./editor-foto";

/** Konfigurasi satu medan gambar yang melewati `EditorFoto`. */
export type OpsiEditorFoto = {
  /** Rasio potong bawaan (`lebar / tinggi`). */
  rasio: number;
  pilihanRasio?: PilihanRasio[];
  bentukLingkaran?: boolean;
  lebarOutput: number;
  /** `webp` memaksa hasil kecil tanpa transparansi; `auto` mempertahankan PNG. */
  formatOutput?: "auto" | "webp";
  judul: string;
  /** Batas berkas mentah sebelum dipotong. Bawaannya 10 MB. */
  maksUkuranMentah?: number;
  /** Batas hasil potongan yang boleh diunggah. */
  maksUkuranHasil: number;
  tipeDiizinkan?: readonly string[];
};

/** Keadaan dan aksi satu medan gambar. */
export type KontrolFoto = ReturnType<typeof useEditorFoto>;

/** Props `EditorFoto` saja, tanpa batas berkas dan callback milik hook. */
export function propsEditorFoto(
  opsi: OpsiEditorFoto,
): Omit<EditorFotoProps, "berkas" | "saatSelesai" | "saatBatal"> {
  return {
    rasio: opsi.rasio,
    pilihanRasio: opsi.pilihanRasio,
    bentukLingkaran: opsi.bentukLingkaran,
    lebarOutput: opsi.lebarOutput,
    formatOutput: opsi.formatOutput,
    judul: opsi.judul,
  };
}

function ukuranMb(bytes: number): number {
  return Math.max(1, Math.round(bytes / (1024 * 1024)));
}

/**
 * Mengelola satu gambar yang dipilih pengguna: validasi berkas, buka editor
 * potong, simpan pratinjau, potong ulang, dan tandai hapus.
 *
 * Satu form boleh memakai beberapa hook ini (mis. logo, banner, dan latar kelas).
 * Editor tetap dirender oleh form agar bisa mengganti seluruh isi dialog saat
 * pengguna sedang memotong.
 */
export function useEditorFoto(opsi: OpsiEditorFoto) {
  const [berkasCrop, setBerkasCrop] = useState<File | null>(null);
  const [berkasMentah, setBerkasMentah] = useState<File | null>(null);
  const [berkasSiap, setBerkasSiap] = useState<File | null>(null);
  const [pratinjauUrl, setPratinjauUrl] = useState<string | null>(null);
  const [hapus, setHapus] = useState(false);
  const [salah, setSalah] = useState<string | null>(null);
  const pratinjauRef = useRef<string | null>(null);

  const tipeDiizinkan = opsi.tipeDiizinkan ?? ALLOWED_IMAGE_TYPES;
  const maksUkuranMentah = opsi.maksUkuranMentah ?? 10 * 1024 * 1024;

  useEffect(() => {
    return () => {
      if (pratinjauRef.current) {
        URL.revokeObjectURL(pratinjauRef.current);
        pratinjauRef.current = null;
      }
    };
  }, []);

  function lepasPratinjau() {
    if (pratinjauRef.current) {
      URL.revokeObjectURL(pratinjauRef.current);
      pratinjauRef.current = null;
    }
  }

  function pilihBerkas(berkas: File | null) {
    setSalah(null);
    if (!berkas) return;

    if (!(tipeDiizinkan as readonly string[]).includes(berkas.type)) {
      setSalah("Hanya gambar JPG, PNG, WEBP, atau GIF yang didukung.");
      return;
    }

    if (berkas.size === 0) {
      setSalah("Berkas gambar tidak boleh kosong.");
      return;
    }

    if (berkas.size > maksUkuranMentah) {
      setSalah(
        `Ukuran gambar mentah terlalu besar (maksimal ${ukuranMb(maksUkuranMentah)} MB sebelum dipotong).`,
      );
      return;
    }

    setBerkasMentah(berkas);
    setBerkasCrop(berkas);
  }

  function selesaiCrop(berkasHasil: File) {
    if (berkasHasil.size > opsi.maksUkuranHasil) {
      // Pertahankan pilihan sebelumnya; pengguna bisa mencoba berkas lain.
      setBerkasCrop(null);
      setSalah(
        `Hasil potongan masih melebihi ${ukuranMb(opsi.maksUkuranHasil)} MB. Coba pilih gambar lain.`,
      );
      return;
    }

    lepasPratinjau();
    const urlBaru = URL.createObjectURL(berkasHasil);
    pratinjauRef.current = urlBaru;

    setPratinjauUrl(urlBaru);
    setBerkasSiap(berkasHasil);
    setHapus(false);
    setBerkasCrop(null);
    setSalah(null);
  }

  function batalCrop() {
    setBerkasCrop(null);
  }

  function potongUlang() {
    if (berkasMentah) setBerkasCrop(berkasMentah);
  }

  function tandaiHapus() {
    lepasPratinjau();
    setPratinjauUrl(null);
    setBerkasSiap(null);
    setBerkasMentah(null);
    setHapus(true);
    setBerkasCrop(null);
    setSalah(null);
  }

  function reset() {
    lepasPratinjau();
    setPratinjauUrl(null);
    setBerkasSiap(null);
    setBerkasMentah(null);
    setBerkasCrop(null);
    setHapus(false);
    setSalah(null);
  }

  return {
    opsi,
    tipeDiizinkan,
    berkasCrop,
    berkasMentah,
    berkasSiap,
    pratinjauUrl,
    hapus,
    salah,
    setSalah,
    pilihBerkas,
    selesaiCrop,
    batalCrop,
    potongUlang,
    tandaiHapus,
    reset,
  };
}
