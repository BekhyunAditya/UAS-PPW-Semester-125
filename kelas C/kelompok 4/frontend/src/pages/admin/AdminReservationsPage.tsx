import React, { useState } from 'react';
import { AdminLayout } from '../../components/AdminLayout';
import { useApp } from '../../context/AppContext';
import { BookingStatus } from '../../types';
import { formatDateRange, formatIDR } from '../../utils/format';

const ALL_STATUSES: BookingStatus[] = ['Dikonfirmasi', 'Menunggu', 'Selesai', 'Dibatalkan'];

export const AdminReservationsPage: React.FC = () => {
  const { reservations, isLoading, updateReservationStatus } = useApp();
  const [filterStatus, setFilterStatus] = useState<'Semua' | BookingStatus>('Semua');

  const filtered = reservations.filter((r) =>
    filterStatus === 'Semua' ? true : r.status === filterStatus
  );

  return (
    <AdminLayout
      title="Kelola Reservasi"
      subtitle="Pantau daftar reservasi tamu dan ubah status pemesanan."
    >
      <div className="flex flex-wrap gap-2">
        {(['Semua', ...ALL_STATUSES] as const).map((st) => (
          <button
            key={st}
            type="button"
            aria-pressed={filterStatus === st}
            onClick={() => setFilterStatus(st)}
            className={`px-4 min-h-[44px] md:min-h-0 py-2 rounded-xl text-xs font-semibold transition-colors ${
              filterStatus === st
                ? 'bg-[#171717] text-white'
                : 'bg-white border border-[#949490] text-[#525252] hover:text-[#171717]'
            }`}
          >
            {st}
          </button>
        ))}
      </div>

      {isLoading && reservations.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat daftar reservasi...</p>
        </div>
      ) : filtered.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 sm:p-10 text-center space-y-2">
          <p className="font-display text-lg font-bold text-[#171717]">
            Tidak ada reservasi untuk filter ini
          </p>
          <p className="text-xs text-[#525252]">
            Pilih filter "Semua" atau tunggu pesanan masuk dari traveler.
          </p>
        </div>
      ) : (
        <div className="space-y-3">
          {filtered.map((res) => (
            <div
              key={res.id}
              className="bg-white border border-[#DDDDDD] rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
            >
              <div className="space-y-1 min-w-0">
                <p className="font-mono text-xs font-bold uppercase tracking-wider text-[#D9381E]">
                  {res.bookingCode}
                </p>
                <h2 className="font-display text-lg font-bold text-[#171717] truncate">{res.userName}</h2>
                <p className="text-sm text-[#525252]">
                  {res.itemName} &bull; {formatDateRange(res.checkIn, res.checkOut)}
                </p>
                <p className="text-xs font-bold text-[#171717]">{formatIDR(res.total)}</p>
              </div>

              <div className="flex items-center gap-3 shrink-0">
                <select
                  value={res.status}
                  onChange={(e) =>
                    updateReservationStatus(res.id, e.target.value as BookingStatus)
                  }
                  aria-label={`Ubah status ${res.bookingCode}`}
                  className="px-3.5 min-h-[44px] py-2 rounded-xl border border-[#949490] bg-[#F5F2EC] text-xs font-bold text-[#171717] focus:border-[#171717]"
                >
                  {ALL_STATUSES.map((s) => (
                    <option key={s} value={s}>
                      {s}
                    </option>
                  ))}
                </select>
              </div>
            </div>
          ))}
        </div>
      )}
    </AdminLayout>
  );
};
