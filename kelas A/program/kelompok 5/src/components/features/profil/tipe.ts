import type { ScheduleStatus } from "@/types/api/schedule";

export type PeranProfil = "Admin kelas" | "PJ" | "Anggota";

export type KelasProfil = {
  id: string;
  nama: string;
  peran: PeranProfil;
  /** Subkelas yang dipegang, hanya untuk PJ. */
  pjSubkelas?: string[];
  /** `null` bila rinciannya tidak dimuat (di luar batas kelas yang dirinci, atau gagal dimuat). */
  anggota: number | null;
  aktivitas: string;
  waktu: string;
  warna: "kuning" | "biru" | "lila" | "hijau";
};

export type CatatanProfil = {
  id: string;
  judul: string;
  isi: string;
  waktu: string;
  jenis: "materi" | "jadwal" | "tugas" | "anggota";
  /** Halaman tujuan saat baris diklik. */
  href: string;
};

export type JadwalProfil = {
  id: string;
  classId: string;
  hari: string;
  jam: string;
  kelas: string;
  subkelas: string;
  status: ScheduleStatus;
  catatan: string | null;
  terdekat?: boolean;
};

export type TugasProfil = {
  id: string;
  classId: string;
  judul: string;
  kelas: string;
  subkelas: string;
  deadline: string;
  terdekat?: boolean;
};
