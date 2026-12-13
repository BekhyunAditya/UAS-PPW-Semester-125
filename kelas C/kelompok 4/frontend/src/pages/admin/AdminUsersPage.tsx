import React, { useMemo, useState } from 'react';
import { CheckCircle2, Search, UserPlus, X, XCircle } from 'lucide-react';
import { AdminLayout } from '../../components/AdminLayout';
import { Modal } from '../../components/Modal';
import { useApp } from '../../context/AppContext';
import { api, ApiError } from '../../services/api';
import { AppUser } from '../../types';

type UserTab = 'customers' | 'partners' | 'staff' | 'all';

const INTERNAL_ROLES = ['Admin', 'Super_Admin', 'Customer_Support'];

function getRoleBadgeClass(roleName?: string): string {
  switch (roleName) {
    case 'Super_Admin':
    case 'Admin':
      return 'bg-[#171717] text-white';
    case 'Customer_Support':
      return 'bg-[#A8D9FB]/60 text-[#171717]';
    case 'Partner':
      return 'bg-[#FEF8E2] text-[#171717]';
    default:
      return 'bg-[#F5F2EC] text-[#525252]';
  }
}

export const AdminUsersPage: React.FC = () => {
  const {
    users,
    partners,
    reservations,
    isLoading,
    currentUser,
    toggleUserStatus,
    verifyPartner,
    refreshData,
    showToast,
  } = useApp();

  const [activeTab, setActiveTab] = useState<UserTab>('customers');
  const [searchQuery, setSearchQuery] = useState('');
  const [roleFilter, setRoleFilter] = useState('all');
  const [statusFilter, setStatusFilter] = useState('all');

  const [selectedUser, setSelectedUser] = useState<AppUser | null>(null);
  const [staffModalOpen, setStaffModalOpen] = useState(false);
  const [staffName, setStaffName] = useState('');
  const [staffEmail, setStaffEmail] = useState('');
  const [staffPhone, setStaffPhone] = useState('');
  const [staffPassword, setStaffPassword] = useState('');
  const [staffRole, setStaffRole] = useState<'Customer_Support' | 'Admin'>('Customer_Support');
  const [creatingStaff, setCreatingStaff] = useState(false);

  const customerUsers = useMemo(
    () => users.filter((u) => (u.roleName || 'Customer') === 'Customer'),
    [users]
  );

  const staffUsers = useMemo(
    () => users.filter((u) => INTERNAL_ROLES.includes(u.roleName || '')),
    [users]
  );

  const handleTabChange = (nextTab: UserTab) => {
    setActiveTab(nextTab);
    setRoleFilter('all');
    setStatusFilter('all');
  };

  const resetFilters = () => {
    setSearchQuery('');
    setRoleFilter('all');
    setStatusFilter('all');
  };

  const filteredUsers = useMemo(() => {
    const baseList =
      activeTab === 'customers'
        ? customerUsers
        : activeTab === 'staff'
        ? staffUsers
        : users;

    const q = searchQuery.trim().toLowerCase();

    return baseList.filter((u) => {
      const rName = u.roleName || 'Customer';
      if ((activeTab === 'staff' || activeTab === 'all') && roleFilter !== 'all' && rName !== roleFilter) {
        return false;
      }
      if (statusFilter !== 'all' && u.status !== statusFilter) {
        return false;
      }
      if (!q) return true;
      return (
        u.name.toLowerCase().includes(q) ||
        u.email.toLowerCase().includes(q) ||
        (u.phone || '').toLowerCase().includes(q) ||
        rName.toLowerCase().includes(q)
      );
    });
  }, [activeTab, customerUsers, staffUsers, users, searchQuery, roleFilter, statusFilter]);

  const filteredPartners = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return partners.filter((p) => {
      if (statusFilter !== 'all' && p.verifyStatus !== statusFilter) {
        return false;
      }
      if (!q) return true;
      return (
        p.companyName.toLowerCase().includes(q) ||
        p.email.toLowerCase().includes(q) ||
        (p.phone || '').toLowerCase().includes(q) ||
        p.verifyStatus.toLowerCase().includes(q)
      );
    });
  }, [partners, searchQuery, statusFilter]);

  const handleCreateStaff = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!staffName.trim() || !staffEmail.trim() || staffPassword.length < 6) {
      showToast('Lengkapi nama, email, dan password minimal 6 karakter.', 'error');
      return;
    }
    setCreatingStaff(true);
    try {
      await api.createAdminStaff({
        name: staffName.trim(),
        email: staffEmail.trim(),
        phone: staffPhone.trim() || undefined,
        password: staffPassword,
        role_name: staffRole,
      });
      showToast(`Akun karyawan ${staffName} berhasil dibuat.`);
      setStaffModalOpen(false);
      setStaffName('');
      setStaffEmail('');
      setStaffPhone('');
      setStaffPassword('');
      await refreshData();
      handleTabChange('staff');
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal membuat akun karyawan.', 'error');
    } finally {
      setCreatingStaff(false);
    }
  };

  const hasActiveFilters = searchQuery.trim() !== '' || roleFilter !== 'all' || statusFilter !== 'all';
  const displayedCount = activeTab === 'partners' ? filteredPartners.length : filteredUsers.length;

  return (
    <AdminLayout
      title="Pengguna, Mitra & Karyawan"
      subtitle="Kelola pelanggan, verifikasi mitra properti, dan daftarkan karyawan internal secara terpisah."
      action={
        currentUser?.role === 'admin' ? (
          <button
            type="button"
            onClick={() => setStaffModalOpen(true)}
            className="inline-flex items-center gap-2 px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider"
          >
            <UserPlus className="w-4 h-4" aria-hidden="true" />
            Tambah Karyawan
          </button>
        ) : undefined
      }
    >
      <div className="flex flex-wrap gap-2" role="tablist" aria-label="Kategori Akun">
        {(
          [
            { key: 'customers', label: `Pelanggan (${customerUsers.length})` },
            { key: 'partners', label: `Mitra (${partners.length})` },
            { key: 'staff', label: `Karyawan Internal (${staffUsers.length})` },
            { key: 'all', label: `Semua Akun (${users.length})` },
          ] as const
        ).map((t) => (
          <button
            key={t.key}
            type="button"
            role="tab"
            aria-selected={activeTab === t.key}
            onClick={() => handleTabChange(t.key)}
            className={`px-4 min-h-[44px] py-2.5 rounded-xl text-xs font-bold transition-colors ${
              activeTab === t.key
                ? 'bg-[#171717] text-white'
                : 'bg-white border border-[#949490] text-[#525252] hover:text-[#171717]'
            }`}
          >
            {t.label}
          </button>
        ))}
      </div>

      <div className="bg-white border border-[#DDDDDD] rounded-2xl p-3.5 sm:p-4 space-y-3 shadow-sm">
        <div className="flex flex-col sm:flex-row gap-3">
          <label
            htmlFor="admin-user-search"
            className="flex-1 flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white transition-colors"
          >
            <span className="sr-only">Cari akun berdasarkan nama, email, atau nomor telepon</span>
            <Search className="w-4 h-4 text-[#525252] shrink-0" aria-hidden="true" />
            <input
              id="admin-user-search"
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder={
                activeTab === 'partners'
                  ? 'Cari perusahaan mitra, email, atau telepon...'
                  : 'Cari nama, email, atau nomor telepon...'
              }
              className="w-full min-w-0 bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
            />
            {searchQuery && (
              <button
                type="button"
                onClick={() => setSearchQuery('')}
                aria-label="Hapus kata kunci pencarian"
                className="min-w-[32px] min-h-[32px] inline-flex items-center justify-center rounded-lg text-[#525252] hover:text-[#171717] hover:bg-[#E5E4DE]"
              >
                <X className="w-4 h-4" aria-hidden="true" />
              </button>
            )}
          </label>

          {(activeTab === 'staff' || activeTab === 'all') && (
            <select
              aria-label="Filter peran akun"
              value={roleFilter}
              onChange={(e) => setRoleFilter(e.target.value)}
              className="min-h-[44px] px-3.5 rounded-xl border border-[#949490] bg-white text-sm font-medium text-[#171717]"
            >
              <option value="all">
                {activeTab === 'staff' ? 'Semua Jabatan' : 'Semua Peran'}
              </option>
              {activeTab === 'all' && <option value="Customer">Customer</option>}
              {activeTab === 'all' && <option value="Partner">Partner</option>}
              <option value="Customer_Support">Customer_Support</option>
              <option value="Admin">Admin</option>
              <option value="Super_Admin">Super_Admin</option>
            </select>
          )}

          <select
            aria-label="Filter status akun"
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            className="min-h-[44px] px-3.5 rounded-xl border border-[#949490] bg-white text-sm font-medium text-[#171717]"
          >
            <option value="all">Semua Status</option>
            {activeTab === 'partners' ? (
              <>
                <option value="pending">Pending</option>
                <option value="verified">Verified</option>
                <option value="rejected">Rejected</option>
              </>
            ) : (
              <>
                <option value="Aktif">Aktif</option>
                <option value="Diblokir">Diblokir</option>
              </>
            )}
          </select>
        </div>

        <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-[#525252]">
          <span>
            Menampilkan <strong className="text-[#171717]">{displayedCount}</strong> hasil
          </span>
          {hasActiveFilters && (
            <button
              type="button"
              onClick={resetFilters}
              className="font-semibold text-[#C22D15] hover:underline"
            >
              Reset Filter
            </button>
          )}
        </div>
      </div>

      {isLoading && users.length === 0 && partners.length === 0 ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memuat data pengguna dan mitra...</p>
        </div>
      ) : activeTab === 'partners' ? (
        <div className="space-y-3">
          {filteredPartners.length === 0 ? (
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
              <p className="text-sm text-[#525252]">
                {hasActiveFilters
                  ? 'Tidak ada mitra yang sesuai dengan kata kunci atau filter status.'
                  : 'Belum ada mitra properti terdaftar.'}
              </p>
              {hasActiveFilters && (
                <button
                  type="button"
                  onClick={resetFilters}
                  className="px-4 min-h-[44px] rounded-xl bg-[#171717] text-white text-xs font-semibold"
                >
                  Reset Filter
                </button>
              )}
            </div>
          ) : (
            filteredPartners.map((p) => (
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
      ) : (
        <div className="space-y-3">
          {filteredUsers.length === 0 ? (
            <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-3">
              <p className="text-sm text-[#525252]">
                {hasActiveFilters
                  ? 'Tidak ada akun yang cocok dengan filter atau pencarian saat ini.'
                  : activeTab === 'staff'
                  ? 'Belum ada akun karyawan internal.'
                  : activeTab === 'customers'
                  ? 'Belum ada akun pelanggan terdaftar.'
                  : 'Belum ada akun pengguna terdaftar.'}
              </p>
              {hasActiveFilters && (
                <button
                  type="button"
                  onClick={resetFilters}
                  className="px-4 min-h-[44px] rounded-xl bg-[#171717] text-white text-xs font-semibold"
                >
                  Reset Filter
                </button>
              )}
            </div>
          ) : (
            filteredUsers.map((u) => {
              const displayRole = u.roleName || (u.role === 'admin' ? 'Admin' : 'Customer');
              const canToggleStatus = u.id !== currentUser?.id && u.role !== 'admin';
              return (
                <div
                  key={u.id}
                  className="bg-white border border-[#DDDDDD] rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
                >
                  <div className="space-y-1 min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                      <h2 className="font-display text-lg font-bold text-[#171717]">{u.name}</h2>
                      <span className={`px-2.5 py-0.5 rounded-md text-[11px] font-bold ${getRoleBadgeClass(displayRole)}`}>
                        {displayRole}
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
                    <p className="text-xs text-[#525252] break-all">
                      {u.email}
                      {u.phone && u.phone !== '-' ? ` • ${u.phone}` : ''}
                    </p>
                  </div>

                  <div className="flex items-center gap-2.5 text-xs font-bold shrink-0">
                    <button
                      type="button"
                      onClick={() => setSelectedUser(u)}
                      className="px-3.5 min-h-[44px] rounded-xl border border-[#949490] hover:border-[#171717] text-[#171717]"
                    >
                      Detail
                    </button>
                    {canToggleStatus && (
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
              );
            })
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

      <Modal
        open={staffModalOpen}
        onClose={() => setStaffModalOpen(false)}
        title="Tambah Karyawan Internal"
      >
        <form onSubmit={handleCreateStaff} className="space-y-3.5">
          <div>
            <label htmlFor="staff-name" className="block text-xs font-semibold mb-1 text-[#171717]">
              Nama Lengkap
            </label>
            <input
              id="staff-name"
              type="text"
              required
              value={staffName}
              onChange={(e) => setStaffName(e.target.value)}
              placeholder="Nama staf operasional"
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <div>
            <label htmlFor="staff-email" className="block text-xs font-semibold mb-1 text-[#171717]">
              Email Kerja
            </label>
            <input
              id="staff-email"
              type="email"
              required
              value={staffEmail}
              onChange={(e) => setStaffEmail(e.target.value)}
              placeholder="staf@tripstay.test"
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="staff-phone" className="block text-xs font-semibold mb-1 text-[#171717]">
                No. Telepon
              </label>
              <input
                id="staff-phone"
                type="tel"
                value={staffPhone}
                onChange={(e) => setStaffPhone(e.target.value)}
                placeholder="08xxxxxxxxxx"
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
              />
            </div>
            <div>
              <label htmlFor="staff-role" className="block text-xs font-semibold mb-1 text-[#171717]">
                Peran Internal
              </label>
              <select
                id="staff-role"
                value={staffRole}
                onChange={(e) => setStaffRole(e.target.value as 'Customer_Support' | 'Admin')}
                className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm bg-white"
              >
                <option value="Customer_Support">Customer Support</option>
                <option value="Admin">Admin Operasional</option>
              </select>
            </div>
          </div>
          <div>
            <label htmlFor="staff-pass" className="block text-xs font-semibold mb-1 text-[#171717]">
              Password Awal (min. 6 karakter)
            </label>
            <input
              id="staff-pass"
              type="password"
              required
              minLength={6}
              value={staffPassword}
              onChange={(e) => setStaffPassword(e.target.value)}
              placeholder="Masukkan password awal"
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
            />
          </div>
          <button
            type="submit"
            disabled={creatingStaff}
            className="w-full py-3.5 rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white text-sm font-semibold"
          >
            {creatingStaff ? 'Menyimpan...' : 'Buat Akun Karyawan'}
          </button>
        </form>
      </Modal>
    </AdminLayout>
  );
};
