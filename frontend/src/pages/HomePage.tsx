import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
  MapPin,
  Calendar,
  Users,
  Search,
  CheckCircle2,
  CreditCard,
  Headphones,
  ArrowRight,
  Clock,
  Star,
  Heart,
} from 'lucide-react';
import { useApp } from '../context/AppContext';
import { StayCard } from '../components/StayCard';
import { Reveal } from '../components/Reveal';
import { formatIDR, getDefaultDateOffset } from '../utils/format';

export const HomePage: React.FC = () => {
  const { villas, wisataList, promos, reviews, isLoading, error, refreshData, claimVoucher, isFavorite, toggleFavorite } = useApp();
  const navigate = useNavigate();

  const [query, setQuery] = useState('');
  const [checkIn, setCheckIn] = useState(getDefaultDateOffset(1));
  const [checkOut, setCheckOut] = useState(getDefaultDateOffset(2));
  const [guests, setGuests] = useState(2);

  const featuredVillas = villas.slice(0, 3);
  const featuredWisata = wisataList.slice(0, 3);
  const primaryPromo = promos.find((p) => p.code === 'SINGGAH25') || promos[0];
  const secondaryPromo = promos.find((p) => p.code === 'WEEKEND10') || promos[1];
  const visibleReviews = reviews.slice(0, 3);
  const primaryVilla = villas[0];
  const primaryWisata = wisataList[0];

  const resolveReviewedItem = (itemType: 'villa' | 'wisata', itemId: string) => {
    if (itemType === 'villa') {
      const match = villas.find((v) => v.id === itemId);
      return match ? { name: match.name, to: `/villa/${match.id}` } : null;
    }
    const match = wisataList.find((w) => w.id === itemId);
    return match ? { name: match.name, to: `/wisata/${match.id}` } : null;
  };

  const handleSearchSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const params = new URLSearchParams();
    if (query.trim()) params.set('q', query.trim());
    if (checkIn) params.set('checkIn', checkIn);
    if (checkOut) params.set('checkOut', checkOut);
    params.set('guests', String(guests));
    navigate(`/search?${params.toString()}`);
  };

  return (
    <div className="overflow-x-hidden">
      <section className="relative bg-white pt-8 pb-12 sm:pt-14 sm:pb-20 border-b border-[#E5E4DE]">
        <div
          className="hidden sm:block absolute -top-10 -right-14 w-56 h-56 rounded-full border-[28px] border-[#F5D45F]/75 pointer-events-none"
          aria-hidden="true"
        />
        <div
          className="hidden sm:block absolute bottom-12 -left-10 w-24 h-24 rounded-2xl bg-[#A8D9FB]/75 pointer-events-none"
          aria-hidden="true"
        />

        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div className="lg:col-span-8 max-w-3xl">
              <h1
                className="font-display text-4xl sm:text-5xl lg:text-6xl font-bold text-[#171717] leading-[1.08] hero-stagger"
                style={{ animationDelay: '100ms' }}
              >
                Temukan Penginapan,{' '}
                <span className="text-[#C22D15]">Ciptakan Ceritamu.</span>
              </h1>
              <p
                className="mt-4 text-base sm:text-lg text-[#525252] max-w-xl leading-relaxed hero-stagger"
                style={{ animationDelay: '180ms' }}
              >
                Pesan villa dan tiket wisata di Indonesia langsung dari satu halaman, lengkap dengan jadwal ketersediaan.
              </p>
            </div>

            {(primaryVilla || primaryWisata) && (
              <div className="hidden lg:flex lg:col-span-4 items-center justify-end gap-4 relative">
                {primaryVilla && (
                  <Link
                    to={`/villa/${primaryVilla.id}`}
                    className="w-36 h-48 rounded-2xl overflow-hidden border border-[#DDDDDD] shadow-editorial group"
                  >
                    <img
                      src={primaryVilla.image}
                      alt={primaryVilla.name}
                      width={144}
                      height={192}
                      fetchPriority="high"
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    />
                  </Link>
                )}
                {primaryWisata && (
                  <Link
                    to={`/wisata/${primaryWisata.id}`}
                    className="w-36 h-48 rounded-2xl overflow-hidden border border-[#DDDDDD] shadow-editorial mt-10 group"
                  >
                    <img
                      src={primaryWisata.image}
                      alt={primaryWisata.name}
                      width={144}
                      height={192}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    />
                  </Link>
                )}
              </div>
            )}
          </div>

          <form
            onSubmit={handleSearchSubmit}
            className="mt-8 sm:mt-10 bg-white border border-[#DDDDDD] rounded-2xl p-4 sm:p-5 shadow-editorial hero-stagger"
            style={{ animationDelay: '260ms' }}
          >
            <div className="flex items-center justify-between pb-3 mb-3 border-b border-[#DDDDDD]">
              <p className="text-xs font-bold text-[#171717]">
                Cari penginapan atau destinasi wisata
              </p>
              <span className="hidden sm:inline text-xs font-medium text-[#525252]">
                Pilih tanggal untuk cek ketersediaan
              </span>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-stretch">
              <label htmlFor="home-search-q" className="lg:col-span-4 flex flex-col justify-center px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white transition-colors">
                <span className="text-[11px] font-bold uppercase tracking-wider text-[#525252]">
                  TUJUAN ATAU NAMA VILLA
                </span>
                <div className="flex items-center gap-2 mt-1">
                  <MapPin className="w-4 h-4 text-[#D9381E] shrink-0" aria-hidden="true" />
                  <input
                    id="home-search-q"
                    type="text"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    placeholder="Cari villa atau tempat wisata..."
                    className="w-full min-w-0 bg-transparent text-sm font-medium text-[#171717] placeholder:text-[#595959]"
                  />
                </div>
              </label>

              <label htmlFor="home-search-ci" className="lg:col-span-2 flex flex-col justify-center px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white transition-colors">
                <span className="text-[11px] font-bold uppercase tracking-wider text-[#525252]">
                  CHECK-IN
                </span>
                <div className="flex items-center gap-2 mt-1">
                  <Calendar className="w-4 h-4 text-[#525252] shrink-0" aria-hidden="true" />
                  <input
                    id="home-search-ci"
                    type="date"
                    value={checkIn}
                    min={getDefaultDateOffset(0)}
                    onChange={(e) => {
                      const nextIn = e.target.value;
                      setCheckIn(nextIn);
                      if (nextIn && (!checkOut || checkOut <= nextIn)) {
                        const d = new Date(nextIn + 'T00:00:00');
                        d.setDate(d.getDate() + 1);
                        setCheckOut(
                          `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(
                            d.getDate()
                          ).padStart(2, '0')}`
                        );
                      }
                    }}
                    className="w-full min-w-0 bg-transparent text-sm font-medium text-[#171717]"
                  />
                </div>
              </label>

              <label htmlFor="home-search-co" className="lg:col-span-2 flex flex-col justify-center px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white transition-colors">
                <span className="text-[11px] font-bold uppercase tracking-wider text-[#525252]">
                  CHECK-OUT
                </span>
                <div className="flex items-center gap-2 mt-1">
                  <Calendar className="w-4 h-4 text-[#525252] shrink-0" aria-hidden="true" />
                  <input
                    id="home-search-co"
                    type="date"
                    value={checkOut}
                    min={checkIn || getDefaultDateOffset(1)}
                    onChange={(e) => setCheckOut(e.target.value)}
                    className="w-full min-w-0 bg-transparent text-sm font-medium text-[#171717]"
                  />
                </div>
              </label>

              <label htmlFor="home-search-guests" className="lg:col-span-1 flex flex-col justify-center px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#171717] focus-within:bg-white transition-colors">
                <span className="text-[11px] font-bold uppercase tracking-wider text-[#525252]">
                  TAMU
                </span>
                <div className="flex items-center gap-1.5 mt-1">
                  <Users className="w-4 h-4 text-[#525252] shrink-0" aria-hidden="true" />
                  <select
                    id="home-search-guests"
                    value={guests}
                    onChange={(e) => setGuests(Number(e.target.value))}
                    className="w-full bg-transparent text-sm font-medium text-[#171717]"
                  >
                    {[1, 2, 3, 4, 5, 6].map((n) => (
                      <option key={n} value={n}>
                        {n}
                      </option>
                    ))}
                  </select>
                </div>
              </label>

              <div className="lg:col-span-3 flex">
                <button
                  type="submit"
                  className="w-full min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-3.5 rounded-xl bg-[#D9381E] hover:bg-[#B82D16] active:scale-[0.98] text-white font-semibold text-sm whitespace-nowrap shadow-sm transition-all"
                >
                  <Search className="w-4 h-4 shrink-0" aria-hidden="true" />
                  <span>Cari Penginapan</span>
                </button>
              </div>
            </div>
          </form>

          <div
            className="mt-5 flex flex-wrap items-center gap-x-8 gap-y-2 text-xs text-[#525252] hero-stagger"
            style={{ animationDelay: '340ms' }}
          >
            <span className="inline-flex items-center gap-1.5">
              <CheckCircle2 className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
              Rincian biaya tampil sebelum bayar
            </span>
            <span className="inline-flex items-center gap-1.5">
              <CreditCard className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
              Pembayaran terhubung ke Midtrans
            </span>
            <span className="inline-flex items-center gap-1.5">
              <Headphones className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
              Riwayat dan status pesanan di akunmu
            </span>
          </div>
          {error && (
            <div className="mt-6 p-4 rounded-xl bg-[#FDF0EC] border border-[#D9381E]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <p className="text-xs font-medium text-[#9E2A2B]">Gagal terhubung ke server: {error}</p>
              <button
                type="button"
                onClick={() => refreshData()}
                className="px-4 min-h-[44px] rounded-lg bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-semibold shrink-0"
              >
                Muat Ulang
              </button>
            </div>
          )}
          {isLoading && villas.length === 0 && (
            <p className="mt-6 text-xs font-semibold text-[#525252]">Memuat katalog villa dan wisata terbaru...</p>
          )}
        </div>
      </section>

      {promos.length > 0 && (
        <section className="py-10 sm:py-16 lg:py-20 bg-white">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <Reveal>
              <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6 sm:mb-8">
                <h2 className="font-display text-3xl sm:text-4xl font-bold text-[#171717]">
                  Promo yang sedang berlaku
                </h2>
                <Link
                  to="/promos"
                  className="inline-flex items-center min-h-[44px] -my-2 text-sm font-semibold text-[#171717] hover:text-[#C22D15] transition-colors"
                >
                  Lihat semua promo
                </Link>
              </div>
            </Reveal>

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
              {primaryPromo && (
                <Reveal delay={80} className={secondaryPromo ? 'lg:col-span-7' : 'lg:col-span-12'}>
                  <div className="relative h-full min-h-[240px] rounded-2xl bg-[#171717] text-white p-5 sm:p-8 overflow-hidden flex flex-col justify-between group shadow-editorial">
                    <div
                      className="hidden sm:block absolute -right-8 -top-8 w-44 h-44 rounded-full bg-[#D9381E] transition-transform duration-500 group-hover:scale-105"
                      aria-hidden="true"
                    />
                    <div
                      className="hidden sm:block absolute right-14 -bottom-10 w-28 h-28 rounded-xl bg-[#A8D9FB] rotate-12 transition-transform duration-500 group-hover:rotate-6"
                      aria-hidden="true"
                    />

                    <div className="relative z-10">
                      <span className="inline-block px-3 py-1 rounded-md border border-white/25 bg-white/5 text-[11px] font-bold uppercase tracking-widest text-white">
                        KODE: {primaryPromo.code}
                      </span>
                    </div>

                    <div className="relative z-10 max-w-md mt-6 sm:mt-8 space-y-3">
                      <h3 className="font-display text-2xl sm:text-3xl font-bold leading-tight">
                        {primaryPromo.title}
                      </h3>
                      <p className="text-sm text-white/85">
                        {primaryPromo.subtitle} &bull; Berlaku hingga {primaryPromo.validUntil}.
                      </p>
                      <div className="pt-2 flex flex-wrap items-center gap-3">
                        <button
                          type="button"
                          onClick={() => claimVoucher(primaryPromo.code)}
                          className="px-4 min-h-[44px] rounded-lg bg-[#D9381E] hover:bg-[#B82D16] text-white text-xs font-bold uppercase tracking-wider transition-colors"
                        >
                          Klaim Voucher
                        </button>
                        <Link
                          to={`/promos/${primaryPromo.id}`}
                          className="inline-flex items-center min-h-[44px] px-2 text-xs font-semibold text-white/90 hover:text-white underline underline-offset-4"
                        >
                          Syarat &amp; Ketentuan
                        </Link>
                      </div>
                    </div>
                  </div>
                </Reveal>
              )}

              {secondaryPromo && (
                <Reveal delay={160} className="lg:col-span-5">
                  <div className="relative h-full min-h-[240px] rounded-2xl bg-[#F5D45F] text-[#171717] p-5 sm:p-8 overflow-hidden flex flex-col justify-between group shadow-editorial">
                    <div className="flex items-start justify-between">
                      <span className="text-[11px] font-bold uppercase tracking-widest text-[#171717]/85">
                        {secondaryPromo.badgeLabel}
                      </span>
                      <div className="w-16 h-16 rounded-full border-2 border-[#171717] flex items-center justify-center font-display font-bold text-sm sm:text-base group-hover:scale-105 transition-transform">
                        {secondaryPromo.discountType === 'percent'
                          ? `${secondaryPromo.discountValue}%`
                          : `${Math.round(secondaryPromo.discountValue / 1000)}rb`}
                      </div>
                    </div>

                    <div className="mt-6 sm:mt-8 space-y-3">
                      <h3 className="font-display text-2xl sm:text-3xl font-bold leading-tight">
                        {secondaryPromo.title}
                      </h3>
                      <p className="text-sm text-[#161616]/85">
                        Gunakan kode <strong className="font-bold">{secondaryPromo.code}</strong> saat checkout.
                      </p>
                      <div className="pt-1 flex items-center gap-3">
                        <button
                          type="button"
                          onClick={() => claimVoucher(secondaryPromo.code)}
                          className="px-4 min-h-[44px] rounded-lg bg-[#161616] text-white text-xs font-bold uppercase tracking-wider hover:bg-[#2d2d2d] transition-colors"
                        >
                          Pakai Kode
                        </button>
                        <Link
                          to={`/promos/${secondaryPromo.id}`}
                          className="inline-flex items-center min-h-[44px] px-2 text-xs font-semibold text-[#161616] underline underline-offset-4"
                        >
                          Detail promo
                        </Link>
                      </div>
                    </div>
                  </div>
                </Reveal>
              )}
            </div>
          </div>
        </section>
      )}

      <section className="py-10 sm:py-16 lg:py-24 bg-[#F5F2EC] border-y border-[#DDDDDD]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <Reveal className="lg:col-span-4 space-y-4">
              <h2 className="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-[#171717] leading-[1.08]">
                Villa pilihan untuk menginap
              </h2>
              <p className="text-sm sm:text-base text-[#525252] leading-relaxed">
                Daftar villa yang siap dipesan, lengkap dengan jumlah kamar, kapasitas tamu, dan kalender ketersediaan.
              </p>
              <div className="pt-2">
                <Link
                  to="/search?type=villa"
                  className="inline-flex items-center gap-2 px-6 min-h-[44px] rounded-xl bg-[#171717] text-white text-sm font-semibold hover:bg-[#2c2c2c] active:scale-[0.98] transition-all shadow-sm"
                >
                  Lihat semua villa
                  <ArrowRight className="w-4 h-4 text-[#F5D45F]" aria-hidden="true" />
                </Link>
              </div>
            </Reveal>

            {featuredVillas.length === 0 && !isLoading ? (
              <div className="lg:col-span-8 bg-white border border-[#DDDDDD] rounded-2xl p-6 text-center">
                <p className="text-sm font-semibold text-[#525252]">Belum ada daftar villa yang tersedia.</p>
              </div>
            ) : (
              <div className="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 items-start">
                {featuredVillas.map((villa, idx) => (
                  <Reveal key={villa.id} delay={idx * 90}>
                    <StayCard
                      id={villa.id}
                      type="villa"
                      propertyType={villa.propertyType}
                      roomCount={villa.rooms?.length}
                      name={villa.name}
                      location={villa.location}
                      price={villa.pricePerNight}
                      priceUnit="/malam"
                      rating={villa.rating}
                      image={villa.image}
                      variant="editorial-portrait"
                      offsetClass={idx === 1 ? 'lg:mt-8' : ''}
                    />
                  </Reveal>
                ))}
              </div>
            )}
          </div>
        </div>
      </section>

      <section className="py-10 sm:py-16 lg:py-20 bg-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <Reveal>
            <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6 sm:mb-10">
              <h2 className="font-display text-3xl sm:text-4xl font-bold text-[#171717]">
                Destinasi wisata untuk melengkapi rencana perjalananmu
              </h2>
              <Link
                to="/search?type=wisata"
                className="inline-flex items-center min-h-[44px] -my-2 text-sm font-semibold text-[#171717] hover:text-[#C22D15] transition-colors shrink-0"
              >
                Lihat semua wisata
              </Link>
            </div>
          </Reveal>

          {featuredWisata.length === 0 && !isLoading ? (
            <div className="bg-[#FAF9F6] border border-[#DDDDDD] rounded-2xl p-6 text-center">
              <p className="text-sm font-semibold text-[#525252]">Belum ada destinasi wisata yang tersedia.</p>
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
              {featuredWisata.map((w, idx) => {
                const fav = isFavorite('wisata', w.id);
                return (
                  <Reveal key={w.id} delay={idx * 90}>
                    <article className="group relative rounded-2xl bg-[#FAF9F6] border border-[#DDDDDD] overflow-hidden hover:shadow-editorial-hover hover:-translate-y-1 transition-all duration-300">
                      <Link to={`/wisata/${w.id}`} className="block">
                        <div className="relative aspect-[16/10] overflow-hidden">
                          <img
                            src={w.image}
                            alt={w.name}
                            width={480}
                            height={300}
                            loading="lazy"
                            decoding="async"
                            className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                          />
                        </div>
                        <div className="p-5 space-y-3">
                          <div className="flex items-center justify-between text-xs text-[#525252]">
                            <span className="inline-flex items-center gap-1">
                              <MapPin className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
                              {w.location}
                            </span>
                            <span className="inline-flex items-center gap-1 font-semibold text-[#171717]">
                              <Star className="w-3.5 h-3.5 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                              {w.rating > 0 ? w.rating.toFixed(1) : 'Baru'}
                            </span>
                          </div>
                          <h3 className="font-display text-xl font-bold text-[#171717] group-hover:text-[#C22D15] transition-colors">
                            {w.name}
                          </h3>
                          <div className="pt-2 border-t border-[#DDDDDD] flex items-center justify-between text-sm">
                            <span className="font-bold text-[#171717]">
                              {formatIDR(w.ticketPrice)}
                              <span className="text-xs font-normal text-[#525252]">/orang</span>
                            </span>
                            <span className="inline-flex items-center gap-1 text-xs text-[#525252]">
                              <Clock className="w-3.5 h-3.5" aria-hidden="true" />
                              {w.openHours}
                            </span>
                          </div>
                        </div>
                      </Link>
                      <button
                        type="button"
                        onClick={() => toggleFavorite('wisata', w.id, w.name)}
                        aria-label={fav ? `Hapus ${w.name} dari favorit` : `Simpan ${w.name} ke favorit`}
                        className="absolute top-3 right-3 z-10 w-11 h-11 rounded-full bg-white flex items-center justify-center shadow-sm hover:scale-105 active:scale-95 transition-transform"
                      >
                        <Heart
                          className={`w-4 h-4 ${
                            fav ? 'fill-[#D9381E] text-[#D9381E]' : 'text-[#171717]'
                          }`}
                          aria-hidden="true"
                        />
                      </button>
                    </article>
                  </Reveal>
                );
              })}
            </div>
          )}
        </div>
      </section>

      {visibleReviews.length > 0 && (
        <section className="py-10 sm:py-16 bg-[#F5F2EC] border-t border-[#DDDDDD]">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <Reveal>
              {visibleReviews.length === 1 ? (
                (() => {
                  const singleReview = visibleReviews[0];
                  const reviewedTarget = resolveReviewedItem(
                    singleReview.itemType,
                    singleReview.itemId
                  );
                  return (
                    <div className="bg-white border border-[#DDDDDD] rounded-2xl p-6 sm:p-8 lg:p-10 shadow-editorial grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                      <div className="lg:col-span-8 space-y-4">
                        <span className="inline-block px-3 py-1 rounded-md bg-[#F5D45F] text-[#171717] text-xs font-bold">
                          Ulasan Tamu
                        </span>
                        <blockquote className="font-display text-xl sm:text-2xl lg:text-[28px] font-bold text-[#171717] leading-snug">
                          {`\u201C${singleReview.comment}\u201D`}
                        </blockquote>
                      </div>

                      <div className="lg:col-span-4 lg:border-l lg:border-[#E5E4DE] lg:pl-8 space-y-4">
                        <div className="flex items-center gap-3">
                          <div className="w-11 h-11 rounded-full bg-[#171717] text-white flex items-center justify-center font-display font-bold text-sm shrink-0">
                            {singleReview.userInitials}
                          </div>
                          <div className="min-w-0">
                            <p className="text-sm font-bold text-[#171717] truncate">
                              {singleReview.userName}
                            </p>
                            <p className="text-xs text-[#525252]">{singleReview.date}</p>
                          </div>
                        </div>

                        <div className="flex items-center gap-1.5">
                          {Array.from({ length: 5 }).map((_, i) => (
                            <Star
                              key={i}
                              aria-hidden="true"
                              className={`w-4 h-4 ${
                                i < Math.round(singleReview.rating)
                                  ? 'fill-[#F5D45F] text-[#F5D45F]'
                                  : 'text-[#DDDDDD]'
                              }`}
                            />
                          ))}
                          <span className="text-xs font-bold text-[#171717] ml-1">
                            {singleReview.rating.toFixed(1)} / 5
                          </span>
                        </div>

                        {reviewedTarget && (
                          <div className="pt-2 border-t border-[#E5E4DE]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-[#525252]">
                              Mengulas
                            </p>
                            <Link
                              to={reviewedTarget.to}
                              className="inline-block mt-0.5 text-sm font-bold text-[#C22D15] hover:underline"
                            >
                              {reviewedTarget.name}
                            </Link>
                          </div>
                        )}
                      </div>
                    </div>
                  );
                })()
              ) : (
                <div className="space-y-6">
                  <div className="flex items-center justify-between">
                    <h2 className="font-display text-2xl sm:text-3xl font-bold text-[#171717]">
                      Ulasan Tamu
                    </h2>
                  </div>
                  <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    {visibleReviews.map((rev) => {
                      const reviewedTarget = resolveReviewedItem(rev.itemType, rev.itemId);
                      return (
                        <div
                          key={rev.id}
                          className="bg-white border border-[#DDDDDD] rounded-2xl p-6 flex flex-col justify-between gap-4 shadow-sm"
                        >
                          <div className="space-y-3">
                            <div className="flex items-center justify-between gap-2">
                              <div className="flex items-center gap-1">
                                {Array.from({ length: 5 }).map((_, i) => (
                                  <Star
                                    key={i}
                                    aria-hidden="true"
                                    className={`w-3.5 h-3.5 ${
                                      i < Math.round(rev.rating)
                                        ? 'fill-[#F5D45F] text-[#F5D45F]'
                                        : 'text-[#DDDDDD]'
                                    }`}
                                  />
                                ))}
                              </div>
                              <span className="text-xs font-semibold text-[#525252]">
                                {rev.rating.toFixed(1)} / 5
                              </span>
                            </div>
                            <blockquote className="font-display text-lg font-bold text-[#171717] leading-snug">
                              {`\u201C${rev.comment}\u201D`}
                            </blockquote>
                          </div>

                          <div className="pt-3 border-t border-[#E5E4DE] flex items-center justify-between gap-3">
                            <div className="flex items-center gap-2.5 min-w-0">
                              <div className="w-9 h-9 rounded-full bg-[#171717] text-white flex items-center justify-center font-display font-bold text-xs shrink-0">
                                {rev.userInitials}
                              </div>
                              <div className="min-w-0">
                                <p className="text-xs font-bold text-[#171717] truncate">
                                  {rev.userName}
                                </p>
                                <p className="text-[11px] text-[#525252]">{rev.date}</p>
                              </div>
                            </div>
                            {reviewedTarget && (
                              <Link
                                to={reviewedTarget.to}
                                className="text-xs font-bold text-[#C22D15] hover:underline shrink-0"
                              >
                                {reviewedTarget.name}
                              </Link>
                            )}
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>
              )}
            </Reveal>
          </div>
        </section>
      )}
    </div>
  );
};
