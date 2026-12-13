import React, { useCallback, useEffect, useState } from 'react';
import { Plus, Pencil, Trash2, Star } from 'lucide-react';
import { PartnerLayout } from '../../components/PartnerLayout';
import { ConfirmModal, Modal } from '../../components/Modal';
import { ImagePickerField } from '../../components/ImagePickerField';
import { INDONESIA_PROVINCES, normalizeProvinceName } from '../../data/indonesiaProvinces';
import { useApp } from '../../context/AppContext';
import { api, ApiError } from '../../services/api';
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

export const PartnerPropertiesPage: React.FC = () => {
  const { showToast, refreshData } = useApp();
  const [items, setItems] = useState<Villa[]>([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<Villa | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<Villa | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [deleting, setDeleting] = useState(false);

  const [propertyType, setPropertyType] = useState<'villa' | 'hotel'>('villa');
  const [name, setName] = useState('');
  const [location, setLocation] = useState('');
  const [region, setRegion] = useState<string>('Jawa Barat');
  const [address, setAddress] = useState('');
  const [price, setPrice] = useState('1500000');
  const [bedrooms, setBedrooms] = useState('2');
  const [maxGuests, setMaxGuests] = useState('4');
  const [facilitiesText, setFacilitiesText] = useState('Wi-Fi, AC, Parkir Luas');
  const [description, setDescription] = useState('');
  const [image, setImage] = useState('/images/villa-sunset.jpg');

  const loadItems = useCallback(async () => {
    setLoading(true);
    try {
      setItems(await api.fetchPartnerProperties());
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal memuat properti mitra.', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadItems();
  }, [loadItems]);

  const openAdd = () => {
    setEditing(null);
    setPropertyType('villa');
    setName('');
    setLocation('');
    setRegion('Jawa Barat');
    setAddress('');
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
    setAddress(v.address || v.location);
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
      const payload = {
        name: name.trim(),
        property_type: propertyType,
        city: location.trim(),
        region,
        address: address.trim() || `${location.trim()}, ${region}`,
        base_price: Math.max(100000, Number(price) || 1500000),
        bedrooms: Math.min(255, Math.max(1, Number(bedrooms) || 2)),
        max_guests: Math.min(255, Math.max(1, Number(maxGuests) || 4)),
        facilities: facilitiesText
          .split(',')
          .map((s) => s.trim())
          .filter(Boolean),
        description: description.trim(),
        image_url: image,
      };
      if (editing?.backendId) {
        await api.updatePartnerProperty(editing.backendId, payload);
        showToast(`${name} diperbarui.`);
      } else {
        await api.createPartnerProperty(payload);
        showToast(`${name} berhasil didaftarkan!`);
      }
      setModalOpen(false);
      await loadItems();
      void refreshData();
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal menyimpan properti.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget?.backendId) return;
    setDeleting(true);
    try {
      await api.deletePartnerProperty(deleteTarget.backendId);
      showToast('Properti dihapus atau dinonaktifkan.', 'info');
      setDeleteTarget(null);
      await loadItems();
      void refreshData();
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal menghapus properti.', 'error');
    } finally {
      setDeleting(false);
    }
  };

  return (
    <PartnerLayout
      title="Villa & Hotel Saya"
      subtitle="Tambah, perbarui, atau hapus properti yang dikelola akun mitra ini."
      action={
        <button
          type="button"
          onClick={openAdd}
          className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider"
        >
          <Plus className="w-4 h-4" aria-hidden="true" />
          Tambah Properti
        </button>
      }
    >
      {loading && items.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat daftar properti mitra...</p>
        </div>
      ) : items.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
          <p className="font-display text-lg font-bold text-[#171717]">Belum ada properti terdaftar</p>
          <p className="text-xs text-[#525252]">Daftarkan unit villa atau hotel pertama agar dapat dipesan tamu.</p>
          <button
            type="button"
            onClick={openAdd}
            className="px-4 min-h-[44px] rounded-xl bg-[#D9381E] text-white text-xs font-semibold"
          >
            Daftarkan Properti Pertama
          </button>
        </div>
      ) : (
        <div className="space-y-4">
          {items.map((v) => (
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
                  <p className="text-xs text-[#525252]">
                    {v.location} &bull; {v.region}
                  </p>
                  <div className="flex items-center gap-3 pt-0.5">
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
        </div>
      )}

      <Modal
        open={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Edit Properti Mitra' : 'Tambah Properti Baru'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div className="sm:col-span-2">
              <label htmlFor="partner-prop-name" className="block text-xs font-semibold mb-1 text-[#171717]">
                Nama Properti
              </label>
              <input
                id="partner-prop-name"
                type="text"
                required
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="Contoh: Villa Harmoni Tropis"
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="partner-prop-type" className="block text-xs font-semibold mb-1 text-[#171717]">
                Tipe Properti
              </label>
              <select
                id="partner-prop-type"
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
              <label htmlFor="partner-prop-city" className="block text-xs font-semibold mb-1 text-[#171717]">
                Kota / Area
              </label>
              <input
                id="partner-prop-city"
                type="text"
                required
                value={location}
                onChange={(e) => setLocation(e.target.value)}
                placeholder="Bandung, Jawa Barat"
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="partner-prop-region" className="block text-xs font-semibold mb-1 text-[#171717]">
                Provinsi (38 Provinsi)
              </label>
              <select
                id="partner-prop-region"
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

          <div>
            <label htmlFor="partner-prop-addr" className="block text-xs font-semibold mb-1 text-[#171717]">
              Alamat Lengkap
            </label>
            <input
              id="partner-prop-addr"
              type="text"
              value={address}
              onChange={(e) => setAddress(e.target.value)}
              placeholder="Jl. Raya Lembang No. 10"
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label htmlFor="partner-prop-price" className="block text-xs font-semibold mb-1 text-[#171717]">
                Harga/Malam
              </label>
              <input
                id="partner-prop-price"
                type="number"
                required
                min={100000}
                value={price}
                onChange={(e) => setPrice(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="partner-prop-beds" className="block text-xs font-semibold mb-1 text-[#171717]">
                Kamar
              </label>
              <input
                id="partner-prop-beds"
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
              <label htmlFor="partner-prop-guests" className="block text-xs font-semibold mb-1 text-[#171717]">
                Maks Tamu
              </label>
              <input
                id="partner-prop-guests"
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
            <label htmlFor="partner-prop-fac" className="block text-xs font-semibold mb-1 text-[#171717]">
              Fasilitas (pisahkan dengan koma)
            </label>
            <input
              id="partner-prop-fac"
              type="text"
              value={facilitiesText}
              onChange={(e) => setFacilitiesText(e.target.value)}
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
            <label htmlFor="partner-prop-desc" className="block text-xs font-semibold mb-1 text-[#171717]">
              Deskripsi
            </label>
            <textarea
              id="partner-prop-desc"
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
            {submitting ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Daftarkan Properti'}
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
    </PartnerLayout>
  );
};
