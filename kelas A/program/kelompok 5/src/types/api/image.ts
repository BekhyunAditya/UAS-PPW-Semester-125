import { z } from "zod";

/**
 * Batas unggahan gambar non-avatar: poster, logo kelas, banner, dan latar.
 * Foto profil tetap memakai batas 2 MB di `types/api/profile.ts`.
 */
export const MAX_IMAGE_SIZE = 5 * 1024 * 1024;

/** Batas seluruh body unggahan: gambar ditambah ruang pembatas multipart. */
export const MAX_IMAGE_UPLOAD_BYTES = MAX_IMAGE_SIZE + 64 * 1024;

/**
 * Batas body `PATCH /classes/{classId}/theme` versi multipart: paling banyak tiga gambar
 * (logo, banner, latar) ditambah ruang pembatas multipart.
 */
export const MAX_THEME_UPLOAD_BYTES = 3 * MAX_IMAGE_SIZE + 64 * 1024;

/**
 * Alamat gambar unggahan Klass, mis. `/api/v1/posters/{id}/image?v=1733990000000`.
 *
 * Disimpan RELATIF supaya tetap benar di domain mana pun (localhost, tunnel, beta,
 * produksi). URL absolut dari `NEXT_PUBLIC_APP_URL` akan rusak saat dibuka dari HP
 * lewat tunnel atau setelah domain berganti.
 */
const POLA_PATH_GAMBAR_INTERNAL = /^\/api\/v1\/[A-Za-z0-9/_-]+(\?v=\d+)?$/;

function alamatGambarSah(nilai: string): boolean {
  if (POLA_PATH_GAMBAR_INTERNAL.test(nilai)) return true;
  try {
    const url = new URL(nilai);
    return url.protocol === "http:" || url.protocol === "https:";
  } catch {
    return false;
  }
}

/** Alamat gambar: tautan http/https eksternal, atau path gambar unggahan Klass. */
export function imageUrlSchema(field: string) {
  return z
    .string({ error: `${field} harus tautan http atau https.` })
    .max(2048, `${field} maksimal 2048 karakter.`)
    .refine(alamatGambarSah, `${field} harus tautan http atau https.`);
}

/** `true` bila `url` menunjuk `path` gambar unggahan internal (mengabaikan `?v=`). */
export function isInternalImageUrl(url: string | null | undefined, path: string): boolean {
  return Boolean(url) && url!.split("?")[0] === path;
}

/** Jenis gambar yang boleh diunggah. */
export const ALLOWED_IMAGE_TYPES = ["image/jpeg", "image/png", "image/webp", "image/gif"] as const;

/** Bagian tema kelas yang bisa memiliki gambar unggahan. */
export const themeImageKindSchema = z.enum(["logo", "banner", "background"], {
  error: "Jenis gambar tema harus logo, banner, atau background.",
});
export type ThemeImageKind = z.infer<typeof themeImageKindSchema>;
