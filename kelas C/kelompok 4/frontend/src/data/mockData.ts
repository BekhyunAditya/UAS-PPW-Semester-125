import { FAQItem } from '../types';

export const INITIAL_FAQS: FAQItem[] = [
  {
    id: 'faq-1',
    category: 'Reservasi',
    question: 'Bagaimana cara memesan villa atau tiket wisata?',
    answer:
      'Pilih villa atau destinasi wisata yang kamu inginkan dari Beranda atau halaman Pencarian, tentukan tanggal menginap atau kunjungan beserta jumlah tamu, lalu lanjutkan ke halaman Checkout untuk memilih metode pembayaran.',
  },
  {
    id: 'faq-2',
    category: 'Promo',
    question: 'Bagaimana menggunakan kode promo saat checkout?',
    answer:
      'Salin kode promo yang aktif (misalnya WEEKEND10, LIBURANHEMAT50, atau SINGGAH25) dari halaman Promo & Diskon atau Voucher Saya, lalu masukkan pada kolom "Punya kode promo?" di halaman Checkout dan tekan tombol Pakai.',
  },
  {
    id: 'faq-3',
    category: 'Reservasi',
    question: 'Bagaimana cara membatalkan reservasi?',
    answer:
      'Buka menu Riwayat Pemesanan melalui profil atau navigasi atas, pilih reservasi yang masih berstatus Menunggu atau Dikonfirmasi sebelum tanggal check-in, lalu klik Batalkan.',
  },
  {
    id: 'faq-4',
    category: 'Pembayaran',
    question: 'Metode pembayaran apa saja yang tersedia?',
    answer:
      'TripStay mendukung pembayaran melalui Midtrans (QRIS, Virtual Account Bank, E-Wallet OVO/DANA/GoPay, serta Kartu Kredit / Debit).',
  },
  {
    id: 'faq-5',
    category: 'Umum',
    question: 'Bagaimana cara menghubungi layanan bantuan TripStay?',
    answer:
      'Kamu dapat mengirim pesan melalui tombol "Hubungi Customer Support" di bawah halaman Bantuan & FAQ atau langsung melalui email support@tripstay.me.',
  },
];
