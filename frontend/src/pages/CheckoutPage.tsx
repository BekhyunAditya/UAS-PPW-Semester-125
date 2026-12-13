import React, { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ArrowLeft, Tag, CreditCard, Landmark, Wallet, QrCode, CheckCircle2, Star } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { PaymentMethod } from '../types';
import { api, ApiError } from '../services/api';
import {
  calculateNights,
  calculatePromoDiscount,
  formatDateRange,
  formatIDR,
} from '../utils/format';

const PAYMENT_METHODS: Array<{ label: PaymentMethod; icon: React.ComponentType<{ className?: string }> }> = [
  { label: 'QRIS', icon: QrCode },
  { label: 'Transfer Bank', icon: Landmark },
  { label: 'E-Wallet (OVO, DANA, GoPay)', icon: Wallet },
  { label: 'Kartu Kredit / Debit', icon: CreditCard },
];

export const CheckoutPage: React.FC = () => {
  const navigate = useNavigate();
  const {
    currentUser,
    bookingDraft,
    setBookingDraft,
    villas,
    wisataList,
    promos,
    selectedPromoCode,
    setSelectedPromoCode,
    confirmReservationAndPay,
    isLoading,
    showToast,
  } = useApp();

  const [promoInput, setPromoInput] = useState(selectedPromoCode || '');
  const [appliedCode, setAppliedCode] = useState('');
  const [paymentMethod, setPaymentMethod] = useState<PaymentMethod>('QRIS');
  const [submitting, setSubmitting] = useState(false);

  const villa =
    bookingDraft?.itemType === 'villa'
      ? villas.find((v) => v.id === bookingDraft.itemId)
      : undefined;
  const wisata =
    bookingDraft?.itemType === 'wisata'
      ? wisataList.find((w) => w.id === bookingDraft.itemId)
      : undefined;

  const nights =
    bookingDraft?.itemType === 'villa'
      ? calculateNights(bookingDraft.checkIn, bookingDraft.checkOut)
      : 1;
  const selectedRoom = villa?.rooms?.find((r) => r.id === bookingDraft?.roomId) || villa?.rooms?.[0];
  const villaRate = selectedRoom?.price ?? villa?.pricePerNight ?? 0;
  const subtotal = villa
    ? villaRate * nights
    : wisata && bookingDraft
    ? wisata.ticketPrice * bookingDraft.guests
    : 0;

  useEffect(() => {
    if (!selectedPromoCode || !subtotal) return;
    let active = true;
    api
      .validateVoucher(selectedPromoCode, subtotal)
      .then((res) => {
        if (active) {
          setPromoInput(res.promo.code);
          setAppliedCode(res.promo.code);
        }
      })
      .catch(() => {
        if (active) {
          setAppliedCode('');
          setSelectedPromoCode('');
        }
      });
    return () => {
      active = false;
    };
  }, [selectedPromoCode, subtotal, setSelectedPromoCode]);

  if (!bookingDraft) {
    return (
      <div className="min-h-[70dvh] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-3xl font-bold text-[#171717]">
          Belum ada reservasi aktif
        </h1>
        <p className="text-sm text-[#525252]">
          Pilih villa atau destinasi wisata terlebih dahulu sebelum melakukan checkout.
        </p>
        <Link
          to="/search"
          className="px-6 min-h-[44px] inline-flex items-center rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-sm font-semibold transition-colors"
        >
          Cari Villa &amp; Wisata
        </Link>
      </div>
    );
  }

  if (!villa && !wisata) {
    if (isLoading) {
      return (
        <div className="min-h-[60dvh] flex items-center justify-center px-4 pb-24 md:pb-12">
          <p className="text-sm font-semibold text-[#525252]">Memuat ringkasan checkout...</p>
        </div>
      );
    }
    return (
      <div className="min-h-[70dvh] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-2xl font-bold text-[#171717]">
          Properti reservasi tidak ditemukan
        </h1>
        <p className="text-sm text-[#525252]">
          Data properti atau wisata pada draf reservasi ini sudah tidak tersedia.
        </p>
        <button
          type="button"
          onClick={() => {
            setBookingDraft(null);
            navigate('/search');
          }}
          className="px-6 min-h-[44px] rounded-xl bg-[#171717] text-white text-sm font-semibold"
        >
          Reset Draf &amp; Cari Ulang
        </button>
      </div>
    );
  }

  const itemName = villa ? villa.name : wisata!.name;
  const itemImage = villa ? villa.image : wisata!.image;
  const itemRating = villa ? villa.rating : wisata!.rating;
  const serviceFee = bookingDraft.itemType === 'villa' ? 25000 : 10000;

  const activePromo = appliedCode
    ? promos.find((p) => p.code.toUpperCase() === appliedCode.toUpperCase() && p.status === 'Aktif')
    : undefined;
  const discount = calculatePromoDiscount(activePromo, subtotal);
  const total = Math.max(0, subtotal - discount + serviceFee);

  const handleApplyPromo = async (overrideCode?: string) => {
    const code = (overrideCode ?? promoInput).trim().toUpperCase();
    setPromoInput(code);
    if (!code) {
      setAppliedCode('');
      setSelectedPromoCode('');
      return;
    }
    try {
      const res = await api.validateVoucher(code, subtotal);
      setAppliedCode(res.promo.code);
      setSelectedPromoCode(res.promo.code);
      showToast(`Kode promo ${res.promo.code} berhasil diterapkan!`);
    } catch (err) {
      setAppliedCode('');
      showToast(
        err instanceof ApiError ? err.message : 'Kode promo tidak ditemukan atau tidak memenuhi syarat.',
        'error'
      );
    }
  };

  const handlePayNow = async () => {
    if (!currentUser) {
      showToast('Masuk terlebih dahulu untuk menyelesaikan pembayaran.', 'info');
      navigate('/login');
      return;
    }
    setSubmitting(true);
    try {
      const result = await confirmReservationAndPay(
        paymentMethod,
        discount > 0 && activePromo ? activePromo.code : undefined
      );
      if (!result) return;
      if (result.snapFailed) {
        navigate('/orders');
        return;
      }

      const snapWindow = window as unknown as {
        snap?: {
          pay: (
            token: string,
            callbacks: {
              onSuccess?: () => void;
              onPending?: () => void;
              onError?: () => void;
              onClose?: () => void;
            }
          ) => void;
        };
      };

      if (result.alreadyPaid) {
        navigate(`/payment-success/${result.reservation.id}`);
        return;
      }

      if (result.snapToken && snapWindow.snap && import.meta.env.VITE_MIDTRANS_CLIENT_KEY) {
        snapWindow.snap.pay(result.snapToken, {
          onSuccess: () => navigate(`/payment-success/${result.reservation.id}`),
          onPending: () => navigate(`/payment-success/${result.reservation.id}`),
          onError: () => showToast('Pembayaran Midtrans gagal diproses.', 'error'),
          onClose: () => navigate(`/payment-success/${result.reservation.id}`),
        });
        return;
      }

      if (result.redirectUrl) {
        window.location.href = result.redirectUrl;
        return;
      }

      navigate(`/payment-success/${result.reservation.id}`, {
        state: { reservation: result.reservation },
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div className="flex items-center justify-between">
          <button
            type="button"
            onClick={() => navigate(-1)}
            className="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[#171717] hover:text-[#C22D15]"
          >
            <ArrowLeft className="w-4 h-4" aria-hidden="true" />
            Kembali
          </button>
          <span className="text-xs font-bold uppercase tracking-widest text-[#C22D15]">
            LANGKAH 2 DARI 2
          </span>
        </div>

        <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#171717]">Checkout</h1>

        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <div className="lg:col-span-7 space-y-6">
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 flex gap-4 items-center">
              <img
                src={itemImage}
                alt={itemName}
                width={96}
                height={96}
                className="w-24 h-24 rounded-xl object-cover shrink-0"
              />
              <div className="space-y-1 flex-1 min-w-0">
                <p className="text-[11px] font-bold uppercase tracking-widest text-[#C22D15]">
                  RINGKASAN PESANAN
                </p>
                <h2 className="font-display text-xl font-bold text-[#171717] truncate">{itemName}</h2>
                <p className="text-xs text-[#525252]">
                  {formatDateRange(bookingDraft.checkIn, bookingDraft.checkOut)} &bull;{' '}
                  {bookingDraft.guests} Orang
                </p>
                <div className="flex items-center gap-3 pt-1">
                  <span className="text-sm font-bold text-[#171717]">{formatIDR(subtotal)}</span>
                  <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#F5D45F] text-xs font-bold text-[#171717]">
                    <Star className="w-3 h-3 fill-[#171717] text-[#171717]" aria-hidden="true" />
                    {itemRating > 0 ? itemRating.toFixed(1) : 'Baru'}
                  </span>
                </div>
              </div>
            </div>

            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-6 space-y-3">
              <label htmlFor="promo-input" className="flex items-center gap-2 text-sm font-bold text-[#171717]">
                <Tag className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                Punya kode promo?
              </label>
              <div className="flex flex-col sm:flex-row gap-2.5">
                <input
                  id="promo-input"
                  type="text"
                  value={promoInput}
                  onChange={(e) => setPromoInput(e.target.value.toUpperCase())}
                  placeholder="Masukkan kode promo (contoh: WEEKEND10)"
                  className="min-w-0 flex-1 px-4 py-3 rounded-xl border border-[#949490] bg-[#FAF9F6] text-sm font-semibold uppercase tracking-wide text-[#171717] placeholder:normal-case placeholder:font-normal placeholder:text-[#595959] focus:bg-white"
                />
                <button
                  type="button"
                  onClick={() => handleApplyPromo()}
                  className="px-6 min-h-[44px] py-3 rounded-xl bg-[#F5F2EC] hover:bg-[#171717] hover:text-white text-sm font-bold text-[#171717] transition-colors shrink-0"
                >
                  Pakai
                </button>
              </div>
              {activePromo && discount > 0 && (
                <p className="text-xs font-semibold text-[#171717] inline-flex items-center gap-1.5 bg-[#FEF8E2] px-3 py-1.5 rounded-lg">
                  <CheckCircle2 className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
                  Promo {activePromo.code} aktif, hemat {formatIDR(discount)}.
                </p>
              )}
              <div className="flex flex-wrap gap-2 pt-1">
                {promos
                  .filter((p) => p.status === 'Aktif')
                  .slice(0, 3)
                  .map((p) => (
                    <button
                      key={p.id}
                      type="button"
                      onClick={() => handleApplyPromo(p.code)}
                      className="text-xs font-semibold px-3.5 min-h-[44px] inline-flex items-center rounded-xl border border-[#949490] bg-[#FAF9F6] hover:border-[#C22D15] text-[#525252] hover:text-[#C22D15] transition-colors"
                    >
                      {p.code}
                    </button>
                  ))}
              </div>
            </div>

            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-6 space-y-3">
              <h3 className="font-display text-xl font-bold text-[#171717]">Metode Pembayaran (Midtrans)</h3>
              <div className="space-y-2.5">
                {PAYMENT_METHODS.map((pm) => {
                  const Icon = pm.icon;
                  const active = paymentMethod === pm.label;
                  return (
                    <label
                      key={pm.label}
                      className={`flex items-center gap-3.5 p-4 rounded-xl border transition-all cursor-pointer ${
                        active
                          ? 'border-[#171717] bg-[#FAF9F6] shadow-sm'
                          : 'border-[#949490] bg-white hover:border-[#171717]'
                      }`}
                    >
                      <input
                        type="radio"
                        name="paymentMethod"
                        checked={active}
                        onChange={() => setPaymentMethod(pm.label)}
                        className="accent-[#D9381E] w-4 h-4"
                      />
                      <Icon className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                      <span className="text-sm font-medium text-[#171717]">{pm.label}</span>
                    </label>
                  );
                })}
              </div>
            </div>
          </div>

          <aside className="lg:col-span-5 lg:sticky lg:top-24">
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-6 shadow-editorial space-y-5">
              <h3 className="font-display text-xl font-bold text-[#171717]">Rincian Biaya</h3>
              <div className="space-y-3 text-sm">
                <div className="flex justify-between">
                  <span className="text-[#525252]">
                    {bookingDraft.itemType === 'villa' ? 'Harga penginapan' : 'Harga tiket'}
                  </span>
                  <span className="font-semibold text-[#171717]">{formatIDR(subtotal)}</span>
                </div>
                <div className="flex justify-between">
                  <span className="text-[#525252]">Diskon promo</span>
                  <span className="font-semibold text-[#C22D15]">
                    {discount > 0 ? `- ${formatIDR(discount)}` : 'Rp0'}
                  </span>
                </div>
                <div className="flex justify-between">
                  <span className="text-[#525252]">Biaya layanan</span>
                  <span className="font-semibold text-[#171717]">{formatIDR(serviceFee)}</span>
                </div>
                <div className="pt-3 border-t border-[#E5E4DE] flex justify-between items-baseline">
                  <span className="font-bold text-[#171717]">Total Bayar</span>
                  <span className="font-display text-2xl font-bold text-[#171717]">
                    {formatIDR(total)}
                  </span>
                </div>
              </div>

              {!currentUser && (
                <p className="text-xs text-[#7C480D] bg-[#FEF8E2] border border-[#F5D45F] rounded-xl p-3">
                  Kamu perlu masuk ke akun TripStay terlebih dahulu sebelum memproses pembayaran Midtrans.
                </p>
              )}

              <button
                type="button"
                disabled={submitting}
                onClick={handlePayNow}
                className="w-full py-4 rounded-xl bg-[#D9381E] hover:bg-[#B82D16] disabled:opacity-60 text-white font-semibold text-sm transition-all shadow-sm"
              >
                {submitting
                  ? 'Menghubungkan ke Midtrans...'
                  : currentUser
                  ? 'Bayar Sekarang via Midtrans'
                  : 'Masuk untuk Bayar'}
              </button>
            </div>
          </aside>
        </div>
      </div>
    </div>
  );
};
