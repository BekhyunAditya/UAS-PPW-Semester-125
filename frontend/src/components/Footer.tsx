import React from 'react';
import { Link } from 'react-router-dom';
import { BrandLogo } from './BrandLogo';
import { useApp } from '../context/AppContext';

export const Footer: React.FC = () => {
  const { currentUser, villas } = useApp();
  const featuredVilla = villas[0];
  return (
    <footer className="bg-[#161616] text-white pt-16 pb-24 md:pb-12">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 md:grid-cols-12 gap-10 pb-12 border-b border-white/10">
          <div className="md:col-span-5 space-y-4">
            <BrandLogo variant="light" size="md" />
            <p className="text-sm text-white/65 max-w-xs leading-relaxed">
              Tempat menemukan villa, kabin, dan destinasi wisata pilihan untuk jeda yang benar-benar kamu butuhkan.
            </p>
            <div className="inline-flex items-center gap-2 text-xs text-white/75 pt-1">
              <span className="w-2 h-2 rounded-full bg-[#D9381E]" />
              <span>Find Your Stay, Create Your Story.</span>
            </div>
          </div>

          <div className="md:col-span-2 space-y-3">
            <p className="text-xs font-semibold uppercase tracking-widest text-white/90">
              Menginap
            </p>
            <ul className="space-y-2.5 text-sm text-white/60">
              <li>
                <Link to="/search?type=villa" className="hover:text-white transition-colors">
                  Villa Pilihan
                </Link>
              </li>
              <li>
                <Link to="/search?type=wisata" className="hover:text-white transition-colors">
                  Wisata Populer
                </Link>
              </li>
              <li>
                <Link to="/search" className="hover:text-white transition-colors">
                  Cari &amp; Filter
                </Link>
              </li>
              <li>
                <Link
                  to={featuredVilla ? `/villa/${featuredVilla.id}` : '/search?type=villa'}
                  className="hover:text-white transition-colors"
                >
                  Cek Ketersediaan
                </Link>
              </li>
            </ul>
          </div>

          <div className="md:col-span-3 space-y-3">
            <p className="text-xs font-semibold uppercase tracking-widest text-white/90">
              Promo &amp; Pengalaman
            </p>
            <ul className="space-y-2.5 text-sm text-white/60">
              <li>
                <Link to="/promos" className="hover:text-white transition-colors">
                  Promo &amp; Diskon
                </Link>
              </li>
              <li>
                <Link to="/vouchers" className="hover:text-white transition-colors">
                  Voucher Saya
                </Link>
              </li>
              <li>
                <Link to="/favorites" className="hover:text-white transition-colors">
                  Daftar Favorit
                </Link>
              </li>
              <li>
                <Link to="/orders" className="hover:text-white transition-colors">
                  Riwayat Pemesanan
                </Link>
              </li>
            </ul>
          </div>

          <div className="md:col-span-2 space-y-3">
            <p className="text-xs font-semibold uppercase tracking-widest text-white/90">
              Dukungan
            </p>
            <ul className="space-y-2.5 text-sm text-white/60">
              <li>
                <Link to="/help" className="hover:text-white transition-colors">
                  Bantuan &amp; FAQ
                </Link>
              </li>
              <li>
                <Link to="/notifications" className="hover:text-white transition-colors">
                  Notifikasi
                </Link>
              </li>
              {currentUser?.role === 'admin' && (
                <li>
                  <Link to="/admin" className="hover:text-white transition-colors">
                    Dashboard Admin
                  </Link>
                </li>
              )}
              <li>
                <Link to="/splash" className="hover:text-white transition-colors">
                  Tentang TripStay
                </Link>
              </li>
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
