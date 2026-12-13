import React, { useEffect, useState } from 'react';
import { Link, NavLink, useLocation } from 'react-router-dom';
import {
  Bell,
  Heart,
  Menu,
  X,
  Home,
  CalendarCheck,
  User,
  ShieldCheck,
} from 'lucide-react';
import { BrandLogo } from './BrandLogo';
import { useApp } from '../context/AppContext';
import { getInitials } from '../utils/format';

export const Navbar: React.FC = () => {
  const { currentUser, unreadNotificationsCount, favorites } = useApp();
  const [mobileOpen, setMobileOpen] = useState(false);
  const location = useLocation();

  useEffect(() => {
    if (!mobileOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setMobileOpen(false);
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [mobileOpen]);

  const navLinks = [
    { label: 'Beranda', to: '/' },
    { label: 'Cari Penginapan', to: '/search?type=villa' },
    { label: 'Wisata', to: '/search?type=wisata' },
    { label: 'Promo', to: '/promos' },
    { label: 'Bantuan', to: '/help' },
  ];

  const isActivePath = (to: string) => {
    if (to === '/') return location.pathname === '/';
    if (to.startsWith('/search')) {
      return location.pathname === '/search' && location.search === to.replace('/search', '');
    }
    return location.pathname.startsWith(to);
  };

  return (
    <>
      <header className="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#E5E4DE]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
          <BrandLogo />

          <nav className="hidden lg:flex items-center gap-5 xl:gap-7" aria-label="Navigasi utama">
            {navLinks.map((item) => (
              <Link
                key={item.to}
                to={item.to}
                className={`text-sm font-medium whitespace-nowrap transition-colors duration-200 ${
                  isActivePath(item.to)
                    ? 'text-[#D9381E] font-semibold'
                    : 'text-[#525252] hover:text-[#171717]'
                }`}
              >
                {item.label}
              </Link>
            ))}
            {(currentUser?.role === 'admin' || currentUser?.role === 'staff') && (
              <Link
                to="/admin"
                className={`inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider px-2.5 py-1 rounded-md border whitespace-nowrap shrink-0 transition-colors ${
                  location.pathname.startsWith('/admin')
                    ? 'bg-[#171717] text-white border-[#171717]'
                    : 'border-[#E5E4DE] text-[#525252] hover:border-[#171717] hover:text-[#171717]'
                }`}
              >
                <ShieldCheck className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
                Admin
              </Link>
            )}
            {currentUser?.role === 'partner' && (
              <Link
                to="/partner"
                className={`inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider px-2.5 py-1 rounded-md border whitespace-nowrap shrink-0 transition-colors ${
                  location.pathname.startsWith('/partner')
                    ? 'bg-[#171717] text-white border-[#171717]'
                    : 'border-[#E5E4DE] text-[#525252] hover:border-[#171717] hover:text-[#171717]'
                }`}
              >
                <ShieldCheck className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
                Portal Mitra
              </Link>
            )}
          </nav>

          <div className="flex items-center gap-2 sm:gap-3">
            <Link
              to="/favorites"
              className="relative min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-[#525252] hover:text-[#C22D15] hover:bg-[#FAF9F6] transition-colors"
              aria-label="Daftar Favorit"
              title="Daftar Favorit"
            >
              <Heart className="w-5 h-5" aria-hidden="true" />
              {favorites.length > 0 && (
                <span className="absolute top-2 right-2 w-2 h-2 rounded-full bg-[#D9381E]" />
              )}
            </Link>

            <Link
              to="/notifications"
              className="relative min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-[#525252] hover:text-[#161616] hover:bg-[#FAF9F6] transition-colors"
              aria-label="Notifikasi"
              title="Notifikasi"
            >
              <Bell className="w-5 h-5" aria-hidden="true" />
              {unreadNotificationsCount > 0 && (
                <span className="absolute top-1 right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#D9381E] text-white text-[10px] font-bold flex items-center justify-center">
                  {unreadNotificationsCount}
                </span>
              )}
            </Link>

            {currentUser ? (
              <div className="hidden sm:flex items-center gap-2">
                <Link
                  to="/orders"
                  className="text-sm font-medium text-[#666662] hover:text-[#161616] px-2.5 py-1.5 rounded-lg hover:bg-[#FAF9F6] transition-colors"
                >
                  Pesanan
                </Link>
                <Link
                  to="/profile"
                  className="inline-flex items-center gap-2 pl-1.5 pr-3 py-1 rounded-lg border border-[#E5E4DE] bg-[#FAF9F6] hover:border-[#161616] transition-all"
                >
                  <span className="w-7 h-7 rounded-md bg-[#161616] text-white text-xs font-bold flex items-center justify-center">
                    {getInitials(currentUser.name)}
                  </span>
                  <span className="text-sm font-semibold text-[#161616] max-w-[110px] truncate">
                    {currentUser.name.split(' ')[0]}
                  </span>
                </Link>
              </div>
            ) : (
              <div className="hidden sm:flex items-center gap-2">
                <Link
                  to="/login"
                  className="text-sm font-medium text-[#161616] hover:text-[#D9381E] px-3 py-2 transition-colors"
                >
                  Masuk
                </Link>
                <Link
                  to="/register"
                  className="text-sm font-semibold bg-[#161616] text-white px-4 py-2 rounded-lg hover:bg-[#2c2c2c] active:scale-[0.98] transition-all"
                >
                  Daftar gratis
                </Link>
              </div>
            )}

            <button
              type="button"
              onClick={() => setMobileOpen((v) => !v)}
              aria-expanded={mobileOpen}
              className="lg:hidden min-h-[44px] px-3 inline-flex items-center gap-1.5 rounded-lg border border-[#949490] text-xs font-semibold text-[#171717] hover:bg-[#FAF9F6]"
              aria-label="Buka atau tutup menu navigasi"
            >
              {mobileOpen ? <X className="w-4 h-4" aria-hidden="true" /> : <Menu className="w-4 h-4" aria-hidden="true" />}
              <span>{mobileOpen ? 'Tutup' : 'Menu'}</span>
            </button>
          </div>
        </div>

        {mobileOpen && (
          <div className="lg:hidden border-t border-[#E5E4DE] bg-white px-4 py-4 space-y-2 animate-fade-slide-up">
            {navLinks.map((item) => (
              <Link
                key={item.to}
                to={item.to}
                onClick={() => setMobileOpen(false)}
                className="block px-3 py-2.5 rounded-lg text-sm font-medium text-[#171717] hover:bg-[#F5F2EC]"
              >
                {item.label}
              </Link>
            ))}
            <Link
              to="/vouchers"
              onClick={() => setMobileOpen(false)}
              className="block px-3 py-2.5 rounded-lg text-sm font-medium text-[#171717] hover:bg-[#F5F2EC]"
            >
              Voucher Saya
            </Link>
            {currentUser && (
              <Link
                to="/orders"
                onClick={() => setMobileOpen(false)}
                className="block px-3 py-2.5 rounded-lg text-sm font-medium text-[#171717] hover:bg-[#F5F2EC]"
              >
                Riwayat Pemesanan
              </Link>
            )}
            {(currentUser?.role === 'admin' || currentUser?.role === 'staff') && (
              <Link
                to="/admin"
                onClick={() => setMobileOpen(false)}
                className="block px-3 py-2.5 rounded-lg text-sm font-semibold text-[#C22D15] hover:bg-[#FDF0EC]"
              >
                Dashboard Admin
              </Link>
            )}
            {currentUser?.role === 'partner' && (
              <Link
                to="/partner"
                onClick={() => setMobileOpen(false)}
                className="block px-3 py-2.5 rounded-lg text-sm font-semibold text-[#C22D15] hover:bg-[#FDF0EC]"
              >
                Portal Mitra
              </Link>
            )}
            <div className="pt-2 border-t border-[#E5E4DE] flex gap-2">
              {currentUser ? (
                <Link
                  to="/profile"
                  onClick={() => setMobileOpen(false)}
                  className="flex-1 text-center py-2.5 rounded-lg bg-[#161616] text-white text-sm font-semibold"
                >
                  Profil ({currentUser.name.split(' ')[0]})
                </Link>
              ) : (
                <>
                  <Link
                    to="/login"
                    onClick={() => setMobileOpen(false)}
                    className="flex-1 text-center py-2.5 rounded-lg border border-[#E5E4DE] text-sm font-semibold"
                  >
                    Masuk
                  </Link>
                  <Link
                    to="/register"
                    onClick={() => setMobileOpen(false)}
                    className="flex-1 text-center py-2.5 rounded-lg bg-[#161616] text-white text-sm font-semibold"
                  >
                    Daftar gratis
                  </Link>
                </>
              )}
            </div>
          </div>
        )}
      </header>

      <nav
        className="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-[#E5E4DE] grid grid-cols-4 min-h-[4rem] pb-[env(safe-area-inset-bottom)] px-2"
        aria-label="Navigasi bawah"
      >
        {[
          { to: '/', label: 'Beranda', icon: Home },
          { to: '/favorites', label: 'Favorit', icon: Heart },
          { to: '/orders', label: 'Pesanan', icon: CalendarCheck },
          { to: currentUser ? '/profile' : '/login', label: 'Profil', icon: User },
        ].map((item) => {
          const Icon = item.icon;
          return (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.to === '/'}
              className={({ isActive }) =>
                `flex flex-col items-center justify-center gap-1 py-2 text-[11px] font-medium transition-colors ${
                  isActive ? 'text-[#C22D15] font-semibold' : 'text-[#525252]'
                }`
              }
            >
              <Icon className="w-5 h-5" aria-hidden="true" />
              <span>{item.label}</span>
            </NavLink>
          );
        })}
      </nav>
    </>
  );
};
