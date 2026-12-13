import React, { useCallback, useEffect, useState } from 'react';
import { RefreshCw, Database, CreditCard, Server, ShieldCheck } from 'lucide-react';
import { AdminLayout } from '../../components/AdminLayout';
import { api, ApiError } from '../../services/api';
import { SystemStatusData } from '../../types';

export const AdminIntegrationsPage: React.FC = () => {
  const [status, setStatus] = useState<SystemStatusData | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadStatus = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await api.fetchAdminSystemStatus();
      setStatus(data);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Gagal memuat status sistem.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadStatus();
  }, [loadStatus]);

  return (
    <AdminLayout
      title="Integrasi & Kesehatan Sistem"
      subtitle="Pemantauan langsung koneksi MySQL, konfigurasi Midtrans, rate limit API, dan resource server."
      action={
        <button
          type="button"
          onClick={loadStatus}
          disabled={loading}
          className="inline-flex items-center gap-2 px-4 min-h-[44px] rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white text-xs font-bold uppercase tracking-wider"
        >
          <RefreshCw className={`w-4 h-4 text-[#F5D45F] ${loading ? 'animate-spin' : ''}`} aria-hidden="true" />
          Segarkan Status
        </button>
      }
    >
      {error && (
        <div className="p-4 rounded-xl bg-[#FDF0EC] border border-[#D9381E]/40 text-sm text-[#9E2A2B] font-medium">
          {error}
        </div>
      )}

      {loading && !status ? (
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
          <p className="text-sm font-semibold text-[#525252]">Memeriksa koneksi database, Midtrans, dan runtime...</p>
        </div>
      ) : status ? (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <section className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2.5">
                <Database className="w-5 h-5 text-[#D9381E]" aria-hidden="true" />
                <h2 className="font-display text-xl font-bold text-[#171717]">Database MySQL</h2>
              </div>
              <span
                className={`px-3 py-1 rounded-full text-xs font-bold ${
                  status.database.connected ? 'bg-[#F5D45F] text-[#171717]' : 'bg-[#FDF0EC] text-[#9E2A2B]'
                }`}
              >
                {status.database.connected ? 'Terhubung' : 'Terputus'}
              </span>
            </div>

            <div className="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
              {[
                { label: 'Pengguna', value: status.database.counts.users ?? 0 },
                { label: 'Mitra', value: status.database.counts.partners ?? 0 },
                { label: 'Villa & Hotel', value: status.database.counts.properties ?? 0 },
                { label: 'Wisata', value: status.database.counts.wisata ?? 0 },
                { label: 'Reservasi', value: status.database.counts.bookings ?? 0 },
                { label: 'Pembayaran', value: status.database.counts.payments ?? 0 },
              ].map((stat) => (
                <div key={stat.label} className="p-3 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE]">
                  <p className="text-xs text-[#525252]">{stat.label}</p>
                  <p className="font-display text-2xl font-bold text-[#171717]">{stat.value}</p>
                </div>
              ))}
            </div>
          </section>

          <section className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2.5">
                <CreditCard className="w-5 h-5 text-[#D9381E]" aria-hidden="true" />
                <h2 className="font-display text-xl font-bold text-[#171717]">Gateway Midtrans</h2>
              </div>
              <span className="px-3 py-1 rounded-full bg-[#A8D9FB] text-[#171717] text-xs font-bold">
                Mode {status.midtrans.mode}
              </span>
            </div>

            <div className="space-y-2.5 text-sm">
              <div className="p-3.5 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] flex items-center justify-between">
                <span className="text-[#525252]">Server Key Snap API</span>
                <span className="font-bold text-[#171717]">
                  {status.midtrans.server_key_configured ? 'Terpasang' : 'Belum Diatur'}
                </span>
              </div>
              <div className="p-3.5 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] flex items-center justify-between">
                <span className="text-[#525252]">Webhook Notification URL</span>
                <span className="font-bold text-[#171717]">
                  {status.midtrans.override_notification_configured ? 'Aktif (SHA-512)' : 'Default Dashboard'}
                </span>
              </div>
              <div className="p-3.5 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] flex items-center justify-between">
                <span className="text-[#525252]">Upload Direktori Storage</span>
                <span className="font-bold text-[#171717]">
                  {status.runtime.uploads_writable ? 'Siap Tulis (/storage/uploads)' : 'Perlu Izin Tulis'}
                </span>
              </div>
            </div>
          </section>

          <section className="lg:col-span-2 bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex items-center gap-2.5">
                <Server className="w-5 h-5 text-[#D9381E]" aria-hidden="true" />
                <h2 className="font-display text-xl font-bold text-[#171717]">Runtime Backend & Kapasitas Server</h2>
              </div>
              <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#525252]">
                <ShieldCheck className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                Rate Limit API: {status.runtime.api_rate_limit_per_min} req/menit
              </span>
            </div>

            <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
              <div className="p-3.5 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD]">
                <p className="text-xs text-[#525252]">PHP / Laravel</p>
                <p className="font-bold text-[#171717]">
                  {status.runtime.php_version} / v{status.runtime.laravel_version}
                </p>
              </div>
              <div className="p-3.5 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD]">
                <p className="text-xs text-[#525252]">CPU Load Avg (1m / 5m)</p>
                <p className="font-bold text-[#171717]">
                  {status.runtime.cpu_load_1m} / {status.runtime.cpu_load_5m}
                </p>
              </div>
              <div className="p-3.5 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD]">
                <p className="text-xs text-[#525252]">Alokasi Memori PHP</p>
                <p className="font-bold text-[#171717]">{status.runtime.memory_usage_mb} MB</p>
              </div>
              <div className="p-3.5 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD]">
                <p className="text-xs text-[#525252]">Sisa Disk Server</p>
                <p className="font-bold text-[#171717]">
                  {status.runtime.disk_free_gb !== null
                    ? `${status.runtime.disk_free_gb} / ${status.runtime.disk_total_gb} GB`
                    : '-'}
                </p>
              </div>
            </div>
          </section>
        </div>
      ) : null}
    </AdminLayout>
  );
};
