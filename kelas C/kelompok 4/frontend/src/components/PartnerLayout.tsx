import React, { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard,
  Home,
  Compass,
  Tag,
  Wallet,
  ArrowLeft,
  LogOut,
  Menu,
  X,
} from 'lucide-react';
import { BrandLogo } from './BrandLogo';
import { useApp } from '../context/AppContext';

interface PartnerLayoutProps {
  title: string;
  subtitle?: string;
  action?: React.ReactNode;
  children: React.ReactNode;
}

const PARTNER_NAV = [
  { to: '/partner', label: 'Ringkasan Mitra', icon: LayoutDashboard, end: true },
  { to: '/partner/properties', label: 'Villa & Hotel Saya', icon: Home },
  { to: '/partner/wisata', label: 'Wisata Saya', icon: Compass },
  { to: '/partner/vouchers', label: 'Voucher Saya', icon: Tag },
  { to: '/partner/earnings', label: 'Komisi & Pesanan', icon: Wallet },
];

export const PartnerLayout: React.FC<PartnerLayoutProps> = ({
  title,
  subtitle,
  action,
  children,
}) => {
  const { currentUser, logout } = useApp();
  const navigate = useNavigate();
  const [drawerOpen, setDrawerOpen] = useState(false);
  const triggerRef = useRef<HTMLButtonElement>(null);
  const closeRef = useRef<HTMLButtonElement>(null);

  useEffect(() => {
    if (!drawerOpen) return;
    closeRef.current?.focus();
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setDrawerOpen(false);
        triggerRef.current?.focus();
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [drawerOpen]);

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const verifyStatus = currentUser?.partnerProfile?.verifyStatus;

  const navContent = (
    <div className="space-y-5">
      <div className="space-y-1.5">
        <p className="px-3 text-[11px] font-bold uppercase tracking-wider text-[#525252]">
          Portal Mitra
        </p>
        <nav className="space-y-1" aria-label="Menu Portal Mitra">
          {PARTNER_NAV.map((item) => {
            const Icon = item.icon;
            return (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.end}
                onClick={() => setDrawerOpen(false)}
                className={({ isActive }) =>
                  `flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm whitespace-nowrap transition-colors border-l-4 ${
                    isActive
                      ? 'bg-[#171717] text-white font-semibold border-[#F5D45F]'
                      : 'text-[#525252] border-transparent hover:bg-[#F5F2EC] hover:text-[#171717] font-medium'
                  }`
                }
              >
                <Icon className="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>{item.label}</span>
              </NavLink>
            );
          })}
        </nav>
      </div>

      <div className="pt-4 border-t border-[#DDDDDD] space-y-1.5">
        <Link
          to="/"
          className="flex items-center gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold text-[#525252] hover:text-[#171717] hover:bg-[#F5F2EC] transition-colors"
        >
          <ArrowLeft className="w-3.5 h-3.5" aria-hidden="true" />
          Kembali ke Beranda
        </Link>
        <button
          type="button"
          onClick={handleLogout}
          className="w-full flex items-center gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold text-[#C22D15] hover:bg-[#FDF0EC] transition-colors"
        >
          <LogOut className="w-3.5 h-3.5" aria-hidden="true" />
          Keluar Akun
        </button>
      </div>
    </div>
  );

  return (
    <div className="min-h-dvh bg-[#F5F2EC] text-[#171717]">
      <header className="sticky top-0 z-30 bg-white border-b border-[#DDDDDD]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <button
              ref={triggerRef}
              type="button"
              onClick={() => setDrawerOpen(true)}
              aria-label="Buka menu navigasi mitra"
              className="lg:hidden min-w-[44px] min-h-[44px] px-2.5 inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#949490] text-xs font-semibold text-[#171717] hover:bg-[#F5F2EC]"
            >
              <Menu className="w-4 h-4" aria-hidden="true" />
              <span>Menu</span>
            </button>
            <BrandLogo to="/partner" />
            <span className="hidden sm:inline-block px-2.5 py-0.5 rounded-full bg-[#FEF8E2] border border-[#F5D45F] text-[11px] font-bold text-[#171717]">
              MITRA
            </span>
          </div>

          <div className="flex items-center gap-3 text-xs">
            {currentUser?.partnerProfile?.companyName && (
              <span className="hidden md:inline font-semibold text-[#525252]">
                {currentUser.partnerProfile.companyName}
              </span>
            )}
            <Link
              to="/"
              className="px-3.5 min-h-[44px] inline-flex items-center rounded-xl border border-[#949490] font-semibold text-[#171717] hover:bg-[#F5F2EC]"
            >
              Lihat Web Publik
            </Link>
          </div>
        </div>
      </header>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex gap-8 items-start">
        <aside className="hidden lg:block w-60 shrink-0 bg-white border border-[#DDDDDD] rounded-2xl p-4 shadow-sm sticky top-24">
          {navContent}
        </aside>

        <main className="flex-1 min-w-0 space-y-6">
          {verifyStatus && verifyStatus !== 'verified' && (
            <div className="p-4 rounded-xl bg-[#FEF8E2] border border-[#F5D45F] text-sm text-[#171717]">
              <p className="font-bold">
                Status Mitra: {verifyStatus === 'pending' ? 'Menunggu Verifikasi Admin' : 'Ditolak Admin'}
              </p>
              <p className="text-xs text-[#525252] mt-0.5">
                Properti baru akan berstatus pending dan tampil publik setelah akun mitra diverifikasi oleh Admin TripStay.
              </p>
            </div>
          )}

          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
              <h1 className="font-display text-2xl sm:text-3xl font-bold text-[#171717]">{title}</h1>
              {subtitle && <p className="text-sm text-[#525252] mt-1">{subtitle}</p>}
            </div>
            {action && <div className="shrink-0">{action}</div>}
          </div>

          {children}
        </main>
      </div>

      {drawerOpen && (
        <div className="lg:hidden fixed inset-0 z-50 flex">
          <button
            type="button"
            aria-label="Tutup menu navigasi mitra"
            onClick={() => setDrawerOpen(false)}
            className="flex-1 bg-[#171717]/40"
          />
          <div className="fixed inset-y-0 left-0 w-72 bg-white border-r border-[#DDDDDD] p-5 overflow-y-auto space-y-5 shadow-editorial">
            <div className="flex items-center justify-between">
              <BrandLogo to="/partner" />
              <button
                ref={closeRef}
                type="button"
                aria-label="Tutup menu"
                onClick={() => setDrawerOpen(false)}
                className="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl hover:bg-[#F5F2EC]"
              >
                <X className="w-5 h-5" aria-hidden="true" />
              </button>
            </div>
            {navContent}
          </div>
        </div>
      )}
    </div>
  );
};
