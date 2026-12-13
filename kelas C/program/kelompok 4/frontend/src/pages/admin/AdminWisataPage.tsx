import React, { useEffect, useMemo, useState } from 'react';
import { Plus, Pencil, Trash2, Search, ChevronLeft, ChevronRight } from 'lucide-react';
import { AdminLayout } from '../../components/AdminLayout';
import { ConfirmModal, Modal } from '../../components/Modal';
import { ImagePickerField } from '../../components/ImagePickerField';
import { INDONESIA_PROVINCES, normalizeProvinceName } from '../../data/indonesiaProvinces';
import { useApp } from '../../context/AppContext';
import { Wisata } from '../../types';
import { formatIDR } from '../../utils/format';

const WISATA_PRESETS = [
  { label: 'Pantai Dreamland', value: '/images/wisata-dreamland.jpg' },
  { label: 'Kawah Putih', value: '/images/wisata-kawah.jpg' },
  { label: 'Taman Budaya', value: '/images/wisata-taman.jpg' },
];

const PAGE_SIZE = 20;

export const AdminWisataPage: React.FC = () => {
  const { adminWisata: wisataList, isLoading, addWisata, updateWisata, deleteWisata } = useApp();
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<Wisata | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<Wisata | null>(null);
  const [searchQuery, setSearchQuery] = useState('');
  const [regionFilter, setRegionFilter] = useState('Semua');
  const [page, setPage] = useState(1);
  const [submitting, setSubmitting] = useState(false);
  const [deleting, setDeleting] = useState(false);

  const [name, setName] = useState('');
  const [location, setLocation] = useState('');
  const [region, setRegion] = useState('Bali');
  const [ticketPrice, setTicketPrice] = useState('30000');
  const [openHours, setOpenHours] = useState('07.00 - 18.00 WIB');
  const [description, setDescription] = useState('');
  const [facilitiesText, setFacilitiesText] = useState('Parkir, Toilet, Area Makan');
  const [image, setImage] = useState('/images/wisata-dreamland.jpg');

  const regions = useMemo(() => {
    const unique = Array.from(new Set(wisataList.map((w) => w.region).filter(Boolean)));
    unique.sort((a, b) => a.localeCompare(b, 'id'));
    return ['Semua', ...unique];
  }, [wisataList]);

  const filteredWisata = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return wisataList.filter((w) => {
      if (regionFilter !== 'Semua' && w.region !== regionFilter) return false;
      if (!q) return true;
      return (
        w.name.toLowerCase().includes(q) ||
        w.location.toLowerCase().includes(q) ||
        w.region.toLowerCase().includes(q)
      );
    });
  }, [wisataList, regionFilter, searchQuery]);

  const totalPages = Math.max(1, Math.ceil(filteredWisata.length / PAGE_SIZE));
  const currentPage = Math.min(page, totalPages);
  const paginatedWisata = filteredWisata.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);
  const rangeStart = filteredWisata.length === 0 ? 0 : (currentPage - 1) * PAGE_SIZE + 1;
  const rangeEnd = Math.min(currentPage * PAGE_SIZE, filteredWisata.length);

  useEffect(() => {
    setPage(1);
  }, [regionFilter, searchQuery]);

  const openAdd = () => {
    setEditing(null);
    setName('');
    setLocation('');
    setRegion('Bali');
    setTicketPrice('30000');
    setOpenHours('07.00 - 18.00 WIB');
    setDescription('');
    setFacilitiesText('Parkir, Toilet, Area Makan');
    setImage('/images/wisata-dreamland.jpg');
    setModalOpen(true);
  };

  const openEdit = (w: Wisata) => {
    setEditing(w);
    setName(w.name);
    setLocation(w.location);
    setRegion(normalizeProvinceName(w.region));
    setTicketPrice(String(w.ticketPrice));
    setOpenHours(w.openHours);
    setDescription(w.description);
    setFacilitiesText(w.facilities.join(', '));
    setImage(w.image);
    setModalOpen(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim() || !location.trim()) return;
    setSubmitting(true);
    try {
      const priceNum = Math.max(5000, Number(ticketPrice) || 25000);
      const parsedFacilities = facilitiesText
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);
      const finalFacilities = parsedFacilities.length > 0 ? parsedFacilities : ['Parkir', 'Toilet'];

      let ok = false;
      if (editing) {
        ok = await updateWisata({
          ...editing,
          name: name.trim(),
          location: location.trim(),
          region,
          ticketPrice: priceNum,
          openHours,
          description: description.trim() || editing.description,
          facilities: finalFacilities,
          image,
        });
      } else {
        ok = await addWisata({
          name: name.trim(),
          location: location.trim(),
          region,
          ticketPrice: priceNum,
          openHours,
          image,
          description: description.trim(),
          facilities: finalFacilities,
          featured: true,
        });
      }
      if (ok) setModalOpen(false);
    } finally {
      setSubmitting(false);
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      await deleteWisata(deleteTarget.id);
      setDeleteTarget(null);
    } finally {
      setDeleting(false);
    }
  };

  return (
    <AdminLayout
      title="Kelola Destinasi Wisata"
      subtitle="Kelola daftar destinasi wisata, jam buka, dan harga tiket masuk."
      action={
        <button
          type="button"
          onClick={openAdd}
          className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider"
        >
          <Plus className="w-4 h-4" aria-hidden="true" />
          Tambah Destinasi
        </button>
      }
    >
      <div className="flex flex-col sm:flex-row sm:items-center gap-3">
        <label
          htmlFor="admin-wisata-search"
          className="flex-1 flex items-center gap-2.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] bg-white focus-within:border-[#171717]"
        >
          <span className="sr-only">Cari destinasi wisata atau lokasi</span>
          <Search className="w-4 h-4 text-[#525252] shrink-0" aria-hidden="true" />
          <input
            id="admin-wisata-search"
            type="text"
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder="Cari nama destinasi, kota, atau provinsi..."
            className="w-full min-w-0 bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
          />
        </label>
        <select
          value={regionFilter}
          onChange={(e) => setRegionFilter(e.target.value)}
          aria-label="Filter provinsi wisata"
          className="px-3.5 min-h-[44px] rounded-xl border border-[#949490] bg-white text-sm font-medium text-[#171717]"
        >
          {regions.map((prov) => (
            <option key={prov} value={prov}>
              Provinsi: {prov}
            </option>
          ))}
        </select>
        <span className="text-xs text-[#525252] shrink-0">
          Menampilkan <strong className="text-[#171717]">{rangeStart}-{rangeEnd}</strong> dari{' '}
          <strong className="text-[#171717]">{filteredWisata.length}</strong>
        </span>
      </div>

      {isLoading && wisataList.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat daftar destinasi wisata...</p>
        </div>
      ) : wisataList.length > 0 && filteredWisata.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
          <p className="font-display text-lg font-bold text-[#171717]">
            Tidak ada destinasi yang cocok dengan pencarian.
          </p>
          <p className="text-xs text-[#525252]">Coba ubah kata kunci atau filter provinsi.</p>
          <button
            type="button"
            onClick={() => {
              setRegionFilter('Semua');
              setSearchQuery('');
            }}
            className="px-4 min-h-[44px] rounded-xl bg-[#D9381E] text-white text-xs font-semibold"
          >
            Reset Filter
          </button>
        </div>
      ) : wisataList.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
          <p className="font-display text-lg font-bold text-[#171717]">Belum ada destinasi wisata</p>
          <p className="text-xs text-[#525252]">Tambahkan destinasi wisata agar traveler dapat memesan tiket.</p>
          <button
            type="button"
            onClick={openAdd}
            className="px-4 min-h-[44px] rounded-xl bg-[#D9381E] text-white text-xs font-semibold"
          >
            Tambah Destinasi Pertama
          </button>
        </div>
      ) : (
        <div className="space-y-4">
          {paginatedWisata.map((w) => (
            <div
              key={w.id}
              className="bg-white border border-[#DDDDDD] rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
            >
              <div className="flex items-center gap-4 min-w-0">
                <img
                  src={w.image}
                  alt={w.name}
                  width={96}
                  height={80}
                  loading="lazy"
                  decoding="async"
                  onError={(e) => {
                    e.currentTarget.src = '/images/wisata-dreamland.jpg';
                  }}
                  className="w-24 h-20 rounded-xl object-cover shrink-0"
                />
                <div className="space-y-1 min-w-0 flex-1">
                  <h2 className="font-display text-lg font-bold text-[#171717] truncate">{w.name}</h2>
                  <p className="text-xs text-[#525252]">
                    {w.location} &bull; {w.openHours}
                  </p>
                  <p className="text-sm font-bold text-[#D9381E]">
                    {formatIDR(w.ticketPrice)}/orang
                  </p>
                </div>
              </div>

              <div className="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  onClick={() => openEdit(w)}
                  className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] hover:border-[#171717] text-xs font-semibold text-[#171717]"
                >
                  <Pencil className="w-3.5 h-3.5" aria-hidden="true" />
                  Edit
                </button>
                <button
                  type="button"
                  onClick={() => setDeleteTarget(w)}
                  className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] hover:border-[#C22D15] text-xs font-semibold text-[#C22D15]"
                >
                  <Trash2 className="w-3.5 h-3.5" aria-hidden="true" />
                  Hapus
                </button>
              </div>
            </div>
          ))}

          {totalPages > 1 && (
            <div className="flex flex-wrap items-center justify-between gap-3 pt-2">
              <p className="text-xs text-[#525252]">
                Halaman <strong className="text-[#171717]">{currentPage}</strong> dari{' '}
                <strong className="text-[#171717]">{totalPages}</strong>
              </p>
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  disabled={currentPage <= 1}
                  onClick={() => setPage((p) => Math.max(1, p - 1))}
                  className="inline-flex items-center gap-1 px-3.5 min-h-[44px] rounded-xl border border-[#949490] bg-white disabled:opacity-40 text-xs font-semibold text-[#171717]"
                >
                  <ChevronLeft className="w-4 h-4" aria-hidden="true" />
                  Sebelumnya
                </button>
                <button
                  type="button"
                  disabled={currentPage >= totalPages}
                  onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
                  className="inline-flex items-center gap-1 px-3.5 min-h-[44px] rounded-xl border border-[#949490] bg-white disabled:opacity-40 text-xs font-semibold text-[#171717]"
                >
                  Berikutnya
                  <ChevronRight className="w-4 h-4" aria-hidden="true" />
                </button>
              </div>
            </div>
          )}
        </div>
      )}

      <Modal
        open={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Edit Destinasi' : 'Tambah Destinasi Wisata'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label htmlFor="wis-name" className="block text-xs font-semibold mb-1 text-[#171717]">
              Nama Destinasi
            </label>
            <input
              id="wis-name"
              type="text"
              required
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="wis-loc" className="block text-xs font-semibold mb-1 text-[#171717]">
                Lokasi
              </label>
              <input
                id="wis-loc"
                type="text"
                required
                value={location}
                onChange={(e) => setLocation(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="wis-reg" className="block text-xs font-semibold mb-1 text-[#171717]">
                Provinsi (38 Provinsi)
              </label>
              <select
                id="wis-reg"
                value={region}
                onChange={(e) => setRegion(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm bg-white"
              >
                {INDONESIA_PROVINCES.map((prov) => (
                  <option key={prov} value={prov}>
                    {prov}
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="wis-price" className="block text-xs font-semibold mb-1 text-[#171717]">
                Tiket Masuk (Rp)
              </label>
              <input
                id="wis-price"
                type="number"
                required
                min={5000}
                value={ticketPrice}
                onChange={(e) => setTicketPrice(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="wis-hours" className="block text-xs font-semibold mb-1 text-[#171717]">
                Jam Buka
              </label>
              <input
                id="wis-hours"
                type="text"
                value={openHours}
                onChange={(e) => setOpenHours(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
          </div>

          <div>
            <label htmlFor="wis-fac" className="block text-xs font-semibold mb-1 text-[#171717]">
              Fasilitas (pisahkan dengan koma)
            </label>
            <input
              id="wis-fac"
              type="text"
              value={facilitiesText}
              onChange={(e) => setFacilitiesText(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>

          <ImagePickerField
            label="Foto Sampul Destinasi"
            value={image}
            onChange={setImage}
            presets={WISATA_PRESETS}
            fallbackSrc="/images/wisata-dreamland.jpg"
          />

          <div>
            <label htmlFor="wis-desc" className="block text-xs font-semibold mb-1 text-[#171717]">
              Deskripsi
            </label>
            <textarea
              id="wis-desc"
              rows={3}
              required
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder="Deskripsi singkat destinasi wisata..."
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full py-3.5 rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white text-sm font-semibold"
          >
            {submitting ? 'Menyimpan...' : 'Simpan Destinasi'}
          </button>
        </form>
      </Modal>

      <ConfirmModal
        open={Boolean(deleteTarget)}
        title="Hapus Destinasi Wisata?"
        description={`Destinasi ${deleteTarget?.name || ''} akan dihapus atau dinonaktifkan jika sudah memiliki riwayat reservasi.`}
        confirmLabel="Ya, Hapus"
        busy={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
      />
    </AdminLayout>
  );
};
