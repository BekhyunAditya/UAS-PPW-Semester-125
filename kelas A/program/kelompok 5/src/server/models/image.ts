import "server-only";

/** Isi biner satu gambar yang disimpan di database. */
export type ImageData = {
  fileType: string;
  fileSize: number;
  fileData: Buffer;
};
