import React from 'react';
import { useNavigate } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';
import { useApp } from '../context/AppContext';

export const VouchersPage: React.FC = () => {
  const { promos, claimedVouchers, setSelectedPromoCode, bookingDraft, isLoading, error, refreshData, showToast } = useApp();
  const navigate = useNavigate();

  const myPromos = promos.filter(
    (p) => claimedVouchers.includes(p.code) && p.status === 'Aktif'
  );

  const handleUse = (code: string) => {
    setSelectedPromoCode(code);
    showToast(`Voucher ${code} dipilih!`);
    if (bookingDraft) navigate('/checkout');
    else navigate('/search');
  };

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-3xl mx-auto px-4 sm:px-6 space-y-6">
        <button
          type="button"
          onClick={() => navigate(-1)}
          className="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[#161616] hover:text-[#C22D15]"
        >
          <ArrowLeft className="w-4 h-4" aria-hidden="true" />
          Kembali
        </button>

        <div>
          <h1 className="font-display text-3xl font-bold text-[#161616]">Voucher Saya</h1>
          <p className="text-sm text-[#525252] mt-1">Voucher yang kamu miliki siap dipakai saat checkout.</p>
        </div>

        <div className="space-y-4">
          {isLoading && promos.length === 0 ? (
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-8 text-center">
              <p className="text-sm font-semibold text-[#525252]">Memuat voucher tersimpan...</p>
            </div>
          ) : error && promos.length === 0 ? (
            <div className="bg-[#FDF0EC] border border-[#D9381E]/40 rounded-2xl p-6 text-center space-y-3">
              <p className="text-sm font-medium text-[#9E2A2B]">Gagal memuat voucher: {error}</p>
              <button
                type="button"
                onClick={() => refreshData()}
                className="px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-semibold"
              >
                Muat Ulang
              </button>
            </div>
          ) : myPromos.length === 0 ? (
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-6 sm:p-10 text-center space-y-3">
              <h2 className="font-display text-xl font-bold text-[#171717]">Belum ada voucher tersimpan</h2>
              <p className="text-sm text-[#525252]">Klaim kode promo aktif terlebih dahulu untuk memakainya saat checkout.</p>
              <button
                type="button"
                onClick={() => navigate('/promos')}
                className="px-5 min-h-[44px] rounded-xl bg-[#171717] text-white text-xs font-semibold"
              >
                Lihat Promo Aktif
              </button>
            </div>
          ) : (
            myPromos.map((voucher) => (
              <div
                key={voucher.id}
                className="bg-white border border-[#E5E4DE] rounded-2xl overflow-hidden flex flex-col sm:flex-row shadow-sm"
              >
                <div className="sm:w-32 bg-[#F4F2EC] flex flex-col items-center justify-center p-5 border-b sm:border-b-0 sm:border-r border-dashed border-[#E5E4DE]">
                  <span className="font-display text-3xl font-bold text-[#C22D15]">%</span>
                  <span className="text-[10px] font-bold uppercase tracking-widest text-[#161616] mt-1">
                    VOUCHER
                  </span>
                </div>
                <div className="p-5 flex-1 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div className="space-y-1">
                    <h2 className="font-display text-xl font-bold text-[#161616]">{voucher.code}</h2>
                    <p className="text-sm text-[#525252]">{voucher.subtitle}</p>
                    <p className="text-xs text-[#525252]">Berlaku: {voucher.validUntil}</p>
                  </div>
                  <button
                    type="button"
                    onClick={() => handleUse(voucher.code)}
                    className="px-5 min-h-[44px] rounded-xl bg-[#161616] hover:bg-[#D9381E] text-white text-xs font-bold transition-colors"
                  >
                    Gunakan
                  </button>
                </div>
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  );
};
