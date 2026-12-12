import { getMaterialPhoto } from "@/server/controllers/material";
import { handle, imageResponse } from "@/server/http";

/**
 * GET /api/v1/subclasses/[subclassId]/materials/[materialId]/photo
 * Menampilkan foto materi. Response-nya gambar itu sendiri, bukan JSON.
 */
export const GET = handle(
  async (_req, ctx: { params: Promise<{ subclassId: string; materialId: string }> }) => {
    const { subclassId, materialId } = await ctx.params;
    const foto = await getMaterialPhoto(subclassId, materialId);

    return imageResponse(foto, { akses: "private", namaBerkas: foto.fileName ?? "foto" });
  },
);
