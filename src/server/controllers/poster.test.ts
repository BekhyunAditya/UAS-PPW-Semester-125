import { beforeEach, describe, expect, it, vi } from "vitest";
import { ZodError } from "zod";

import { ForbiddenError, NotFoundError, ValidationError } from "@/server/http";
import { posterModel } from "@/server/models/poster";
import { requireSuperadmin } from "@/server/permissions";
import { MAX_IMAGE_SIZE } from "@/types/api/image";

import {
  createPoster,
  createPosterWithImage,
  deletePoster,
  getPosterImage,
  listPosters,
  reorderPosters,
  updatePoster,
  uploadPosterImage,
} from "./poster";

vi.mock("@/server/permissions", () => ({ requireSuperadmin: vi.fn() }));
vi.mock("@/server/models/poster", () => ({
  posterModel: {
    findById: vi.fn(),
    list: vi.fn(),
    listActive: vi.fn(),
    create: vi.fn(),
    createWithImage: vi.fn(),
    update: vi.fn(),
    findImage: vi.fn(),
    upsertImage: vi.fn(),
    reorder: vi.fn(),
    remove: vi.fn(),
  },
}));

const waktu = new Date("2026-11-22T03:00:00Z");

const superadmin = {
  id: "user-admin",
  name: "Zaki",
  email: "zaki@example.com",
  image: null as string | null,
  isSuperadmin: true,
};

function barisPoster(ubah: Record<string, unknown> = {}) {
  return {
    id: "poster-1",
    title: "Selamat Datang",
    imageUrl: "https://example.test/poster.png",
    isActive: true,
    sortOrder: 0,
    createdAt: waktu,
    updatedAt: waktu,
    ...ubah,
  };
}

function kueri(isi = "") {
  return new URLSearchParams(isi);
}

beforeEach(() => {
  vi.resetAllMocks();
  vi.mocked(requireSuperadmin).mockResolvedValue(superadmin as never);
});

describe("listPosters", () => {
  it("menampilkan poster aktif tanpa meminta login", async () => {
    vi.mocked(posterModel.listActive).mockResolvedValue({
      rows: [barisPoster()],
      total: 1,
    } as never);

    const hasil = await listPosters(kueri());

    expect(requireSuperadmin).not.toHaveBeenCalled();
    expect(posterModel.listActive).toHaveBeenCalledWith({ page: 1, limit: 20 });
    expect(posterModel.list).not.toHaveBeenCalled();
    expect(hasil.meta).toEqual({ page: 1, limit: 20, total: 1 });
    expect(hasil.items[0]).toEqual({
      id: "poster-1",
      title: "Selamat Datang",
      imageUrl: "https://example.test/poster.png",
      isActive: true,
      sortOrder: 0,
      createdAt: waktu.toISOString(),
      updatedAt: waktu.toISOString(),
    });
  });

  it("meminta superadmin dan memakai daftar lengkap saat status all", async () => {
    vi.mocked(posterModel.list).mockResolvedValue({
      rows: [barisPoster({ isActive: false })],
      total: 1,
    } as never);

    const hasil = await listPosters(kueri("status=all"));

    expect(requireSuperadmin).toHaveBeenCalled();
    expect(posterModel.list).toHaveBeenCalledWith({ page: 1, limit: 20 });
    expect(posterModel.listActive).not.toHaveBeenCalled();
    expect(hasil.items[0]).toMatchObject({ id: "poster-1", isActive: false });
  });

  it("membaca page dan limit dari query", async () => {
    vi.mocked(posterModel.listActive).mockResolvedValue({ rows: [], total: 0 } as never);

    await listPosters(kueri("page=3&limit=5"));

    expect(posterModel.listActive).toHaveBeenCalledWith({ page: 3, limit: 5 });
  });

  it("menolak limit di atas 100 sebelum memanggil model", async () => {
    await expect(listPosters(kueri("limit=101"))).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.listActive).not.toHaveBeenCalled();
    expect(posterModel.list).not.toHaveBeenCalled();
  });

  it("menolak status di luar active dan all", async () => {
    await expect(listPosters(kueri("status=draft"))).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.listActive).not.toHaveBeenCalled();
  });

  it("meneruskan penolakan izin saat status all", async () => {
    vi.mocked(requireSuperadmin).mockRejectedValue(new ForbiddenError());

    await expect(listPosters(kueri("status=all"))).rejects.toBeInstanceOf(ForbiddenError);
    expect(posterModel.list).not.toHaveBeenCalled();
  });
});

