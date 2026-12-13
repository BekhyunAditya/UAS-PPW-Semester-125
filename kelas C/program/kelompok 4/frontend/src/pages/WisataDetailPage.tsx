import React, { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  ArrowLeft,
  Heart,
  Share2,
  MapPin,
  Star,
  Clock,
  Ticket,
  Check,
  Users,
} from 'lucide-react';
import { useApp } from '../context/AppContext';
import { formatIDR, getDefaultDateOffset } from '../utils/format';

export const WisataDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const { wisataList, reviews, isFavorite, toggleFavorite, setBookingDraft, isLoading, showToast } = useApp();

  const wisata = wisataList.find((w) => w.id === id);
  const [visitDate, setVisitDate] = useState(() => getDefaultDateOffset(1));
  const [guests, setGuests] = useState(2);

  if (!wisata) {
    if (isLoading) {
      return (
        <div className="min-h-[60dvh] flex items-center justify-center px-4 pb-24 md:pb-12">
          <p className="text-sm font-semibold text-[#525252]">Memuat detail destinasi wisata...</p>
        </div>
      );
    }
    return (
      <div className="min-h-[60dvh] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-2xl font-bold text-[#171717]">Destinasi wisata tidak ditemukan</h1>
        <Link to="/search?type=wisata" className="px-5 min-h-[44px] inline-flex items-center rounded-xl bg-[#171717] text-white text-sm font-semibold">
          Lihat Wisata Lainnya
        </Link>
      </div>
    );
  }

  const wisataReviews = reviews.filter((r) => r.itemId === wisata.id);
  const favorited = isFavorite('wisata', wisata.id);

  const handleBookTicket = () => {
    setBookingDraft({
      itemType: 'wisata',
      itemId: wisata.id,
      checkIn: visitDate,
      checkOut: visitDate,
      guests,
      notes: '',
    });
    navigate(`/reserve/wisata/${wisata.id}`);
  };

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pb-24 md:pb-16">
      <div className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-8">
        <div className="flex items-center justify-between gap-4">
          <button
            type="button"
            onClick={() => navigate(-1)}
            className="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[#161616] hover:text-[#C22D15]"
          >
            <ArrowLeft className="w-4 h-4" aria-hidden="true" />
            Kembali
          </button>

          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={() => {
                navigator.clipboard?.writeText(window.location.href).catch(() => {});
                showToast('Tautan destinasi disalin!');
              }}
              className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl bg-white border border-[#949490] text-xs font-semibold hover:border-[#161616]"
            >
              <Share2 className="w-4 h-4" aria-hidden="true" />
              Bagikan
            </button>
            <button
              type="button"
              onClick={() => toggleFavorite('wisata', wisata.id, wisata.name)}
              className={`inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border text-xs font-semibold ${
                favorited
                  ? 'bg-[#FDF0EC] border-[#C22D15] text-[#C22D15]'
                  : 'bg-white border-[#949490] text-[#161616] hover:border-[#161616]'
              }`}
            >
              <Heart className={`w-4 h-4 ${favorited ? 'fill-[#C22D15]' : ''}`} aria-hidden="true" />
              {favorited ? 'Tersimpan' : 'Simpan'}
            </button>
          </div>
        </div>

        <div className="rounded-3xl overflow-hidden aspect-[16/8] bg-[#E5E4DE] shadow-editorial hero-stagger">
          <img
            src={wisata.image}
            alt={wisata.name}
            width={1120}
            height={560}
            fetchPriority="high"
            className="w-full h-full object-cover"
          />
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <div className="lg:col-span-7 space-y-6">
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-8 space-y-5">
              <div className="flex items-center gap-3">
                <span className="px-3 py-1 rounded-full bg-[#EDF6FE] text-[11px] font-bold uppercase tracking-wider text-[#161616]">
                  Destinasi Wisata
                </span>
                <span className="inline-flex items-center gap-1 text-xs font-semibold">
                  <Star className="w-4 h-4 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                  {wisata.rating > 0 ? wisata.rating.toFixed(1) : 'Baru'} ({wisata.reviewCount.toLocaleString('id-ID')} ulasan)
                </span>
              </div>

              <div>
                <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#161616]">
                  {wisata.name}
                </h1>
                <p className="inline-flex items-center gap-1.5 text-sm text-[#525252] mt-2">
                  <MapPin className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                  {wisata.location}
                </p>
              </div>

              <div className="pt-4 border-t border-[#E5E4DE]">
                <h2 className="font-display text-xl font-bold text-[#161616] mb-2">
                  Tentang Destinasi
                </h2>
                <p className="text-sm sm:text-base text-[#525252] leading-relaxed">
                  {wisata.description}
                </p>
              </div>

              <div className="pt-4 border-t border-[#E5E4DE] space-y-3">
                <h2 className="font-display text-xl font-bold text-[#161616]">
                  Informasi Kunjungan
                </h2>
                <ul className="space-y-2.5 text-sm text-[#525252]">
                  <li className="flex items-center gap-2.5">
                    <Clock className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                    <span>
                      Jam buka: <strong className="text-[#161616]">{wisata.openHours}</strong>
                    </span>
                  </li>
                  <li className="flex items-center gap-2.5">
                    <Ticket className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                    <span>
                      Tiket masuk:{' '}
                      <strong className="text-[#161616]">
                        {formatIDR(wisata.ticketPrice)}/orang
                      </strong>
                    </span>
                  </li>
                </ul>
                <div className="pt-2 flex flex-wrap gap-2">
                  {wisata.facilities.map((f) => (
                    <span
                      key={f}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] text-xs font-medium text-[#161616]"
                    >
                      <Check className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
                      {f}
                    </span>
                  ))}
                </div>
              </div>
            </div>

            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-8 space-y-4">
              <div className="flex items-center justify-between gap-3">
                <h2 className="font-display text-xl font-bold text-[#161616]">Ulasan Pengunjung</h2>
                <Link
                  to={`/review/wisata/${wisata.id}`}
                  className="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#C22D15] hover:underline"
                >
                  Tulis Ulasan
                </Link>
              </div>
              {wisataReviews.length === 0 ? (
                <p className="text-sm text-[#525252]">Belum ada ulasan untuk destinasi ini.</p>
              ) : (
                wisataReviews.map((rev) => (
                  <div key={rev.id} className="p-4 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE]">
                    <div className="flex items-center justify-between mb-1.5">
                      <span className="text-sm font-bold text-[#161616]">{rev.userName}</span>
                      <span className="inline-flex items-center gap-1 text-xs font-bold">
                        <Star className="w-3.5 h-3.5 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                        {rev.rating}.0
                      </span>
                    </div>
                    <p className="text-sm text-[#525252]">{rev.comment}</p>
                  </div>
                ))
              )}
            </div>
          </div>

          <aside className="lg:col-span-5 lg:sticky lg:top-24">
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-7 shadow-editorial space-y-5">
              <div className="pb-4 border-b border-[#E5E4DE]">
                <p className="text-xs text-[#525252]">Harga Tiket Masuk</p>
                <p className="font-display text-3xl font-bold text-[#161616]">
                  {formatIDR(wisata.ticketPrice)}
                  <span className="font-sans text-sm font-normal text-[#525252]"> / orang</span>
                </p>
              </div>

              <label className="block px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] cursor-pointer">
                <span className="block text-[10px] font-bold uppercase tracking-wider text-[#525252]">
                  TANGGAL KUNJUNGAN
                </span>
                <input
                  type="date"
                  value={visitDate}
                  min={getDefaultDateOffset(0)}
                  onChange={(e) => setVisitDate(e.target.value)}
                  className="w-full bg-transparent text-sm font-semibold text-[#161616] mt-0.5"
                />
              </label>

              <div className="px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] flex items-center justify-between">
                <div className="flex items-center gap-2 text-sm font-medium text-[#161616]">
                  <Users className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                  <span>Jumlah Pengunjung</span>
                </div>
                <div className="flex items-center gap-2.5">
                  <button
                    type="button"
                    aria-label="Kurangi jumlah pengunjung"
                    onClick={() => setGuests((g) => Math.max(1, g - 1))}
                    className="w-11 h-11 rounded-lg border border-[#949490] bg-white font-bold hover:border-[#161616]"
                  >
                    -
                  </button>
                  <span className="text-sm font-bold w-6 text-center">{guests}</span>
                  <button
                    type="button"
                    aria-label="Tambah jumlah pengunjung"
                    onClick={() => setGuests((g) => Math.min(20, g + 1))}
                    className="w-11 h-11 rounded-lg border border-[#949490] bg-white font-bold hover:border-[#161616]"
                  >
                    +
                  </button>
                </div>
              </div>

              <div className="flex items-center justify-between text-sm pt-1">
                <span className="text-[#525252]">Estimasi Subtotal ({guests} tiket)</span>
                <span className="font-bold text-[#161616]">
                  {formatIDR(wisata.ticketPrice * guests)}
                </span>
              </div>

              <button
                type="button"
                onClick={handleBookTicket}
                className="w-full py-4 rounded-xl bg-[#161616] hover:bg-[#2c2c2c] active:scale-[0.99] text-white font-semibold text-sm transition-all"
              >
                Pesan Tiket Wisata
              </button>
            </div>
          </aside>
        </div>
      </div>
    </div>
  );
};
