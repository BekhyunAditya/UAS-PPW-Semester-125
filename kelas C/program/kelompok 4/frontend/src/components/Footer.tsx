import React from 'react';
import { Link } from 'react-router-dom';
import { BrandLogo } from './BrandLogo';
import { useApp } from '../context/AppContext';

export const Footer: React.FC = () => {
  const { currentUser } = useApp();
  return (
    <footer className="bg-[#161616] text-white pt-10 sm:pt-14 md:pt-16 pb-[calc(5.5rem+env(safe-area-inset-bottom))] md:pb-12">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-8 sm:gap-10 pb-10 border-b border-white/10">
          <div className="sm:col-span-2 md:col-span-5 space-y-3">
            <BrandLogo variant="light" size="md" />
            <p className="text-sm text-white/75 max-w-xs leading-relaxed">
              Platform pemesanan villa dan tiket wisata di Indonesia.
            </p>
            <p className="text-xs text-white/75 pt-1">
              Find Your Stay, Create Your Story.
            </p>
          </div>

          <div className="md:col-span-4 space-y-2">
            <p className="text-xs font-semibold uppercase tracking-widest text-white/90">
              Layanan
            </p>
            <ul className="space-y-1 text-sm text-white/70">
              <li>
                <Link to="/search?type=villa" className="inline-block py-1.5 hover:text-white transition-colors">
                  Villa Pilihan
                </Link>
              </li>
              <li>
                <Link to="/search?type=wisata" className="inline-block py-1.5 hover:text-white transition-colors">
                  Wisata Populer
                </Link>
              </li>
              <li>
                <Link to="/search" className="inline-block py-1.5 hover:text-white transition-colors">
                  Cari &amp; Filter
                </Link>
              </li>
              <li>
                <Link to="/promos" className="inline-block py-1.5 hover:text-white transition-colors">
                  Promo &amp; Diskon
                </Link>
              </li>
            </ul>
          </div>

          <div className="md:col-span-3 space-y-2">
            <p className="text-xs font-semibold uppercase tracking-widest text-white/90">
              Akun &amp; Bantuan
            </p>
            <ul className="space-y-1 text-sm text-white/70">
              <li>
                <Link to="/orders" className="inline-block py-1.5 hover:text-white transition-colors">
                  Riwayat Pemesanan
                </Link>
              </li>
              <li>
                <Link to="/vouchers" className="inline-block py-1.5 hover:text-white transition-colors">
                  Voucher Saya
                </Link>
              </li>
              <li>
                <Link to="/favorites" className="inline-block py-1.5 hover:text-white transition-colors">
                  Daftar Favorit
                </Link>
              </li>
              <li>
                <Link to="/help" className="inline-block py-1.5 hover:text-white transition-colors">
                  Bantuan &amp; FAQ
                </Link>
              </li>
              <li>
                <Link to="/notifications" className="inline-block py-1.5 hover:text-white transition-colors">
                  Notifikasi
                </Link>
              </li>
              {currentUser?.role === 'admin' && (
                <li>
                  <Link to="/admin" className="inline-block py-1.5 hover:text-white transition-colors">
                    Dashboard Admin
                  </Link>
                </li>
              )}
            </ul>
          </div>
        </div>

        <div className="pt-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs text-white/70">
          <p>&copy; 2026 TripStay Indonesia. Semua hak cipta dilindungi.</p>
          <p>Platform Reservasi Villa dan Paket Wisata.</p>
        </div>
      </div>
    </footer>
  );
};
