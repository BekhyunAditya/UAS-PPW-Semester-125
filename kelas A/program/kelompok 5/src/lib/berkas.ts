/** Memformat ukuran berkas menjadi teks ringkas, mis. `512 KB` atau `1,4 MB`. */
export function formatUkuranBerkas(bytes: number | null | undefined): string {
  if (bytes === null || bytes === undefined) return "-";
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;

  return `${(bytes / (1024 * 1024)).toFixed(1).replace(".", ",")} MB`;
}
