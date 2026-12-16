"use client";

import { Crop, Pencil, Trash2, Upload } from "lucide-react";
import { useRouter } from "next/navigation";
import { useRef, useState } from "react";

import { AvatarPengguna } from "@/components/shared/avatar-pengguna";
import { Dialog } from "@/components/shared/dialog";
import { EditorFoto } from "@/components/shared/editor-foto";
import {
  Field,
  FieldError,
  FieldHint,
  FieldInput,
  FieldLabel,
  FieldTextarea,
} from "@/components/shared/form";
import { ToastRegion, useToast } from "@/components/shared/toast";
import { TombolKertas } from "@/components/shared/tombol-kertas";
import { propsEditorFoto, useEditorFoto } from "@/components/shared/use-editor-foto";
import { api, ApiError } from "@/lib/api-client";
import { formatUkuranBerkas } from "@/lib/berkas";
import { MAX_AVATAR_SIZE, type ProfileDto } from "@/types/api/profile";

const OPSI_FOTO_PROFIL = {
  rasio: 1,
  bentukLingkaran: true,
  lebarOutput: 512,
  judul: "Potong foto profil (1:1)",
  maksUkuranHasil: MAX_AVATAR_SIZE,
} as const;

/**
 * Dialog ubah profil lengkap: nama, NIM, deskripsi/bio, dan unggah foto profil
 * (melewati editor crop 1:1). Semua data bisa diubah kecuali email.
 */
type ProfilAwal = {
  nama: string;
  email: string;
  image: string | null;
  nim: string | null;
  bio: string | null;
};

/** `details` zod berbentuk `{ name: ["pesan"] }`; ambil pesan pertama. */
function pesanField(details: unknown, field: string): string | null {
  if (!details || typeof details !== "object") return null;

  const nilai = (details as Record<string, unknown>)[field];
  if (!Array.isArray(nilai) || nilai.length === 0) return null;

  return typeof nilai[0] === "string" ? nilai[0] : null;
}

export function UbahProfil({ nama, email, image, nim, bio }: ProfilAwal) {
  const [terbuka, setTerbuka] = useState(false);
  const { daftar, tampilkan, tutup } = useToast();

  return (
    <>
      <TombolKertas
        variant="secondary"
        size="sm"
        className="profil-ubah__tombol"
        onClick={() => setTerbuka(true)}
      >
        <Pencil size={13} strokeWidth={2.4} aria-hidden="true" />
        Ubah profil
      </TombolKertas>

      <Dialog terbuka={terbuka} saatTutup={() => setTerbuka(false)} judul="Ubah profil">
        {terbuka ? (
          <FormUbahProfil
            awal={{ nama, email, image, nim, bio }}
            saatSelesai={(pesan) => {
              setTerbuka(false);
              tampilkan(pesan, "sukses");
            }}
            saatBatal={() => setTerbuka(false)}
          />
        ) : null}
      </Dialog>

      <ToastRegion daftar={daftar} saatTutup={tutup} />
    </>
  );
}

