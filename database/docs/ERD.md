# ERD BEMP ILMU KOMPUTER

```mermaid
erDiagram
    direction LR
    users {
        bigint_unsigned id PK
        varchar(255) name
        varchar(255) email UK
        timestamp email_verified_at "NULL"
        varchar(255) password
        varchar(100) remember_token "NULL"
        timestamp created_at "NULL"
        timestamp updated_at "NULL"
        int_unsigned id_divisi FK "NULL"
        varchar(20) nim UK
        varchar(20) no_whatsapp "NULL"
        smallint_unsigned angkatan "NULL"
        enum role "ENUM('STAFF','SEKRETARIS','BENDAHARA','ADMIN')"
        enum status "ENUM('AKTIF','NONAKTIF')"
        tinyint(1) must_change_password
        varchar(100) jabatan "NULL"
    }
    divisi {
        int_unsigned id_divisi PK
        varchar(100) nama_divisi UK
        text deskripsi "NULL"
        tinyint(1) aktif
        timestamp created_at
        timestamp updated_at
    }
    periodeOprec["periode_oprec"] {
        int_unsigned id_periode PK
        varchar(120) nama_periode
        datetime tanggal_buka
        datetime tanggal_tutup
        enum status "ENUM('DRAFT','DIBUKA','DITUTUP')"
        timestamp created_at
        timestamp updated_at
        text persyaratan "NULL"
    }
    pendaftaran {
        int_unsigned id_pendaftaran PK
        int_unsigned id_periode FK "UK gabungan: id_periode + nim"
        int_unsigned id_divisi_1 FK
        int_unsigned id_divisi_2 FK "NULL"
        bigint_unsigned id_user FK, UK "NULL"
        varchar(120) nama
        varchar(20) nim "UK gabungan: id_periode + nim"
        varchar(191) email
        varchar(20) no_whatsapp
        smallint_unsigned angkatan "NULL"
        text alasan
        varchar(500) tautan_berkas "NULL"
        varchar(255) berkas_krs "NULL"
        varchar(255) berkas_cv "NULL"
        enum status "ENUM('MENDAFTAR','SELEKSI_BERKAS','WAWANCARA','LOLOS','DITOLAK')"
        text catatan_seleksi "NULL"
        timestamp created_at
        timestamp updated_at
        int_unsigned id_divisi_diterima FK "NULL"
    }
    rapat {
        int_unsigned id_rapat PK
        int_unsigned id_divisi FK "NULL"
        bigint_unsigned dibuat_oleh FK
        varchar(160) agenda
        text deskripsi "NULL"
        varchar(160) lokasi
        datetime mulai
        datetime selesai
        enum status "ENUM('TERJADWAL','BERLANGSUNG','SELESAI','DIBATALKAN')"
        varchar(255) kode_absensi_hash "NULL"
        datetime absensi_dibuka_pada "NULL"
        datetime absensi_ditutup_pada "NULL"
        tinyint(1) sesi_absensi_aktif
        timestamp created_at
        timestamp updated_at
    }
    absensi {
        int_unsigned id_absensi PK
        int_unsigned id_rapat FK "UK gabungan: id_rapat + id_user"
        bigint_unsigned id_user FK "UK gabungan: id_rapat + id_user"
        enum status "ENUM('HADIR','IZIN','ALPA')"
        datetime waktu_absen "NULL"
        bigint_unsigned dicatat_oleh FK "NULL"
        varchar(255) keterangan "NULL"
        timestamp created_at
        timestamp updated_at
    }
    pengumuman {
        int_unsigned id_pengumuman PK
        bigint_unsigned dibuat_oleh FK
        varchar(180) judul
        text isi
        enum kategori "ENUM('OPEN_RECRUITMENT','RAPAT','KEGIATAN','AKADEMIK','SOSIAL')"
        enum status "ENUM('DRAFT','AKTIF','ARSIP')"
        enum visibilitas "ENUM('PUBLIK','INTERNAL')"
        varchar(255) gambar "NULL"
        datetime tanggal_publikasi "NULL"
        timestamp created_at
        timestamp updated_at
    }
    programKerja["program_kerja"] {
        int_unsigned id_program_kerja PK
        bigint_unsigned dibuat_oleh FK
        varchar(180) judul
        varchar(255) ringkasan "NULL"
        text deskripsi
        varchar(255) gambar "NULL"
        enum kategori "ENUM('AKADEMIK','SOSIAL','KREATIF')"
        enum status "ENUM('DRAFT','AKTIF','ARSIP')"
        date tanggal_pelaksanaan "NULL"
        timestamp created_at
        timestamp updated_at
    }
    profilBemp["profil_bemp"] {
        tinyint_unsigned id_profil PK
        varchar(150) nama_organisasi
        text deskripsi
        text visi "NULL"
        text misi "NULL"
        varchar(255) gambar "NULL"
        timestamp created_at
        timestamp updated_at
        varchar(191) email "NULL"
        varchar(255) alamat "NULL"
        varchar(255) instagram "NULL"
        varchar(255) tiktok "NULL"
        varchar(255) youtube "NULL"
    }
    kritikSaran["kritik_saran"] {
        int_unsigned id_kritik_saran PK
        varchar(120) nama "NULL"
        varchar(191) email "NULL"
        varchar(150) subjek "NULL"
        enum kategori "ENUM('KRITIK','SARAN','MASUKAN','LAINNYA')"
        text pesan
        enum status "ENUM('BARU','DIBACA','SELESAI')"
        timestamp created_at
        timestamp updated_at
    }
    pengaturanDanus["pengaturan_danus"] {
        int_unsigned id_event PK
        bigint_unsigned dibuat_oleh FK
        varchar(150) nama_event
        datetime pemesanan_mulai
        datetime pemesanan_tutup
        datetime pengambilan_mulai
        datetime pengambilan_selesai
        varchar(200) lokasi_pengambilan
        varchar(255) gambar_qris "NULL"
        enum status "ENUM('DRAFT','DIBUKA','DITUTUP')"
        timestamp created_at
        timestamp updated_at
    }
    menuDanus["menu_danus"] {
        int_unsigned id_menu PK
        int_unsigned id_event FK "UK gabungan: id_event + nama_produk"
        varchar(120) nama_produk "UK gabungan: id_event + nama_produk"
        enum kategori "ENUM('MAKANAN','MINUMAN','MERCHANDISE')"
        text deskripsi "NULL"
        decimal harga "DECIMAL(14,2)"
        int_unsigned stok
        varchar(20) satuan "NULL"
        varchar(255) foto "NULL"
        tinyint(1) aktif
        timestamp created_at
        timestamp updated_at
    }
    pesananDanus["pesanan_danus"] {
        int_unsigned id_pesanan PK
        int_unsigned id_event FK
        varchar(40) kode_pesanan UK
        varchar(120) nama_pembeli
        varchar(20) no_whatsapp
        decimal total "DECIMAL(14,2)"
        enum metode_pembayaran "ENUM('TUNAI','QRIS')"
        enum metode_penerimaan "ENUM('AMBIL','ANTAR')"
        varchar(5) jam_penerimaan "NULL"
        varchar(255) lokasi_pengantaran "NULL"
        enum status_pembayaran "ENUM('MENUNGGU','LUNAS','DITOLAK')"
        enum status_pesanan "ENUM('DIBUAT','SIAP_DIAMBIL','DIAMBIL','DIBATALKAN','TIDAK_DIAMBIL')"
        varchar(255) bukti_pembayaran "NULL"
        timestamp batas_waktu_bayar "NULL"
        bigint_unsigned diverifikasi_oleh FK "NULL"
        datetime waktu_verifikasi "NULL"
        datetime diambil_pada "NULL"
        datetime dibatalkan_pada "NULL"
        varchar(255) catatan "NULL"
        timestamp created_at
        timestamp updated_at
    }
    itemPesanan["item_pesanan"] {
        int_unsigned id_item PK
        int_unsigned id_pesanan FK "UK gabungan: id_pesanan + id_menu"
        int_unsigned id_menu FK "UK gabungan: id_pesanan + id_menu"
        int_unsigned jumlah
        decimal harga_satuan "DECIMAL(14,2)"
        timestamp created_at
        timestamp updated_at
    }
    mutasiStok["mutasi_stok"] {
        int_unsigned id_mutasi PK
        int_unsigned id_menu FK
        int_unsigned id_pesanan FK "NULL"
        bigint_unsigned dicatat_oleh FK "NULL"
        enum jenis "ENUM('MASUK','KELUAR')"
        enum aktivitas "ENUM('STOK_AWAL','RESTOCK','PESANAN','PEMBATALAN','KOREKSI')"
        int_unsigned jumlah
        int_unsigned stok_sebelum
        int_unsigned stok_sesudah
        varchar(255) keterangan "NULL"
        timestamp created_at
    }
    kategoriKas["kategori_kas"] {
        int_unsigned id_kategori PK
        varchar(80) nama_kategori UK
        enum jenis "ENUM('MASUK','KELUAR') NULL"
        timestamp created_at
        timestamp updated_at
    }
    kas {
        int_unsigned id_kas PK
        int_unsigned id_pesanan FK, UK "NULL"
        bigint_unsigned dicatat_oleh FK
        date tanggal
        enum jenis "ENUM('MASUK','KELUAR')"
        varchar(255) keterangan "NULL"
        decimal jumlah "DECIMAL(14,2)"
        timestamp created_at
        timestamp updated_at
        int_unsigned id_kategori FK
    }

    divisi |o..o{ users : "id_divisi"
    periodeOprec ||..o{ pendaftaran : "id_periode"
    divisi ||..o{ pendaftaran : "id_divisi_1"
    divisi |o..o{ pendaftaran : "id_divisi_2"
    users |o..o| pendaftaran : "id_user"
    divisi |o..o{ pendaftaran : "id_divisi_diterima"
    divisi |o..o{ rapat : "id_divisi"
    users ||..o{ rapat : "dibuat_oleh"
    rapat ||..o{ absensi : "id_rapat"
    users ||..o{ absensi : "id_user"
    users |o..o{ absensi : "dicatat_oleh"
    users ||..o{ pengumuman : "dibuat_oleh"
    users ||..o{ programKerja : "dibuat_oleh"
    users ||..o{ pengaturanDanus : "dibuat_oleh"
    pengaturanDanus ||..o{ menuDanus : "id_event"
    pengaturanDanus ||..o{ pesananDanus : "id_event"
    users |o..o{ pesananDanus : "diverifikasi_oleh"
    pesananDanus ||..o{ itemPesanan : "id_pesanan"
    menuDanus ||..o{ itemPesanan : "id_menu"
    menuDanus ||..o{ mutasiStok : "id_menu"
    pesananDanus |o..o{ mutasiStok : "id_pesanan"
    users |o..o{ mutasiStok : "dicatat_oleh"
    pesananDanus |o..o| kas : "id_pesanan"
    users ||..o{ kas : "dicatat_oleh"
    kategoriKas ||..o{ kas : "id_kategori"
```
