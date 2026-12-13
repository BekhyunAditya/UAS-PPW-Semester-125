import React, { useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { ArrowLeft, Mail, Lock, Copy } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { Modal } from '../components/Modal';

export const LoginPage: React.FC = () => {
  const { login, loginAsDemo, showToast } = useApp();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const showDemoAccess = searchParams.get('demo') === '1';

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [remember, setRemember] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [forgotOpen, setForgotOpen] = useState(false);

  const routeByRole = (role: string) => {
    if (role === 'admin' || role === 'staff') return '/admin';
    if (role === 'partner') return '/partner';
    return '/';
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!email.trim() || !password) {
      showToast('Masukkan email dan password kamu.', 'error');
      return;
    }
    setSubmitting(true);
    try {
      const user = await login(email, password, remember);
      if (user) {
        navigate(routeByRole(user.role));
      }
    } finally {
      setSubmitting(false);
    }
  };

  const handleDemoLogin = async (role: 'user' | 'partner' | 'admin') => {
    setSubmitting(true);
    try {
      const user = await loginAsDemo(role);
      if (user) {
        navigate(routeByRole(user.role));
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-[calc(100dvh-4rem)] bg-[#F5F2EC] relative overflow-x-hidden pt-5 pb-24 md:py-12 px-4 flex flex-col items-center justify-start sm:justify-center">
      <div className="w-full max-w-md bg-white border border-[#DDDDDD] rounded-3xl p-5 sm:p-8 shadow-editorial relative z-10 hero-stagger my-auto">
        <div className="flex items-center justify-between mb-2 sm:mb-4">
          <Link
            to="/"
            className="inline-flex items-center gap-1.5 min-h-[44px] -my-2 text-xs font-semibold text-[#525252] hover:text-[#171717]"
          >
            <ArrowLeft className="w-4 h-4" aria-hidden="true" />
            Beranda
          </Link>
        </div>

        <div className="space-y-1 mb-5 sm:mb-6">
          <h1 className="font-display text-2xl sm:text-3xl font-bold text-[#171717]">Masuk ke TripStay</h1>
          <p className="text-sm text-[#525252]">
            Masuk untuk mengelola reservasi villa, tiket wisata, dan pembayaran Midtrans.
          </p>
        </div>

        <form onSubmit={handleSubmit} className="space-y-3.5 sm:space-y-4">
          <div>
            <label htmlFor="login-email" className="block text-xs font-semibold text-[#171717] mb-1.5">
              Email
            </label>
            <div className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white transition-colors">
              <Mail className="w-4 h-4 text-[#525252]" aria-hidden="true" />
              <input
                id="login-email"
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="email@contoh.com"
                className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
              />
            </div>
          </div>

          <div>
            <label htmlFor="login-password" className="block text-xs font-semibold text-[#171717] mb-1.5">
              Password
            </label>
            <div className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white transition-colors">
              <Lock className="w-4 h-4 text-[#525252]" aria-hidden="true" />
              <input
                id="login-password"
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Masukkan password"
                className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
              />
            </div>
          </div>

          <div className="flex items-center justify-between text-xs pt-1">
            <label htmlFor="remember-me" className="inline-flex items-center gap-2 text-[#525252] min-h-[44px]">
              <input
                id="remember-me"
                type="checkbox"
                checked={remember}
                onChange={(e) => setRemember(e.target.checked)}
                className="rounded border-[#949490] accent-[#171717]"
              />
              Ingat sesi saya
            </label>
            <button
              type="button"
              onClick={() => setForgotOpen(true)}
              className="min-h-[44px] font-semibold text-[#C22D15] hover:underline"
            >
              Lupa password?
            </button>
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full py-3 sm:py-3.5 rounded-xl bg-[#171717] text-white font-semibold text-sm hover:bg-[#2c2c2c] disabled:opacity-60 transition-all shadow-sm"
          >
            {submitting ? 'Memproses...' : 'Masuk'}
          </button>
        </form>

        {showDemoAccess && (
          <div className="mt-6 pt-5 border-t border-[#DDDDDD] space-y-2.5">
            <p className="text-xs font-bold uppercase tracking-widest text-[#525252]">
              AKSES CEPAT AKUN DATABASE DEMO
            </p>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
              <button
                type="button"
                disabled={submitting}
                onClick={() => handleDemoLogin('user')}
                className="py-2.5 px-3 rounded-lg bg-[#F5F2EC] hover:bg-[#E5E4DE] disabled:opacity-60 text-xs font-semibold text-[#171717] transition-colors"
              >
                Masuk Tamu
              </button>
              <button
                type="button"
                disabled={submitting}
                onClick={() => handleDemoLogin('partner')}
                className="py-2.5 px-3 rounded-lg bg-[#FEF8E2] hover:bg-[#F5D45F]/50 disabled:opacity-60 text-xs font-semibold text-[#171717] transition-colors"
              >
                Masuk Mitra
              </button>
              <button
                type="button"
                disabled={submitting}
                onClick={() => handleDemoLogin('admin')}
                className="py-2.5 px-3 rounded-lg bg-[#FDF0EC] hover:bg-[#D9381E]/15 disabled:opacity-60 text-xs font-semibold text-[#C22D15] transition-colors"
              >
                Masuk Admin
              </button>
            </div>
          </div>
        )}

        <p className="mt-4 sm:mt-6 text-center text-xs text-[#525252]">
          Belum punya akun?{' '}
          <Link to="/register" className="font-bold text-[#C22D15] hover:underline">
            Daftar di sini
          </Link>
        </p>
      </div>

      <Modal open={forgotOpen} onClose={() => setForgotOpen(false)} title="Bantuan Reset Password">
        <div className="space-y-4 text-sm text-[#525252]">
          <p className="leading-relaxed">
            Untuk menjaga keamanan akun, permintaan reset password diproses langsung melalui tim Admin Operasional TripStay.
          </p>
          <div className="p-4 rounded-xl bg-[#FAF9F6] border border-[#DDDDDD] space-y-1">
            <p className="text-xs font-bold uppercase tracking-wider text-[#171717]">Email Layanan Akun</p>
            <p className="text-sm font-semibold text-[#C22D15]">support@tripstay.me</p>
            <p className="text-xs text-[#525252]">Sertakan email terdaftar beserta nama akun saat menghubungi admin.</p>
          </div>
          <div className="flex flex-col sm:flex-row gap-2.5">
            <button
              type="button"
              onClick={() => {
                if (navigator.clipboard) {
                  navigator.clipboard.writeText('support@tripstay.me').catch(() => {});
                }
                showToast('Email support@tripstay.me disalin.');
              }}
              className="flex-1 inline-flex items-center justify-center gap-2 px-4 min-h-[44px] rounded-xl bg-[#171717] hover:bg-[#2c2c2c] text-white text-xs font-semibold"
            >
              <Copy className="w-4 h-4" aria-hidden="true" />
              Salin Email Support
            </button>
            <button
              type="button"
              onClick={() => setForgotOpen(false)}
              className="px-4 min-h-[44px] rounded-xl border border-[#949490] text-xs font-semibold text-[#171717]"
            >
              Tutup
            </button>
          </div>
        </div>
      </Modal>
    </div>
  );
};
