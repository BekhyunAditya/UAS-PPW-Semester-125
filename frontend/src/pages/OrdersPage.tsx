import React, { useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Calendar, Star } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { BookingStatus, Reservation } from '../types';
import { ConfirmModal, Modal } from '../components/Modal';
import { formatDateRange, formatIDR } from '../utils/format';

type OrderTab = 'all' | 'villa' | 'wisata';

const STATUS_STYLE: Record<BookingStatus, string> = {
  Dikonfirmasi: 'bg-[#FEF8E2] text-[#171717] border-[#F5D45F]',
  Menunggu: 'bg-[#EDF6FE] text-[#171717] border-[#A8D9FB]',
  Selesai: 'bg-[#F5F2EC] text-[#171717] border-[#DDDDDD]',
  Dibatalkan: 'bg-[#FDF0EC] text-[#9E2A2B] border-[#D9381E]/30',
};

export const OrdersPage: React.FC = () => {
  const { reservations, currentUser, isLoading, error, refreshData, cancelReservation, resumePayment } = useApp();
  const navigate = useNavigate();
  const [tab, setTab] = useState<OrderTab>('all');
  const [selectedOrder, setSelectedOrder] = useState<Reservation | null>(null);
  const [cancelTarget, setCancelTarget] = useState<Reservation | null>(null);
  const [cancelling, setCancelling] = useState(false);
  const [payingOrderId, setPayingOrderId] = useState<string | null>(null);

  const userOrders = useMemo(() => {
    return reservations.filter((r) => {
      if (currentUser && currentUser.role === 'user' && r.userId !== currentUser.id) {
        return false;
      }
      if (tab !== 'all' && r.itemType !== tab) return false;
      return true;
    });
  }, [reservations, currentUser, tab]);

  const handlePayPending = async (order: Reservation) => {
    if (!order.backendId) return;
    setPayingOrderId(order.id);
    try {
      const res = await resumePayment(order.backendId, order.paymentMethod);
      if (!res) return;
      if (res.alreadyPaid) {
        navigate(`/payment-success/${order.id}`);
        return;
      }
      if (res.redirectUrl) {
        window.location.href = res.redirectUrl;
      }
    } finally {
      setPayingOrderId(null);
    }
  };

  const handleConfirmCancel = async () => {
    if (!cancelTarget) return;
    setCancelling(true);
    try {
      await cancelReservation(cancelTarget.id);
      setCancelTarget(null);
    } finally {
      setCancelling(false);
    }
  };

  if (!currentUser) {
    return (
      <div className="min-h-[70dvh] bg-[#FAF9F6] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-3xl font-bold text-[#171717]">Masuk untuk melihat pesanan</h1>
        <p className="text-sm text-[#525252] max-w-md">
          Riwayat reservasi villa, tiket wisata, dan status pembayaran Midtrans tampil setelah kamu masuk ke akun TripStay.
        </p>
        <Link
          to="/login"
          className="px-6 min-h-[44px] inline-flex items-center rounded-xl bg-[#171717] text-white text-sm font-semibold hover:bg-[#2c2c2c]"
        >
          Masuk ke Akun
        </Link>
      </div>
    );
  }

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div>
          <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#171717]">
            Riwayat Pemesanan
          </h1>
        </div>

        <div className="flex flex-wrap gap-2">
          {(
            [
              { key: 'all', label: 'Semua' },
              { key: 'villa', label: 'Villa' },
              { key: 'wisata', label: 'Wisata' },
            ] as const
          ).map((t) => (
            <button
              key={t.key}
              type="button"
              aria-pressed={tab === t.key}
              onClick={() => setTab(t.key)}
              className={`px-4 min-h-[44px] md:min-h-0 py-2 rounded-xl text-xs font-semibold transition-all ${
                tab === t.key
                  ? 'bg-[#171717] text-white'
                  : 'bg-white border border-[#949490] text-[#525252] hover:text-[#171717]'
              }`}
            >
              {t.label}
            </button>
          ))}
        </div>

        <div className="space-y-4">
          {isLoading && reservations.length === 0 ? (
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
              <p className="text-sm font-semibold text-[#525252]">Memuat riwayat pemesanan...</p>
            </div>
          ) : error && reservations.length === 0 ? (
            <div className="bg-[#FDF0EC] border border-[#D9381E]/40 rounded-2xl p-6 text-center space-y-3">
              <p className="text-sm font-medium text-[#9E2A2B]">Gagal memuat pesanan: {error}</p>
              <button
                type="button"
                onClick={() => refreshData()}
                className="px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-semibold"
              >
                Muat Ulang
              </button>
            </div>
          ) : userOrders.length === 0 ? (
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-6 sm:p-10 text-center space-y-3">
              <p className="font-display text-xl font-bold text-[#171717]">
                Belum ada riwayat pemesanan.
              </p>
              <Link
                to="/search"
                className="inline-flex items-center px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-sm font-semibold transition-colors"
              >
                Cari Villa &amp; Wisata
              </Link>
            </div>
          ) : (
            userOrders.map((order) => {
              const canReview =
                (order.status === 'Dikonfirmasi' || order.status === 'Selesai') && !order.reviewed;
              const fallbackOrderImg = order.itemType === 'villa' ? '/images/villa-sunset.jpg' : '/images/wisata-dreamland.jpg';
              return (
                <div
                  key={order.id}
                  className="bg-white border border-[#DDDDDD] rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row gap-4 sm:items-center justify-between hover:shadow-editorial transition-shadow"
                >
                  <div className="flex gap-4 items-center min-w-0">
                    <img
                      src={order.itemImage}
                      alt={order.itemName}
                      width={96}
                      height={96}
                      loading="lazy"
                      decoding="async"
                      onError={(e) => {
                        e.currentTarget.src = fallbackOrderImg;
                      }}
                      className="w-24 h-24 rounded-xl object-cover shrink-0"
                    />
                    <div className="space-y-1 min-w-0 flex-1">
                      <p className="text-[11px] font-bold uppercase tracking-wider text-[#525252]">
                        {order.bookingCode}
                      </p>
                      <h2 className="font-display text-lg font-bold text-[#171717] truncate">
                        {order.itemName}
                      </h2>
                      <p className="text-xs text-[#525252] inline-flex items-center gap-1.5">
                        <Calendar className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
                        {formatDateRange(order.checkIn, order.checkOut)} &bull; {order.guests} Tamu
                      </p>
                      <div className="pt-1 flex flex-wrap items-center gap-2.5">
                        <span className="text-sm font-bold text-[#171717]">
                          {formatIDR(order.total)}
                        </span>
                        <span
                          className={`px-3 py-0.5 rounded-full border text-[11px] font-bold ${
                            STATUS_STYLE[order.status]
                          }`}
                        >
                          {order.status}
                        </span>
                      </div>
                    </div>
                  </div>

                  <div className="flex flex-wrap sm:flex-col items-center sm:items-end gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-[#DDDDDD] shrink-0">
                    <div className="flex items-center gap-2">
                      <button
                        type="button"
                        onClick={() => setSelectedOrder(order)}
                        className="px-4 min-h-[44px] rounded-xl border border-[#949490] hover:border-[#171717] text-xs font-semibold text-[#171717]"
                      >
                        Detail
                      </button>
                      {order.status === 'Menunggu' && order.backendId && (
                        <button
                          type="button"
                          disabled={payingOrderId === order.id}
                          onClick={() => handlePayPending(order)}
                          className="px-4 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] disabled:opacity-60 text-white text-xs font-semibold transition-colors"
                        >
                          {payingOrderId === order.id ? 'Membuka...' : 'Bayar Sekarang'}
                        </button>
                      )}
                    </div>
                    {canReview && (
                      <Link
                        to={`/review/${order.itemType}/${order.itemId}?resId=${order.id}`}
                        className="inline-flex items-center gap-1 px-4 min-h-[44px] rounded-xl bg-[#F5D45F] text-[#171717] text-xs font-bold hover:brightness-95"
                      >
                        <Star className="w-3.5 h-3.5" aria-hidden="true" />
                        Tulis Ulasan
                      </Link>
                    )}
                    {(order.status === 'Menunggu' || order.status === 'Dikonfirmasi') && (
                      <button
                        type="button"
                        onClick={() => setCancelTarget(order)}
                        className="px-3 min-h-[44px] text-xs font-semibold text-[#C22D15] hover:underline"
                      >
                        Batalkan
                      </button>
                    )}
                  </div>
                </div>
              );
            })
          )}
        </div>
      </div>

      <Modal
        open={Boolean(selectedOrder)}
        onClose={() => setSelectedOrder(null)}
        title={selectedOrder?.bookingCode || ''}
        eyebrow="DETAIL PEMESANAN"
      >
        {selectedOrder && (
          <>
            <div className="p-4 rounded-2xl bg-[#FAF9F6] border border-[#DDDDDD] space-y-2 text-sm">
              <div className="flex justify-between gap-3">
                <span className="text-[#525252]">Item</span>
                <span className="font-bold text-[#171717] text-right">{selectedOrder.itemName}</span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252]">Tanggal</span>
                <span className="font-semibold text-[#171717]">
                  {formatDateRange(selectedOrder.checkIn, selectedOrder.checkOut)}
                </span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252]">Tamu</span>
                <span className="font-semibold text-[#171717]">{selectedOrder.guests} Orang</span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252]">Metode Bayar</span>
                <span className="font-semibold text-[#171717]">{selectedOrder.paymentMethod}</span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252]">Subtotal</span>
                <span>{formatIDR(selectedOrder.subtotal)}</span>
              </div>
              {selectedOrder.discount > 0 && (
                <div className="flex justify-between gap-3 text-[#C22D15]">
                  <span>Diskon ({selectedOrder.promoCode})</span>
                  <span>-{formatIDR(selectedOrder.discount)}</span>
                </div>
              )}
              <div className="flex justify-between gap-3">
                <span className="text-[#525252]">Biaya Layanan</span>
                <span>{formatIDR(selectedOrder.serviceFee)}</span>
              </div>
              <div className="pt-2 border-t border-[#DDDDDD] flex justify-between font-bold text-base text-[#171717]">
                <span>Total</span>
                <span>{formatIDR(selectedOrder.total)}</span>
              </div>
            </div>

            <button
              type="button"
              onClick={() => setSelectedOrder(null)}
              className="w-full py-3 rounded-xl bg-[#171717] text-white text-sm font-semibold"
            >
              Tutup
            </button>
          </>
        )}
      </Modal>

      <ConfirmModal
        open={Boolean(cancelTarget)}
        title="Batalkan Reservasi?"
        description={`Reservasi ${cancelTarget?.bookingCode || ''} untuk ${cancelTarget?.itemName || ''} akan dibatalkan.`}
        confirmLabel="Ya, Batalkan"
        busy={cancelling}
        onCancel={() => setCancelTarget(null)}
        onConfirm={handleConfirmCancel}
      />
    </div>
  );
};
