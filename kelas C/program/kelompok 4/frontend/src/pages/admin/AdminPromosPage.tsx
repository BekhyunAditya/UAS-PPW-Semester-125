import React, { useState } from 'react';
import { Plus } from 'lucide-react';
import { AdminLayout } from '../../components/AdminLayout';
import { ConfirmModal, Modal } from '../../components/Modal';
import { useApp } from '../../context/AppContext';
import { Promo } from '../../types';

export const AdminPromosPage: React.FC = () => {
  const { adminPromos: promos, isLoading, addPromo, updatePromo, togglePromoStatus, deletePromo, showToast } = useApp();
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<Promo | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<Promo | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [deleting, setDeleting] = useState(false);

  const [code, setCode] = useState('');
  const [title, setTitle] = useState('');
  const [discountType, setDiscountType] = useState<'percent' | 'fixed'>('percent');
  const [discountValue, setDiscountValue] = useState('20');
  const [minTransaction, setMinTransaction] = useState('500000');
  const [maxDiscount, setMaxDiscount] = useState('250000');
  const [validUntilDate, setValidUntilDate] = useState('2026-12-31');

  const openAdd = () => {
    setEditing(null);
    setCode('');
    setTitle('');
    setDiscountType('percent');
    setDiscountValue('20');
    setMinTransaction('500000');
    setMaxDiscount('250000');
    setValidUntilDate('2026-12-31');
    setModalOpen(true);
  };

  const openEdit = (p: Promo) => {
    setEditing(p);
    setCode(p.code);
    setTitle(p.title);
    setDiscountType(p.discountType);
    setDiscountValue(String(p.discountValue));
    setMinTransaction(String(p.minTransaction || 0));
    setMaxDiscount(p.maxDiscount ? String(p.maxDiscount) : '');
    setValidUntilDate(p.validUntilRaw || '2026-12-31');
    setModalOpen(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!code.trim() || !title.trim()) return;
    const rawVal = Number(discountValue) || 10;
    if (discountType === 'percent' && (rawVal < 1 || rawVal > 100)) {
      showToast('Nilai diskon persentase harus antara 1% hingga 100%.', 'error');
      return;
    }
    const valNum = Math.max(1, rawVal);
    const minTrx = Math.max(0, Number(minTransaction) || 0);
    const maxCap = discountType === 'percent' && Number(maxDiscount) > 0 ? Number(maxDiscount) : undefined;
    const subtitle =
      discountType === 'percent'
        ? `Potongan ${valNum}% untuk reservasi pilihan.`
        : `Potongan Rp${valNum.toLocaleString('id-ID')} untuk reservasi pilihan.`;

    setSubmitting(true);
    try {
      let ok = false;
      if (editing) {
        ok = await updatePromo({
          ...editing,
          code: code.trim().toUpperCase(),
          title: title.trim(),
          subtitle,
          discountType,
          discountValue: valNum,
          minTransaction: minTrx,
          maxDiscount: maxCap,
          validUntilRaw: validUntilDate,
          validUntil: validUntilDate,
        });
      } else {
        ok = await addPromo({
          code: code.trim().toUpperCase(),
          title: title.trim(),
          subtitle,
          discountType,
          discountValue: valNum,
          maxDiscount: maxCap,
          minTransaction: minTrx,
          validUntilRaw: validUntilDate,
          validUntil: validUntilDate,
          status: 'Aktif',
          badgeLabel: 'PROMO SPESIAL',
          terms: [
            'Berlaku untuk seluruh villa dan wisata TripStay',
            `Berlaku hingga ${validUntilDate}`,
          ],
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
      await deletePromo(deleteTarget.id);
      setDeleteTarget(null);
    } finally {
      setDeleting(false);
    }
  };

  return (
    <AdminLayout
      title="Kelola Promo &amp; Voucher"
      subtitle="Buat, edit, nonaktifkan, atau hapus kode voucher yang terhubung ke checkout."
      action={
        <button
          type="button"
          onClick={openAdd}
          className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider"
        >
          <Plus className="w-4 h-4" aria-hidden="true" />
          Buat Promo
        </button>
      }
    >
      {isLoading && promos.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat daftar promo...</p>
        </div>
      ) : promos.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
          <p className="font-display text-lg font-bold text-[#171717]">Belum ada voucher</p>
          <button
            type="button"
            onClick={openAdd}
            className="px-4 min-h-[44px] rounded-xl bg-[#D9381E] text-white text-xs font-semibold"
          >
            Buat Promo Pertama
          </button>
        </div>
      ) : (
        <div className="space-y-4">
          {promos.map((p) => (
            <div
              key={p.id}
              className="bg-white border border-[#DDDDDD] rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
            >
              <div className="space-y-1 min-w-0">
                <div className="flex items-center gap-2.5">
                  <h2 className="font-mono text-xl font-bold text-[#D9381E]">{p.code}</h2>
                  <span
                    className={`px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase ${
                      p.status === 'Aktif'
                        ? 'bg-[#F5D45F] text-[#171717]'
                        : 'bg-[#F5F2EC] text-[#525252]'
                    }`}
                  >
                    {p.status}
                  </span>
                </div>
                <p className="text-sm font-semibold text-[#171717]">{p.title}</p>
                <p className="text-xs text-[#525252]">
                  {p.subtitle} &bull; Berlaku s.d. {p.validUntil}
                </p>
              </div>

              <div className="flex flex-wrap items-center gap-2 text-xs font-bold shrink-0">
                <button
                  type="button"
                  onClick={() => openEdit(p)}
                  className="px-3 min-h-[44px] inline-flex items-center rounded-xl border border-[#949490] text-[#171717] hover:border-[#171717]"
                >
                  Edit
                </button>
                <button
                  type="button"
                  onClick={() => togglePromoStatus(p.id)}
                  className="px-3 min-h-[44px] inline-flex items-center rounded-xl border border-[#949490] text-[#525252] hover:text-[#171717] hover:border-[#171717]"
                >
                  {p.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan'}
                </button>
                <button
                  type="button"
                  onClick={() => setDeleteTarget(p)}
                  className="px-3 min-h-[44px] inline-flex items-center rounded-xl border border-[#949490] text-[#C22D15] hover:border-[#C22D15]"
                >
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
        title={editing ? 'Edit Promo' : 'Buat Promo Baru'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label htmlFor="promo-code" className="block text-xs font-semibold mb-1 text-[#171717]">
              Kode Promo
            </label>
            <input
              id="promo-code"
              type="text"
              required
              value={code}
              onChange={(e) => setCode(e.target.value.toUpperCase())}
              placeholder="LIBURSERU20"
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm uppercase font-bold"
            />
          </div>

          <div>
            <label htmlFor="promo-title" className="block text-xs font-semibold mb-1 text-[#171717]">
              Judul Promo
            </label>
            <input
              id="promo-title"
              type="text"
              required
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              placeholder="Diskon liburan panjang"
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="promo-type" className="block text-xs font-semibold mb-1 text-[#171717]">
                Tipe
              </label>
              <select
                id="promo-type"
                value={discountType}
                onChange={(e) => setDiscountType(e.target.value as 'percent' | 'fixed')}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm bg-white"
              >
                <option value="percent">Persentase (%)</option>
                <option value="fixed">Nominal (Rp)</option>
              </select>
            </div>
            <div>
              <label htmlFor="promo-val" className="block text-xs font-semibold mb-1 text-[#171717]">
                Nilai Diskon
              </label>
              <input
                id="promo-val"
                type="number"
                required
                min={1}
                max={discountType === 'percent' ? 100 : undefined}
                value={discountValue}
                onChange={(e) => setDiscountValue(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="promo-min" className="block text-xs font-semibold mb-1 text-[#171717]">
                Min. Transaksi (Rp)
              </label>
              <input
                id="promo-min"
                type="number"
                min={0}
                value={minTransaction}
                onChange={(e) => setMinTransaction(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            {discountType === 'percent' && (
              <div>
                <label htmlFor="promo-max" className="block text-xs font-semibold mb-1 text-[#171717]">
                  Maks. Diskon (Rp)
                </label>
                <input
                  id="promo-max"
                  type="number"
                  min={0}
                  value={maxDiscount}
                  onChange={(e) => setMaxDiscount(e.target.value)}
                  className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
                />
              </div>
            )}
          </div>

          <div>
            <label htmlFor="promo-until" className="block text-xs font-semibold mb-1 text-[#171717]">
              Berlaku Hingga
            </label>
            <input
              id="promo-until"
              type="date"
              required
              value={validUntilDate}
              onChange={(e) => setValidUntilDate(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full py-3.5 rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white text-sm font-semibold"
          >
            {submitting ? 'Menyimpan...' : 'Simpan Promo'}
          </button>
        </form>
      </Modal>

      <ConfirmModal
        open={Boolean(deleteTarget)}
        title="Hapus Promo?"
        description={`Kode promo ${deleteTarget?.code || ''} akan dihapus secara permanen.`}
        confirmLabel="Ya, Hapus"
        busy={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
      />
    </AdminLayout>
  );
};
