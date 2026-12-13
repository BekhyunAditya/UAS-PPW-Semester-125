import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Wallet, Home, Compass, Tag } from 'lucide-react';
import { PartnerLayout } from '../../components/PartnerLayout';
import { api, ApiError } from '../../services/api';
import { PartnerDashboardData } from '../../types';
import { formatDateRange, formatIDR } from '../../utils/format';

export const PartnerDashboardPage: React.FC = () => {
  const [data, setData] = useState<PartnerDashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    api
      .fetchPartnerDashboard()
      .then((res) => {
        if (active) setData(res);
      })
      .catch((err) => {
        if (active) setError(err instanceof ApiError ? err.message : 'Gagal memuat ringkasan mitra.');
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  return (
    <PartnerLayout
      title="Ringkasan Bisnis Mitra"
      subtitle="Pantau performa properti, destinasi wisata, reservasi masuk, dan komisi bersih."
      action={
        <div className="flex flex-wrap gap-2">
          <Link
            to="/partner/properties"
            className="inline-flex items-center gap-1.5 px-4 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider"
          >
            <Plus className="w-4 h-4" aria-hidden="true" />
            Kelola Villa &amp; Hotel
          </Link>
          <Link
            to="/partner/earnings"
            className="inline-flex items-center gap-1.5 px-4 min-h-[44px] rounded-xl bg-[#171717] text-white text-xs font-semibold hover:bg-[#2c2c2c]"
          >
            <Wallet className="w-4 h-4 text-[#F5D45F]" aria-hidden="true" />
            Komisi &amp; Pesanan
          </Link>
        </div>
      }
    >
      {error && (
        <div className="p-4 rounded-xl bg-[#FDF0EC] border border-[#D9381E]/40 text-sm text-[#9E2A2B] font-medium">
          {error}
        </div>
      )}

      {loading && !data ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat data operasional mitra...</p>
        </div>
      ) : data ? (
        <>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm space-y-1">
              <p className="text-xs font-semibold text-[#525252]">Penghasilan Bersih (90%)</p>
              <p className="font-display text-2xl font-bold text-[#171717]">
                {formatIDR(data.net_earnings)}
              </p>
              <p className="text-[11px] text-[#525252]">Potongan platform: {formatIDR(data.platform_commission)}</p>
            </div>
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm space-y-1">
              <p className="text-xs font-semibold text-[#525252]">Total Penjualan Bruto</p>
              <p className="font-display text-2xl font-bold text-[#C22D15]">
                {formatIDR(data.gross_revenue)}
              </p>
              <p className="text-[11px] text-[#525252]">{data.total_bookings} total transaksi</p>
            </div>
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm space-y-1">
              <p className="text-xs font-semibold text-[#525252]">Villa &amp; Hotel Terdaftar</p>
              <p className="font-display text-3xl font-bold text-[#171717]">{data.properties_count}</p>
              <p className="text-[11px] text-[#525252]">{data.wisata_count} wisata &bull; {data.vouchers_count} voucher</p>
            </div>
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm space-y-1">
              <p className="text-xs font-semibold text-[#525252]">Reservasi Aktif</p>
              <p className="font-display text-3xl font-bold text-[#171717]">{data.active_bookings}</p>
              <p className="text-[11px] text-[#525252]">Status mitra: {data.partner.verify_status}</p>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <Link
              to="/partner/properties"
              className="bg-white border border-[#DDDDDD] rounded-2xl p-5 hover:border-[#171717] transition-colors flex items-center gap-3.5"
            >
              <div className="w-11 h-11 rounded-xl bg-[#FDF0EC] text-[#C22D15] flex items-center justify-center shrink-0">
                <Home className="w-5 h-5" aria-hidden="true" />
              </div>
              <div>
                <p className="font-bold text-sm text-[#171717]">Kelola Villa &amp; Hotel</p>
                <p className="text-xs text-[#525252]">Tambah unit baru, ubah harga, atau unggah foto.</p>
              </div>
            </Link>
            <Link
              to="/partner/wisata"
              className="bg-white border border-[#DDDDDD] rounded-2xl p-5 hover:border-[#171717] transition-colors flex items-center gap-3.5"
            >
              <div className="w-11 h-11 rounded-xl bg-[#FEF8E2] text-[#171717] flex items-center justify-center shrink-0">
                <Compass className="w-5 h-5" aria-hidden="true" />
              </div>
              <div>
                <p className="font-bold text-sm text-[#171717]">Destinasi Wisata</p>
                <p className="text-xs text-[#525252]">Daftarkan paket tiket wisata wilayah mitra.</p>
              </div>
            </Link>
            <Link
              to="/partner/vouchers"
              className="bg-white border border-[#DDDDDD] rounded-2xl p-5 hover:border-[#171717] transition-colors flex items-center gap-3.5"
            >
              <div className="w-11 h-11 rounded-xl bg-[#F5F2EC] text-[#171717] flex items-center justify-center shrink-0">
                <Tag className="w-5 h-5" aria-hidden="true" />
              </div>
              <div>
                <p className="font-bold text-sm text-[#171717]">Voucher Promo Mitra</p>
                <p className="text-xs text-[#525252]">Buat kode promo untuk meningkatkan okupansi.</p>
              </div>
            </Link>
          </div>

          <section className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <h2 className="font-display text-xl font-bold text-[#171717]">Reservasi Terbaru Masuk</h2>
            {data.recent_bookings.length === 0 ? (
              <p className="text-sm text-[#525252]">Belum ada reservasi pada properti mitra ini.</p>
            ) : (
              <div className="space-y-2.5">
                {data.recent_bookings.map((r) => (
                  <div
                    key={r.id}
                    className="p-4 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm"
                  >
                    <div>
                      <p className="font-bold text-[#171717]">
                        {r.itemName} <span className="text-xs font-normal text-[#525252]">({r.bookingCode})</span>
                      </p>
                      <p className="text-xs text-[#525252]">
                        Tamu: {r.userName} &bull; {formatDateRange(r.checkIn, r.checkOut)}
                      </p>
                    </div>
                    <div className="flex items-center gap-3">
                      <span className="px-2.5 py-1 rounded-full bg-white border border-[#DDDDDD] text-xs font-bold">
                        {r.status}
                      </span>
                      <span className="font-display text-base font-bold text-[#C22D15]">
                        {formatIDR(r.total)}
                      </span>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </section>
        </>
      ) : null}
    </PartnerLayout>
  );
};
