import "server-only";

import { ALLOWED_IMAGE_TYPES } from "@/types/api/image";

import { ValidationError } from "./errors";

export type UploadedImage = {
  fileType: string;
  fileSize: number;
  fileData: Buffer;
};

/**
 * Respons biner untuk endpoint `GET` gambar (avatar, foto materi, poster, tema kelas).
 *
 * - `akses: "private"` untuk gambar yang butuh login; jangan disimpan cache bersama.
 * - `akses: "public"` untuk gambar yang memang dibaca siapa saja (poster).
 * Versi baru selalu memakai URL `?v=` yang berbeda, jadi cache 1 jam aman.
 */
export function imageResponse(
  gambar: Pick<UploadedImage, "fileType" | "fileData">,
  { akses, namaBerkas }: { akses: "public" | "private"; namaBerkas: string },
): Response {
  const namaAscii = namaBerkas.replace(/[^\x20-\x7e]|["\\]/g, "_");
  const namaAsli = encodeURIComponent(namaBerkas);

  return new Response(new Uint8Array(gambar.fileData), {
    headers: {
      "Content-Type": gambar.fileType,
      "Content-Length": String(gambar.fileData.length),
      "Content-Disposition": `inline; filename="${namaAscii}"; filename*=UTF-8''${namaAsli}`,
      "Cache-Control": `${akses}, max-age=3600`,
      "X-Content-Type-Options": "nosniff",
    },
  });
}

type ImageMessages = {
  missing: string;
  empty: string;
  tooLarge: string;
  type: string;
};

/**
 * Membaca dan memeriksa satu berkas gambar dari `multipart/form-data`.
 *
 * Dipakai oleh unggahan foto profil, gambar poster, dan gambar tema kelas supaya
 * aturan jenis/ukuran/`details` galatnya sama di semua endpoint. Pemanggil
 * memeriksa izin SEBELUM memanggil fungsi ini, jadi isi body tidak dibaca untuk
 * pengguna yang tidak berhak.
 */
export async function readUploadedImage(
  form: FormData,
  {
    maxSize,
    messages,
    field = "file",
  }: {
    maxSize: number;
    messages: ImageMessages;
    field?: string;
  },
): Promise<UploadedImage> {
  const berkas = form.get(field);

  if (!(berkas instanceof File)) {
    throw new ValidationError(messages.missing, { [field]: [messages.missing] });
  }
  if (berkas.size === 0) {
    throw new ValidationError(messages.empty, { [field]: [messages.empty] });
  }
  if (berkas.size > maxSize) {
    throw new ValidationError(messages.tooLarge, { [field]: [messages.tooLarge] });
  }
  if (!(ALLOWED_IMAGE_TYPES as readonly string[]).includes(berkas.type)) {
    throw new ValidationError(messages.type, { [field]: [messages.type] });
  }

  return {
    fileType: berkas.type,
    fileSize: berkas.size,
    fileData: Buffer.from(await berkas.arrayBuffer()),
  };
}