describe("createPoster", () => {
  it("menyimpan poster setelah izin superadmin lolos", async () => {
    vi.mocked(posterModel.create).mockResolvedValue(barisPoster() as never);

    const hasil = await createPoster({
      title: "  Selamat Datang  ",
      imageUrl: "https://example.test/poster.png",
    });

    expect(posterModel.create).toHaveBeenCalledWith({
      title: "Selamat Datang",
      imageUrl: "https://example.test/poster.png",
      isActive: undefined,
      sortOrder: undefined,
    });
    expect(requireSuperadmin).toHaveBeenCalled();
    expect(hasil).toMatchObject({ id: "poster-1", sortOrder: 0 });
  });

  it("meneruskan isActive dan sortOrder bila dikirim", async () => {
    vi.mocked(posterModel.create).mockResolvedValue(
      barisPoster({ isActive: false, sortOrder: 3 }) as never,
    );

    await createPoster({
      title: "Poster Lama",
      imageUrl: "https://example.test/lama.png",
      isActive: false,
      sortOrder: 3,
    });

    expect(posterModel.create).toHaveBeenCalledWith({
      title: "Poster Lama",
      imageUrl: "https://example.test/lama.png",
      isActive: false,
      sortOrder: 3,
    });
  });

  it("menolak judul kosong sebelum memanggil model", async () => {
    await expect(
      createPoster({ title: "   ", imageUrl: "https://example.test/poster.png" }),
    ).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.create).not.toHaveBeenCalled();
  });

  it("menolak judul lebih dari 150 karakter", async () => {
    await expect(
      createPoster({ title: "a".repeat(151), imageUrl: "https://example.test/poster.png" }),
    ).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.create).not.toHaveBeenCalled();
  });

  it("menolak imageUrl yang bukan http atau https", async () => {
    await expect(
      createPoster({ title: "Selamat Datang", imageUrl: "ftp://example.test/poster.png" }),
    ).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.create).not.toHaveBeenCalled();
  });

  it("menolak sortOrder negatif", async () => {
    await expect(
      createPoster({
        title: "Selamat Datang",
        imageUrl: "https://example.test/poster.png",
        sortOrder: -1,
      }),
    ).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.create).not.toHaveBeenCalled();
  });

  it("menolak yang bukan superadmin tanpa memanggil model", async () => {
    vi.mocked(requireSuperadmin).mockRejectedValue(new ForbiddenError());

    await expect(
      createPoster({ title: "Selamat Datang", imageUrl: "https://example.test/poster.png" }),
    ).rejects.toBeInstanceOf(ForbiddenError);
    expect(posterModel.create).not.toHaveBeenCalled();
  });
});

describe("updatePoster", () => {
  it("meneruskan hanya field yang dikirim ke model", async () => {
    vi.mocked(posterModel.update).mockResolvedValue(barisPoster({ title: "Judul Baru" }) as never);

    const hasil = await updatePoster("poster-1", { title: "Judul Baru" });

    expect(requireSuperadmin).toHaveBeenCalled();
    expect(posterModel.update).toHaveBeenCalledWith("poster-1", { title: "Judul Baru" });
    expect(hasil).toMatchObject({ id: "poster-1", title: "Judul Baru" });
  });

  it("menolak body kosong sebelum memanggil model", async () => {
    await expect(updatePoster("poster-1", {})).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.update).not.toHaveBeenCalled();
  });

  it("mengubah keadaan aktif poster", async () => {
    vi.mocked(posterModel.update).mockResolvedValue(barisPoster({ isActive: false }) as never);

    await updatePoster("poster-1", { isActive: false });

    expect(posterModel.update).toHaveBeenCalledWith("poster-1", { isActive: false });
  });

  it("menolak imageUrl yang bukan http atau https", async () => {
    await expect(
      updatePoster("poster-1", { imageUrl: "javascript:alert(1)" }),
    ).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.update).not.toHaveBeenCalled();
  });

  it("melempar NotFoundError bila model mengembalikan null", async () => {
    vi.mocked(posterModel.update).mockResolvedValue(null as never);

    await expect(updatePoster("poster-1", { title: "Judul Baru" })).rejects.toBeInstanceOf(
      NotFoundError,
    );
  });

  it("menolak yang bukan superadmin tanpa memanggil model", async () => {
    vi.mocked(requireSuperadmin).mockRejectedValue(new ForbiddenError());

    await expect(updatePoster("poster-1", { title: "Judul Baru" })).rejects.toBeInstanceOf(
      ForbiddenError,
    );
    expect(posterModel.update).not.toHaveBeenCalled();
  });
});

