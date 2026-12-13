import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Download, Star } from 'lucide-react';
import { AdminLayout } from '../../components/AdminLayout';
import { useApp } from '../../context/AppContext';
import { BookingStatus } from '../../types';
import { exportReservationsExcel } from '../../utils/exportExcel';
import { formatDateRange, formatIDR } from '../../utils/format';

const STATUS_OPTIONS: BookingStatus[] = ['Dikonfirmasi', 'Menunggu', 'Selesai', 'Dibatalkan'];

export const AdminDashboardPage: React.FC = () => {
  const {
    adminVillas,
    adminWisata,
    reservations,
    adminPromos,
    reviews,
    adminDashboard,
    adminReports,
    isLoading,
    error,
    refreshData,
    updateReservationStatus,
    showToast,
  } = useApp();

  const villas = adminVillas;
  const wisataList = adminWisata;
  const promos = adminPromos;

  const totalRevenue =
    adminDashboard?.total_revenue ??
    reservations.filter((r) => r.status !== 'Dibatalkan').reduce((acc, r) => acc + r.total, 0);

  const activeReservations =
    adminDashboard?.active_reservations ??
    reservations.filter((r) => r.status === 'Dikonfirmasi' || r.status === 'Menunggu').length;

  const avgRating = adminDashboard?.average_rating ?? 0;
  const reviewCount = adminDashboard?.review_count ?? reviews.length;

  const monthlySeries = adminDashboard?.monthly_series ?? [];
  const maxBookings = Math.max(1, ...monthlySeries.map((m) => m.bookings));
  const propertyPerf = (adminDashboard?.property_performance ?? []).slice(0, 5);
  const occupancy = adminDashboard?.occupancy_calendar;
  const occupancyRows = occupancy?.rows.slice(0, 10) ?? [];
  const [selectedSlot, setSelectedSlot] = useState<{
    hotelName: string;
    date: string;
    occupied: boolean;
    bookingCode?: string | null;
    status?: string | null;
  } | null>(null);

  const handleExportExcel = async () => {
    if (reservations.length === 0) {
      showToast('Belum ada data reservasi untuk diekspor.', 'info');
      return;
    }
    await exportReservationsExcel(reservations, adminReports, adminDashboard);
    showToast('Laporan Excel (.xlsx) berhasil diunduh.');
  };

  if (isLoading && !adminDashboard) {
    return (
      <AdminLayout
        title="Ringkasan Operasional"
        subtitle="Memuat metrik reservasi, jadwal okupansi, dan transaksi terbaru."
      >
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-2">
          <p className="text-sm font-semibold text-[#171717]">Memuat data terbaru dari server...</p>
          <p className="text-xs text-[#525252]">Mengambil ringkasan villa, wisata, dan reservasi.</p>
        </div>
      </AdminLayout>
    );
  }

  return (
    <AdminLayout
      title="Ringkasan Operasional"
      subtitle="Ringkasan data villa, destinasi wisata, reservasi, dan pendapatan tercatat."
      action={
        <div className="flex flex-wrap gap-2">
          <Link
            to="/admin/villas"
            className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] bg-white text-xs font-semibold text-[#171717] hover:bg-[#F5F2EC]"
          >
            <Plus className="w-3.5 h-3.5" aria-hidden="true" />
            Tambah Villa
          </Link>
          <Link
            to="/admin/wisata"
            className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] bg-white text-xs font-semibold text-[#171717] hover:bg-[#F5F2EC]"
          >
            <Plus className="w-3.5 h-3.5" aria-hidden="true" />
            Tambah Wisata
          </Link>
          <Link
            to="/admin/promos"
            className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] bg-white text-xs font-semibold text-[#171717] hover:bg-[#F5F2EC]"
          >
            <Plus className="w-3.5 h-3.5" aria-hidden="true" />
            Buat Voucher
          </Link>
          <button
            type="button"
            onClick={handleExportExcel}
            className="inline-flex items-center gap-1.5 px-4 min-h-[44px] rounded-xl bg-[#171717] text-white text-xs font-semibold hover:bg-[#2c2c2c]"
          >
            <Download className="w-3.5 h-3.5 text-[#F5D45F]" aria-hidden="true" />
            Ekspor Excel (.xlsx)
          </button>
        </div>
      }
    >
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 space-y-1.5 shadow-sm">
          <p className="text-xs font-semibold text-[#525252]">Total Pendapatan Lunas</p>
          <p className="font-display text-2xl font-bold text-[#171717]">{formatIDR(totalRevenue)}</p>
        </div>

        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 space-y-1.5 shadow-sm">
          <p className="text-xs font-semibold text-[#525252]">Reservasi Aktif</p>
          <p className="font-display text-3xl font-bold text-[#171717]">{activeReservations}</p>
        </div>

        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 space-y-1.5 shadow-sm">
          <p className="text-xs font-semibold text-[#525252]">Properti Villa &amp; Wisata</p>
          <p className="font-display text-3xl font-bold text-[#171717]">
            {(adminDashboard?.total_villas ?? villas.length) +
              (adminDashboard?.total_wisata ?? wisataList.length)}
          </p>
        </div>

        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 space-y-1.5 shadow-sm">
          <p className="text-xs font-semibold text-[#525252]">Rata-rata Ulasan ({reviewCount})</p>
          <p className="font-display text-3xl font-bold text-[#171717]">
            {avgRating > 0 ? `${avgRating.toFixed(1)} / 5` : 'Belum ada'}
          </p>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-7 bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
          <div>
            <h2 className="font-display text-xl font-bold text-[#171717]">
              Berapa banyak reservasi tercatat dalam 6 bulan terakhir?
            </h2>
            <p className="text-xs text-[#525252]">
              Jumlah reservasi aktif dan selesai tiap bulan.
            </p>
          </div>

          {monthlySeries.length === 0 ? (
            <div className="p-6 rounded-xl bg-[#F5F2EC] text-center space-y-2">
              <p className="text-sm font-medium text-[#171717]">Belum ada seri data bulanan.</p>
              {error && (
                <button
                  type="button"
                  onClick={() => refreshData()}
                  className="text-xs font-semibold text-[#C22D15] underline min-h-[44px]"
                >
                  Muat ulang data
                </button>
              )}
            </div>
          ) : (
            <div className="overflow-x-auto">
              <div className="grid grid-cols-6 gap-3 items-end h-48 pt-4 min-w-[380px]">
                {monthlySeries.map((item) => {
                  const pct =
                    item.bookings === 0
                      ? 0
                      : Math.max(8, Math.round((item.bookings / maxBookings) * 100));
                  return (
                    <div
                      key={item.month}
                      className="flex flex-col items-center gap-2 h-full justify-end"
                    >
                      <span className="text-xs font-bold text-[#171717]">{item.bookings}</span>
                      <div className="w-full max-w-[44px] bg-[#F5F2EC] rounded-t-xl overflow-hidden flex items-end h-32 border border-[#DDDDDD]">
                        <div
                          style={{ height: `${pct}%` }}
                          className="w-full bg-[#D9381E] rounded-t-xl transition-all duration-300"
                        />
                      </div>
                      <span className="text-xs font-semibold text-[#525252]">
                        {item.short_month}
                      </span>
                    </div>
                  );
                })}
              </div>
            </div>
          )}
        </div>

        <div className="lg:col-span-5 bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
          <div className="flex items-center justify-between">
            <h2 className="font-display text-xl font-bold text-[#171717]">Performa Properti</h2>
            <Link to="/admin/villas" className="text-xs font-semibold text-[#C22D15] hover:underline min-h-[44px] inline-flex items-center">
              Kelola villa
            </Link>
          </div>

          {propertyPerf.length === 0 ? (
            <p className="text-sm text-[#525252]">Belum ada data properti.</p>
          ) : (
            <div className="space-y-4">
              {propertyPerf.map((prop, idx) => {
                const maxProp = Math.max(1, propertyPerf[0]?.bookings_count || 1);
                const barPct =
                  prop.bookings_count === 0
                    ? 0
                    : Math.max(10, Math.round((prop.bookings_count / maxProp) * 100));
                return (
                  <div key={prop.id} className="space-y-1.5">
                    <div className="flex items-center justify-between text-sm gap-2">
                      <span className="font-semibold text-[#171717] truncate">
                        {String(idx + 1).padStart(2, '0')} {prop.name}
                      </span>
                      <span className="text-xs font-bold text-[#171717] shrink-0">
                        {prop.bookings_count} pesanan
                      </span>
                    </div>
                    <div className="flex items-center justify-between text-xs text-[#525252]">
                      <span>{prop.city}</span>
                      <span>{formatIDR(prop.revenue)}</span>
                    </div>
                    <div className="h-2 w-full rounded-full bg-[#F5F2EC] overflow-hidden">
                      <div
                        style={{ width: `${barPct}%` }}
                        className="h-full rounded-full bg-[#171717]"
                      />
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </div>
      </div>

      {occupancy && occupancyRows.length > 0 && (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h2 className="font-display text-xl font-bold text-[#171717]">
                Kalender Okupansi 7 Hari ke Depan
              </h2>
              <p className="text-xs text-[#525252]">
                Menampilkan 10 properti prioritas untuk 7 hari ke depan. Ketuk sel untuk melihat detail kode reservasi.
              </p>
            </div>
            <div className="flex items-center gap-3 text-xs text-[#525252]">
              <span className="inline-flex items-center gap-1.5">
                <span className="w-3 h-3 rounded bg-[#171717] inline-block" /> Terisi
              </span>
              <span className="inline-flex items-center gap-1.5">
                <span className="w-3 h-3 rounded bg-[#F5F2EC] border border-[#949490] inline-block" /> Tersedia
              </span>
            </div>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse min-w-[600px]">
              <thead>
                <tr className="border-b border-[#DDDDDD] text-xs font-bold text-[#525252]">
                  <th className="py-2 pr-4">Properti Villa</th>
                  {occupancy.days.map((d) => (
                    <th key={d} className="py-2 px-1.5 text-center font-mono">
                      {d.slice(5)}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-[#E5E4DE] text-xs">
                {occupancyRows.map((row) => (
                  <tr key={row.hotel_id}>
                    <td className="py-2.5 pr-4 font-semibold text-[#171717]">{row.hotel_name}</td>
                    {row.slots.map((slot) => (
                      <td key={slot.date} className="py-2 px-1.5 text-center">
                        <button
                          type="button"
                          onClick={() =>
                            setSelectedSlot({
                              hotelName: row.hotel_name,
                              date: slot.date,
                              occupied: slot.occupied,
                              bookingCode: slot.booking_code,
                              status: slot.status,
                            })
                          }
                          aria-label={`${row.hotel_name} ${slot.date}: ${slot.occupied ? `Terisi ${slot.booking_code}` : 'Kosong'}`}
                          className={`w-full min-h-[36px] py-1.5 px-2 rounded-md font-semibold transition-opacity hover:opacity-90 ${
                            slot.occupied
                              ? 'bg-[#171717] text-white'
                              : 'bg-[#F5F2EC] text-[#525252] border border-[#949490]'
                          }`}
                        >
                          {slot.occupied ? 'Terisi' : 'Kosong'}
                        </button>
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {selectedSlot && (
            <div className="p-3.5 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD] flex flex-wrap items-center justify-between gap-2 text-xs">
              <p className="text-[#171717]">
                <strong>{selectedSlot.hotelName}</strong> ({selectedSlot.date}):{' '}
                {selectedSlot.occupied
                  ? `Terisi oleh ${selectedSlot.bookingCode || 'reservasi aktif'} (${selectedSlot.status || 'aktif'})`
                  : 'Kamar tersedia untuk dipesan.'}
              </p>
              <button
                type="button"
                onClick={() => setSelectedSlot(null)}
                className="font-semibold text-[#C22D15] hover:underline"
              >
                Tutup
              </button>
            </div>
          )}
        </div>
      )}

      <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
        <div className="flex items-center justify-between">
          <h2 className="font-display text-xl font-bold text-[#171717]">Reservasi Terbaru</h2>
          <Link
            to="/admin/reservations"
            className="text-xs font-semibold text-[#C22D15] hover:underline min-h-[44px] inline-flex items-center"
          >
            Lihat semua reservasi
          </Link>
        </div>

        {reservations.length === 0 ? (
          <div className="p-8 rounded-xl bg-[#F5F2EC] text-center space-y-2">
            <p className="text-sm font-semibold text-[#171717]">Belum ada reservasi masuk.</p>
            <p className="text-xs text-[#525252]">
              Pesanan baru dari halaman checkout akan langsung muncul di tabel ini.
            </p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse min-w-[680px]">
              <thead>
                <tr className="border-b border-[#DDDDDD] text-xs font-bold text-[#525252]">
                  <th className="py-2.5 pr-3">Kode</th>
                  <th className="py-2.5 px-3">Tamu &amp; Item</th>
                  <th className="py-2.5 px-3">Tanggal</th>
                  <th className="py-2.5 px-3">Total</th>
                  <th className="py-2.5 pl-3 text-right">Ubah Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#E5E4DE] text-sm">
                {reservations.slice(0, 6).map((res) => (
                  <tr key={res.id}>
                    <td className="py-3 pr-3 font-mono text-xs font-bold text-[#D9381E]">
                      {res.bookingCode}
                    </td>
                    <td className="py-3 px-3">
                      <p className="font-semibold text-[#171717]">{res.userName}</p>
                      <p className="text-xs text-[#525252]">{res.itemName}</p>
                    </td>
                    <td className="py-3 px-3 text-xs text-[#525252]">
                      {formatDateRange(res.checkIn, res.checkOut)}
                    </td>
                    <td className="py-3 px-3 font-bold text-[#171717]">{formatIDR(res.total)}</td>
                    <td className="py-3 pl-3 text-right">
                      <select
                        value={res.status}
                        onChange={(e) =>
                          updateReservationStatus(res.id, e.target.value as BookingStatus)
                        }
                        aria-label={`Status reservasi ${res.bookingCode}`}
                        className="px-2.5 py-1.5 rounded-lg border border-[#DDDDDD] bg-[#F5F2EC] text-xs font-semibold text-[#171717]"
                      >
                        {STATUS_OPTIONS.map((opt) => (
                          <option key={opt} value={opt}>
                            {opt}
                          </option>
                        ))}
                      </select>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
          <div className="flex items-center justify-between">
            <h2 className="font-display text-xl font-bold text-[#171717]">Voucher Aktif</h2>
            <Link to="/admin/promos" className="text-xs font-semibold text-[#C22D15] hover:underline min-h-[44px] inline-flex items-center">
              Kelola voucher
            </Link>
          </div>
          {promos.filter((p) => p.status === 'Aktif').length === 0 ? (
            <p className="text-sm text-[#525252]">Belum ada promo aktif.</p>
          ) : (
            <div className="space-y-2.5">
              {promos
                .filter((p) => p.status === 'Aktif')
                .slice(0, 4)
                .map((p) => (
                  <div
                    key={p.id}
                    className="p-3.5 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD] flex items-center justify-between gap-3"
                  >
                    <div>
                      <p className="font-mono text-sm font-bold text-[#171717]">{p.code}</p>
                      <p className="text-xs text-[#525252]">{p.title}</p>
                    </div>
                    <span className="px-2.5 py-1 rounded-md bg-[#F5D45F] text-[#171717] text-xs font-bold shrink-0">
                      s.d. {p.validUntil}
                    </span>
                  </div>
                ))}
            </div>
          )}
        </div>

        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
          <h2 className="font-display text-xl font-bold text-[#171717]">Ulasan Tamu Terbaru</h2>
          {reviews.length === 0 ? (
            <p className="text-sm text-[#525252]">Belum ada ulasan masuk dari tamu.</p>
          ) : (
            <div className="space-y-3">
              {reviews.slice(0, 4).map((rev) => (
                <div
                  key={rev.id}
                  className="p-3.5 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD] space-y-1"
                >
                  <div className="flex items-center justify-between text-xs">
                    <span className="font-bold text-[#171717]">{rev.userName}</span>
                    <span className="inline-flex items-center gap-1 font-bold text-[#7C480D]">
                      <Star className="w-3.5 h-3.5 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                      {rev.rating}/5
                    </span>
                  </div>
                  <p className="text-xs text-[#525252]">{rev.comment}</p>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </AdminLayout>
  );
};
