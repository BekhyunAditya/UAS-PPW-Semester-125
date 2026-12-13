import { AdminDashboardData, AdminReportsData, Reservation } from '../types';
import { getDefaultDateOffset } from './format';

export interface PartnerCommissionExportRow {
  bookingCode: string;
  customerName: string;
  itemName: string;
  itemType: string;
  checkIn: string;
  checkOut: string;
  grossTotal: number;
  commissionRate: number;
  platformShare: number;
  earningsAmount: number;
  createdAt: string;
}

const CURRENCY_FMT = '"Rp"#,##0';

function triggerXlsxDownload(buffer: ArrayBuffer, filename: string): void {
  const blob = new Blob([buffer], {
    type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function autoFitColumns(worksheet: import('exceljs').Worksheet, minWidth = 10, maxWidth = 44): void {
  worksheet.columns.forEach((column) => {
    let longest = minWidth;
    column.eachCell?.({ includeEmpty: false }, (cell) => {
      const val = cell.value;
      const text =
        val && typeof val === 'object' && 'formula' in val
          ? 'Rp99.999.999'
          : String(val ?? '');
      longest = Math.max(longest, Math.min(maxWidth, text.length + 4));
    });
    column.width = longest;
  });
}

function styleStatusCell(cell: import('exceljs').Cell, status: string): void {
  const map: Record<string, { bg: string; fg: string }> = {
    Dikonfirmasi: { bg: 'FFDCFCE7', fg: 'FF166534' },
    Selesai: { bg: 'FFDBEAFE', fg: 'FF1E40AF' },
    Menunggu: { bg: 'FFFEF3C7', fg: 'FF92400E' },
    Dibatalkan: { bg: 'FFFEE2E2', fg: 'FF991B1B' },
  };
  const palette = map[status] || { bg: 'FFF5F2EC', fg: 'FF171717' };
  cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: palette.bg } };
  cell.font = { bold: true, size: 10, color: { argb: palette.fg } };
  cell.alignment = { horizontal: 'center', vertical: 'middle' };
}

export async function exportReservationsExcel(
  reservations: Reservation[],
  adminReports: AdminReportsData | null,
  adminDashboard: AdminDashboardData | null,
  filenamePrefix = 'laporan-tripstay'
): Promise<void> {
  const ExcelJS = (await import('exceljs')).default;
  const workbook = new ExcelJS.Workbook();
  workbook.creator = 'TripStay Operational System';
  workbook.created = new Date();

  const todayLabel = new Date().toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });

  // Sheet 1: Ringkasan Laporan
  const summarySheet = workbook.addWorksheet('Ringkasan Laporan');
  summarySheet.views = [{ showGridLines: true }];

  summarySheet.mergeCells('A1:D1');
  const titleCell = summarySheet.getCell('A1');
  titleCell.value = 'LAPORAN KEUANGAN & TRANSAKSI TRIPSTAY';
  titleCell.font = { bold: true, size: 14, color: { argb: 'FFFFFFFF' } };
  titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF171717' } };
  titleCell.alignment = { horizontal: 'left', vertical: 'middle', indent: 1 };
  summarySheet.getRow(1).height = 30;

  summarySheet.mergeCells('A2:D2');
  const metaCell = summarySheet.getCell('A2');
  metaCell.value = `Tanggal Ekspor: ${todayLabel} | Total Data Tercatat: ${reservations.length} transaksi`;
  metaCell.font = { size: 10, color: { argb: 'FF525252' } };
  metaCell.alignment = { horizontal: 'left', vertical: 'middle', indent: 1 };
  summarySheet.getRow(2).height = 20;

  const totalRevenue =
    adminReports?.total_paid_revenue ??
    reservations.filter((r) => r.status !== 'Dibatalkan').reduce((sum, r) => sum + r.total, 0);
  const villaRevenue = adminReports?.villa_revenue ?? 0;
  const wisataRevenue = adminReports?.wisata_revenue ?? 0;
  const successCount = reservations.filter(
    (r) => r.status === 'Dikonfirmasi' || r.status === 'Selesai'
  ).length;
  const successRate = reservations.length ? successCount / reservations.length : 0;

  const kpiHeader = summarySheet.getRow(4);
  kpiHeader.values = ['Indikator Kinerja', 'Nilai', 'Keterangan', 'Periode'];
  kpiHeader.height = 24;
  kpiHeader.eachCell((c) => {
    c.font = { bold: true, size: 10, color: { argb: 'FFFFFFFF' } };
    c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF171717' } };
    c.alignment = { vertical: 'middle', horizontal: 'left' };
  });

  const kpiRows: Array<[string, number, string, string, string]> = [
    ['Total Reservasi Tercatat', reservations.length, 'Seluruh transaksi masuk', 'Semua Waktu', '#,##0'],
    ['Total Pendapatan Lunas', totalRevenue, 'Pembayaran berstatus lunas', 'Semua Waktu', CURRENCY_FMT],
    ['Pendapatan Villa & Hotel', villaRevenue, 'Segmen akomodasi menginap', 'Semua Waktu', CURRENCY_FMT],
    ['Pendapatan Destinasi Wisata', wisataRevenue, 'Segmen tiket destinasi wisata', 'Semua Waktu', CURRENCY_FMT],
    ['Rasio Transaksi Terkonfirmasi', successRate, 'Dikonfirmasi / Selesai dibanding total', 'Semua Waktu', '0.0%'],
  ];

  kpiRows.forEach((rowVals, idx) => {
    const r = summarySheet.getRow(5 + idx);
    r.values = [rowVals[0], rowVals[1], rowVals[2], rowVals[3]];
    r.height = 22;
    r.getCell(1).font = { bold: true, size: 10, color: { argb: 'FF171717' } };
    r.getCell(2).numFmt = rowVals[4];
    r.getCell(2).font = { bold: true, size: 10, color: { argb: 'FFC22D15' } };
    r.getCell(2).alignment = { horizontal: 'right', vertical: 'middle' };
    r.eachCell((c) => {
      c.border = {
        bottom: { style: 'thin', color: { argb: 'FFDDDDDD' } },
      };
      if (idx % 2 === 1) {
        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFAF9F6' } };
      }
    });
  });

  const monthlySeries = adminDashboard?.monthly_series ?? [];
  let nextRow = 12;
  if (monthlySeries.length > 0) {
    const mHeader = summarySheet.getRow(nextRow);
    mHeader.values = ['Bulan', 'Jumlah Reservasi', 'Pendapatan Lunas', 'Rata-rata / Transaksi'];
    mHeader.height = 24;
    mHeader.eachCell((c) => {
      c.font = { bold: true, size: 10, color: { argb: 'FFFFFFFF' } };
      c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF171717' } };
    });
    nextRow++;
    monthlySeries.forEach((m) => {
      const row = summarySheet.getRow(nextRow);
      row.values = [
        m.month,
        m.bookings,
        m.revenue,
        m.bookings > 0 ? Math.round(m.revenue / m.bookings) : 0,
      ];
      row.getCell(2).numFmt = '#,##0';
      row.getCell(3).numFmt = CURRENCY_FMT;
      row.getCell(4).numFmt = CURRENCY_FMT;
      row.eachCell((c) => {
        c.border = { bottom: { style: 'thin', color: { argb: 'FFE5E4DE' } } };
      });
      nextRow++;
    });
    nextRow += 2;
  }

  const topVillas = adminReports?.top_villas ?? [];
  if (topVillas.length > 0) {
    const vHeader = summarySheet.getRow(nextRow);
    vHeader.values = ['Properti', 'Kota', 'Total Reservasi', 'Pendapatan Lunas'];
    vHeader.height = 24;
    vHeader.eachCell((c) => {
      c.font = { bold: true, size: 10, color: { argb: 'FFFFFFFF' } };
      c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF171717' } };
    });
    nextRow++;
    topVillas.forEach((v) => {
      const row = summarySheet.getRow(nextRow);
      row.values = [v.name, v.city, v.total_bookings, v.paid_revenue];
      row.getCell(3).numFmt = '#,##0';
      row.getCell(4).numFmt = CURRENCY_FMT;
      row.eachCell((c) => {
        c.border = { bottom: { style: 'thin', color: { argb: 'FFE5E4DE' } } };
      });
      nextRow++;
    });
  }

  autoFitColumns(summarySheet, 18, 42);

  // Sheet 2: Detail Transaksi
  const detailSheet = workbook.addWorksheet('Detail Transaksi', {
    views: [{ state: 'frozen', ySplit: 1 }],
  });

  const headers = [
    'No',
    'Kode Booking',
    'Tanggal Pesan',
    'Nama Tamu',
    'Properti / Destinasi',
    'Tipe',
    'Check-In',
    'Check-Out',
    'Tamu',
    'Subtotal',
    'Diskon',
    'Biaya Layanan',
    'Total Bayar',
    'Metode Pembayaran',
    'Status',
  ];

  const headerRow = detailSheet.getRow(1);
  headerRow.values = headers;
  headerRow.height = 26;
  headerRow.eachCell((cell) => {
    cell.font = { bold: true, size: 10, color: { argb: 'FFFFFFFF' } };
    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF171717' } };
    cell.alignment = { vertical: 'middle', horizontal: 'center' };
  });

  reservations.forEach((r, idx) => {
    const rowIdx = idx + 2;
    const row = detailSheet.getRow(rowIdx);
    row.values = [
      idx + 1,
      r.bookingCode,
      r.createdAt,
      r.userName,
      r.itemName,
      r.itemType === 'wisata' ? 'Wisata' : 'Akomodasi',
      r.checkIn,
      r.checkOut,
      r.guests,
      r.subtotal,
      r.discount,
      r.serviceFee,
      r.total,
      r.paymentMethod,
      r.status,
    ];
    row.height = 21;

    [10, 11, 12, 13].forEach((colNum) => {
      const c = row.getCell(colNum);
      c.numFmt = CURRENCY_FMT;
      c.alignment = { horizontal: 'right', vertical: 'middle' };
    });
    row.getCell(1).alignment = { horizontal: 'center', vertical: 'middle' };
    row.getCell(9).alignment = { horizontal: 'center', vertical: 'middle' };

    row.eachCell((c, colNum) => {
      c.border = {
        bottom: { style: 'thin', color: { argb: 'FFE5E4DE' } },
      };
      if (colNum !== 15 && idx % 2 === 1) {
        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFAF9F6' } };
      }
    });
    styleStatusCell(row.getCell(15), r.status);
  });

  if (reservations.length > 0) {
    const lastDataRow = reservations.length + 1;
    const totalRowIdx = lastDataRow + 1;
    const totalRow = detailSheet.getRow(totalRowIdx);
    totalRow.values = [
      '',
      'TOTAL',
      '',
      `${reservations.length} transaksi`,
      '',
      '',
      '',
      '',
      { formula: `SUM(I2:I${lastDataRow})` },
      { formula: `SUM(J2:J${lastDataRow})` },
      { formula: `SUM(K2:K${lastDataRow})` },
      { formula: `SUM(L2:L${lastDataRow})` },
      { formula: `SUM(M2:M${lastDataRow})` },
      '',
      '',
    ];
    totalRow.height = 24;
    totalRow.eachCell((c, colNum) => {
      c.font = { bold: true, size: 10, color: { argb: 'FF171717' } };
      c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF5D45F' } };
      c.border = { top: { style: 'medium', color: { argb: 'FF171717' } } };
      if (colNum >= 10 && colNum <= 13) {
        c.numFmt = CURRENCY_FMT;
        c.alignment = { horizontal: 'right', vertical: 'middle' };
      }
    });
  }

  detailSheet.autoFilter = {
    from: { row: 1, column: 1 },
    to: { row: Math.max(1, reservations.length + 1), column: headers.length },
  };
  autoFitColumns(detailSheet, 10, 38);

  const buffer = await workbook.xlsx.writeBuffer();
  triggerXlsxDownload(buffer as ArrayBuffer, `${filenamePrefix}-${getDefaultDateOffset(0)}.xlsx`);
}

