import React from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Copy, Check } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { Reveal } from '../components/Reveal';

export const PromosPage: React.FC = () => {
  const { promos, isLoading, error, refreshData, claimVoucher, showToast } = useApp();
  const activePromos = promos.filter((p) => p.status === 'Aktif');
  const heroPromo = activePromos[0];
  const remainingPromos = heroPromo ? activePromos.slice(1) : activePromos;

  const handleCopy = (code: string) => {
    navigator.clipboard?.writeText(code).catch(() => {});
    showToast(`Kode promo ${code} disalin!`);
  };

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div>
          <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#161616]">
            Promo &amp; Diskon
          </h1>
          <p className="text-sm text-[#525252] mt-1">
            Kode potongan harga aktif yang bisa dipakai saat checkout reservasi.
          </p>
        </div>

        {isLoading && promos.length === 0 ? (
          <div className="bg-white border border-[#E5E4DE] rounded-2xl p-8 text-center">
            <p className="text-sm font-semibold text-[#525252]">Memuat daftar promo...</p>
          </div>
        ) : error && promos.length === 0 ? (
          <div className="bg-[#FDF0EC] border border-[#D9381E]/40 rounded-2xl p-6 text-center space-y-3">
            <p className="text-sm font-medium text-[#9E2A2B]">Gagal memuat promo: {error}</p>
            <button
              type="button"
              onClick={() => refreshData()}
              className="px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-sm font-semibold"
            >
              Muat Ulang
            </button>
          </div>
        ) : !heroPromo ? (
          <div className="bg-white border border-[#E5E4DE] rounded-2xl p-8 text-center space-y-3">
            <h2 className="font-display text-xl font-bold text-[#171717]">
              Belum ada promo aktif saat ini
            </h2>
            <p className="text-sm text-[#525252]">
              Semua voucher yang tersedia sedang tidak aktif atau sudah melewati masa berlaku.
            </p>
            <Link
              to="/search"
              className="inline-flex items-center px-5 min-h-[44px] rounded-xl bg-[#161616] text-white text-sm font-semibold"
            >
              Cari Villa &amp; Wisata
            </Link>
          </div>
        ) : (
          <>
            <div className="relative rounded-3xl bg-[#161616] text-white p-5 sm:p-8 overflow-hidden shadow-editorial">
              <div
                className="hidden sm:block absolute -right-10 -top-10 w-44 h-44 rounded-full bg-[#D9381E]"
                aria-hidden="true"
              />
              <div
                className="hidden sm:block absolute right-20 -bottom-12 w-28 h-28 rounded-2xl bg-[#F5D45F] rotate-12"
                aria-hidden="true"
              />
              <div className="relative z-10 max-w-lg space-y-3">
                <p className="text-xs font-bold uppercase tracking-widest text-[#F5D45F]">
                  KODE: {heroPromo.code}
                </p>
                <h2 className="font-display text-2xl sm:text-3xl font-bold">
                  {heroPromo.title}
                </h2>
                <p className="text-sm text-white/80">
                  {heroPromo.subtitle} &bull; Berlaku hingga {heroPromo.validUntil}.
                </p>
                <div className="pt-2 flex flex-wrap items-center gap-3">
                  <button
                    type="button"
                    onClick={() => claimVoucher(heroPromo.code)}
                    className="px-5 min-h-[44px] rounded-xl bg-[#F5D45F] text-[#161616] text-xs font-bold uppercase tracking-wider hover:brightness-95 transition-all"
                  >
                    Klaim Voucher
                  </button>
                  <Link
                    to={`/promos/${heroPromo.id}`}
                    className="px-4 min-h-[44px] inline-flex items-center rounded-xl border border-white/25 text-xs font-semibold text-white hover:bg-white/10"
                  >
                    Lihat Detail
                  </Link>
                </div>
              </div>
            </div>

            {remainingPromos.length > 0 && (
              <div className="space-y-4">
                <h2 className="font-display text-2xl font-bold text-[#161616]">
                  Promo lainnya yang berlaku
                </h2>
                <div className="grid grid-cols-1 gap-4">
                  {remainingPromos.map((promo, idx) => (
                    <Reveal key={promo.id} delay={idx * 70}>
                      <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:shadow-editorial transition-shadow">
                        <div className="space-y-1.5 min-w-0">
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

                        <div className="flex items-center gap-2.5 shrink-0">
                          <button
                            type="button"
                            onClick={() => handleCopy(promo.code)}
                            className="inline-flex items-center gap-1.5 px-4 min-h-[44px] rounded-xl border border-[#949490] hover:border-[#161616] text-xs font-bold text-[#161616]"
                          >
                            <Copy className="w-3.5 h-3.5" aria-hidden="true" />
                            Salin
                          </button>
                          <Link
                            to={`/promos/${promo.id}`}
                            className="inline-flex items-center px-4 min-h-[44px] rounded-xl bg-[#161616] text-white text-xs font-bold hover:bg-[#2c2c2c]"
                          >
                            Lihat Detail
                          </Link>
                        </div>
                      </div>
                    </Reveal>
                  ))}
                </div>
              </div>
            )}
          </>
        )}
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
        <div className="min-h-[60dvh] flex items-center justify-center px-4 pb-24 md:pb-12">
          <p className="text-sm font-semibold text-[#525252]">Memuat detail promo...</p>
        </div>
      );
    }
    return (
      <div className="min-h-[60dvh] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-2xl font-bold text-[#171717]">Promo tidak ditemukan</h1>
        <Link
          to="/promos"
          className="px-5 min-h-[44px] inline-flex items-center rounded-xl bg-[#171717] text-white text-sm font-semibold"
        >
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
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-2xl mx-auto px-4 sm:px-6 space-y-6">
        <button
          type="button"
          onClick={() => navigate(-1)}
          className="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[#161616] hover:text-[#C22D15]"
        >
          <ArrowLeft className="w-4 h-4" aria-hidden="true" />
          Kembali ke Promo
        </button>

        <div className="rounded-3xl bg-[#F5D45F] text-[#161616] p-6 sm:p-8 text-center space-y-2.5 shadow-editorial">
          <p className="font-display text-4xl sm:text-5xl font-bold">
            {promo.discountType === 'percent'
              ? `HEMAT ${promo.discountValue}%`
              : `DISKON RP${(promo.discountValue / 1000).toFixed(0)}RB`}
          </p>
          <p className="text-xs font-semibold text-[#161616]/85">
            Berlaku hingga {promo.validUntil}
          </p>
        </div>

        <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-8 space-y-6">
          <div>
            <h1 className="font-display text-2xl font-bold text-[#161616]">{promo.title}</h1>
            <p className="text-sm text-[#525252] mt-1">{promo.subtitle}</p>
          </div>

          <div>
            <p className="text-xs font-semibold text-[#525252] mb-2">Kode Promo</p>
            <div className="flex items-center justify-between px-4 py-2 rounded-xl border border-[#E5E4DE] bg-[#FAF9F6]">
              <span className="font-display text-xl font-bold text-[#C22D15]">{promo.code}</span>
              <button
                type="button"
                onClick={() => {
                  navigator.clipboard?.writeText(promo.code).catch(() => {});
                  showToast(`Kode ${promo.code} disalin!`);
                }}
                className="min-h-[44px] px-3 text-xs font-bold text-[#161616] hover:text-[#C22D15]"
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
                  <Check className="w-4 h-4 text-[#D9381E] mt-0.5 shrink-0" aria-hidden="true" />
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