describe("deletePoster", () => {
  it("menghapus poster lalu mengembalikan null", async () => {
    vi.mocked(posterModel.remove).mockResolvedValue(true);

    await expect(deletePoster("poster-1")).resolves.toBeNull();
    expect(requireSuperadmin).toHaveBeenCalled();
    expect(posterModel.remove).toHaveBeenCalledWith("poster-1");
  });

  it("melempar NotFoundError bila poster tidak ada", async () => {
    vi.mocked(posterModel.remove).mockResolvedValue(false);

    await expect(deletePoster("poster-1")).rejects.toBeInstanceOf(NotFoundError);
  });

  it("menolak yang bukan superadmin tanpa memanggil model", async () => {
    vi.mocked(requireSuperadmin).mockRejectedValue(new ForbiddenError());

    await expect(deletePoster("poster-1")).rejects.toBeInstanceOf(ForbiddenError);
    expect(posterModel.remove).not.toHaveBeenCalled();
  });
});

describe("reorderPosters", () => {
  it("mengubah urutan sesuai kiriman lalu mengembalikan null", async () => {
    vi.mocked(posterModel.reorder).mockResolvedValue(true);

    await expect(
      reorderPosters({
        items: [
          { id: "poster-1", sortOrder: 2 },
          { id: "poster-2", sortOrder: 1 },
        ],
      }),
    ).resolves.toBeNull();
    expect(requireSuperadmin).toHaveBeenCalled();
    expect(posterModel.reorder).toHaveBeenCalledWith([
      { id: "poster-1", sortOrder: 2 },
      { id: "poster-2", sortOrder: 1 },
    ]);
  });

  it("melempar NotFoundError bila model mengembalikan false", async () => {
    vi.mocked(posterModel.reorder).mockResolvedValue(false);

    await expect(
      reorderPosters({ items: [{ id: "poster-hilang", sortOrder: 1 }] }),
    ).rejects.toBeInstanceOf(NotFoundError);
    expect(posterModel.reorder).toHaveBeenCalled();
  });

  it("meneruskan ValidationError ID berulang dari model apa adanya", async () => {
    vi.mocked(posterModel.reorder).mockRejectedValue(
      new ValidationError("Satu poster hanya boleh muncul sekali dalam perubahan urutan."),
    );

    await expect(
      reorderPosters({
        items: [
          { id: "poster-1", sortOrder: 1 },
          { id: "poster-1", sortOrder: 2 },
        ],
      }),
    ).rejects.toBeInstanceOf(ValidationError);
  });

  it("menolak daftar kosong sebelum memanggil model", async () => {
    await expect(reorderPosters({ items: [] })).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.reorder).not.toHaveBeenCalled();
  });

  it("menolak sortOrder negatif sebelum memanggil model", async () => {
    await expect(
      reorderPosters({ items: [{ id: "poster-1", sortOrder: -1 }] }),
    ).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.reorder).not.toHaveBeenCalled();
  });

  it("menolak yang bukan superadmin tanpa memanggil model", async () => {
    vi.mocked(requireSuperadmin).mockRejectedValue(new ForbiddenError());

    await expect(
      reorderPosters({ items: [{ id: "poster-1", sortOrder: 1 }] }),
    ).rejects.toBeInstanceOf(ForbiddenError);
    expect(posterModel.reorder).not.toHaveBeenCalled();
  });
});

function buatFormPoster(
  file?: File,
  fields: Record<string, string> = { title: "Poster Baru" },
): () => Promise<FormData> {
  return async () => {
    const form = new FormData();
    for (const [kunci, nilai] of Object.entries(fields)) form.append(kunci, nilai);
    if (file !== undefined) form.append("file", file);
    return form;
  };
}

const gambarPoster = new File([new Uint8Array([1, 2, 3])], "poster.webp", {
  type: "image/webp",
});

const barisDenganGambar = () =>
  barisPoster({
    imageUrl: "/api/v1/posters/poster-1/image?v=1",
  });

