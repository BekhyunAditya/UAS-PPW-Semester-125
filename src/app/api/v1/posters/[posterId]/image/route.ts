import { getPosterImage, uploadPosterImage } from "@/server/controllers/poster";
import { handle, imageResponse, isMultipart, ok, readForm, ValidationError } from "@/server/http";
import { MAX_IMAGE_UPLOAD_BYTES } from "@/types/api/image";

/**
 * `GET /api/v1/posters/{posterId}/image`
 * Menampilkan gambar poster. Poster memang dibaca publik, jadi endpoint ini
 * tidak meminta login.
 */
export const GET = handle(async (_req, ctx: { params: Promise<{ posterId: string }> }) => {
  const { posterId } = await ctx.params;
  const gambar = await getPosterImage(posterId);

  return imageResponse(gambar, { akses: "public", namaBerkas: "poster" });
});

/**
 * `POST /api/v1/posters/{posterId}/image`
 * Mengganti gambar poster (`multipart/form-data`, field `file`). Superadmin.
 */
export const POST = handle(async (req, ctx: { params: Promise<{ posterId: string }> }) => {
  if (!isMultipart(req)) {
    throw new ValidationError("Unggahan gambar poster harus multipart/form-data.", {
      file: ["Kirim gambar menggunakan multipart/form-data."],
    });
  }

  const { posterId } = await ctx.params;
  const poster = await uploadPosterImage(posterId, () => readForm(req, MAX_IMAGE_UPLOAD_BYTES));

  return ok(poster);
});
