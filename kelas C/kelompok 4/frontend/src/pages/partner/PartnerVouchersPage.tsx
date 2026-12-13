import React, { useCallback, useEffect, useState } from 'react';
import { Plus, Pencil, Trash2 } from 'lucide-react';
import { PartnerLayout } from '../../components/PartnerLayout';
import { ConfirmModal, Modal } from '../../components/Modal';
import { useApp } from '../../context/AppContext';
import { api, ApiError } from '../../services/api';
import { Promo } from '../../types';
import { formatIDR, getDefaultDateOffset } from '../../utils/format';

export const PartnerVouchersPage: React.FC = () => {
  const { showToast, refreshData } = useApp();
  const [items, setItems] = useState<Promo[]>([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<Promo | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<Promo | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [deleting, setDeleting] = useState(false);

  const [code, setCode] = useState('');
  const [title, setTitle] = useState('');
  const [subtitle, setSubtitle] = useState('');
  const [discountType, setDiscountType] = useState<'fixed' | 'percent'>('fixed');
  const [discountValue, setDiscountValue] = useState('100000');
  const [minTransaction, setMinTransaction] = useState('500000');
  const [validUntilRaw, setValidUntilRaw] = useState('2026-12-31');

  const loadItems = useCallback(async () => {
    setLoading(true);
    try {
      setItems(await api.fetchPartnerVouchers());
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal memuat voucher mitra.', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadItems();
  }, [loadItems]);

  const openAdd = () => {
    setEditing(null);
    setCode('');
    setTitle('');
    setSubtitle('');
    setDiscountType('fixed');
    setDiscountValue('100000');
    setMinTransaction('500000');
    setValidUntilRaw('2026-12-31');
    setModalOpen(true);
  };

  const openEdit = (p: Promo) => {
    setEditing(p);
    setCode(p.code);
    setTitle(p.title);
    setSubtitle(p.subtitle);
    setDiscountType(p.discountType);
    setDiscountValue(String(p.discountValue));
    setMinTransaction(String(p.minTransaction));
    setValidUntilRaw(p.validUntilRaw || '2026-12-31');
    setModalOpen(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!code.trim() || !title.trim()) return;
    setSubmitting(true);
    try {
      const payload = {
        code: code.trim().toUpperCase(),
        title: title.trim(),
        subtitle: subtitle.trim(),
        discount_type: discountType,
        discount: Math.max(1, Number(discountValue) || 100000),
        max_discount: discountType === 'fixed' ? Number(discountValue) || 100000 : 250000,
        min_booking: Math.max(0, Number(minTransaction) || 0),
        start_date: getDefaultDateOffset(0),
        end_date: validUntilRaw || '2026-12-31',
        status: 'active',
      };
      if (editing?.backendId) {
        await api.updatePartnerVoucher(editing.backendId, payload);
        showToast(`Voucher ${payload.code} diperbarui.`);
      } else {
        await api.createPartnerVoucher(payload);
        showToast(`Voucher ${payload.code} dibuat!`);
      }
      setModalOpen(false);
      await loadItems();
      void refreshData();
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal menyimpan voucher.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget?.backendId) return;
    setDeleting(true);
    try {
      await api.deletePartnerVoucher(deleteTarget.backendId);
      showToast('Voucher mitra dihapus.', 'info');
      setDeleteTarget(null);
      await loadItems();
      void refreshData();
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal menghapus voucher.', 'error');
    } finally {
      setDeleting(false);
    }
  };

  return (
    <PartnerLayout
      title="Voucher Saya"
      subtitle="Buat dan kelola kode promo yang diterbitkan oleh akun mitra."
      action={
        <button
          type="button"
          onClick={openAdd}
          className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider"
        >
          <Plus className="w-4 h-4" aria-hidden="true" />
          Buat Voucher
        </button>
      }
    >
      {loading && items.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat voucher mitra...</p>
        </div>
      ) : items.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
          <p className="font-display text-lg font-bold text-[#171717]">Belum ada voucher mitra</p>
          <p className="text-xs text-[#525252]">Tambahkan kode diskon khusus untuk menarik tamu.</p>
          <button
            type="button"
            onClick={openAdd}
            className="px-4 min-h-[44px] rounded-xl bg-[#D9381E] text-white text-xs font-semibold"
          >
            Buat Voucher Pertama
          </button>
        </div>
      ) : (
        <div className="space-y-4">
          {items.map((p) => (
            <div
              key={p.id}
              className="bg-white border border-[#DDDDDD] rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
            >
              <div className="space-y-1 min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="px-2.5 py-0.5 rounded-md bg-[#171717] text-white text-xs font-bold tracking-wider">
                    {p.code}
                  </span>
                  <span className="px-2.5 py-0.5 rounded-full bg-[#F5D45F] text-[#171717] text-[11px] font-bold">
                    {p.status}
                  </span>
                </div>
                <h2 className="font-display text-lg font-bold text-[#171717]">{p.title}</h2>
                <p className="text-xs text-[#525252]">
                  Potongan {p.discountType === 'percent' ? `${p.discountValue}%` : formatIDR(p.discountValue)} &bull; Min.{' '}
                  {formatIDR(p.minTransaction)} &bull; s.d. {p.validUntil}
                </p>
              </div>
              <div className="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  onClick={() => openEdit(p)}
                  className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] hover:border-[#171717] text-xs font-semibold text-[#171717]"
                >
                  <Pencil className="w-3.5 h-3.5" aria-hidden="true" />
                  Edit
                </button>
                <button
                  type="button"
                  onClick={() => setDeleteTarget(p)}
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
        title={editing ? 'Edit Voucher Mitra' : 'Buat Voucher Baru'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="pv-code" className="block text-xs font-semibold mb-1 text-[#171717]">
                Kode Voucher
              </label>
              <input
                id="pv-code"
                type="text"
                required
                value={code}
                onChange={(e) => setCode(e.target.value.toUpperCase())}
                placeholder="MITRA15"
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm uppercase"
              />
            </div>
            <div>
              <label htmlFor="pv-type" className="block text-xs font-semibold mb-1 text-[#171717]">
                Tipe Diskon
              </label>
              <select
                id="pv-type"
                value={discountType}
                onChange={(e) => setDiscountType(e.target.value as 'fixed' | 'percent')}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm bg-white"
              >
                <option value="fixed">Nominal (Rp)</option>
                <option value="percent">Persentase (%)</option>
              </select>
            </div>
          </div>
          <div>
            <label htmlFor="pv-title" className="block text-xs font-semibold mb-1 text-[#171717]">
              Judul Promo
            </label>
            <input
              id="pv-title"
              type="text"
              required
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <div>
            <label htmlFor="pv-sub" className="block text-xs font-semibold mb-1 text-[#171717]">
              Keterangan Singkat
            </label>
            <input
              id="pv-sub"
              type="text"
              value={subtitle}
              onChange={(e) => setSubtitle(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label htmlFor="pv-val" className="block text-xs font-semibold mb-1 text-[#171717]">
                Nilai Potongan
              </label>
              <input
                id="pv-val"
                type="number"
                required
                min={1}
                value={discountValue}
                onChange={(e) => setDiscountValue(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="pv-min" className="block text-xs font-semibold mb-1 text-[#171717]">
                Min. Transaksi
              </label>
              <input
                id="pv-min"
                type="number"
                required
                min={0}
                value={minTransaction}
                onChange={(e) => setMinTransaction(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="pv-end" className="block text-xs font-semibold mb-1 text-[#171717]">
                Berlaku s.d.
              </label>
              <input
                id="pv-end"
                type="date"
                required
                value={validUntilRaw}
                onChange={(e) => setValidUntilRaw(e.target.value)}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
          </div>
          <button
            type="submit"
            disabled={submitting}
            className="w-full py-3.5 rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white text-sm font-semibold"
          >
            {submitting ? 'Menyimpan...' : 'Simpan Voucher'}
          </button>
        </form>
      </Modal>

      <ConfirmModal
        open={Boolean(deleteTarget)}
        title="Hapus Voucher?"
        description={`Voucher ${deleteTarget?.code || ''} akan dihapus.`}
        confirmLabel="Ya, Hapus"
        busy={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
      />
    </PartnerLayout>
  );
};
