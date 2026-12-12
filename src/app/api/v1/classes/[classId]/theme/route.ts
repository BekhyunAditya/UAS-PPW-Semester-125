import {
  resetClassTheme,
  updateClassTheme,
  updateClassThemeWithImages,
} from "@/server/controllers/class";
import { handle, isMultipart, ok, readForm, readJson } from "@/server/http";
import { MAX_THEME_UPLOAD_BYTES } from "@/types/api/image";

/**
 * `PATCH /api/v1/classes/[classId]/theme`: admin kelas mengganti seluruh tema.
 *
 * Body JSON bila tidak ada gambar baru, atau `multipart/form-data` untuk mengunggah
 * logo, banner, dan latar sekaligus bersama warnanya (lihat `docs/api.md`).
 */
export const PATCH = handle(async (req, ctx: { params: Promise<{ classId: string }> }) => {
  const { classId } = await ctx.params;

  if (isMultipart(req)) {
    return ok(
      await updateClassThemeWithImages(classId, () => readForm(req, MAX_THEME_UPLOAD_BYTES)),
    );
  }

  return ok(await updateClassTheme(classId, await readJson(req)));
});

/** `DELETE /api/v1/classes/[classId]/theme`: superadmin mengembalikan tema ke bawaan. */
export const DELETE = handle(async (_req, ctx: { params: Promise<{ classId: string }> }) => {
  const { classId } = await ctx.params;
  return ok(await resetClassTheme(classId));
});
