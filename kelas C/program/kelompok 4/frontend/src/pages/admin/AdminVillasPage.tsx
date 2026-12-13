import React, { useEffect, useMemo, useState } from 'react';
import { Plus, Pencil, Trash2, Check, Star, Search, ChevronLeft, ChevronRight } from 'lucide-react';
import { AdminLayout } from '../../components/AdminLayout';
import { ConfirmModal, Modal } from '../../components/Modal';
import { ImagePickerField } from '../../components/ImagePickerField';
import { INDONESIA_PROVINCES, normalizeProvinceName } from '../../data/indonesiaProvinces';
import { useApp } from '../../context/AppContext';
import { Villa } from '../../types';
import { formatIDR } from '../../utils/format';

const PROPERTY_PRESETS = [
  { label: 'Villa Sunset View', value: '/images/villa-sunset.jpg' },
  { label: 'Villa Sunset Deck', value: '/images/villa-sunset-2.jpg' },
  { label: 'Villa Green Forest', value: '/images/villa-forest.jpg' },
  { label: 'Villa Ocean Breeze', value: '/images/villa-ocean.jpg' },
  { label: 'Villa Senja Ubud', value: '/images/villa-ubud.jpg' },
  { label: 'Hotel Nusantara', value: '/images/hotel-nusantara.jpg' },
];

const PAGE_SIZE = 20;

