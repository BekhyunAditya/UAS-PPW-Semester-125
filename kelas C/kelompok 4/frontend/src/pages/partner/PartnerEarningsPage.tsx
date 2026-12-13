import React, { useEffect, useState } from 'react';
import { Download } from 'lucide-react';
import { PartnerLayout } from '../../components/PartnerLayout';
import { useApp } from '../../context/AppContext';
import { api, ApiError } from '../../services/api';
import { PartnerCommissionsData, Reservation } from '../../types';
import { exportPartnerCommissionsExcel } from '../../utils/exportExcel';
import { formatDateRange, formatIDR } from '../../utils/format';

export const PartnerEarningsPage: React.FC = () => {
  const { currentUser, showToast } = useApp();
  const [commissions, setCommissions] = useState<PartnerCommissionsData | null>(null);
  const [bookings, setBookings] = useState<Reservation[]>([]);
  const [loading, setLoading] = useState(true);
  const [exporting, setExporting] = useState(false);

  useEffect(() => {
    let active = true;
    Promise.all([api.fetchPartnerCommissions(), api.fetchPartnerBookings()])
      .then(([commData, bookData]) => {
        if (active) {
          setCommissions(commData);
          setBookings(bookData);
        }
      })
      .catch((err) => {
        if (active) {
          showToast(err instanceof ApiError ? err.message : 'Gagal memuat data penghasilan.', 'error');
        }
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [showToast]);

  const handleExport = async () => {
    const rows = commissions?.items ?? [];
    if (rows.length === 0) {
      showToast('Belum ada data komisi lunas untuk diekspor.', 'info');
      return;
    }
    setExporting(true);
    try {
      await exportPartnerCommissionsExcel(
        rows.map((r) => ({
          bookingCode: r.booking_code,
          customerName: r.customer_name,
          itemName: r.item_name,
          itemType: r.item_type,
          checkIn: r.check_in,
          checkOut: r.check_out,
          grossTotal: r.gross_total,
          commissionRate: r.commission_rate,
          platformShare: r.platform_share,
          earningsAmount: r.earnings_amount,
          createdAt: r.created_at,
        })),
        currentUser?.partnerProfile?.companyName || currentUser?.name || 'Mitra TripStay'
      );
      showToast('Laporan penghasilan Excel (.xlsx) berhasil diunduh.');
    } finally {
      setExporting(false);
    }
  };

  return (
    <PartnerLayout
      title="Komisi & Reservasi Masuk"
      subtitle="Rincian penghasilan bersih mitra (90%), potongan komisi TripStay (10%), dan daftar pesanan tamu."
      action={
        <button
          type="button"
          disabled={exporting}
          onClick={handleExport}
          className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white text-xs font-bold uppercase tracking-wider"
        >
          <Download className="w-4 h-4 text-[#F5D45F]" aria-hidden="true" />
          {exporting ? 'Menyiapkan .xlsx...' : 'Unduh Komisi (.xlsx)'}
        </button>
      }
    >
      {loading && !commissions ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat rincian komisi dan reservasi...</p>
        </div>
      ) : (
        <>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm">
              <p className="text-xs font-semibold text-[#525252]">Total Bruto Transaksi</p>
              <p className="font-display text-2xl font-bold text-[#171717]">
                {formatIDR(commissions?.summary.gross_total ?? 0)}
              </p>
            </div>
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm">
              <p className="text-xs font-semibold text-[#525252]">Komisi Platform (10%)</p>
              <p className="font-display text-2xl font-bold text-[#525252]">
                {formatIDR(commissions?.summary.platform_share ?? 0)}
              </p>
            </div>
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm">
              <p className="text-xs font-semibold text-[#525252]">Penghasilan Bersih Mitra</p>
              <p className="font-display text-2xl font-bold text-[#C22D15]">
                {formatIDR(commissions?.summary.earnings_amount ?? 0)}
              </p>
            </div>
          </div>

          <section className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <h2 className="font-display text-xl font-bold text-[#171717]">Riwayat Komisi Terhitung</h2>
            {!commissions || commissions.items.length === 0 ? (
              <p className="text-sm text-[#525252]">Belum ada transaksi lunas dengan catatan komisi.</p>
            ) : (
              <div className="space-y-2.5">
                {commissions.items.map((c) => (
                  <div
                    key={c.id}
                    className="p-4 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm"
                  >
                    <div>
                      <p className="font-bold text-[#171717]">
                        {c.item_name} <span className="text-xs font-normal text-[#525252]">({c.booking_code})</span>
                      </p>
                      <p className="text-xs text-[#525252]">
                        {c.customer_name} &bull; {c.check_in} s.d. {c.check_out} &bull; Komisi {c.commission_rate}% ({formatIDR(c.platform_share)})
                      </p>
                    </div>
                    <div className="text-right">
                      <p className="font-display text-base font-bold text-[#171717]">
                        Bersih: {formatIDR(c.earnings_amount)}
                      </p>
                      <p className="text-[11px] text-[#525252]">Bruto {formatIDR(c.gross_total)}</p>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </section>

          <section className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <h2 className="font-display text-xl font-bold text-[#171717]">Semua Reservasi Properti Mitra</h2>
            {bookings.length === 0 ? (
              <p className="text-sm text-[#525252]">Belum ada reservasi pada properti mitra.</p>
            ) : (
              <div className="space-y-2.5">
                {bookings.map((r) => (
                  <div
                    key={r.id}
                    className="p-4 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm"
                  >
                    <div>
                      <p className="font-bold text-[#171717]">{r.itemName}</p>
                      <p className="text-xs text-[#525252]">
                        {r.bookingCode} &bull; {r.userName} &bull; {formatDateRange(r.checkIn, r.checkOut)}
                      </p>
                    </div>
                    <div className="flex items-center gap-3">
                      <span className="px-2.5 py-1 rounded-full bg-white text-xs font-bold">{r.status}</span>
                      <span className="font-bold text-[#C22D15]">{formatIDR(r.total)}</span>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </section>
        </>
      )}
    </PartnerLayout>
  );
};
