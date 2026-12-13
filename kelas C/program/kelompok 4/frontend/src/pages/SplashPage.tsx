import React from 'react';
import { Link } from 'react-router-dom';
import { BrandLogo } from '../components/BrandLogo';

export const SplashPage: React.FC = () => {
  return (
    <div className="min-h-dvh bg-[#F4F2EC] relative overflow-x-hidden flex flex-col items-center justify-between px-4 sm:px-6 py-8 sm:py-14 text-center">
      <div
        className="hidden sm:block absolute -top-12 -right-12 w-56 h-56 rounded-full border-[28px] border-[#F5D45F]/60 pointer-events-none"
        aria-hidden="true"
      />
      <div
        className="hidden sm:block absolute top-1/3 -left-10 w-28 h-28 rounded-2xl bg-[#9ACBF4]/55 pointer-events-none"
        aria-hidden="true"
      />

      <div className="w-full max-w-md flex justify-center pt-4 hero-stagger" style={{ animationDelay: '60ms' }}>
        <BrandLogo size="lg" />
      </div>

      <div className="max-w-xl mx-auto space-y-5 z-10 my-auto py-8 sm:py-10">
        <h1
          className="font-display text-4xl sm:text-5xl font-bold text-[#161616] leading-[1.1] hero-stagger"
          style={{ animationDelay: '180ms' }}
        >
          Find Your Stay,{' '}
          <span className="text-[#C22D15] italic">Create Your Story.</span>
        </h1>
        <p
          className="text-base text-[#525252] leading-relaxed max-w-md mx-auto hero-stagger"
          style={{ animationDelay: '260ms' }}
        >
          Pilih villa atau tiket wisata, cek tanggal kosong, lalu selesaikan pembayaran lewat Midtrans.
        </p>

        <div
          className="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3 hero-stagger"
          style={{ animationDelay: '340ms' }}
        >
          <Link
            to="/"
            className="w-full sm:w-auto inline-flex items-center justify-center px-7 py-3.5 rounded-xl bg-[#161616] text-white font-semibold text-sm hover:bg-[#2a2a2a] active:scale-[0.98] transition-all shadow-editorial"
          >
            Lihat Villa &amp; Wisata
          </Link>
          <Link
            to="/login"
            className="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3.5 rounded-xl bg-white border border-[#949490] text-[#161616] font-semibold text-sm hover:border-[#161616] transition-all"
          >
            Masuk Akun
          </Link>
        </div>
      </div>

      <div
        className="w-full max-w-3xl rounded-3xl overflow-hidden border border-[#E5E4DE] bg-white shadow-editorial relative h-44 sm:h-56 hero-stagger"
        style={{ animationDelay: '420ms' }}
      >
        <img
          src="/images/villa-sunset.jpg"
          alt="Lanskap pegunungan dan villa TripStay"
          width={960}
          height={448}
          fetchPriority="high"
          className="w-full h-full object-cover"
        />
        <div className="absolute inset-0 bg-gradient-to-t from-[#171717]/95 via-[#171717]/60 to-transparent flex items-end justify-between p-5 text-white">
          <div className="text-left">
            <p className="text-[10px] uppercase tracking-widest text-white/90 font-semibold">
              TRIPSTAY INDONESIA
            </p>
            <p className="font-display text-lg font-bold">Villa Sunset View &amp; Destinasi Pilihan</p>
          </div>
          <span className="px-3.5 py-1.5 rounded-full bg-white text-[#161616] text-xs font-bold shrink-0">
            Siap Dipesan
          </span>
        </div>
      </div>
    </div>
  );
};