describe("createPosterWithImage", () => {
  it("memeriksa izin superadmin sebelum membaca body", async () => {
    vi.mocked(requireSuperadmin).mockRejectedValue(new ForbiddenError());
    const bacaForm = vi.fn();

    await expect(createPosterWithImage(bacaForm)).rejects.toBeInstanceOf(ForbiddenError);
    expect(bacaForm).not.toHaveBeenCalled();
    expect(posterModel.createWithImage).not.toHaveBeenCalled();
  });

  it("menyimpan poster dan gambar dalam satu panggilan model", async () => {
    vi.mocked(posterModel.createWithImage).mockResolvedValue(barisDenganGambar() as never);

    const hasil = await createPosterWithImage(
      buatFormPoster(gambarPoster, {
        title: "  Poster Baru  ",
        isActive: "false",
        sortOrder: "3",
      }),
    );

    expect(posterModel.createWithImage).toHaveBeenCalledWith({
      id: expect.any(String),
      title: "Poster Baru",
      imageUrl: expect.stringMatching(/^\/api\/v1\/posters\/[0-9a-f-]+\/image\?v=\d+$/),
      isActive: false,
      sortOrder: 3,
      image: expect.objectContaining({
        fileType: "image/webp",
        fileSize: 3,
      }),
    });
    expect(hasil).toMatchObject({
      id: "poster-1",
      imageUrl: "/api/v1/posters/poster-1/image?v=1",
    });
  });

  it("menolak poster tanpa gambar", async () => {
    await expect(createPosterWithImage(buatFormPoster())).rejects.toBeInstanceOf(ValidationError);
    expect(posterModel.createWithImage).not.toHaveBeenCalled();
  });

  it("menolak judul kosong sebelum memanggil model", async () => {
    await expect(
      createPosterWithImage(buatFormPoster(gambarPoster, { title: "   " })),
    ).rejects.toBeInstanceOf(ZodError);
    expect(posterModel.createWithImage).not.toHaveBeenCalled();
  });

  it("menolak gambar lebih dari 5 MB", async () => {
    const besar = new File([new Uint8Array(MAX_IMAGE_SIZE + 1)], "besar.webp", {
      type: "image/webp",
    });

    await expect(createPosterWithImage(buatFormPoster(besar))).rejects.toBeInstanceOf(
      ValidationError,
    );
  });

  it("menolak jenis berkas selain gambar", async () => {
    const pdf = new File([new Uint8Array([1])], "poster.pdf", { type: "application/pdf" });

    await expect(createPosterWithImage(buatFormPoster(pdf))).rejects.toBeInstanceOf(
      ValidationError,
    );
  });
});

describe("uploadPosterImage", () => {
  it("memeriksa izin superadmin sebelum membaca body", async () => {
    vi.mocked(requireSuperadmin).mockRejectedValue(new ForbiddenError());
    const bacaForm = vi.fn();

    await expect(uploadPosterImage("poster-1", bacaForm)).rejects.toBeInstanceOf(ForbiddenError);
    expect(bacaForm).not.toHaveBeenCalled();
    expect(posterModel.upsertImage).not.toHaveBeenCalled();
  });

  it("mengganti gambar dan mengembalikan poster terbaru", async () => {
    vi.mocked(posterModel.upsertImage).mockResolvedValue(barisDenganGambar() as never);

    const hasil = await uploadPosterImage("poster-1", buatFormPoster(gambarPoster));

    expect(posterModel.upsertImage).toHaveBeenCalledWith(
      "poster-1",
      expect.objectContaining({ fileType: "image/webp", fileSize: 3 }),
      expect.stringMatching(/^\/api\/v1\/posters\/poster-1\/image\?v=\d+$/),
    );
    expect(hasil.imageUrl).toContain("/api/v1/posters/poster-1/image");
  });

  it("melempar NotFoundError bila poster tidak ada", async () => {
    vi.mocked(posterModel.upsertImage).mockResolvedValue(null);

    await expect(
      uploadPosterImage("poster-hilang", buatFormPoster(gambarPoster)),
    ).rejects.toBeInstanceOf(NotFoundError);
  });

  it("menolak bila field file tidak dikirim", async () => {
    await expect(uploadPosterImage("poster-1", buatFormPoster())).rejects.toBeInstanceOf(
      ValidationError,
    );
    expect(posterModel.upsertImage).not.toHaveBeenCalled();
  });
});

describe("getPosterImage", () => {
  it("mengembalikan data biner gambar poster", async () => {
    const gambar = { fileType: "image/webp", fileSize: 3, fileData: Buffer.from([1, 2, 3]) };
    vi.mocked(posterModel.findImage).mockResolvedValue(gambar);

    await expect(getPosterImage("poster-1")).resolves.toEqual(gambar);
    expect(requireSuperadmin).not.toHaveBeenCalled();
  });

  it("melempar NotFoundError bila poster belum punya gambar unggahan", async () => {
    vi.mocked(posterModel.findImage).mockResolvedValue(null);

    await expect(getPosterImage("poster-1")).rejects.toBeInstanceOf(NotFoundError);
  });
});
