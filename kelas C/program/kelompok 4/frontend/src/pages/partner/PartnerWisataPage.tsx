import React, { useCallback, useEffect, useState } from 'react';
import { Plus, Pencil, Trash2 } from 'lucide-react';
import { PartnerLayout } from '../../components/PartnerLayout';
import { ConfirmModal, Modal } from '../../components/Modal';
import { ImagePickerField } from '../../components/ImagePickerField';
import { INDONESIA_PROVINCES, normalizeProvinceName } from '../../data/indonesiaProvinces';
import { useApp } from '../../context/AppContext';
import { api, ApiError } from '../../services/api';
import { Wisata } from '../../types';
import { formatIDR } from '../../utils/format';

const WISATA_PRESETS = [
  { label: 'Pantai Dreamland', value: '/images/wisata-dreamland.jpg' },
  { label: 'Kawah Putih', value: '/images/wisata-kawah.jpg' },
  { label: 'Taman Budaya', value: '/images/wisata-taman.jpg' },
];

export const PartnerWisataPage: React.FC = () => {
  const { showToast, refreshData } = useApp();
  const [items, setItems] = useState<Wisata[]>([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<Wisata | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<Wisata | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [deleting, setDeleting] = useState(false);

  const [name, setName] = useState('');
  const [location, setLocation] = useState('');
  const [region, setRegion] = useState<string>('Bali');
  const [ticketPrice, setTicketPrice] = useState('35000');
  const [openHours, setOpenHours] = useState('08.00 - 17.00 WIB');
  const [facilitiesText, setFacilitiesText] = useState('Parkir, Toilet, Pemandu');
  const [description, setDescription] = useState('');
  const [image, setImage] = useState('/images/wisata-dreamland.jpg');

  const loadItems = useCallback(async () => {
    setLoading(true);
    try {
      setItems(await api.fetchPartnerWisata());
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal memuat wisata mitra.', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadItems();
  }, [loadItems]);

  const openAdd = () => {
    setEditing(null);
    setName('');
    setLocation('');
    setRegion('Bali');
    setTicketPrice('35000');
    setOpenHours('08.00 - 17.00 WIB');
    setFacilitiesText('Parkir, Toilet, Pemandu');
    setDescription('');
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
    setFacilitiesText(w.facilities.join(', '));
    setDescription(w.description);
    setImage(w.image);
    setModalOpen(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim() || !location.trim()) return;
    setSubmitting(true);
    try {
      const payload = {
        name: name.trim(),
        location: location.trim(),
        region,
        ticket_price: Math.max(5000, Number(ticketPrice) || 25000),
        open_hours: openHours.trim() || '08.00 - 17.00 WIB',
        facilities: facilitiesText
          .split(',')
          .map((s) => s.trim())
          .filter(Boolean),
        description: description.trim(),
        image_url: image,
      };
      if (editing?.backendId) {
        await api.updatePartnerWisata(editing.backendId, payload);
        showToast(`${name} diperbarui.`);
      } else {
        await api.createPartnerWisata(payload);
        showToast(`Wisata ${name} ditambahkan!`);
      }
      setModalOpen(false);
      await loadItems();
      void refreshData();
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal menyimpan destinasi.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget?.backendId) return;
    setDeleting(true);
    try {
      await api.deletePartnerWisata(deleteTarget.backendId);
      showToast('Destinasi dihapus atau dinonaktifkan.', 'info');
      setDeleteTarget(null);
      await loadItems();
      void refreshData();
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal menghapus destinasi.', 'error');
    } finally {
      setDeleting(false);
    }
  };

  return (
    <PartnerLayout
      title="Wisata Saya"
      subtitle="Kelola destinasi wisata dan paket tiket yang dimiliki mitra."
      action={
        <button
          type="button"
          onClick={openAdd}
          className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider"
        >
          <Plus className="w-4 h-4" aria-hidden="true" />
          Tambah Wisata
        </button>
      }
    >
      {loading && items.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat destinasi wisata mitra...</p>
        </div>
      ) : items.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
          <p className="font-display text-lg font-bold text-[#171717]">Belum ada destinasi wisata</p>
          <p className="text-xs text-[#525252]">Tambahkan destinasi wisata untuk dijual bersama penginapan.</p>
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
          {items.map((w) => (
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
                  onError={(e) => {
                    e.currentTarget.src = '/images/wisata-dreamland.jpg';
                  }}
                  className="w-24 h-20 rounded-xl object-cover shrink-0"
                />
                <div className="space-y-1 min-w-0 flex-1">
                  <h2 className="font-display text-lg font-bold text-[#171717] truncate">{w.name}</h2>
                  <p className="text-xs text-[#525252]">
                    {w.location} ({w.region}) &bull; {w.openHours}
                  </p>
                  <p className="text-sm font-bold text-[#D9381E]">{formatIDR(w.ticketPrice)}/orang</p>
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
        </div>
      )}

      <Modal
        open={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Edit Destinasi Mitra' : 'Tambah Destinasi Wisata'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label htmlFor="pwis-name" className="block text-xs font-semibold mb-1 text-[#171717]">
              Nama Destinasi
            </label>
            <input
              id="pwis-name"
              type="text"
              required
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="pwis-loc" className="block text-xs font-semibold mb-1 text-[#171717]">
                Lokasi
              </label>
              <input
                id="pwis-loc"
                type="text"
                required
                value={location}
                onChange={(e) => setLocation(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="pwis-reg" className="block text-xs font-semibold mb-1 text-[#171717]">
                Provinsi (38 Provinsi)
              </label>
              <select
                id="pwis-reg"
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
              <label htmlFor="pwis-price" className="block text-xs font-semibold mb-1 text-[#171717]">
                Tiket Masuk (Rp)
              </label>
              <input
                id="pwis-price"
                type="number"
                required
                min={5000}
                value={ticketPrice}
                onChange={(e) => setTicketPrice(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="pwis-hours" className="block text-xs font-semibold mb-1 text-[#171717]">
                Jam Buka
              </label>
              <input
                id="pwis-hours"
                type="text"
                value={openHours}
                onChange={(e) => setOpenHours(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
          </div>
          <div>
            <label htmlFor="pwis-fac" className="block text-xs font-semibold mb-1 text-[#171717]">
              Fasilitas (pisahkan dengan koma)
            </label>
            <input
              id="pwis-fac"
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
            <label htmlFor="pwis-desc" className="block text-xs font-semibold mb-1 text-[#171717]">
              Deskripsi
            </label>
            <textarea
              id="pwis-desc"
              rows={3}
              required
              value={description}
              onChange={(e) => setDescription(e.target.value)}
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
        title="Hapus Destinasi?"
        description={`Destinasi ${deleteTarget?.name || ''} akan dihapus atau dinonaktifkan jika sudah memiliki riwayat reservasi.`}
        confirmLabel="Ya, Hapus"
        busy={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
      />
    </PartnerLayout>
  );
};
