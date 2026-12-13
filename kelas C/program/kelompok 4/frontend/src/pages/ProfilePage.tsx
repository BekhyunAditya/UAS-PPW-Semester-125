import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
  CalendarCheck,
  Heart,
  Percent,
  Bell,
  Settings,
  HelpCircle,
  LogOut,
  ChevronRight,
  ShieldCheck,
} from 'lucide-react';
import { useApp } from '../context/AppContext';
import { Modal } from '../components/Modal';
import { getInitials } from '../utils/format';

export const ProfilePage: React.FC = () => {
  const {
    currentUser,
    updateProfile,
    logout,
    unreadNotificationsCount,
    notifEnabled,
    setNotifEnabled,
    showToast,
  } = useApp();
  const navigate = useNavigate();

  const [editOpen, setEditOpen] = useState(false);
  const [settingsOpen, setSettingsOpen] = useState(false);
  const [savingProfile, setSavingProfile] = useState(false);
  const [name, setName] = useState(currentUser?.name || '');
  const [email, setEmail] = useState(currentUser?.email || '');
  const [phone, setPhone] = useState(currentUser?.phone || '');

  if (!currentUser) {
    return (
      <div className="min-h-[70dvh] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-3xl font-bold text-[#161616]">Kamu belum masuk</h1>
        <p className="text-sm text-[#525252]">Masuk ke akun TripStay untuk melihat profil dan pesanan.</p>
        <div className="flex gap-3">
          <Link to="/login" className="px-6 min-h-[44px] inline-flex items-center rounded-xl bg-[#161616] text-white text-sm font-semibold">
            Masuk ke Akun
          </Link>
          <Link to="/register" className="px-6 min-h-[44px] inline-flex items-center rounded-xl border border-[#949490] bg-white text-sm font-semibold text-[#161616]">
            Daftar Akun
          </Link>
        </div>
      </div>
    );
  }

  const handleSaveProfile = async (e: React.FormEvent) => {
    e.preventDefault();
    setSavingProfile(true);
    try {
      const ok = await updateProfile(name, email, phone);
      if (ok) setEditOpen(false);
    } finally {
      setSavingProfile(false);
    }
  };

  const menuItems = [
    { label: 'Riwayat Pemesanan', to: '/orders', icon: CalendarCheck },
    { label: 'Favorit', to: '/favorites', icon: Heart },
    { label: 'Voucher Saya', to: '/vouchers', icon: Percent },
    {
      label: 'Notifikasi',
      to: '/notifications',
      icon: Bell,
      badge: unreadNotificationsCount > 0 ? String(unreadNotificationsCount) : undefined,
    },
    { label: 'Bantuan & FAQ', to: '/help', icon: HelpCircle },
    ...(currentUser.role === 'admin'
      ? [{ label: 'Dashboard Admin', to: '/admin', icon: ShieldCheck }]
      : []),
  ];

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-2xl mx-auto px-4 sm:px-6 space-y-6">
        <h1 className="font-display text-3xl font-bold text-[#161616]">Profil Pengguna</h1>

        <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
          <div className="flex items-center gap-4 min-w-0">
            <div className="w-16 h-16 rounded-2xl bg-[#161616] text-white font-display text-xl font-bold flex items-center justify-center shrink-0">
              {getInitials(currentUser.name)}
            </div>
            <div className="min-w-0 flex-1">
              <h2 className="font-display text-xl font-bold text-[#161616] truncate">
                {currentUser.name}
              </h2>
              <p className="text-sm text-[#525252] truncate">{currentUser.email}</p>
              <button
                type="button"
                onClick={() => {
                  setName(currentUser.name);
                  setEmail(currentUser.email);
                  setPhone(currentUser.phone);
                  setEditOpen(true);
                }}
                className="mt-1 min-h-[44px] -my-2 inline-flex items-center text-xs font-bold text-[#C22D15] hover:underline"
              >
                Edit Profil
              </button>
            </div>
          </div>

          <span className="self-start sm:self-center shrink-0 px-3 py-1 rounded-full bg-[#FEF8E2] text-[11px] font-bold uppercase tracking-wider text-[#161616]">
            {currentUser.role === 'admin' ? 'Administrator' : 'Member TripStay'}
          </span>
        </div>

        <div className="space-y-2.5">
          {menuItems.map((item) => {
            const Icon = item.icon;
            return (
              <Link
                key={item.to}
                to={item.to}
                className="flex items-center justify-between p-4 rounded-2xl bg-white border border-[#E5E4DE] hover:border-[#161616] transition-colors group"
              >
                <div className="flex items-center gap-3.5">
                  <div className="w-9 h-9 rounded-xl bg-[#F4F2EC] flex items-center justify-center text-[#161616] group-hover:bg-[#D9381E] group-hover:text-white transition-colors">
                    <Icon className="w-4 h-4" aria-hidden="true" />
                  </div>
                  <span className="text-sm font-semibold text-[#161616]">{item.label}</span>
                </div>
                <div className="flex items-center gap-2">
                  {item.badge && (
                    <span className="px-2 py-0.5 rounded-full bg-[#D9381E] text-white text-[11px] font-bold">
                      {item.badge}
                    </span>
                  )}
                  <ChevronRight className="w-4 h-4 text-[#525252]" aria-hidden="true" />
                </div>
              </Link>
            );
          })}

          <button
            type="button"
            onClick={() => setSettingsOpen(true)}
            className="w-full flex items-center justify-between p-4 rounded-2xl bg-white border border-[#E5E4DE] hover:border-[#161616] transition-colors group"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-9 h-9 rounded-xl bg-[#F4F2EC] flex items-center justify-center text-[#161616]">
                <Settings className="w-4 h-4" aria-hidden="true" />
              </div>
              <span className="text-sm font-semibold text-[#161616]">Pengaturan Akun</span>
            </div>
            <ChevronRight className="w-4 h-4 text-[#525252]" aria-hidden="true" />
          </button>

          <button
            type="button"
            onClick={async () => {
              await logout();
              navigate('/login');
            }}
            className="w-full flex items-center justify-between p-4 rounded-2xl bg-white border border-[#E5E4DE] hover:border-[#C22D15] text-[#C22D15] transition-colors"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-9 h-9 rounded-xl bg-[#FDF0EC] flex items-center justify-center">
                <LogOut className="w-4 h-4" aria-hidden="true" />
              </div>
              <span className="text-sm font-semibold">Keluar</span>
            </div>
            <ChevronRight className="w-4 h-4" aria-hidden="true" />
          </button>
        </div>
      </div>

      <Modal open={editOpen} onClose={() => setEditOpen(false)} title="Edit Profil">
        <form onSubmit={handleSaveProfile} className="space-y-4">
          <div>
            <label htmlFor="prof-name" className="block text-xs font-semibold mb-1">Nama Lengkap</label>
            <input
              id="prof-name"
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <div>
            <label htmlFor="prof-email" className="block text-xs font-semibold mb-1">Email</label>
            <input
              id="prof-email"
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <div>
            <label htmlFor="prof-phone" className="block text-xs font-semibold mb-1">Nomor Telepon</label>
            <input
              id="prof-phone"
              type="text"
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <button
            type="submit"
            disabled={savingProfile}
            className="w-full py-3 rounded-xl bg-[#161616] text-white text-sm font-semibold disabled:opacity-60"
          >
            {savingProfile ? 'Menyimpan...' : 'Simpan Perubahan'}
          </button>
        </form>
      </Modal>

      <Modal open={settingsOpen} onClose={() => setSettingsOpen(false)} title="Pengaturan Akun">
        <label className="flex items-center justify-between p-4 rounded-xl bg-[#FAF9F6] border border-[#949490] cursor-pointer">
          <div>
            <p className="text-sm font-semibold text-[#161616]">Notifikasi Promo &amp; Check-in</p>
            <p className="text-xs text-[#525252]">Terima info diskon terbaru dan pengingat jadwal</p>
          </div>
          <input
            type="checkbox"
            checked={notifEnabled}
            onChange={(e) => setNotifEnabled(e.target.checked)}
            className="w-4 h-4 accent-[#D9381E]"
          />
        </label>
        <button
          type="button"
          onClick={() => {
            setSettingsOpen(false);
            showToast('Pengaturan akun disimpan.');
          }}
          className="w-full py-3 rounded-xl bg-[#161616] text-white text-sm font-semibold"
        >
          Simpan Pengaturan
        </button>
      </Modal>
    </div>
  );
};
