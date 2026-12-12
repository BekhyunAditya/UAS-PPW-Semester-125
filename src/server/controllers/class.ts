import "server-only";

import { requireAuth } from "@/server/auth";
import { NotFoundError, readUploadedImage, ValidationError } from "@/server/http";
import { classModel } from "@/server/models/class";
import type { ImageData } from "@/server/models/image";
import { requireClassAdmin, requireClassMember, requireSuperadmin } from "@/server/permissions";
import {
  classRequestQuerySchema,
  classStyleSchema,
  createClassSchema,
  listedClassQuerySchema,
  myClassRequestQuerySchema,
  rejectClassRequestSchema,
  updateClassSchema,
  type ClassDto,
  type ClassStyle,
  type ClassRequestDto,
  type ListedClassDto,
  type MyClassDto,
} from "@/types/api/class";
import { paginationSchema, type ListMeta } from "@/types/api/common";
import {
  isInternalImageUrl,
  MAX_IMAGE_SIZE,
  themeImageKindSchema,
  type ThemeImageKind,
} from "@/types/api/image";

type ClassRow = NonNullable<Awaited<ReturnType<typeof classModel.findById>>>;

function toClassDto(row: ClassRow): ClassDto {
  return {
    id: row.id,
    name: row.name,
    status: row.status,
    isListed: row.isListed,
    inviteCode: row.inviteCode ?? null,
    memberLimit: row.memberLimit ?? null,
    style: (row.style as ClassDto["style"]) ?? null,
    rejectionReason: row.rejectionReason ?? null,
    createdAt: row.createdAt.toISOString(),
    updatedAt: row.updatedAt.toISOString(),
  };
}

/** Path gambar tema unggahan, relatif (lihat `imageUrlSchema`). */
function themeImagePath(classId: string, kind: ThemeImageKind): string {
  return `/api/v1/classes/${classId}/theme/${kind}`;
}

/** Pasangan jenis gambar tema dan field-nya di `ClassStyle`. */
const FIELD_GAMBAR_TEMA = {
  logo: "logoUrl",
  banner: "bannerUrl",
  background: "backgroundUrl",
} as const satisfies Record<ThemeImageKind, keyof ClassStyle>;

const JENIS_GAMBAR_TEMA = Object.keys(FIELD_GAMBAR_TEMA) as ThemeImageKind[];

const PESAN_GAMBAR_TEMA = {
  missing: "Kirim satu gambar.",
  empty: "Gambar tema tidak boleh kosong.",
  tooLarge: "Ukuran gambar tema maksimal 5 MB.",
  type: "Hanya gambar JPG, PNG, WEBP, atau GIF yang didukung.",
} as const;

/**
 * Menyimpan tema beserta gambar unggahannya dalam satu transaksi model.
 *
 * - Gambar di `unggahan` disimpan dan field-nya diarahkan ke path internal.
 * - Path internal di `style` hanya boleh menunjuk gambar milik kelas ini sendiri.
 * - Gambar unggahan yang tidak lagi dipakai `style` dihapus.
 */
async function simpanTema(
  classId: string,
  style: ClassStyle,
  unggahan: Partial<Record<ThemeImageKind, ImageData>>,
): Promise<ClassDto> {
  const hapus: ThemeImageKind[] = [];

  for (const kind of JENIS_GAMBAR_TEMA) {
    const field = FIELD_GAMBAR_TEMA[kind];
    if (unggahan[kind]) continue;

    const url = style[field];
    if (url?.startsWith("/") && !isInternalImageUrl(url, themeImagePath(classId, kind))) {
      throw new ValidationError("Data yang dikirim tidak valid.", {
        [field]: [`${field} hanya boleh menunjuk gambar unggahan kelas ini.`],
      });
    }
    if (!isInternalImageUrl(url, themeImagePath(classId, kind))) hapus.push(kind);
  }

  const row = await classModel.saveTheme(classId, { style, unggahan, hapus });
  if (!row) throw new NotFoundError("Kelas tidak ditemukan.");

  return toClassDto(row);
}

/**Mengajukan kelas baru */
export async function createClass(input: unknown): Promise<ClassDto> {
  const { name, isListed, memberLimit } = createClassSchema.parse(input);
  const user = await requireAuth();
  // Kode undangan dibuat model, tidak pernah dari body.
  const row = await classModel.create({ name, createdBy: user.id, isListed, memberLimit });
  return toClassDto(row);
}

/**List kelas yang diikuti pengguna */
export async function listMyClasses(
  searchParams: URLSearchParams,
): Promise<{ items: MyClassDto[]; meta: ListMeta }> {
  const { page, limit } = paginationSchema.parse(Object.fromEntries(searchParams));
  const user = await requireAuth();
  const { rows, total } = await classModel.listByUser(user.id, { page, limit });

  return {
    items: rows.map(({ classData, role }) => ({ ...toClassDto(classData), role })),
    meta: { page, limit, total },
  };
}

