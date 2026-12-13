import type { MetadataRoute } from "next";

/**
 * Manifest PWA (`/manifest.webmanifest`). Pemilik: Aqil.
 *
 * Wajib ada supaya iPhone bisa memasang Klass lewat "Add to Home Screen". Web push di iOS
 * hanya berjalan bila Klass dibuka dari ikon Home Screen dengan `display: "standalone"`.
 * Warna mengikuti token `--ds-color-paper-bg` dan `--ds-color-ink` di `tokens.css`.
 */
export default function manifest(): MetadataRoute.Manifest {
  return {
    name: "Klass",
    short_name: "Klass",
    description: "Kelas, materi, jadwal, dan tugas dalam satu tempat.",
    start_url: "/dashboard",
    scope: "/",
    display: "standalone",
    background_color: "#fdfdfb",
    theme_color: "#fdfdfb",
    lang: "id",
    icons: [
      { src: "/icons/icon-192.png", sizes: "192x192", type: "image/png", purpose: "any" },
      { src: "/icons/icon-512.png", sizes: "512x512", type: "image/png", purpose: "any" },
      {
        src: "/icons/icon-maskable-512.png",
        sizes: "512x512",
        type: "image/png",
        purpose: "maskable",
      },
    ],
  };
}
