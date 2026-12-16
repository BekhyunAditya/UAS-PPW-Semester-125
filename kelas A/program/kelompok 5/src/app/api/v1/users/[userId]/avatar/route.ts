import { getUserAvatar } from "@/server/controllers/profile";
import { handle, imageResponse } from "@/server/http";

/**
 * GET /api/v1/users/[userId]/avatar
 * Menampilkan foto profil unggahan manual seorang pengguna.
 * Response berupa biner gambar langsung, bukan JSON.
 */
export const GET = handle(async (_req, ctx: { params: Promise<{ userId: string }> }) => {
  const { userId } = await ctx.params;
  const foto = await getUserAvatar(userId);

  return imageResponse(foto, { akses: "private", namaBerkas: "avatar" });
});
