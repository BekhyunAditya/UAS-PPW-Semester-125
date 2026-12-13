import React, { useEffect, useState, useCallback, useMemo } from 'react';
import { Link, useLocation, useParams, useSearchParams } from 'react-router-dom';
import { Check, Clock, AlertCircle, RefreshCw } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { Reservation } from '../types';
import { api, ApiError } from '../services/api';
import { formatIDR } from '../utils/format';

export const PaymentSuccessPage: React.FC = () => {
  const { bookingId } = useParams<{ bookingId: string }>();
  const [searchParams] = useSearchParams();
  const location = useLocation();
  const { reservations, refreshData } = useApp();

  const orderIdParam = searchParams.get('order_id') || bookingId || '';
  const stateRes = (location.state as { reservation?: Reservation } | null)?.reservation;

  const [syncedRes, setSyncedRes] = useState<Reservation | undefined>(stateRes);
  const fallbackRes = useMemo(
    () => reservations.find((r) => r.id === bookingId || r.midtransOrderId === orderIdParam),
    [bookingId, orderIdParam, reservations]
  );
  const reservation = syncedRes || fallbackRes;

  const [paymentStatus, setPaymentStatus] = useState<string>(
    reservation?.paymentStatus || 'pending'
  );
  const [syncing, setSyncing] = useState<boolean>(Boolean(orderIdParam));
  const [syncError, setSyncError] = useState<string | null>(null);

  const syncNow = useCallback(async () => {
    if (!orderIdParam) {
      setSyncing(false);
      return;
    }
    setSyncing(true);
    setSyncError(null);
    try {
      const res = await api.syncPayment(orderIdParam);
      setSyncedRes(res.reservation);
      setPaymentStatus(res.payment?.status || res.reservation.paymentStatus || 'pending');
      await refreshData();
    } catch (err) {
      if (err instanceof ApiError && err.status === 401) {
        setSyncError('Masuk kembali untuk melihat status pembayaran terbaru.');
      } else if (err instanceof ApiError) {
        setSyncError(err.message);
      }
    } finally {
      setSyncing(false);
    }
  }, [orderIdParam, refreshData]);

  useEffect(() => {
    syncNow();
  }, [orderIdParam]);

  const isPaid =
    paymentStatus === 'paid' ||
    reservation?.status === 'Dikonfirmasi' ||
    reservation?.status === 'Selesai';
  const isFailed = paymentStatus === 'failed' || reservation?.status === 'Dibatalkan';

  return (
    <div className="min-h-[80dvh] bg-[#F5F2EC] flex items-center justify-center px-4 pt-10 pb-24 md:py-12">
      <div className="w-full max-w-md bg-white border border-[#DDDDDD] rounded-3xl p-5 sm:p-8 text-center shadow-editorial space-y-6 hero-stagger">
        <div
          className={`w-16 h-16 rounded-full text-white flex items-center justify-center mx-auto shadow-sm ${
            isPaid ? 'bg-[#1B5E43]' : isFailed ? 'bg-[#9E2A2B]' : 'bg-[#171717]'
          }`}
        >
          {isPaid ? (
            <Check className="w-8 h-8 stroke-[2.5]" aria-hidden="true" />
          ) : isFailed ? (
            <AlertCircle className="w-8 h-8" aria-hidden="true" />
          ) : (
            <Clock className="w-8 h-8" aria-hidden="true" />
          )}
        </div>

        <div className="space-y-1.5">
          <h1 className="font-display text-2xl sm:text-3xl font-bold text-[#171717]">
            {syncing
              ? 'Memverifikasi Pembayaran...'
              : isPaid
              ? 'Pembayaran Lunas & Dikonfirmasi'
              : isFailed
              ? 'Pembayaran Belum Berhasil'
              : 'Menunggu Penyelesaian Pembayaran'}
          </h1>
          <p className="text-sm text-[#525252]">
            {syncing
              ? 'Sedang memeriksa status pembayaran di Midtrans.'
              : isPaid
              ? 'Reservasi kamu sudah dikonfirmasi. Simpan kode booking di bawah untuk proses check-in.'
              : isFailed
              ? 'Transaksi dibatalkan atau melewati batas waktu pembayaran.'
              : 'Jika kamu baru saja menyelesaikan pembayaran di Midtrans, tekan cek ulang status.'}
          </p>
        </div>

        {syncError && (
          <div className="p-3 rounded-xl bg-[#FDF0EC] border border-[#D9381E]/30 text-xs font-medium text-[#9E2A2B]">
            {syncError}
          </div>
        )}

        {reservation && (
          <div className="p-5 rounded-2xl bg-[#F5F2EC] border border-[#DDDDDD] text-left space-y-3">
            <div>
              <p className="text-[11px] font-bold uppercase tracking-widest text-[#525252]">
                KODE BOOKING
              </p>
              <p className="font-mono text-2xl font-bold text-[#C22D15] mt-0.5">
                {reservation.bookingCode}
              </p>
            </div>
            <div className="pt-3 border-t border-[#DDDDDD] text-xs text-[#525252] space-y-1.5">
              <p>
                Pesanan: <strong className="text-[#171717]">{reservation.itemName}</strong>
              </p>
              <p>
                Total tagihan: <strong className="text-[#171717]">{formatIDR(reservation.total)}</strong>
              </p>
              <p>
                Status reservasi: <strong className="text-[#171717]">{reservation.status}</strong>
              </p>
            </div>
          </div>
        )}

        <div className="space-y-2.5 pt-1">
          {!isPaid && orderIdParam && (
            <button
              type="button"
              onClick={syncNow}
              disabled={syncing}
              className="w-full inline-flex items-center justify-center gap-2 min-h-[44px] py-3 rounded-xl bg-[#D9381E] hover:bg-[#B82D16] disabled:opacity-60 text-white font-semibold text-sm transition-colors"
            >
              <RefreshCw className={`w-4 h-4 ${syncing ? 'animate-spin' : ''}`} aria-hidden="true" />
              Cek Status Pembayaran
            </button>
          )}
          <Link
            to="/orders"
            className="flex items-center justify-center w-full min-h-[44px] py-3 rounded-xl bg-[#171717] hover:bg-[#2c2c2c] text-white font-semibold text-sm transition-colors"
          >
            Lihat Riwayat Pesanan
          </Link>
          <Link
            to="/"
            className="flex items-center justify-center w-full min-h-[44px] text-sm font-semibold text-[#C22D15] hover:underline"
          >
            Kembali ke Beranda
          </Link>
        </div>
      </div>
    </div>
  );
};
