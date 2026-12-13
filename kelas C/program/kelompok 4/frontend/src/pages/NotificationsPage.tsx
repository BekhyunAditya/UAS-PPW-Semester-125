import React from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ArrowLeft, Bell, CheckCheck } from 'lucide-react';
import { useApp } from '../context/AppContext';

export const NotificationsPage: React.FC = () => {
  const { notifications, isLoading, markNotificationRead, markAllNotificationsRead } = useApp();
  const navigate = useNavigate();

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-3xl mx-auto px-4 sm:px-6 space-y-6">
        <div className="flex items-center justify-between gap-3">
          <button
            type="button"
            onClick={() => navigate(-1)}
            className="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[#171717] hover:text-[#C22D15]"
          >
            <ArrowLeft className="w-4 h-4" aria-hidden="true" />
            Kembali
          </button>

          {notifications.length > 0 && (
            <button
              type="button"
              onClick={markAllNotificationsRead}
              className="inline-flex items-center gap-1.5 min-h-[44px] text-xs font-bold text-[#C22D15] hover:underline"
            >
              <CheckCheck className="w-4 h-4" aria-hidden="true" />
              Tandai semua dibaca
            </button>
          )}
        </div>

        <h1 className="font-display text-3xl font-bold text-[#171717]">Notifikasi</h1>

        {isLoading && notifications.length === 0 ? (
          <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center">
            <p className="text-sm font-semibold text-[#525252]">Memuat notifikasi...</p>
          </div>
        ) : notifications.length === 0 ? (
          <div className="bg-white border border-[#DDDDDD] rounded-2xl p-6 sm:p-10 text-center space-y-3">
            <Bell className="w-9 h-9 text-[#525252] mx-auto" aria-hidden="true" />
            <h2 className="font-display text-xl font-bold text-[#171717]">Belum ada notifikasi</h2>
            <p className="text-sm text-[#525252]">
              Pembaruan status reservasi dan promo akan muncul di sini.
            </p>
            <Link
              to="/search"
              className="inline-flex items-center px-5 min-h-[44px] rounded-xl bg-[#171717] text-white text-xs font-semibold"
            >
              Cari Villa &amp; Wisata
            </Link>
          </div>
        ) : (
          <div className="space-y-3">
            {notifications.map((n) => (
              <button
                key={n.id}
                type="button"
                onClick={() => markNotificationRead(n.id)}
                className={`w-full text-left rounded-2xl border p-5 transition-all ${
                  n.read
                    ? 'bg-white border-[#DDDDDD]'
                    : 'bg-white border-[#171717] shadow-sm'
                }`}
              >
                <div className="flex items-center justify-between gap-2 mb-2">
                  <span
                    className={`px-3 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider ${
                      n.badge === 'PROMO'
                        ? 'bg-[#F5D45F] text-[#171717]'
                        : n.badge === 'BOOKING'
                        ? 'bg-[#FDF0EC] text-[#C22D15]'
                        : 'bg-[#EDF6FE] text-[#171717]'
                    }`}
                  >
                    {n.badge}
                  </span>
                  {!n.read && <span className="w-2.5 h-2.5 rounded-full bg-[#D9381E]" />}
                </div>
                <h2 className="font-display text-lg font-bold text-[#171717]">{n.title}</h2>
                <p className="text-sm text-[#525252] mt-1">{n.message}</p>
                <p className="text-[11px] text-[#525252] mt-2">{n.timeAgo}</p>
              </button>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};
