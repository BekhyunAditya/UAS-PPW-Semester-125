import React from 'react';
import { Link } from 'react-router-dom';
import { Heart } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { StayCard } from '../components/StayCard';

export const FavoritesPage: React.FC = () => {
  const { villas, wisataList, favorites, isLoading, error, refreshData } = useApp();

  const savedVillas = villas.filter((v) => favorites.includes(`villa:${v.id}`));
  const savedWisata = wisataList.filter((w) => favorites.includes(`wisata:${w.id}`));
  const totalCount = savedVillas.length + savedWisata.length;

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
          <div>
            <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#161616]">
              Villa dan wisata tersimpan
            </h1>
          </div>
          <span className="text-xs font-semibold text-[#525252]">
            {totalCount} tempat tersimpan
          </span>
        </div>

        {isLoading && villas.length === 0 && wisataList.length === 0 ? (
          <div className="bg-white border border-[#E5E4DE] rounded-2xl p-6 sm:p-10 text-center">
            <p className="text-sm font-semibold text-[#525252]">Memuat daftar favorit...</p>
          </div>
        ) : error && villas.length === 0 && wisataList.length === 0 ? (
          <div className="bg-[#FDF0EC] border border-[#D9381E]/40 rounded-2xl p-6 sm:p-10 text-center space-y-3">
            <p className="text-sm font-medium text-[#9E2A2B]">Gagal memuat favorit: {error}</p>
            <button
              type="button"
              onClick={() => refreshData()}
              className="px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-sm font-semibold"
            >
              Muat Ulang
            </button>
          </div>
        ) : totalCount === 0 ? (
          <div className="bg-white border border-[#E5E4DE] rounded-2xl p-6 sm:p-10 text-center space-y-3">
            <Heart className="w-10 h-10 text-[#D9381E] mx-auto" aria-hidden="true" />
            <h2 className="font-display text-2xl font-bold text-[#161616]">
              Belum ada tempat favorit
            </h2>
            <p className="text-sm text-[#525252]">
              Ketuk ikon hati pada villa atau destinasi wisata untuk menyimpannya di sini.
            </p>
            <Link
              to="/search"
              className="inline-flex items-center mt-2 px-6 min-h-[44px] rounded-xl bg-[#161616] text-white text-sm font-semibold"
            >
              Cari Villa &amp; Wisata
            </Link>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {savedVillas.map((v) => (
              <StayCard
                key={`villa-${v.id}`}
                id={v.id}
                type="villa"
                name={v.name}
                location={v.location}
                price={v.pricePerNight}
                priceUnit="/malam"
                rating={v.rating}
                image={v.image}
              />
            ))}
            {savedWisata.map((w) => (
              <StayCard
                key={`wisata-${w.id}`}
                id={w.id}
                type="wisata"
                name={w.name}
                location={w.location}
                price={w.ticketPrice}
                priceUnit="/orang"
                rating={w.rating}
                image={w.image}
              />
            ))}
          </div>
        )}
      </div>
    </div>
  );
};
