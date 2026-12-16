import { createPoster, createPosterWithImage, listPosters } from "@/server/controllers/poster";
import { handle, isMultipart, ok, readForm, readJson } from "@/server/http";
import { MAX_IMAGE_UPLOAD_BYTES } from "@/types/api/image";

/**
 * `GET /api/v1/posters`: poster di halaman utama, berhalaman.
 *
 * Bawaannya hanya poster aktif dan boleh dibaca tanpa login. `?status=all`
 * menyertakan yang tidak aktif dan hanya boleh diminta superadmin.
 */
export const GET = handle(async (req) => {
  const { items, meta } = await listPosters(new URL(req.url).searchParams);
  return ok(items, 200, meta);
});

/**
 * `POST /api/v1/posters`: menambah poster baru. Wewenang superadmin.
 *
 * Body JSON untuk poster dengan URL gambar (cara lama), atau
 * `multipart/form-data` dengan field `file` untuk mengunggah gambar langsung.
 */
export const POST = handle(async (req) => {
  const data = isMultipart(req)
    ? await createPosterWithImage(() => readForm(req, MAX_IMAGE_UPLOAD_BYTES))
    : await createPoster(await readJson(req));

  return ok(data, 201);
});
