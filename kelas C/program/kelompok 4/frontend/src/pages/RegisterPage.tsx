import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ArrowLeft, User, Mail, Lock, Phone, Building2 } from 'lucide-react';
import { useApp } from '../context/AppContext';

export const RegisterPage: React.FC = () => {
  const { register, showToast } = useApp();
  const navigate = useNavigate();

  const [accountType, setAccountType] = useState<'customer' | 'partner'>('customer');
  const [companyName, setCompanyName] = useState('');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim() || !email.trim()) {
      showToast('Lengkapi nama lengkap dan email kamu.', 'error');
      return;
    }
    if (accountType === 'partner' && !companyName.trim()) {
      showToast('Masukkan nama perusahaan atau pengelola properti.', 'error');
      return;
    }
    if (password.length < 6) {
      showToast('Password minimal 6 karakter.', 'error');
      return;
    }
    if (password !== confirmPassword) {
      showToast('Konfirmasi password belum cocok.', 'error');
      return;
    }
    setSubmitting(true);
    try {
      const user = await register(name, email, password, phone, accountType, companyName);
      if (user) {
        navigate(user.role === 'partner' ? '/partner' : '/');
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

        <div className="space-y-1 mb-4">
          <h1 className="font-display text-2xl sm:text-3xl font-bold text-[#171717]">Buat Akun TripStay</h1>
          <p className="text-sm text-[#525252]">
            Daftar sebagai tamu untuk memesan villa/wisata atau sebagai mitra untuk mengelola properti.
          </p>
        </div>

        <div className="grid grid-cols-2 gap-2 p-1 rounded-xl bg-[#F5F2EC] border border-[#DDDDDD] mb-4">
          <button
            type="button"
            onClick={() => setAccountType('customer')}
            className={`py-2.5 px-3 rounded-lg text-xs font-bold transition-colors ${
              accountType === 'customer' ? 'bg-[#171717] text-white' : 'text-[#525252] hover:text-[#171717]'
            }`}
          >
            Pelanggan
          </button>
          <button
            type="button"
            onClick={() => setAccountType('partner')}
            className={`py-2.5 px-3 rounded-lg text-xs font-bold transition-colors ${
              accountType === 'partner' ? 'bg-[#171717] text-white' : 'text-[#525252] hover:text-[#171717]'
            }`}
          >
            Mitra Properti
          </button>
        </div>

        <form onSubmit={handleSubmit} className="space-y-3.5 sm:space-y-4">
          {accountType === 'partner' && (
            <div>
              <label htmlFor="reg-company" className="block text-xs font-semibold text-[#171717] mb-1.5">
                Nama Perusahaan / Usaha Properti
              </label>
              <div className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white">
                <Building2 className="w-4 h-4 text-[#525252]" aria-hidden="true" />
                <input
                  id="reg-company"
                  type="text"
                  required
                  value={companyName}
                  onChange={(e) => setCompanyName(e.target.value)}
                  placeholder="Contoh: PT Villa Nusantara"
                  className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
                />
              </div>
            </div>
          )}
          <div>
            <label htmlFor="reg-name" className="block text-xs font-semibold text-[#171717] mb-1.5">
              Nama Lengkap
            </label>
            <div className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white">
              <User className="w-4 h-4 text-[#525252]" aria-hidden="true" />
              <input
                id="reg-name"
                type="text"
                required
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="Nama lengkap kamu"
                className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
              />
            </div>
          </div>

          <div>
            <label htmlFor="reg-email" className="block text-xs font-semibold text-[#171717] mb-1.5">
              Email
            </label>
            <div className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white">
              <Mail className="w-4 h-4 text-[#525252]" aria-hidden="true" />
              <input
                id="reg-email"
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="email@contoh.com"
                className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
              />
            </div>
          </div>

          <div>
            <label htmlFor="reg-phone" className="block text-xs font-semibold text-[#171717] mb-1.5">
              Nomor Telepon
            </label>
            <div className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white">
              <Phone className="w-4 h-4 text-[#525252]" aria-hidden="true" />
              <input
                id="reg-phone"
                type="tel"
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                placeholder="08xxxxxxxxxx"
                className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
              />
            </div>
          </div>

          <div>
            <label htmlFor="reg-password" className="block text-xs font-semibold text-[#171717] mb-1.5">
              Password (min. 6 karakter)
            </label>
            <div className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white">
              <Lock className="w-4 h-4 text-[#525252]" aria-hidden="true" />
              <input
                id="reg-password"
                type="password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Minimal 6 karakter"
                className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
              />
            </div>
          </div>

          <div>
            <label htmlFor="reg-confirm" className="block text-xs font-semibold text-[#171717] mb-1.5">
              Konfirmasi Password
            </label>
            <div className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white">
              <Lock className="w-4 h-4 text-[#525252]" aria-hidden="true" />
              <input
                id="reg-confirm"
                type="password"
                required
                value={confirmPassword}
                onChange={(e) => setConfirmPassword(e.target.value)}
                placeholder="Ulangi password"
                className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#595959]"
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full py-3 sm:py-3.5 rounded-xl bg-[#D9381E] hover:bg-[#B82D16] disabled:opacity-60 text-white font-semibold text-sm transition-all shadow-sm"
          >
            {submitting ? 'Mendaftarkan...' : 'Buat Akun'}
          </button>
        </form>

        <p className="mt-4 sm:mt-6 text-center text-xs text-[#525252]">
          Sudah punya akun?{' '}
          <Link to="/login" className="font-bold text-[#C22D15] hover:underline">
            Masuk di sini
          </Link>
        </p>
      </div>
    </div>
  );
};