/**
 * Daftar kelas terdaftar (aktif dan `isListed`) untuk dicari lalu dimasuki lewat
 * `POST /classes/{classId}/join` tanpa kode. Siapa yang boleh: semua pengguna yang login.
 */
export async function listListedClasses(
  searchParams: URLSearchParams,
): Promise<{ items: ListedClassDto[]; meta: ListMeta }> {
  await requireAuth();
  const { page, limit, q } = listedClassQuerySchema.parse(Object.fromEntries(searchParams));
  const { rows, total } = await classModel.listPublic({ page, limit }, q);

  return {
    items: rows.map((row) => ({
      id: row.id,
      name: row.name,
      style: (row.style as ListedClassDto["style"]) ?? null,
    })),
    meta: { page, limit, total },
  };
}

/**Info kelas beserta anggota di dalamnya */
export async function getClass(classId: string): Promise<MyClassDto> {
  const { classData, role } = await requireClassMember(classId);

  // Superadmin yang bukan anggota juga mendapat `null`, sama seperti `/access`.
  // Jangan diganti menjadi `role ?? "member"`: frontend akan mengira dia anggota.
  return {
    ...toClassDto(classData),
    role,
  };
}

/**List antrian pengajuan kelas */
export async function listClassRequests(
  searchParams: URLSearchParams,
): Promise<{ items: ClassRequestDto[]; meta: ListMeta }> {
  const { page, limit, status } = classRequestQuerySchema.parse(Object.fromEntries(searchParams));

  await requireSuperadmin();

  const { rows, total } = await classModel.listRequests({ page, limit }, { status });

  return {
    items: rows.map(({ classData, requesterName }) => ({
      ...toClassDto(classData),
      // Kode undangan hanya ditampilkan selama pengajuan menunggu. Setelah kelas aktif,
      // kodenya dibaca lewat `GET /classes`, yang hanya berisi kelas yang masih diikuti.
      // Tanpa ini, pengaju yang sudah keluar tetap melihat kode terbaru dan bisa masuk lagi.
      inviteCode: classData.status === "pending" ? (classData.inviteCode ?? null) : null,
      requesterName: requesterName ?? null,
    })),
    meta: { page, limit, total },
  };
}

/**
 * Daftar pengajuan kelas milik pengguna yang sedang login, berhalaman.
 *
 * Dipakai pengaju untuk memantau status pengajuannya sendiri: pending, active,
 * rejected, atau archived. Kelas yang ditolak membawa rejectionReason supaya
 * pengaju tahu apa yang harus diperbaiki sebelum mengajukan ulang.
 */
export async function listMyClassRequests(
  searchParams: URLSearchParams,
): Promise<{ items: ClassRequestDto[]; meta: ListMeta }> {
  const { page, limit, status } = myClassRequestQuerySchema.parse(Object.fromEntries(searchParams));
  const user = await requireAuth();

  const { rows, total } = await classModel.listRequests(
    { page, limit },
    { createdBy: user.id, status },
  );

  return {
    items: rows.map(({ classData, requesterName }) => ({
      ...toClassDto(classData),
      // Kode undangan hanya ditampilkan selama pengajuan menunggu. Setelah kelas aktif,
      // kodenya dibaca lewat `GET /classes`, yang hanya berisi kelas yang masih diikuti.
      // Tanpa ini, pengaju yang sudah keluar tetap melihat kode terbaru dan bisa masuk lagi.
      inviteCode: classData.status === "pending" ? (classData.inviteCode ?? null) : null,
      requesterName: requesterName ?? null,
    })),
    meta: { page, limit, total },
  };
}

/**Menolak pengajuan beserta alasannya, yang dibaca pengaju sebagai rejectionReason */
export async function rejectClassRequest(classId: string, input: unknown): Promise<ClassDto> {
  const { reason } = rejectClassRequestSchema.parse(input);
  await requireSuperadmin();

  const row = await classModel.rejectRequest(classId, reason);
  if (!row) throw new NotFoundError("Pengajuan kelas tidak ditemukan.");

  return toClassDto(row);
}

/** Menyetujui pengajuan kelas. Yang mengajukan menjadi admin kelas. */
export async function approveClassRequest(classId: string): Promise<ClassDto> {
  await requireSuperadmin();

  const row = await classModel.approveRequest(classId);
  if (!row) throw new NotFoundError("Pengajuan kelas tidak ditemukan.");

  return toClassDto(row);
}

/**
 * Mengatur tampilan kelas dengan body JSON. Hanya admin kelas.
 * `logoUrl`, `bannerUrl`, dan `backgroundUrl` berisi tautan eksternal, `null`, atau
 * path gambar unggahan kelas ini yang sudah ada.
 */
export async function updateClassTheme(classId: string, input: unknown): Promise<ClassDto> {
  const style = classStyleSchema.parse(input);
  await requireClassAdmin(classId);

  return simpanTema(classId, style, {});
}