export const AdminVillasPage: React.FC = () => {
  const { adminVillas: villas, isLoading, addVilla, updateVilla, deleteVilla, verifyVilla } = useApp();
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<Villa | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<Villa | null>(null);
  const [typeFilter, setTypeFilter] = useState<'all' | 'villa' | 'hotel'>('all');
  const [searchQuery, setSearchQuery] = useState('');
  const [regionFilter, setRegionFilter] = useState('Semua');
  const [page, setPage] = useState(1);
  const [submitting, setSubmitting] = useState(false);
  const [deleting, setDeleting] = useState(false);

  const [propertyType, setPropertyType] = useState<'villa' | 'hotel'>('villa');
  const [name, setName] = useState('');
  const [location, setLocation] = useState('');
  const [region, setRegion] = useState<string>('Jawa Barat');
  const [price, setPrice] = useState('1500000');
  const [bedrooms, setBedrooms] = useState('2');
  const [maxGuests, setMaxGuests] = useState('4');
  const [facilitiesText, setFacilitiesText] = useState('Wi-Fi, AC, Parkir Luas');
  const [description, setDescription] = useState('');
  const [image, setImage] = useState('/images/villa-sunset.jpg');

  const regions = useMemo(() => {
    const unique = Array.from(new Set(villas.map((v) => v.region).filter(Boolean)));
    unique.sort((a, b) => a.localeCompare(b, 'id'));
    return ['Semua', ...unique];
  }, [villas]);

  const counts = useMemo(() => {
    const villaCount = villas.filter((v) => v.propertyType !== 'hotel').length;
    const hotelCount = villas.filter((v) => v.propertyType === 'hotel').length;
    return { all: villas.length, villa: villaCount, hotel: hotelCount };
  }, [villas]);

  const filteredVillas = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return villas.filter((v) => {
      if (typeFilter !== 'all' && v.propertyType !== typeFilter) return false;
      if (regionFilter !== 'Semua' && v.region !== regionFilter) return false;
      if (!q) return true;
      return (
        v.name.toLowerCase().includes(q) ||
        v.location.toLowerCase().includes(q) ||
        v.region.toLowerCase().includes(q)
      );
    });
  }, [villas, typeFilter, regionFilter, searchQuery]);

  const totalPages = Math.max(1, Math.ceil(filteredVillas.length / PAGE_SIZE));
  const currentPage = Math.min(page, totalPages);
  const paginatedVillas = filteredVillas.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);
  const rangeStart = filteredVillas.length === 0 ? 0 : (currentPage - 1) * PAGE_SIZE + 1;
  const rangeEnd = Math.min(currentPage * PAGE_SIZE, filteredVillas.length);

  useEffect(() => {
    setPage(1);
  }, [typeFilter, regionFilter, searchQuery]);

  const openAdd = () => {
    setEditing(null);
    setPropertyType('villa');
    setName('');
    setLocation('');
    setRegion('Jawa Barat');
    setPrice('1500000');
    setBedrooms('2');
    setMaxGuests('4');
    setFacilitiesText('Wi-Fi, AC, Parkir Luas');
    setDescription('');
    setImage('/images/villa-sunset.jpg');
    setModalOpen(true);
  };

  const openEdit = (v: Villa) => {
    setEditing(v);
    setPropertyType(v.propertyType || 'villa');
    setName(v.name);
    setLocation(v.location);
    setRegion(normalizeProvinceName(v.region));
    setPrice(String(v.pricePerNight));
    setBedrooms(String(v.bedrooms));
    setMaxGuests(String(v.maxGuests));
    setFacilitiesText(v.facilities.join(', '));
    setDescription(v.description);
    setImage(v.image);
    setModalOpen(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim() || !location.trim()) return;
    setSubmitting(true);
    try {
      const numericPrice = Math.max(100000, Number(price) || 1000000);
      const bedroomCount = Math.min(255, Math.max(1, Number(bedrooms) || 2));
      const guestCap = Math.min(255, Math.max(1, Number(maxGuests) || 4));
      const parsedFacilities = facilitiesText
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);
      const finalFacilities = parsedFacilities.length > 0 ? parsedFacilities : ['Wi-Fi', 'AC'];

      let ok = false;
      if (editing) {
        ok = await updateVilla({
          ...editing,
          propertyType,
          name: name.trim(),
          location: location.trim(),
          region,
          pricePerNight: numericPrice,
          bedrooms: bedroomCount,
          maxGuests: guestCap,
          facilities: finalFacilities,
          description: description.trim() || editing.description,
          image,
        });
      } else {
        ok = await addVilla({
          propertyType,
          name: name.trim(),
          location: location.trim(),
          region,
          pricePerNight: numericPrice,
          image,
          gallery: [image],
          description: description.trim(),
          facilities: finalFacilities,
          maxGuests: guestCap,
          bedrooms: bedroomCount,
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
      await deleteVilla(deleteTarget.id);
      setDeleteTarget(null);
    } finally {
      setDeleting(false);
    }
  };

  return (
    <AdminLayout
      title="Kelola Villa & Hotel"
      subtitle="Tambah, perbarui, verifikasi, atau hapus properti villa maupun hotel TripStay."
      action={
        <button
          type="button"
          onClick={openAdd}
          className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider transition-colors"
        >
          <Plus className="w-4 h-4" aria-hidden="true" />
          Tambah Properti
        </button>
      }
    >
      <div className="space-y-3">
        <div className="flex flex-wrap items-center gap-2">
          {(['all', 'villa', 'hotel'] as const).map((ft) => (
            <button
              key={ft}
              type="button"
              onClick={() => setTypeFilter(ft)}
              className={`px-4 min-h-[44px] rounded-xl text-xs font-semibold transition-colors ${
                typeFilter === ft
                  ? 'bg-[#171717] text-white'
                  : 'bg-white border border-[#949490] text-[#525252] hover:text-[#171717]'
              }`}
            >
              {ft === 'all'
                ? `Semua (${counts.all})`
                : ft === 'villa'
                  ? `Villa (${counts.villa})`
                  : `Hotel (${counts.hotel})`}
            </button>
          ))}
        </div>

        <div className="flex flex-col sm:flex-row sm:items-center gap-3">
          <label
            htmlFor="admin-villa-search"
            className="flex-1 flex items-center gap-2.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] bg-white focus-within:border-[#171717]"
          >
            <span className="sr-only">Cari nama properti atau lokasi</span>
            <Search className="w-4 h-4 text-[#525252] shrink-0" aria-hidden="true" />
            <input
              id="admin-villa-search"
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Cari nama villa, hotel, kota, atau provinsi..."
              className="w-full min-w-0 bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
            />
          </label>
          <select
            value={regionFilter}
            onChange={(e) => setRegionFilter(e.target.value)}
            aria-label="Filter provinsi properti"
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
            <strong className="text-[#171717]">{filteredVillas.length}</strong>
          </span>
        </div>
      </div>

      {isLoading && villas.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat daftar properti...</p>
        </div>
      ) : villas.length > 0 && filteredVillas.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
          <p className="font-display text-lg font-bold text-[#171717]">
            Tidak ada properti yang cocok dengan pencarian.
          </p>
          <p className="text-xs text-[#525252]">Coba ubah kata kunci atau filter provinsi.</p>
          <button
            type="button"
            onClick={() => {
              setTypeFilter('all');
              setRegionFilter('Semua');
              setSearchQuery('');
            }}
            className="px-4 min-h-[44px] rounded-xl bg-[#D9381E] text-white text-xs font-semibold"
          >
            Reset Filter
          </button>
        </div>
      ) : filteredVillas.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
          <p className="font-display text-lg font-bold text-[#171717]">Belum ada properti di kategori ini</p>
          <p className="text-xs text-[#525252]">Tambahkan unit villa atau hotel untuk mulai menerima reservasi.</p>
          <button
            type="button"
            onClick={openAdd}
            className="px-4 min-h-[44px] rounded-xl bg-[#D9381E] text-white text-xs font-semibold"
          >
            Tambah Properti Pertama
          </button>
        </div>
      ) : (
        <div className="space-y-4">
          {paginatedVillas.map((v) => (
            <div
              key={v.id}
              className="bg-white border border-[#DDDDDD] rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
            >
              <div className="flex items-center gap-4 min-w-0">
                <img
                  src={v.image}
                  alt={v.name}
                  width={96}
                  height={80}
                  loading="lazy"
                  decoding="async"
                  onError={(e) => {
                    e.currentTarget.src = '/images/villa-sunset.jpg';
                  }}
                  className="w-24 h-20 rounded-xl object-cover shrink-0"
                />
                <div className="space-y-1 min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-display text-lg font-bold text-[#171717] truncate">{v.name}</h2>
                    <span className="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase bg-[#A8D9FB]/60 text-[#171717]">
                      {v.propertyType === 'hotel' ? 'Hotel' : 'Villa'}
                    </span>
                    {v.status && (
                      <span
                        className={`px-2 py-0.5 rounded-md text-[11px] font-bold uppercase ${
                          v.status === 'active'
                            ? 'bg-[#F5D45F] text-[#171717]'
                            : 'bg-[#F5F2EC] text-[#525252]'
                        }`}
                      >
                        {v.status}
                      </span>
                    )}
                  </div>
                  <p className="text-xs text-[#525252]">{v.location}</p>
                  <div className="flex flex-wrap items-center gap-x-3 gap-y-1 pt-0.5">
                    <span className="text-sm font-bold text-[#D9381E]">
                      {formatIDR(v.pricePerNight)}/malam
                    </span>
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#FEF8E2] text-xs font-bold text-[#171717]">
                      <Star className="w-3 h-3 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                      {v.rating > 0 ? v.rating.toFixed(1) : 'Baru'}
                    </span>
                  </div>
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-2 shrink-0">
                {v.status !== 'active' && (
                  <button
                    type="button"
                    onClick={() => verifyVilla(v.id, 'active')}
                    className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl bg-[#171717] text-white text-xs font-semibold"
                  >
                    <Check className="w-3.5 h-3.5" aria-hidden="true" />
                    Aktifkan
                  </button>
                )}
                <button
                  type="button"
                  onClick={() => openEdit(v)}
                  className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] hover:border-[#171717] text-xs font-semibold text-[#171717]"
                >
                  <Pencil className="w-3.5 h-3.5" aria-hidden="true" />
                  Edit
                </button>
                <button
                  type="button"
                  onClick={() => setDeleteTarget(v)}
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
        title={editing ? 'Edit Properti' : 'Tambah Properti Baru'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div className="sm:col-span-2">
              <label htmlFor="villa-name" className="block text-xs font-semibold mb-1 text-[#171717]">
                Nama Properti
              </label>
              <input
                id="villa-name"
                type="text"
                required
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="Contoh: Villa Harmoni Alam"
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="villa-type" className="block text-xs font-semibold mb-1 text-[#171717]">
                Tipe Properti
              </label>
              <select
                id="villa-type"
                value={propertyType}
                onChange={(e) => setPropertyType(e.target.value as 'villa' | 'hotel')}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm bg-white"
              >
                <option value="villa">Villa</option>
                <option value="hotel">Hotel</option>
              </select>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="villa-loc" className="block text-xs font-semibold mb-1 text-[#171717]">
                Kota / Area
              </label>
              <input
                id="villa-loc"
                type="text"
                required
                value={location}
                onChange={(e) => setLocation(e.target.value)}
                placeholder="Ubud, Bali"
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="villa-reg" className="block text-xs font-semibold mb-1 text-[#171717]">
                Provinsi (38 Provinsi)
              </label>
              <select
                id="villa-reg"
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

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label htmlFor="villa-price" className="block text-xs font-semibold mb-1 text-[#171717]">
                Harga/Malam
              </label>
              <input
                id="villa-price"
                type="number"
                required
                min={100000}
                value={price}
                onChange={(e) => setPrice(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="villa-beds" className="block text-xs font-semibold mb-1 text-[#171717]">
                Kamar
              </label>
              <input
                id="villa-beds"
                type="number"
                required
                min={1}
                max={255}
                value={bedrooms}
                onChange={(e) => setBedrooms(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="villa-guests" className="block text-xs font-semibold mb-1 text-[#171717]">
                Maks Tamu
              </label>
              <input
                id="villa-guests"
                type="number"
                required
                min={1}
                max={255}
                value={maxGuests}
                onChange={(e) => setMaxGuests(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
          </div>

          <div>
            <label htmlFor="villa-fac" className="block text-xs font-semibold mb-1 text-[#171717]">
              Fasilitas (pisahkan dengan koma)
            </label>
            <input
              id="villa-fac"
              type="text"
              value={facilitiesText}
              onChange={(e) => setFacilitiesText(e.target.value)}
              placeholder="Wi-Fi, AC, Kolam Renang"
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>

          <ImagePickerField
            label="Foto Sampul Properti"
            value={image}
            onChange={setImage}
            presets={PROPERTY_PRESETS}
            fallbackSrc="/images/villa-sunset.jpg"
          />

          <div>
            <label htmlFor="villa-desc" className="block text-xs font-semibold mb-1 text-[#171717]">
              Deskripsi
            </label>
            <textarea
              id="villa-desc"
              rows={3}
              required
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder="Deskripsi singkat properti..."
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full py-3.5 rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white text-sm font-semibold"
          >
            {submitting
              ? 'Menyimpan...'
              : editing
                ? 'Simpan Perubahan'
                : propertyType === 'hotel'
                  ? 'Simpan Hotel'
                  : 'Simpan Villa'}
          </button>
        </form>
      </Modal>

      <ConfirmModal
        open={Boolean(deleteTarget)}
        title="Hapus Properti?"
        description={`Properti ${deleteTarget?.name || ''} akan dihapus atau dinonaktifkan jika sudah memiliki riwayat reservasi.`}
        confirmLabel="Ya, Hapus"
        busy={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
      />
    </AdminLayout>
  );
};
