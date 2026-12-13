import React, { useState } from 'react';
import { Download } from 'lucide-react';
import { AdminLayout } from '../../components/AdminLayout';
import { useApp } from '../../context/AppContext';
import { exportReservationsExcel } from '../../utils/exportExcel';
import { formatIDR } from '../../utils/format';

export const AdminReportsPage: React.FC = () => {
  const { reservations, adminDashboard, adminReports, isLoading, showToast } = useApp();
  const [exporting, setExporting] = useState(false);

  const totalRevenue =
    adminReports?.total_paid_revenue ??
    reservations
      .filter((r) => r.status !== 'Dibatalkan')
      .reduce((acc, r) => acc + r.total, 0);

  const villaRevenue = adminReports?.villa_revenue ?? 0;
  const wisataRevenue = adminReports?.wisata_revenue ?? 0;
  const topVillas = adminReports?.top_villas ?? [];
  const monthlySeries = adminDashboard?.monthly_series ?? [];
  const maxRev = Math.max(1, ...monthlySeries.map((m) => m.revenue));

  const successRate = reservations.length
    ? Math.round(
        (reservations.filter((r) => r.status === 'Dikonfirmasi' || r.status === 'Selesai').length /
          reservations.length) *
          100
      )
    : 0;

  const handleDownloadExcel = async () => {
    if (reservations.length === 0) {
      showToast('Belum ada transaksi untuk diekspor.', 'info');
      return;
    }
    setExporting(true);
    try {
      await exportReservationsExcel(reservations, adminReports, adminDashboard);
      showToast('Laporan Excel (.xlsx) berhasil diunduh!');
    } finally {
      setExporting(false);
    }
  };

  return (
    <AdminLayout
      title="Laporan Keuangan & Transaksi"
      subtitle="Ringkasan pendapatan transaksi lunas dan ekspor workbook Excel (.xlsx) siap cetak."
      action={
        <button
          type="button"
          disabled={exporting}
          onClick={handleDownloadExcel}
          className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white text-xs font-bold uppercase tracking-wider"
        >
          <Download className="w-4 h-4 text-[#F5D45F]" aria-hidden="true" />
          {exporting ? 'Menyiapkan .xlsx...' : 'Unduh Laporan Excel (.xlsx)'}
        </button>
      }
    >
      {isLoading && !adminReports ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat laporan transaksi...</p>
        </div>
      ) : (
        <>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm">
              <p className="font-display text-3xl font-bold text-[#171717]">{reservations.length}</p>
              <p className="text-xs text-[#525252] mt-1">Total Reservasi Tercatat</p>
            </div>
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm">
              <p className="font-display text-2xl font-bold text-[#D9381E]">{formatIDR(totalRevenue)}</p>
              <p className="text-xs text-[#525252] mt-1">Total Pendapatan Lunas</p>
            </div>
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm">
              <p className="font-display text-2xl font-bold text-[#171717]">{formatIDR(villaRevenue)}</p>
              <p className="text-xs text-[#525252] mt-1">Pendapatan Segmen Villa</p>
            </div>
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 shadow-sm">
              <p className="font-display text-3xl font-bold text-[#171717]">{successRate}%</p>
              <p className="text-xs text-[#525252] mt-1">Rasio Terkonfirmasi ({formatIDR(wisataRevenue)} Wisata)</p>
            </div>
          </div>

          <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div>
              <h2 className="font-display text-xl font-bold text-[#171717]">
                Bagaimana sebaran pendapatan lunas per bulan?
              </h2>
              <p className="text-xs text-[#525252]">Total pembayaran lunas per bulan.</p>
            </div>

            {monthlySeries.length === 0 ? (
              <p className="text-sm text-[#525252]">Belum ada seri pendapatan tercatat.</p>
            ) : (
              <div className="overflow-x-auto">
                <div className="grid grid-cols-6 gap-3 items-end h-48 pt-4 min-w-[380px]">
                  {monthlySeries.map((m) => {
                    const pct =
                      m.revenue === 0 ? 0 : Math.max(6, Math.round((m.revenue / maxRev) * 100));
                    return (
                      <div key={m.month} className="flex flex-col items-center gap-2 h-full justify-end">
                        <span className="text-[11px] font-bold text-[#171717] text-center">
                          {m.revenue > 0 ? `Rp${(m.revenue / 1000000).toFixed(1)}jt` : 'Rp0'}
                        </span>
                        <div className="w-full max-w-[46px] bg-[#F5F2EC] border border-[#DDDDDD] rounded-t-xl overflow-hidden flex items-end h-32">
                          <div
                            style={{ height: `${pct}%` }}
                            className="w-full bg-[#171717] rounded-t-xl"
                          />
                        </div>
                        <span className="text-xs font-semibold text-[#525252]">{m.short_month}</span>
                      </div>
                    );
                  })}
                </div>
              </div>
            )}
          </div>

          <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <h2 className="font-display text-xl font-bold text-[#171717]">
              Pendapatan per Properti Villa
            </h2>
            {topVillas.length === 0 ? (
              <p className="text-sm text-[#525252]">Belum ada data transaksi properti.</p>
            ) : (
              <div className="space-y-2.5">
                {topVillas.map((v) => (
                  <div
                    key={v.name}
                    className="p-4 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm"
                  >
                    <div>
                      <p className="font-bold text-[#171717]">{v.name}</p>
                      <p className="text-xs text-[#525252]">
                        {v.city} &bull; {v.total_bookings} total reservasi
                      </p>
                    </div>
                    <span className="font-display text-lg font-bold text-[#C22D15]">
                      {formatIDR(v.paid_revenue)}
                    </span>
                  </div>
                ))}
              </div>
            )}
          </div>
        </>
      )}
    </AdminLayout>
  );
};