/**
 * Mengatur tampilan kelas dengan `multipart/form-data`, sekaligus mengunggah gambar.
 * Hanya admin kelas. Izin diperiksa sebelum body dibaca.
 *
 * Field: `color`, `textColor`, lalu per gambar salah satu dari berkas (`logo`,
 * `banner`, `background`) atau teks (`logoUrl`, `bannerUrl`, `backgroundUrl`).
 * Teks kosong atau tidak dikirim berarti gambar itu dihapus.
 *
 * Gambar dan tema disimpan bersama, jadi menutup formulir tanpa menyimpan tidak
 * mengubah apa pun dan unggahan yang gagal tidak mengganti gambar lama.
 */
export async function updateClassThemeWithImages(
  classId: string,
  bacaForm: () => Promise<FormData>,
): Promise<ClassDto> {
  await requireClassAdmin(classId);
  const form = await bacaForm();

  const teks = (nama: string) => {
    const nilai = form.get(nama);
    return typeof nilai === "string" ? nilai : undefined;
  };

  const masukan: Record<string, string | null | undefined> = {
    color: teks("color"),
    textColor: teks("textColor"),
  };
  const adaBerkas = (kind: ThemeImageKind) => form.get(kind) instanceof File;
  for (const kind of JENIS_GAMBAR_TEMA) {
    const field = FIELD_GAMBAR_TEMA[kind];
    masukan[field] = adaBerkas(kind)
      ? `${themeImagePath(classId, kind)}?v=${Date.now()}`
      : teks(field) || null;
  }
  const style = classStyleSchema.parse(masukan);

  const unggahan: Partial<Record<ThemeImageKind, ImageData>> = {};
  for (const kind of JENIS_GAMBAR_TEMA) {
    if (!adaBerkas(kind)) continue;
    unggahan[kind] = await readUploadedImage(form, {
      field: kind,
      maxSize: MAX_IMAGE_SIZE,
      messages: PESAN_GAMBAR_TEMA,
    });
  }

  return simpanTema(classId, style, unggahan);
}

/** Mengambil isi biner gambar tema kelas. Hanya anggota kelas atau superadmin. */
export async function getClassThemeImage(classId: string, kindInput: string) {
  const kind = themeImageKindSchema.parse(kindInput);
  await requireClassMember(classId);

  const gambar = await classModel.findThemeImage(classId, kind);
  if (!gambar) throw new NotFoundError("Gambar tema kelas tidak ditemukan.");

  return gambar;
}

/**Mengubah nama, isListed, dan memberLimit kelas, atau meminta kode undangan baru */
export async function updateClass(classId: string, input: unknown): Promise<ClassDto> {
  // Body kosong `{}` sudah ditolak skema (400), jadi yang sampai ke sini
  // selalu membawa minimal satu field.
  const perubahan = updateClassSchema.parse(input);
  await requireClassAdmin(classId);

  const row = await classModel.updateSettings(classId, perubahan);
  if (!row) throw new NotFoundError("Kelas tidak ditemukan.");

  return toClassDto(row);
}

/**
 * Mengarsipkan kelas. Isinya tetap bisa dibaca anggota, tetapi tidak bisa diubah lagi.
 * Siapa yang boleh : Admin kelas tersebut. Arsip tidak bisa dibatalkan.
 */
export async function archiveClass(classId: string): Promise<ClassDto> {
  await requireClassAdmin(classId);

  const row = await classModel.archive(classId);
  if (!row) throw new NotFoundError("Kelas tidak ditemukan.");

  return toClassDto(row);
}

/**
 * Menghapus kelas beserta seluruh isinya secara permanen.
 * Siapa yang boleh : Superadmin.
 */
export async function deleteClass(classId: string): Promise<null> {
  await requireSuperadmin();

  const terhapus = await classModel.deletePermanently(classId);
  if (!terhapus) throw new NotFoundError("Kelas tidak ditemukan.");

  return null;
}

/**
 * Mengembalikan tema kelas ke bawaan, untuk tema yang disalahgunakan.
 * Siapa yang boleh : Superadmin. Berlaku juga untuk kelas yang diarsipkan.
 */
export async function resetClassTheme(classId: string): Promise<ClassDto> {
  await requireSuperadmin();

  const row = await classModel.updateSettings(classId, { style: null }, { allowArchived: true });
  if (!row) throw new NotFoundError("Kelas tidak ditemukan.");

  await classModel.removeAllThemeImages(classId).catch(() => undefined);
  return toClassDto(row);
}

/**
 * Membatalkan pengajuan kelas milik sendiri yang belum diputuskan.
 * Siapa yang boleh : Pengaju kelas itu.
 */
export async function cancelClassRequest(requestId: string): Promise<null> {
  const user = await requireAuth();

  const batal = await classModel.cancelRequest(requestId, user.id);
  if (!batal) throw new NotFoundError("Pengajuan kelas tidak ditemukan.");

  return null;
}
