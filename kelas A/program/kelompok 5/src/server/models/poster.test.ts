import "server-only";
import { beforeEach, describe, expect, it, vi } from "vitest";

import { posterModel } from "./poster";
import {
  readResult,
  countResult,
  writeResult,
  query,
  resetMysqlMock,
  queueResults,
  executedSql,
  sampleTime,
} from "./testing/mysql";

vi.mock("mysql2/promise", async () => (await import("./testing/mysql")).driver);
vi.mock("@/env", () => ({ env: { DATABASE_URL: "mysql://localhost/klass_test" } }));

describe("posterModel", () => {
  beforeEach(resetMysqlMock);

  it("menampilkan hanya poster aktif dengan urutan tampilan dan total", async () => {
    queueResults(
      countResult(1),
      readResult([
        "poster",
        "Selamat Datang",
        "https://example.test/poster",
        1,
        2,
        sampleTime,
        sampleTime,
      ]),
    );

    await expect(posterModel.listActive({ page: 1, limit: 10 })).resolves.toMatchObject({
      rows: [{ id: "poster", isActive: true, sortOrder: 2 }],
      total: 1,
    });
    expect(executedSql()[1]).toContain("`posters`.`is_active` = ?");
    expect(executedSql()[1]).toContain("order by `posters`.`sort_order` asc");
  });

  it("mengubah semua posisi dalam satu transaksi", async () => {
    queueResults(writeResult, readResult(["satu"], ["dua"]), writeResult, writeResult, writeResult);

    await expect(
      posterModel.reorder([
        { id: "satu", sortOrder: 2 },
        { id: "dua", sortOrder: 1 },
      ]),
    ).resolves.toBe(true);
    // Semua urutan diubah dengan satu UPDATE.
    expect(executedSql().filter((sql) => sql.startsWith("update"))).toHaveLength(1);
    expect(executedSql()[2]).toContain("case `posters`.`id` when ? then ? when ? then ? end");
    expect(query.mock.calls[2][1]).toEqual(["satu", 2, "dua", 1, "satu", "dua"]);
    expect(executedSql().at(-1)).toBe("commit");
  });

  it("mengembalikan false tanpa menulis jika ada poster yang tidak ditemukan", async () => {
    queueResults(writeResult, readResult(["satu"]), writeResult);

    await expect(
      posterModel.reorder([
        { id: "satu", sortOrder: 2 },
        { id: "hilang", sortOrder: 1 },
      ]),
    ).resolves.toBe(false);
    expect(query).toHaveBeenCalledTimes(3);
  });

  it("menolak ID berulang sebelum membuka transaksi", async () => {
    await expect(
      posterModel.reorder([
        { id: "satu", sortOrder: 1 },
        { id: "satu", sortOrder: 2 },
      ]),
    ).rejects.toMatchObject({ status: 400 });
    expect(query).not.toHaveBeenCalled();
  });

  it("membatalkan transaksi jika penulisan urutan gagal", async () => {
    queueResults(writeResult, readResult(["satu"], ["dua"]), new Error("gagal"), writeResult);

    await expect(
      posterModel.reorder([
        { id: "satu", sortOrder: 2 },
        { id: "dua", sortOrder: 1 },
      ]),
    ).rejects.toThrow();
    expect(executedSql().at(-1)).toBe("rollback");
  });
});

describe("gambar poster", () => {
  const gambar = { fileType: "image/webp", fileSize: 3, fileData: Buffer.from([1, 2, 3]) };

  it("mengambil gambar berdasarkan posterId", async () => {
    queueResults(readResult(["image/webp", 3, Buffer.from([1, 2, 3])]));

    await expect(posterModel.findImage("poster")).resolves.toMatchObject({
      fileType: "image/webp",
      fileSize: 3,
    });
    expect(executedSql()[0]).toContain("`poster_images`.`poster_id` = ?");
  });

  it("membuat poster dan gambar dalam satu transaksi", async () => {
    queueResults(
      writeResult,
      writeResult,
      writeResult,
      readResult([
        "poster-baru",
        "Poster Baru",
        "https://klass.test/poster/poster-baru",
        1,
        0,
        sampleTime,
        sampleTime,
      ]),
      writeResult,
    );

    await expect(
      posterModel.createWithImage({
        id: "poster-baru",
        title: "Poster Baru",
        imageUrl: "https://klass.test/poster/poster-baru",
        isActive: true,
        sortOrder: 0,
        image: gambar,
      }),
    ).resolves.toMatchObject({ id: "poster-baru", title: "Poster Baru" });
    expect(executedSql().at(-1)).toBe("commit");
    expect(executedSql().some((sql) => sql.includes("insert into `poster_images`"))).toBe(true);
  });

  it("mengganti gambar dan memperbarui image_url", async () => {
    queueResults(
      writeResult,
      readResult(["poster"]),
      writeResult,
      writeResult,
      readResult([
        "poster",
        "Poster Baru",
        "https://klass.test/poster/poster?v=2",
        1,
        0,
        sampleTime,
        sampleTime,
      ]),
      writeResult,
    );

    await expect(
      posterModel.upsertImage("poster", gambar, "https://klass.test/poster/poster?v=2"),
    ).resolves.toMatchObject({ imageUrl: "https://klass.test/poster/poster?v=2" });
    expect(executedSql().some((sql) => sql.startsWith("update `posters`"))).toBe(true);
  });

  it("mengembalikan null bila poster yang akan diganti tidak ada", async () => {
    queueResults(writeResult, readResult(), writeResult);

    await expect(
      posterModel.upsertImage("hilang", gambar, "https://klass.test/poster/hilang"),
    ).resolves.toBeNull();
    expect(executedSql().at(-1)).toBe("commit");
  });
});
