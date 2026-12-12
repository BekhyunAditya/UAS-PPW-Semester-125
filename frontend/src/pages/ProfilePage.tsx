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
    loginAsDemo,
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
      <div className="min-h-[70vh] flex flex-col items-center justify-center px-4 text-center space-y-4">
        <h1 className="font-display text-3xl font-bold text-[#161616]">Anda belum masuk</h1>
        <p className="text-sm text-[#666662]">Masuk ke akun TripStay untuk melihat profil dan pesanan.</p>
        <div className="flex gap-3">
          <Link to="/login" className="px-6 py-3 rounded-xl bg-[#161616] text-white text-sm font-semibold">
            Masuk
          </Link>
          <button
            type="button"
            onClick={() => loginAsDemo('user')}
            className="px-6 py-3 rounded-xl border border-[#E5E4DE] bg-white text-sm font-semibold"
          >
            Masuk Demo
          </button>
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
    <div className="bg-[#FAF9F6] min-h-screen pb-24 md:pb-16 py-8">
      <div className="max-w-2xl mx-auto px-4 sm:px-6 space-y-6">
        <h1 className="font-display text-3xl font-bold text-[#161616]">Profil Pengguna</h1>

        {/* User Card matching Screen 11 */}
        <div className="bg-white border border-[#E5E4DE] rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
          <div className="flex items-center gap-4">
            <div className="w-16 h-16 rounded-2xl bg-[#161616] text-white font-display text-xl font-bold flex items-center justify-center shrink-0">
              {getInitials(currentUser.name)}
            </div>
            <div>
              <h2 className="font-display text-xl font-bold text-[#161616]">
                {currentUser.name}
              </h2>
              <p className="text-sm text-[#666662]">{currentUser.email}</p>
              <button
                type="button"
                onClick={() => {
                  setName(currentUser.name);
                  setEmail(currentUser.email);
                  setPhone(currentUser.phone);
                  setEditOpen(true);
                }}
                className="mt-1.5 text-xs font-bold text-[#D9381E] hover:underline"
              >
                Edit Profil &rsaquo;
              </button>
            </div>
          </div>

          <span className="self-start sm:self-center px-3 py-1 rounded-full bg-[#FEF8E2] text-[11px] font-bold uppercase tracking-wider text-[#161616]">
            {currentUser.role === 'admin' ? 'Administrator' : 'Member TripStay'}
          </span>
        </div>

        {/* Menu List */}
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
                    <Icon className="w-4 h-4" />
                  </div>
                  <span className="text-sm font-semibold text-[#161616]">{item.label}</span>
                </div>
                <div className="flex items-center gap-2">
                  {item.badge && (
                    <span className="px-2 py-0.5 rounded-full bg-[#D9381E] text-white text-[11px] font-bold">
                      {item.badge}
                    </span>
                  )}
                  <ChevronRight className="w-4 h-4 text-[#525252]" />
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
                <Settings className="w-4 h-4" />
              </div>
              <span className="text-sm font-semibold text-[#161616]">Pengaturan Akun</span>
            </div>
            <ChevronRight className="w-4 h-4 text-[#525252]" />
          </button>

          <button
            type="button"
            onClick={async () => {
              await logout();
              navigate('/login');
            }}
            className="w-full flex items-center justify-between p-4 rounded-2xl bg-white border border-[#E5E4DE] hover:border-[#D9381E] text-[#D9381E] transition-colors"
          >
            <div className="flex items-center gap-3.5">
              <div className="w-9 h-9 rounded-xl bg-[#FDF0EC] flex items-center justify-center">
                <LogOut className="w-4 h-4" />
              </div>
              <span className="text-sm font-semibold">Keluar</span>
            </div>
            <ChevronRight className="w-4 h-4" />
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
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E4DE] text-sm"
            />
          </div>
          <div>
            <label htmlFor="prof-email" className="block text-xs font-semibold mb-1">Email</label>
            <input
              id="prof-email"
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E4DE] text-sm"
            />
          </div>
          <div>
            <label htmlFor="prof-phone" className="block text-xs font-semibold mb-1">Nomor Telepon</label>
            <input
              id="prof-phone"
              type="text"
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E4DE] text-sm"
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
        <label className="flex items-center justify-between p-4 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] cursor-pointer">
          <div>
            <p className="text-sm font-semibold text-[#161616]">Notifikasi Promo &amp; Check-in</p>
            <p className="text-xs text-[#666662]">Terima info diskon terbaru dan pengingat jadwal</p>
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
