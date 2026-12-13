import React, { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard,
  Home,
  Compass,
  CalendarCheck,
  Tag,
  Users,
  BarChart3,
  Server,
  ArrowLeft,
  RefreshCw,
  LogOut,
  Menu,
  X,
} from 'lucide-react';
import { BrandLogo } from './BrandLogo';
import { useApp } from '../context/AppContext';

interface AdminLayoutProps {
  title: string;
  subtitle?: string;
  action?: React.ReactNode;
  children: React.ReactNode;
}

const ADMIN_GROUPS = [
  {
    group: 'Operasional',
    items: [
      { to: '/admin', label: 'Ringkasan', icon: LayoutDashboard, end: true },
      { to: '/admin/reservations', label: 'Reservasi', icon: CalendarCheck },
      { to: '/admin/villas', label: 'Villa & Hotel', icon: Home },
      { to: '/admin/wisata', label: 'Destinasi Wisata', icon: Compass },
    ],
  },
  {
    group: 'Komersial & Pengguna',
    items: [
      { to: '/admin/promos', label: 'Promo & Voucher', icon: Tag },
      { to: '/admin/users', label: 'Pengguna, Mitra & Tim', icon: Users },
      { to: '/admin/reports', label: 'Laporan', icon: BarChart3 },
      { to: '/admin/integrations', label: 'Integrasi & Sistem', icon: Server },
    ],
  },
];

export const AdminLayout: React.FC<AdminLayoutProps> = ({
  title,
  subtitle,
  action,
  children,
}) => {
  const { currentUser, isLoading, error, refreshData, logout } = useApp();
  const navigate = useNavigate();
  const [drawerOpen, setDrawerOpen] = useState(false);
  const triggerRef = useRef<HTMLButtonElement>(null);
  const drawerPanelRef = useRef<HTMLDivElement>(null);
  const drawerCloseRef = useRef<HTMLButtonElement>(null);

  useEffect(() => {
    if (!drawerOpen) return;
    drawerCloseRef.current?.focus();
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setDrawerOpen(false);
        triggerRef.current?.focus();
        return;
      }
      if (e.key === 'Tab' && drawerPanelRef.current) {
        const focusable = drawerPanelRef.current.querySelectorAll<HTMLElement>(
          'a[href], button:not(:disabled), input:not(:disabled), [tabindex]:not([tabindex="-1"])'
        );
        if (focusable.length === 0) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [drawerOpen]);

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const navContent = (
    <div className="space-y-5">
      {ADMIN_GROUPS.map((grp) => (
        <div key={grp.group} className="space-y-1.5">
          <p className="px-3 text-[11px] font-bold uppercase tracking-wider text-[#525252]">
            {grp.group}
          </p>
          <nav className="space-y-1" aria-label={grp.group}>
            {grp.items.map((item) => {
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
      ))}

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
          onClick={() => refreshData()}
          className="w-full flex items-center gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold text-[#171717] hover:bg-[#F5F2EC] transition-colors"
        >
          <RefreshCw className={`w-3.5 h-3.5 ${isLoading ? 'animate-spin' : ''}`} aria-hidden="true" />
          Sinkronisasi Data
        </button>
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
              aria-expanded={drawerOpen}
              aria-label="Buka menu navigasi admin"
              className="lg:hidden min-h-[44px] px-3 inline-flex items-center gap-1.5 rounded-lg border border-[#949490] text-xs font-semibold text-[#171717] hover:bg-[#F5F2EC]"
            >
              <Menu className="w-4 h-4" aria-hidden="true" />
              <span>Menu</span>
            </button>
            <BrandLogo size="sm" to="/admin" />
            <span className="hidden sm:inline-block px-2.5 py-0.5 rounded-md bg-[#F5D45F] text-[#171717] text-[11px] font-bold uppercase tracking-wider">
              ADMIN PANEL
            </span>
          </div>

          <div className="flex items-center gap-3">
            {currentUser && (
              <div className="text-right hidden sm:block">
                <p className="text-xs font-bold text-[#171717]">{currentUser.name}</p>
                <p className="text-[11px] text-[#525252]">{currentUser.email}</p>
              </div>
            )}
            <Link
              to="/"
              className="min-h-[44px] px-3.5 inline-flex items-center rounded-lg border border-[#949490] text-xs font-semibold text-[#171717] hover:bg-[#F5F2EC]"
            >
              Lihat Situs
            </Link>
          </div>
        </div>
      </header>

      {drawerOpen && (
        <div
          className="fixed inset-0 z-50 lg:hidden bg-[#171717]/50 flex"
          role="dialog"
          aria-modal="true"
          aria-label="Navigasi Admin"
        >
          <div
            ref={drawerPanelRef}
            className="w-72 max-w-[85vw] bg-white h-full p-5 overflow-y-auto border-r border-[#DDDDDD] space-y-5"
          >
            <div className="flex items-center justify-between pb-3 border-b border-[#DDDDDD]">
              <span className="font-display text-lg font-bold text-[#171717]">Menu Admin</span>
              <button
                ref={drawerCloseRef}
                type="button"
                onClick={() => {
                  setDrawerOpen(false);
                  triggerRef.current?.focus();
                }}
                aria-label="Tutup menu admin"
                className="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg border border-[#949490] text-[#171717] hover:bg-[#F5F2EC]"
              >
                <X className="w-4 h-4" aria-hidden="true" />
              </button>
            </div>
            {navContent}
          </div>
          <button
            type="button"
            tabIndex={-1}
            aria-label="Tutup menu admin"
            className="flex-1 bg-transparent"
            onClick={() => {
              setDrawerOpen(false);
              triggerRef.current?.focus();
            }}
          />
        </div>
      )}

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-7">
        <div className="flex flex-col lg:flex-row gap-7 items-start">
          <aside className="hidden lg:block w-64 shrink-0 bg-white border border-[#DDDDDD] rounded-2xl p-4 shadow-sm sticky top-24">
            {navContent}
          </aside>

          <div className="flex-1 min-w-0 w-full space-y-6">
            <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm">
              <div>
                <h1 className="font-display text-2xl sm:text-3xl font-bold text-[#171717]">
                  {title}
                </h1>
                {subtitle && <p className="text-sm text-[#525252] mt-1">{subtitle}</p>}
              </div>
              {action && <div className="shrink-0">{action}</div>}
            </div>

            {error && (
              <div className="bg-[#FDF0EC] border border-[#D9381E]/40 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p className="text-sm font-medium text-[#9E2A2B]">
                  Gagal memuat data terbaru: {error}
                </p>
                <button
                  type="button"
                  onClick={() => refreshData()}
                  className="px-4 py-2 rounded-xl bg-[#D9381E] text-white text-xs font-semibold hover:bg-[#B82D16]"
                >
                  Coba Lagi
                </button>
              </div>
            )}

            {children}
          </div>
        </div>
      </div>
    </div>
  );
};
