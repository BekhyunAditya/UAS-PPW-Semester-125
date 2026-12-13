import { customType } from "drizzle-orm/mysql-core";

/**
 * Kolom biner MEDIUMBLOB (maksimal 16 MB per baris) untuk gambar unggahan:
 * foto profil, foto materi, gambar poster, dan gambar tema kelas.
 * Batas unggahan aplikasi lebih kecil dan diperiksa di `src/server/http/image.ts`.
 */
export const mediumblob = customType<{ data: Buffer; driverData: Buffer }>({
  dataType() {
    return "mediumblob";
  },
});