function FormUbahProfil({
  awal,
  saatSelesai,
  saatBatal,
}: {
  awal: ProfilAwal;
  saatSelesai: (pesan: string) => void;
  saatBatal: () => void;
}) {
  const router = useRouter();
  const inputBerkasRef = useRef<HTMLInputElement>(null);
  const foto = useEditorFoto(OPSI_FOTO_PROFIL);

  const [nama, setNama] = useState(awal.nama);
  const [nim, setNim] = useState(awal.nim ?? "");
  const [bio, setBio] = useState(awal.bio ?? "");

  const [menyimpan, setMenyimpan] = useState(false);
  const [galat, setGalat] = useState<string | null>(null);
  const [salahNama, setSalahNama] = useState<string | null>(null);
  const [salahNim, setSalahNim] = useState<string | null>(null);
  const [salahBio, setSalahBio] = useState<string | null>(null);

  const namaRapi = nama.trim();
  const nimRapi = nim.trim();
  const bioRapi = bio.trim();
  const bolehSimpan =
    namaRapi.length >= 3 && namaRapi.length <= 50 && nimRapi.length <= 40 && bioRapi.length <= 280;

  const gambarTampil = foto.hapus ? null : (foto.pratinjauUrl ?? awal.image);
  const adaFoto = Boolean(gambarTampil);

  function pilihBerkas(event: React.ChangeEvent<HTMLInputElement>) {
    const berkas = event.target.files?.[0] ?? null;
    event.target.value = "";
    setGalat(null);
    foto.pilihBerkas(berkas);
  }

  async function simpan() {
    setMenyimpan(true);
    setGalat(null);
    setSalahNama(null);
    setSalahNim(null);
    setSalahBio(null);
    foto.setSalah(null);

    try {
      let namaAkhir = namaRapi;
      const adaUbahTeks =
        namaRapi !== awal.nama ||
        (nimRapi || null) !== (awal.nim ?? null) ||
        (bioRapi || null) !== (awal.bio ?? null);

      if (adaUbahTeks) {
        const { data } = await api<ProfileDto>("/profile", {
          method: "PATCH",
          body: JSON.stringify({
            name: namaRapi,
            nim: nimRapi === "" ? null : nimRapi,
            bio: bioRapi === "" ? null : bioRapi,
          }),
        });
        namaAkhir = data.name;
      }

      if (foto.berkasSiap) {
        const form = new FormData();
        form.append("file", foto.berkasSiap);
        const { data } = await api<ProfileDto>("/profile/avatar", {
          method: "POST",
          body: form,
        });
        namaAkhir = data.name;
      } else if (foto.hapus && awal.image) {
        const { data } = await api<ProfileDto>("/profile/avatar", {
          method: "DELETE",
        });
        namaAkhir = data.name;
      }

      router.refresh();
      saatSelesai(
        foto.berkasSiap
          ? `Foto profil dan data "${namaAkhir}" berhasil diperbarui.`
          : foto.hapus && awal.image
            ? `Foto profil dihapus. Profil "${namaAkhir}" diperbarui.`
            : `Profil "${namaAkhir}" berhasil diperbarui.`,
      );
    } catch (kesalahan) {
      if (kesalahan instanceof ApiError) {
        const pesanNama = pesanField(kesalahan.details, "name");
        const pesanNim = pesanField(kesalahan.details, "nim");
        const pesanBio = pesanField(kesalahan.details, "bio");
        const pesanBerkas = pesanField(kesalahan.details, "file");

        if (pesanNama) setSalahNama(pesanNama);
        if (pesanNim) setSalahNim(pesanNim);
        if (pesanBio) setSalahBio(pesanBio);
        if (pesanBerkas) foto.setSalah(pesanBerkas);
        if (!pesanNama && !pesanNim && !pesanBio && !pesanBerkas) {
          setGalat(kesalahan.message);
        }
      } else {
        setGalat("Tidak bisa menghubungi server. Coba lagi.");
      }
    } finally {
      setMenyimpan(false);
    }
  }

  if (foto.berkasCrop) {
    return (
      <EditorFoto
        key={`${foto.berkasCrop.name}-${foto.berkasCrop.size}-${foto.berkasCrop.lastModified}`}
        berkas={foto.berkasCrop}
        {...propsEditorFoto(OPSI_FOTO_PROFIL)}
        saatSelesai={foto.selesaiCrop}
        saatBatal={foto.batalCrop}
      />
    );
  }

  return (
    <div className="profil-ubah">
      <div className="profil-ubah__pratinjau">
        <AvatarPengguna nama={namaRapi || awal.nama} image={gambarTampil} ukuran={56} />
        <div className="profil-ubah__keterangan">
          <p className="profil-ubah__nama">{namaRapi || awal.nama}</p>
          <p className="profil-ubah__email">{awal.email}</p>
        </div>
      </div>

      <Field salah={Boolean(foto.salah)}>
        <FieldLabel htmlFor="profil-foto">Foto profil (1:1)</FieldLabel>
        <input
          ref={inputBerkasRef}
          id="profil-foto"
          type="file"
          accept={foto.tipeDiizinkan.join(",")}
          className="sr-only"
          onChange={pilihBerkas}
        />

        <div className="profil-ubah__unggah">
          <TombolKertas
            type="button"
            variant="secondary"
            size="sm"
            onClick={() => inputBerkasRef.current?.click()}
          >
            <Upload size={14} strokeWidth={2.2} aria-hidden="true" />
            {adaFoto ? "Ganti foto" : "Pilih foto"}
          </TombolKertas>

          {foto.berkasMentah ? (
            <TombolKertas type="button" variant="secondary" size="sm" onClick={foto.potongUlang}>
              <Crop size={13} strokeWidth={2.2} aria-hidden="true" />
              Potong ulang
            </TombolKertas>
          ) : null}

          {adaFoto ? (
            <button type="button" className="profil-ubah__hapus-foto" onClick={foto.tandaiHapus}>
              <Trash2 size={13} aria-hidden="true" />
              Hapus foto
            </button>
          ) : null}
        </div>

        {foto.berkasSiap ? (
          <p className="profil-ubah__berkas">
            Siap diunggah: <strong>{foto.berkasSiap.name}</strong> (
            {formatUkuranBerkas(foto.berkasSiap.size)})
          </p>
        ) : null}

        {foto.salah ? (
          <FieldError>{foto.salah}</FieldError>
        ) : (
          <FieldHint>
            JPG, PNG, WEBP, atau GIF · dipotong otomatis 1:1. Foto Google dipakai saat pertama
            daftar.
          </FieldHint>
        )}
      </Field>

      <Field salah={Boolean(salahNama)}>
        <FieldLabel htmlFor="profil-nama">Nama</FieldLabel>
        <FieldInput
          id="profil-nama"
          value={nama}
          maxLength={50}
          autoComplete="name"
          onChange={(e) => setNama(e.target.value)}
        />
        {salahNama ? (
          <FieldError>{salahNama}</FieldError>
        ) : (
          <FieldHint>3–50 karakter. Nama ini tampil di daftar anggota dan tugas.</FieldHint>
        )}
      </Field>

      <Field salah={Boolean(salahNim)}>
        <FieldLabel htmlFor="profil-nim">NIM</FieldLabel>
        <FieldInput
          id="profil-nim"
          value={nim}
          maxLength={40}
          placeholder="Contoh: 230101001"
          onChange={(e) => setNim(e.target.value)}
        />
        {salahNim ? (
          <FieldError>{salahNim}</FieldError>
        ) : (
          <FieldHint>
            Opsional, maksimal 40 karakter. Kosongkan bila tidak ingin ditampilkan.
          </FieldHint>
        )}
      </Field>

      <Field salah={Boolean(salahBio)}>
        <FieldLabel htmlFor="profil-bio">Deskripsi singkat</FieldLabel>
        <FieldTextarea
          id="profil-bio"
          rows={3}
          maxLength={280}
          placeholder="Tulis catatan singkat tentang dirimu, jurusan, atau angkatan…"
          value={bio}
          onChange={(e) => setBio(e.target.value)}
        />
        {salahBio ? (
          <FieldError>{salahBio}</FieldError>
        ) : (
          <FieldHint>
            {bio.length}/280 karakter. Kosongkan untuk memakai deskripsi bawaan.
          </FieldHint>
        )}
      </Field>

      {galat ? <FieldError>{galat}</FieldError> : null}

      <p className="profil-ubah__catatan">
        Email tidak dapat diubah karena terikat dengan akun login.
      </p>

      <div className="modal__footer profil-ubah__aksi">
        <TombolKertas variant="secondary" size="sm" onClick={saatBatal}>
          Batal
        </TombolKertas>
        <TombolKertas
          variant="primary"
          size="sm"
          sedangMemproses={menyimpan}
          disabled={!bolehSimpan}
          onClick={simpan}
        >
          Simpan
        </TombolKertas>
      </div>
    </div>
  );
}
