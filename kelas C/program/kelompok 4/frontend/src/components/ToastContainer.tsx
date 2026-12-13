import React from 'react';
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-react';
import { useApp } from '../context/AppContext';

export const ToastContainer: React.FC = () => {
  const { toasts, dismissToast } = useApp();

  if (toasts.length === 0) return null;

  return (
    <div
      className="fixed bottom-20 md:bottom-6 right-4 md:right-6 z-50 flex flex-col gap-2.5 max-w-sm w-[calc(100%-2rem)] sm:w-auto pointer-events-none"
      aria-live="polite"
    >
      {toasts.map((toast) => {
        const Icon =
          toast.type === 'error'
            ? AlertCircle
            : toast.type === 'info'
            ? Info
            : CheckCircle2;
        const accent =
          toast.type === 'error'
            ? 'border-l-4 border-l-red-500'
            : toast.type === 'info'
            ? 'border-l-4 border-l-[#A8D9FB]'
            : 'border-l-4 border-l-[#D9381E]';

        return (
          <div
            key={toast.id}
            role={toast.type === 'error' ? 'alert' : 'status'}
            className={`pointer-events-auto flex items-start gap-3 bg-[#161616] text-white px-4 py-3 rounded-xl shadow-editorial-hover ${accent} animate-fade-slide-up`}
          >
            <Icon className="w-4 h-4 mt-0.5 shrink-0 text-[#F5D45F]" aria-hidden="true" />
            <p className="text-sm leading-snug flex-1">{toast.message}</p>
            <button
              type="button"
              onClick={() => dismissToast(toast.id)}
              className="min-w-[44px] min-h-[44px] -m-2 inline-flex items-center justify-center text-white/75 hover:text-white transition-colors"
              aria-label="Tutup notifikasi"
            >
              <X className="w-4 h-4" aria-hidden="true" />
            </button>
          </div>
        );
      })}
    </div>
  );
};
