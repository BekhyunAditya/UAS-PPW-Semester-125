import "server-only";

import { requireAuth } from "@/server/auth";
import { NotFoundError, readUploadedImage } from "@/server/http";
import { profileModel, type Profile, type ProfileAvatar } from "@/server/models/profile";
import { MAX_AVATAR_SIZE, updateProfileSchema, type ProfileDto } from "@/types/api/profile";

function toProfileDto(row: Profile): ProfileDto {
  return {
    id: row.id,
    name: row.name,
    email: row.email,
    image: row.image ? row.image : null,
    nim: row.nim ? row.nim : null,
    bio: row.bio ? row.bio : null,
    isSuperadmin: row.isSuperadmin,
  };
}

export async function getProfile(): Promise<ProfileDto> {
  const user = await requireAuth();
  const row = await profileModel.findById(user.id);

  if (!row) {
    throw new NotFoundError("Profil pengguna tidak ditemukan.");
  }

  return toProfileDto(row);
}

export async function updateProfile(input: unknown): Promise<ProfileDto> {
  const { name, image, nim, bio } = updateProfileSchema.parse(input);
  const user = await requireAuth();

  const updatedRow = await profileModel.update(user.id, {
    name,
    ...(image === undefined ? {} : { image }),
    ...(nim === undefined ? {} : { nim }),
    ...(bio === undefined ? {} : { bio }),
  });
  if (!updatedRow) {
    throw new NotFoundError("Gagal memperbarui, profil tidak ditemukan.");
  }

  return toProfileDto(updatedRow);
}

/**
 * Mengunggah atau mengganti foto profil pengguna (`multipart/form-data`, field `file`).
 * Maksimal 2 MB, hanya JPG, PNG, WEBP, atau GIF.
 *
 * Izin diperiksa SEBELUM body dibaca (`bacaForm` baru dipanggil setelah `requireAuth()`
 * lolos), mengikuti pola `createPhotoMaterial`.
 */
export async function uploadProfileAvatar(bacaForm: () => Promise<FormData>): Promise<ProfileDto> {
  const user = await requireAuth();
  const form = await bacaForm();

  const foto = await readUploadedImage(form, {
    maxSize: MAX_AVATAR_SIZE,
    messages: {
      missing: "Kirim satu foto pada field file.",
      empty: "Foto profil tidak boleh kosong.",
      tooLarge: "Ukuran foto profil maksimal 2 MB.",
      type: "Hanya foto JPG, PNG, WEBP, atau GIF yang didukung.",
    },
  });
  const imageUrl = `/api/v1/users/${user.id}/avatar?v=${Date.now()}`;

  const updatedRow = await profileModel.upsertAvatar(user.id, foto, imageUrl);

  if (!updatedRow) {
    throw new NotFoundError("Gagal menyimpan foto, profil tidak ditemukan.");
  }

  return toProfileDto(updatedRow);
}

/**
 * Menghapus foto profil unggahan manual (dan mengosongkan `users.image` ke inisial).
 */
export async function removeProfileAvatar(): Promise<ProfileDto> {
  const user = await requireAuth();
  const updatedRow = await profileModel.removeAvatar(user.id);

  if (!updatedRow) {
    throw new NotFoundError("Gagal menghapus foto, profil tidak ditemukan.");
  }

  return toProfileDto(updatedRow);
}

/**
 * Mengambil isi biner foto profil unggahan manual seorang pengguna.
 * Hanya pengguna yang sudah login yang dapat membacanya.
 */
export async function getUserAvatar(userId: string): Promise<ProfileAvatar> {
  await requireAuth();

  const avatar = await profileModel.findAvatar(userId);
  if (!avatar) {
    throw new NotFoundError("Foto profil tidak ditemukan.");
  }

  return avatar;
}
