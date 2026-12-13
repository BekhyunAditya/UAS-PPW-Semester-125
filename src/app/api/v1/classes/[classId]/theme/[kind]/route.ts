import { getClassThemeImage } from "@/server/controllers/class";
import { handle, imageResponse } from "@/server/http";

/**
 * `GET /api/v1/classes/{classId}/theme/{kind}`
 * Menampilkan gambar tema kelas: `logo`, `banner`, atau `background`.
 * Hanya anggota kelas dan superadmin (diperiksa controller).
 *
 * Gambar diunggah lewat `PATCH /api/v1/classes/{classId}/theme` (multipart).
 */
export const GET = handle(
  async (_req, ctx: { params: Promise<{ classId: string; kind: string }> }) => {
    const { classId, kind } = await ctx.params;
    const gambar = await getClassThemeImage(classId, kind);

    return imageResponse(gambar, { akses: "private", namaBerkas: `theme-${kind}` });
  },
);
