import React from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Copy, Check } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { Reveal } from '../components/Reveal';

export const PromosPage: React.FC = () => {
  const { promos, claimVoucher, showToast } = useApp();
  const activePromos = promos.filter((p) => p.status === 'Aktif');

  const handleCopy = (code: string) => {
    navigator.clipboard?.writeText(code).catch(() => {});
    showToast(`Kode promo ${code} disalin!`);
  };

  return (
    <div className="bg-[#FAF9F6] min-h-screen pb-24 md:pb-16 py-8">
      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div>
          <p className="text-[11px] font-bold uppercase tracking-widest text-[#C22D15]">
            PENAWARAN SPESIAL
          </p>
          <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#161616] mt-1">
            Promo &amp; Diskon
          </h1>
        </div>

        {/* Hero Promo Banner */}
        <div className="relative rounded-3xl bg-[#161616] text-white p-7 sm:p-10 overflow-hidden shadow-editorial">
          <div
            className="absolute -right-10 -top-10 w-44 h-44 rounded-full bg-[#D9381E]"
            aria-hidden="true"
          />
          <div
            className="absolute right-20 -bottom-12 w-28 h-28 rounded-2xl bg-[#F5D45F] rotate-12"
            aria-hidden="true"
          />
          <div className="relative z-10 max-w-lg space-y-3">
            <span className="inline-block px-3 py-1 rounded-md bg-white/10 border border-white/20 text-[10px] font-bold uppercase tracking-widest">
              LIBURAN LEBIH HEMAT
            </span>
            <h2 className="font-display text-3xl font-bold">
              {activePromos[0]
                ? activePromos[0].title
                : 'Penawaran spesial reservasi villa & wisata.'}
            </h2>
            <p className="text-sm text-white/75">
              Klaim voucher pilihanmu sekarang dan gunakan langsung saat checkout reservasi.
            </p>
            <button
              type="button"
              onClick={() => activePromos[0] && claimVoucher(activePromos[0].code)}
              className="mt-2 px-5 py-2.5 rounded-xl bg-[#F5D45F] text-[#161616] text-xs font-bold uppercase tracking-wider hover:brightness-95 transition-all"
            >
              Klaim Sekarang
            </button>
          </div>
        </div>

        <div className="space-y-4">
          <h2 className="font-display text-2xl font-bold text-[#161616]">Promo yang tersedia</h2>
          <div className="grid grid-cols-1 gap-4">
            {activePromos.map((promo, idx) => (
              <Reveal key={promo.id} delay={idx * 70}>
                <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:shadow-editorial transition-shadow">
                  <div className="space-y-1.5">
                    <span className="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF8E2] text-[10px] font-bold uppercase tracking-wider text-[#161616]">
                      {promo.badgeLabel}
                    </span>
                    <div className="flex items-center gap-3">
                      <h3 className="font-display text-2xl font-bold text-[#D9381E]">
                        {promo.code}
                      </h3>
                    </div>
                    <p className="text-sm font-medium text-[#161616]">{promo.subtitle}</p>
                    <p className="text-xs text-[#525252]">Berlaku hingga: {promo.validUntil}</p>
                  </div>

                  <div className="flex items-center gap-2.5">
                    <button
                      type="button"
                      onClick={() => handleCopy(promo.code)}
                      className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-[#E5E4DE] hover:border-[#161616] text-xs font-bold text-[#161616]"
                    >
                      <Copy className="w-3.5 h-3.5" />
                      Salin
                    </button>
                    <Link
                      to={`/promos/${promo.id}`}
                      className="px-4 py-2.5 rounded-xl bg-[#161616] text-white text-xs font-bold hover:bg-[#2c2c2c]"
                    >
                      Lihat Detail
                    </Link>
                  </div>
                </div>
              </Reveal>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
};

export const PromoDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const { promos, claimVoucher, isLoading, showToast } = useApp();

  const promo = promos.find((p) => p.id === id);

  if (!promo) {
    if (isLoading) {
      return (
        <div className="min-h-[60vh] flex items-center justify-center px-4">
          <p className="text-sm font-semibold text-[#525252]">Memuat detail promo...</p>
        </div>
      );
    }
    return (
      <div className="min-h-[60vh] flex flex-col items-center justify-center px-4 text-center space-y-4">
        <h1 className="font-display text-2xl font-bold text-[#171717]">Promo tidak ditemukan</h1>
        <Link to="/promos" className="px-5 py-2.5 rounded-xl bg-[#171717] text-white text-sm font-semibold">
          Lihat Semua Promo
        </Link>
      </div>
    );
  }

  const handleUsePromo = () => {
    claimVoucher(promo.code);
    navigate('/search');
  };

  return (
    <div className="bg-[#FAF9F6] min-h-screen pb-24 md:pb-16 py-8">
      <div className="max-w-2xl mx-auto px-4 sm:px-6 space-y-6">
        <button
          type="button"
          onClick={() => navigate(-1)}
          className="inline-flex items-center gap-2 text-sm font-semibold text-[#161616] hover:text-[#D9381E]"
        >
          <ArrowLeft className="w-4 h-4" />
          Kembali ke Promo
        </button>

        {/* Banner matching Screen 16 */}
        <div className="rounded-3xl bg-[#F5D45F] text-[#161616] p-8 text-center space-y-3 shadow-editorial">
          <p className="font-display text-4xl sm:text-5xl font-bold">
            {promo.discountType === 'percent'
              ? `HEMAT ${promo.discountValue}%`
              : `DISKON RP${(promo.discountValue / 1000).toFixed(0)}RB`}
          </p>
          <p className="text-xs font-bold uppercase tracking-widest text-[#161616]/75">
            UNTUK LIBURANMU
          </p>
          <span className="inline-block px-4 py-1.5 rounded-full bg-white text-[11px] font-bold uppercase tracking-wider">
            PROMO TERBATAS
          </span>
        </div>

        <div className="bg-white border border-[#E5E4DE] rounded-2xl p-6 sm:p-8 space-y-6">
          <div>
            <h1 className="font-display text-2xl font-bold text-[#161616]">{promo.title}</h1>
            <p className="text-sm text-[#666662] mt-1">{promo.subtitle}</p>
          </div>

          <div>
            <p className="text-xs font-semibold text-[#666662] mb-2">Kode Promo</p>
            <div className="flex items-center justify-between px-4 py-3.5 rounded-xl border border-[#E5E4DE] bg-[#FAF9F6]">
              <span className="font-display text-xl font-bold text-[#C22D15]">{promo.code}</span>
              <button
                type="button"
                onClick={() => {
                  navigator.clipboard?.writeText(promo.code).catch(() => {});
                  showToast(`Kode ${promo.code} disalin!`);
                }}
                className="text-xs font-bold text-[#161616] hover:text-[#D9381E]"
              >
                Salin
              </button>
            </div>
          </div>

          <div className="space-y-2.5">
            <h2 className="font-display text-lg font-bold text-[#161616]">
              Syarat &amp; Ketentuan
            </h2>
            <ul className="space-y-2 text-sm text-[#525252]">
              {promo.terms.map((t, i) => (
                <li key={i} className="flex items-start gap-2">
                  <Check className="w-4 h-4 text-[#D9381E] mt-0.5 shrink-0" />
                  <span>{t}</span>
                </li>
              ))}
            </ul>
          </div>

          <button
            type="button"
            onClick={handleUsePromo}
            className="w-full py-4 rounded-xl bg-[#161616] hover:bg-[#2c2c2c] text-white font-semibold text-sm transition-colors"
          >
            Gunakan Promo
          </button>
        </div>
      </div>
    </div>
  );
};