export async function exportPartnerCommissionsExcel(
  rows: PartnerCommissionExportRow[],
  companyName: string
): Promise<void> {
  const ExcelJS = (await import('exceljs')).default;
  const workbook = new ExcelJS.Workbook();
  workbook.creator = 'TripStay Partner Portal';
  workbook.created = new Date();

  const sheet = workbook.addWorksheet('Penghasilan Mitra', {
    views: [{ state: 'frozen', ySplit: 2 }],
  });

  sheet.mergeCells('A1:J1');
  const titleCell = sheet.getCell('A1');
  titleCell.value = `LAPORAN PENGHASILAN & KOMISI MITRA - ${companyName.toUpperCase()}`;
  titleCell.font = { bold: true, size: 13, color: { argb: 'FFFFFFFF' } };
  titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF171717' } };
  sheet.getRow(1).height = 28;

  const headerRow = sheet.getRow(2);
  headerRow.values = [
    'Kode Booking',
    'Tanggal',
    'Nama Tamu',
    'Unit / Wisata',
    'Check-In',
    'Check-Out',
    'Total Bruto',
    'Komisi (%)',
    'Potongan Platform',
    'Penghasilan Bersih',
  ];
  headerRow.height = 24;
  headerRow.eachCell((c) => {
    c.font = { bold: true, size: 10, color: { argb: 'FFFFFFFF' } };
    c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C2C2C' } };
    c.alignment = { horizontal: 'center', vertical: 'middle' };
  });

  rows.forEach((r, idx) => {
    const row = sheet.getRow(3 + idx);
    row.values = [
      r.bookingCode,
      r.createdAt,
      r.customerName,
      r.itemName,
      r.checkIn,
      r.checkOut,
      r.grossTotal,
      r.commissionRate / 100,
      r.platformShare,
      r.earningsAmount,
    ];
    row.getCell(7).numFmt = CURRENCY_FMT;
    row.getCell(8).numFmt = '0.0%';
    row.getCell(9).numFmt = CURRENCY_FMT;
    row.getCell(10).numFmt = CURRENCY_FMT;
    row.eachCell((c) => {
      c.border = { bottom: { style: 'thin', color: { argb: 'FFE5E4DE' } } };
    });
  });

  if (rows.length > 0) {
    const lastRow = rows.length + 2;
    const tot = sheet.getRow(lastRow + 1);
    tot.values = [
      'TOTAL',
      '',
      `${rows.length} transaksi`,
      '',
      '',
      '',
      { formula: `SUM(G3:G${lastRow})` },
      '',
      { formula: `SUM(I3:I${lastRow})` },
      { formula: `SUM(J3:J${lastRow})` },
    ];
    tot.eachCell((c, col) => {
      c.font = { bold: true, size: 10, color: { argb: 'FF171717' } };
      c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF5D45F' } };
      if (col === 7 || col === 9 || col === 10) c.numFmt = CURRENCY_FMT;
    });
  }

  autoFitColumns(sheet, 12, 36);
  const buffer = await workbook.xlsx.writeBuffer();
  triggerXlsxDownload(buffer as ArrayBuffer, `komisi-mitra-${getDefaultDateOffset(0)}.xlsx`);
}
