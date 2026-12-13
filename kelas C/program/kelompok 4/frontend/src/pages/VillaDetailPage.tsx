import React, { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  ArrowLeft,
  Heart,
  Share2,
  MapPin,
  Star,
  Wifi,
  BedDouble,
  Wind,
  Car,
  Check,
  CalendarDays,
  Users,
} from 'lucide-react';
import { useApp } from '../context/AppContext';
import { AvailabilityCalendar } from '../components/AvailabilityCalendar';
import { formatIDR, getDefaultDateOffset } from '../utils/format';

export const VillaDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const {
    villas,
    reviews,
    isFavorite,
    toggleFavorite,
    setBookingDraft,
    isLoading,
    showToast,
  } = useApp();

  const villa = villas.find((v) => v.id === id);
  const [activePhoto, setActivePhoto] = useState(villa?.image || '/images/villa-sunset.jpg');
  const [selectedRoomId, setSelectedRoomId] = useState<number | undefined>(
    villa?.defaultRoomId || villa?.rooms?.[0]?.id
  );
  const [checkIn, setCheckIn] = useState(getDefaultDateOffset(1));
  const [checkOut, setCheckOut] = useState(getDefaultDateOffset(3));
  const [guests, setGuests] = useState(2);

  React.useEffect(() => {
    if (villa?.image) {
      setActivePhoto(villa.image);
    }
    setSelectedRoomId(villa?.defaultRoomId || villa?.rooms?.[0]?.id);
  }, [villa?.id, villa?.image, villa?.defaultRoomId]);

  if (!villa) {
    if (isLoading) {
      return (
        <div className="min-h-[60dvh] flex items-center justify-center px-4 pb-24 md:pb-12">
          <p className="text-sm font-semibold text-[#525252]">Memuat detail villa...</p>
        </div>
      );
    }
    return (
      <div className="min-h-[60dvh] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-2xl font-bold text-[#171717]">Villa tidak ditemukan</h1>
        <p className="text-sm text-[#525252]">Properti yang kamu cari belum tersedia atau sudah dinonaktifkan.</p>
        <Link to="/search?type=villa" className="px-5 min-h-[44px] inline-flex items-center rounded-xl bg-[#171717] text-white text-sm font-semibold">
          Lihat Villa Lainnya
        </Link>
      </div>
    );
  }

  const villaReviews = reviews.filter((r) => r.itemId === villa.id);
  const favorited = isFavorite('villa', villa.id);
  const selectedRoom =
    villa.rooms?.find((r) => r.id === selectedRoomId) || villa.rooms?.[0];
  const activePrice = selectedRoom?.price || villa.pricePerNight;
  const activeMaxGuests = selectedRoom?.capacity || villa.maxGuests;
  const isHotel = villa.propertyType === 'hotel';

  const handleShare = () => {
    if (navigator.clipboard) {
      navigator.clipboard.writeText(window.location.href).catch(() => {});
    }
    showToast('Tautan properti berhasil disalin!');
  };

  const handleReserve = () => {
    if (!checkOut || checkOut <= checkIn) {
      showToast('Tanggal check-out harus minimal 1 hari setelah check-in.', 'error');
      return;
    }
    setBookingDraft({
      itemType: 'villa',
      itemId: villa.id,
      roomId: selectedRoom?.id || villa.defaultRoomId,
      checkIn,
      checkOut,
      guests,
      notes: '',
    });
    navigate(`/reserve/villa/${villa.id}`);
  };

  const getFacilityIcon = (label: string) => {
    const lower = label.toLowerCase();
    if (lower.includes('wi-fi') || lower.includes('wifi')) return <Wifi className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />;
    if (lower.includes('kamar')) return <BedDouble className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />;
    if (lower.includes('ac') || lower.includes('perapian')) return <Wind className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />;
    if (lower.includes('parkir')) return <Car className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />;
    return <Check className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />;
  };

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pb-24 md:pb-16">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-8">
        <div className="flex items-center justify-between gap-4">
          <button
            type="button"
            onClick={() => navigate(-1)}
            className="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[#161616] hover:text-[#C22D15] transition-colors"
          >
            <ArrowLeft className="w-4 h-4" aria-hidden="true" />
            Kembali
          </button>

          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={handleShare}
              className="inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl bg-white border border-[#949490] text-xs font-semibold text-[#161616] hover:border-[#161616] transition-colors"
            >
              <Share2 className="w-4 h-4" aria-hidden="true" />
              Bagikan
            </button>
            <button
              type="button"
              onClick={() => toggleFavorite('villa', villa.id, villa.name)}
              className={`inline-flex items-center gap-1.5 px-3.5 min-h-[44px] rounded-xl border text-xs font-semibold transition-colors ${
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

        <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 hero-stagger">
          <div className="lg:col-span-9 rounded-3xl overflow-hidden bg-[#E5E4DE] aspect-[16/10] shadow-editorial">
            <img
              src={activePhoto}
              alt={villa.name}
              width={900}
              height={560}
              fetchPriority="high"
              onError={(e) => {
                e.currentTarget.src = '/images/villa-sunset.jpg';
              }}
              className="w-full h-full object-cover transition-all duration-500"
            />
          </div>
          <div className="lg:col-span-3 grid grid-cols-3 lg:grid-cols-1 gap-3">
            {villa.gallery.map((img, i) => (
              <button
                key={`${img}-${i}`}
                type="button"
                aria-pressed={activePhoto === img}
                aria-label={`Pilih foto galeri ${i + 1}`}
                onClick={() => setActivePhoto(img)}
                className={`rounded-2xl overflow-hidden border-2 aspect-[16/10] lg:aspect-auto lg:h-full transition-all ${
                  activePhoto === img
                    ? 'border-[#D9381E] shadow-sm'
                    : 'border-transparent opacity-80 hover:opacity-100'
                }`}
              >
                <img
                  src={img}
                  alt={`${villa.name} galeri ${i + 1}`}
                  width={320}
                  height={200}
                  loading="lazy"
                  decoding="async"
                  onError={(e) => {
                    e.currentTarget.src = '/images/villa-sunset.jpg';
                  }}
                  className="w-full h-full object-cover"
                />
              </button>
            ))}
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <div className="lg:col-span-7 space-y-8">
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-8 space-y-5">
              <div className="flex flex-wrap items-center gap-3">
                <span className="px-3 py-1 rounded-full bg-[#F4F2EC] text-[11px] font-bold uppercase tracking-wider text-[#161616]">
                  {isHotel ? 'Hotel' : 'Villa'}
                </span>
                <span className="inline-flex items-center gap-1 text-xs font-semibold text-[#161616]">
                  <Star className="w-4 h-4 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                  {villa.rating > 0 ? villa.rating.toFixed(1) : 'Baru'}
                  <span className="text-[#525252] font-normal">
                    ({villa.reviewCount.toLocaleString('id-ID')} ulasan)
                  </span>
                </span>
              </div>

              <div>
                <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#161616]">
                  {villa.name}
                </h1>
                <p className="inline-flex items-center gap-1.5 text-sm text-[#525252] mt-2">
                  <MapPin className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                  {villa.location} &bull; Maks. {villa.maxGuests} Tamu &bull; {villa.bedrooms} Kamar Tidur
                </p>
              </div>

              <div className="pt-4 border-t border-[#E5E4DE]">
                <h2 className="font-display text-xl font-bold text-[#161616] mb-2">Deskripsi</h2>
                <p className="text-sm sm:text-base text-[#525252] leading-relaxed">
                  {villa.description}
                </p>
              </div>

              <div className="pt-4 border-t border-[#E5E4DE]">
                <h2 className="font-display text-xl font-bold text-[#161616] mb-3">Fasilitas</h2>
                <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                  {villa.facilities.map((fac) => (
                    <div
                      key={fac}
                      className="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] text-xs sm:text-sm font-medium text-[#161616]"
                    >
                      {getFacilityIcon(fac)}
                      <span>{fac}</span>
                    </div>
                  ))}
                </div>
              </div>
            </div>

            <div className="space-y-3" id="kalender">
              <div className="flex items-center justify-between">
                <h2 className="font-display text-2xl font-bold text-[#161616]">
                  Kalender ketersediaan
                </h2>
                <CalendarDays className="w-5 h-5 text-[#525252]" aria-hidden="true" />
              </div>
              <AvailabilityCalendar
                bookedDates={villa.bookedDates}
                checkIn={checkIn}
                checkOut={checkOut}
                onSelectRange={(ci, co) => {
                  setCheckIn(ci);
                  setCheckOut(co);
                }}
              />
            </div>

            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-8 space-y-5">
              <div className="flex items-center justify-between gap-4">
                <div>
                  <h2 className="font-display text-2xl font-bold text-[#161616]">
                    Ulasan Pengguna
                  </h2>
                  <p className="text-xs text-[#525252] mt-0.5 inline-flex items-center gap-1">
                    <Star className="w-3.5 h-3.5 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                    <span>
                      {villa.reviewCount > 0
                        ? `${villa.rating.toFixed(1)}/5 dari ${villa.reviewCount} ulasan tamu`
                        : 'Belum ada ulasan dari tamu'}
                    </span>
                  </p>
                </div>
                <Link
                  to={`/review/villa/${villa.id}`}
                  className="px-4 min-h-[44px] inline-flex items-center rounded-xl border border-[#949490] hover:border-[#161616] text-xs font-semibold text-[#161616] transition-colors shrink-0"
                >
                  Tulis Ulasan
                </Link>
              </div>

              <div className="space-y-4">
                {villaReviews.length === 0 ? (
                  <p className="text-sm text-[#525252]">Belum ada ulasan tertulis. Jadilah tamu pertama yang mengulas!</p>
                ) : (
                  villaReviews.map((rev) => (
                    <div
                      key={rev.id}
                      className="p-4 rounded-xl bg-[#FAF9F6] border border-[#E5E4DE] space-y-2"
                    >
                      <div className="flex items-center justify-between">
                        <div className="flex items-center gap-2.5">
                          <span className="w-8 h-8 rounded-full bg-[#161616] text-white text-xs font-bold flex items-center justify-center">
                            {rev.userInitials}
                          </span>
                          <div>
                            <p className="text-sm font-bold text-[#161616]">{rev.userName}</p>
                            <p className="text-[11px] text-[#525252]">{rev.date}</p>
                          </div>
                        </div>
                        <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#FEF8E2] text-xs font-bold text-[#161616]">
                          <Star className="w-3.5 h-3.5 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                          {rev.rating}.0
                        </span>
                      </div>
                      <p className="text-sm text-[#525252] leading-relaxed">{rev.comment}</p>
                    </div>
                  ))
                )}
              </div>
            </div>
          </div>

          <aside className="lg:col-span-5 lg:sticky lg:top-24">
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-7 shadow-editorial space-y-5">
              <div className="flex items-baseline justify-between pb-4 border-b border-[#E5E4DE]">
                <div>
                  <p className="text-xs text-[#525252]">
                    {isHotel ? 'Harga kamar per malam' : 'Harga sewa per malam'}
                  </p>
                  <p className="font-display text-3xl font-bold text-[#161616]">
                    {formatIDR(activePrice)}
                    <span className="font-sans text-sm font-normal text-[#525252]"> / malam</span>
                  </p>
                </div>
                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#FEF8E2] text-xs font-bold text-[#161616]">
                  <Star className="w-3.5 h-3.5 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                  {villa.rating > 0 ? villa.rating.toFixed(1) : 'Baru'}
                </span>
              </div>

              {villa.rooms && villa.rooms.length > 1 && (
                <div className="space-y-2">
                  <p className="text-xs font-bold uppercase tracking-wider text-[#525252]">
                    Pilih Tipe Kamar
                  </p>
                  <div className="space-y-2">
                    {villa.rooms.map((rm) => {
                      const active = rm.id === selectedRoom?.id;
                      return (
                        <button
                          key={rm.id}
                          type="button"
                          onClick={() => {
                            setSelectedRoomId(rm.id);
                            setGuests((g) => Math.min(g, rm.capacity));
                          }}
                          className={`w-full text-left px-3.5 py-3 min-h-[44px] rounded-xl border transition-colors flex items-center justify-between gap-3 ${
                            active
                              ? 'border-[#D9381E] bg-[#FDF0EC]'
                              : 'border-[#949490] bg-[#FAF9F6] hover:border-[#161616]'
                          }`}
                        >
                          <div className="min-w-0">
                            <p className="text-sm font-bold text-[#161616] truncate">{rm.name}</p>
                            <p className="text-xs text-[#525252]">
                              {rm.type} &bull; Maks. {rm.capacity} tamu
                            </p>
                          </div>
                          <span className="text-sm font-bold text-[#C22D15] shrink-0">
                            {formatIDR(rm.price)}
                          </span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label className="px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] cursor-pointer">
                  <span className="block text-[10px] font-bold uppercase tracking-wider text-[#525252]">
                    CHECK-IN
                  </span>
                  <input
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
                    className="w-full bg-transparent text-sm font-semibold text-[#161616] mt-0.5"
                  />
                </label>
                <label className="px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] cursor-pointer">
                  <span className="block text-[10px] font-bold uppercase tracking-wider text-[#525252]">
                    CHECK-OUT
                  </span>
                  <input
                    type="date"
                    value={checkOut}
                    min={checkIn || getDefaultDateOffset(1)}
                    onChange={(e) => setCheckOut(e.target.value)}
                    className="w-full bg-transparent text-sm font-semibold text-[#161616] mt-0.5"
                  />
                </label>
              </div>

              <div className="px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] flex items-center justify-between">
                <div className="flex items-center gap-2 text-sm font-medium text-[#161616]">
                  <Users className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
                  <span>Jumlah Tamu</span>
                </div>
                <div className="flex items-center gap-2.5">
                  <button
                    type="button"
                    aria-label="Kurangi jumlah tamu"
                    onClick={() => setGuests((g) => Math.max(1, g - 1))}
                    className="w-11 h-11 rounded-lg border border-[#949490] bg-white font-bold text-[#161616] hover:border-[#161616]"
                  >
                    -
                  </button>
                  <span className="text-sm font-bold w-6 text-center">{guests}</span>
                  <button
                    type="button"
                    aria-label="Tambah jumlah tamu"
                    onClick={() => setGuests((g) => Math.min(activeMaxGuests, g + 1))}
                    className="w-11 h-11 rounded-lg border border-[#949490] bg-white font-bold text-[#161616] hover:border-[#161616]"
                  >
                    +
                  </button>
                </div>
              </div>

              <button
                type="button"
                onClick={handleReserve}
                className="w-full py-4 rounded-xl bg-[#D9381E] hover:bg-[#B82D16] active:scale-[0.99] text-white font-semibold text-sm shadow-sm transition-all"
              >
                Pesan Sekarang
              </button>

              <p className="text-center text-xs text-[#525252]">
                Kode promo dapat dimasukkan di halaman Checkout.
              </p>
            </div>
          </aside>
        </div>
      </div>
    </div>
  );
};
