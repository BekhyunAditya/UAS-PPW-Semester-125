import { Promo, Reservation } from '../types';

export function formatIDR(amount: number): string {
  return 'Rp' + Math.round(amount).toLocaleString('id-ID');
}

export function formatShortDate(dateStr: string): string {
  if (!dateStr) return '-';
  const d = new Date(dateStr + 'T00:00:00');
  if (Number.isNaN(d.getTime())) return dateStr;
  return d.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
}

export function formatDateRange(checkIn: string, checkOut: string): string {
  if (!checkIn) return '-';
  if (!checkOut || checkIn === checkOut) return formatShortDate(checkIn);
  const d1 = new Date(checkIn + 'T00:00:00');
  const d2 = new Date(checkOut + 'T00:00:00');
  if (Number.isNaN(d1.getTime()) || Number.isNaN(d2.getTime())) {
    return `${checkIn} – ${checkOut}`;
  }
  if (d1.getMonth() === d2.getMonth() && d1.getFullYear() === d2.getFullYear()) {
    const monthYear = d2.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
    return `${d1.getDate()}–${d2.getDate()} ${monthYear}`;
  }
  return `${formatShortDate(checkIn)} – ${formatShortDate(checkOut)}`;
}

export function calculateNights(checkIn: string, checkOut: string): number {
  if (!checkIn || !checkOut) return 1;
  const d1 = new Date(checkIn + 'T00:00:00');
  const d2 = new Date(checkOut + 'T00:00:00');
  const diff = Math.round((d2.getTime() - d1.getTime()) / (1000 * 60 * 60 * 24));
  return diff > 0 ? diff : 1;
}

export function calculatePromoDiscount(promo: Promo | undefined, subtotal: number): number {
  if (!promo || promo.status !== 'Aktif') return 0;
  const today = getDefaultDateOffset(0);
  if (promo.validFromRaw && today < promo.validFromRaw) return 0;
  if (promo.validUntilRaw && today > promo.validUntilRaw) return 0;
  if (subtotal < promo.minTransaction) return 0;
  if (promo.discountType === 'fixed') {
    return Math.min(promo.discountValue, subtotal);
  }
  const raw = Math.round((subtotal * promo.discountValue) / 100);
  return promo.maxDiscount ? Math.min(raw, promo.maxDiscount) : raw;
}

function escapeCsvCell(value: string | number | undefined): string {
  let str = String(value ?? '');
  if (/^[=+\-@]/.test(str)) {
    str = `'${str}`;
  }
  return `"${str.replace(/"/g, '""')}"`;
}

export function exportReservationsCsv(reservations: Reservation[], filenamePrefix = 'laporan-tripstay'): void {
  const headers = ['Kode Booking', 'Tamu', 'Properti', 'Tipe', 'Check In', 'Check Out', 'Total', 'Status'];
  const lines = reservations.map((r) =>
    [
      escapeCsvCell(r.bookingCode),
      escapeCsvCell(r.userName),
      escapeCsvCell(r.itemName),
      escapeCsvCell(r.itemType),
      escapeCsvCell(r.checkIn),
      escapeCsvCell(r.checkOut),
      escapeCsvCell(r.total),
      escapeCsvCell(r.status),
    ].join(',')
  );
  const csv = [headers.map((h) => escapeCsvCell(h)).join(','), ...lines].join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `${filenamePrefix}-${getDefaultDateOffset(0)}.csv`;
  a.click();
  URL.revokeObjectURL(url);
}

export function getDefaultDateOffset(daysFromToday = 1): string {
  const d = new Date();
  d.setDate(d.getDate() + daysFromToday);
  const year = d.getFullYear();
  const month = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

export function getInitials(name: string): string {
  const parts = name.trim().split(/\s+/);
  if (parts.length === 0 || !parts[0]) return 'TS';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[1][0]).toUpperCase();
}
