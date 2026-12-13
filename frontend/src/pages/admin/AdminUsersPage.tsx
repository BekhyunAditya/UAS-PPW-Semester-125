import React, { useState } from 'react';
import { CheckCircle2, XCircle } from 'lucide-react';
import { AdminLayout } from '../../components/AdminLayout';
import { Modal } from '../../components/Modal';
import { useApp } from '../../context/AppContext';
import { AppUser } from '../../types';

export const AdminUsersPage: React.FC = () => {
  const { users, partners, reservations, isLoading, toggleUserStatus, verifyPartner } = useApp();
  const [activeTab, setActiveTab] = useState<'users' | 'partners'>('users');
  const [selectedUser, setSelectedUser] = useState<AppUser | null>(null);

  return (
    <AdminLayout
      title="Pengguna & Verifikasi Mitra"
      subtitle="Kelola status akun tamu serta verifikasi mitra properti villa dan wisata."
    >
      <div className="flex flex-wrap gap-2" role="tablist" aria-label="Kelola Pengguna dan Mitra">
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'users'}
          onClick={() => setActiveTab('users')}
          className={`px-4 min-h-[44px] py-2.5 rounded-xl text-xs font-bold transition-colors ${
            activeTab === 'users'
              ? 'bg-[#171717] text-white'
              : 'bg-white border border-[#949490] text-[#525252] hover:text-[#171717]'
          }`}
        >
          Daftar Pengguna ({users.length})
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'partners'}
          onClick={() => setActiveTab('partners')}
          className={`px-4 min-h-[44px] py-2.5 rounded-xl text-xs font-bold transition-colors ${
            activeTab === 'partners'
              ? 'bg-[#171717] text-white'
              : 'bg-white border border-[#949490] text-[#525252] hover:text-[#171717]'
          }`}
        >
          Verifikasi Mitra ({partners.length})
        </button>
      </div>

      {isLoading && users.length === 0 && partners.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat data pengguna dan mitra...</p>
        </div>
      ) : activeTab === 'users' ? (
        <div className="space-y-3">
          {users.length === 0 ? (
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
              <p className="text-sm text-[#525252]">Belum ada akun pengguna terdaftar.</p>
            </div>
          ) : (
            users.map((u) => (
              <div
                key={u.id}
                className="bg-white border border-[#DDDDDD] rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
              >
                <div className="space-y-1 min-w-0">
                  <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-display text-lg font-bold text-[#171717]">{u.name}</h2>
                    <span className="px-2.5 py-0.5 rounded-md bg-[#F5F2EC] text-[#525252] text-[11px] font-bold">
                      {u.roleName || (u.role === 'admin' ? 'Admin' : 'Customer')}
                    </span>
                    <span
                      className={`px-3 py-0.5 rounded-full text-[11px] font-bold ${
                        u.status === 'Aktif'
                          ? 'bg-[#F5D45F] text-[#171717]'
                          : 'bg-[#FDF0EC] text-[#9E2A2B]'
                      }`}
                    >
                      {u.status}
                    </span>
                  </div>
                  <p className="text-xs text-[#525252] break-all">{u.email}</p>
                </div>

                <div className="flex items-center gap-2.5 text-xs font-bold shrink-0">
                  <button
                    type="button"
                    onClick={() => setSelectedUser(u)}
                    className="px-3.5 min-h-[44px] rounded-xl border border-[#949490] hover:border-[#171717] text-[#171717]"
                  >
                    Detail
                  </button>
                  {u.role !== 'admin' && (
                    <button
                      type="button"
                      onClick={() => toggleUserStatus(u.id)}
                      className="px-3.5 min-h-[44px] rounded-xl bg-[#F5F2EC] border border-[#949490] hover:bg-[#171717] hover:text-white text-[#171717] transition-colors"
                    >
                      {u.status === 'Aktif' ? 'Blokir' : 'Aktifkan'}
                    </button>
                  )}
                </div>
              </div>
            ))
          )}
        </div>
      ) : (
        <div className="space-y-3">
          {partners.length === 0 ? (
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
              <p className="text-sm text-[#525252]">Belum ada mitra properti terdaftar.</p>
            </div>
          ) : (
            partners.map((p) => (
              <div
                key={p.id}
                className="bg-white border border-[#DDDDDD] rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
              >
                <div className="space-y-1 min-w-0">
                  <div className="flex flex-wrap items-center gap-2.5">
                    <h2 className="font-display text-lg font-bold text-[#171717]">
                      {p.companyName}
                    </h2>
                    <span
                      className={`px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase ${
                        p.verifyStatus === 'verified'
                          ? 'bg-[#F5D45F] text-[#171717]'
                          : p.verifyStatus === 'rejected'
                          ? 'bg-[#FDF0EC] text-[#9E2A2B]'
                          : 'bg-[#A8D9FB] text-[#171717]'
                      }`}
                    >
                      {p.verifyStatus}
                    </span>
                  </div>
                  <p className="text-xs text-[#525252] break-all">
                    {p.email} &bull; {p.phone}
                  </p>
                </div>

                <div className="flex items-center gap-2 text-xs font-bold shrink-0">
                  <button
                    type="button"
                    onClick={() => verifyPartner(p.id, 'verified')}
                    disabled={p.verifyStatus === 'verified'}
                    className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl bg-[#171717] text-white disabled:opacity-40 hover:bg-[#2c2c2c]"
                  >
                    <CheckCircle2 className="w-3.5 h-3.5" aria-hidden="true" />
                    Verifikasi
                  </button>
                  <button
                    type="button"
                    onClick={() => verifyPartner(p.id, 'rejected')}
                    disabled={p.verifyStatus === 'rejected'}
                    className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border border-[#949490] text-[#9E2A2B] disabled:opacity-40 hover:border-[#9E2A2B]"
                  >
                    <XCircle className="w-3.5 h-3.5" aria-hidden="true" />
                    Tolak
                  </button>
                </div>
              </div>
            ))
          )}
        </div>
      )}

      <Modal
        open={Boolean(selectedUser)}
        onClose={() => setSelectedUser(null)}
        title="Detail Pengguna"
      >
        {selectedUser && (
          <>
            <div className="p-4 rounded-2xl bg-[#F5F2EC] border border-[#DDDDDD] space-y-2 text-sm">
              <div className="flex justify-between gap-3">
                <span className="text-[#525252] shrink-0">Nama</span>
                <span className="font-bold text-[#171717] text-right">{selectedUser.name}</span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252] shrink-0">Email</span>
                <span className="font-semibold text-[#171717] text-right break-all">
                  {selectedUser.email}
                </span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252] shrink-0">Role</span>
                <span className="font-semibold text-[#171717] text-right">
                  {selectedUser.roleName}
                </span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252] shrink-0">Telepon</span>
                <span className="text-right">{selectedUser.phone}</span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252] shrink-0">Bergabung</span>
                <span className="text-right">{selectedUser.joinedAt}</span>
              </div>
              <div className="flex justify-between gap-3">
                <span className="text-[#525252] shrink-0">Total Reservasi</span>
                <span className="font-bold text-right">
                  {reservations.filter((r) => r.userId === selectedUser.id).length} transaksi
                </span>
              </div>
            </div>
            <button
              type="button"
              onClick={() => setSelectedUser(null)}
              className="w-full py-3 rounded-xl bg-[#171717] text-white text-sm font-semibold"
            >
              Tutup
            </button>
          </>
        )}
      </Modal>
    </AdminLayout>
  );
};
