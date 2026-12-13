import React, { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Minus, Plus, MapPin } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { ItemType } from '../types';
import { AvailabilityCalendar } from '../components/AvailabilityCalendar';
import { calculateNights, formatIDR, getDefaultDateOffset } from '../utils/format';

export const ReservationPage: React.FC = () => {
  const { type, id } = useParams<{ type: ItemType; id: string }>();
  const navigate = useNavigate();
  const { villas, wisataList, bookingDraft, setBookingDraft, isLoading, showToast } = useApp();

  const itemType: ItemType = type === 'wisata' ? 'wisata' : 'villa';
  const villa = itemType === 'villa' ? villas.find((v) => v.id === id) : undefined;
  const wisata =
    itemType === 'wisata' ? wisataList.find((w) => w.id === id) : undefined;

  const [checkIn, setCheckIn] = useState(
    bookingDraft && bookingDraft.itemId === id ? bookingDraft.checkIn : getDefaultDateOffset(1)
  );
  const [checkOut, setCheckOut] = useState(
    bookingDraft && bookingDraft.itemId === id
      ? bookingDraft.checkOut
      : itemType === 'villa'
      ? getDefaultDateOffset(2)
      : getDefaultDateOffset(1)
  );
  const [guests, setGuests] = useState(
    bookingDraft && bookingDraft.itemId === id ? bookingDraft.guests : 2
  );
  const [notes, setNotes] = useState(bookingDraft?.notes || '');

  if (!villa && !wisata) {
    if (isLoading) {
      return (
        <div className="min-h-[60dvh] flex items-center justify-center px-4 pb-24 md:pb-12">
          <p className="text-sm font-semibold text-[#525252]">Memuat data reservasi...</p>
        </div>
      );
    }
    return (
      <div className="min-h-[60dvh] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-2xl font-bold text-[#171717]">Item reservasi tidak ditemukan</h1>
        <Link to="/search" className="px-5 min-h-[44px] inline-flex items-center rounded-xl bg-[#171717] text-white text-sm font-semibold">
          Cari Properti Lain
        </Link>
      </div>
    );
  }

  const selectedRoom = villa?.rooms?.find((r) => r.id === bookingDraft?.roomId) || villa?.rooms?.[0];
  const itemName = villa ? (selectedRoom && (villa.rooms?.length ?? 0) > 1 ? `${villa.name} (${selectedRoom.name})` : villa.name) : wisata!.name;
  const itemLocation = villa ? villa.location : wisata!.location;
  const itemImage = villa ? villa.image : wisata!.image;
  const unitPrice = villa ? (selectedRoom?.price ?? villa.pricePerNight) : wisata!.ticketPrice;
  const nights = itemType === 'villa' ? calculateNights(checkIn, checkOut) : 1;
  const subtotal = itemType === 'villa' ? unitPrice * nights : unitPrice * guests;
  const serviceFee = itemType === 'villa' ? 25000 : 10000;

  const handleContinue = (e: React.FormEvent) => {
    e.preventDefault();
    if (!checkIn) {
      showToast('Pilih tanggal terlebih dahulu.', 'error');
      return;
    }
    if (itemType === 'villa' && (!checkOut || checkOut <= checkIn)) {
      showToast('Pilih tanggal check-out minimal 1 hari setelah check-in.', 'error');
      return;
    }
    const finalOut = itemType === 'villa' ? checkOut : checkIn;
    setBookingDraft({
      itemType,
      itemId: villa ? villa.id : wisata!.id,
      roomId: selectedRoom?.id || villa?.defaultRoomId,
      checkIn,
      checkOut: finalOut,
      guests,
      notes,
    });
    navigate('/checkout');
  };

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div className="flex items-center justify-between">
          <button
            type="button"
            onClick={() => navigate(-1)}
            className="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[#161616] hover:text-[#C22D15]"
          >
            <ArrowLeft className="w-4 h-4" aria-hidden="true" />
            Kembali
          </button>
          <span className="text-xs font-bold uppercase tracking-widest text-[#C22D15]">
            LANGKAH 1 DARI 2
          </span>
        </div>

        <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#161616]">
          Form Reservasi
        </h1>

        <form onSubmit={handleContinue} className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <div className="lg:col-span-7 space-y-6">
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-4 sm:p-5 flex gap-4 items-center">
              <img
                src={itemImage}
                alt={itemName}
                width={96}
                height={96}
                className="w-24 h-24 rounded-xl object-cover shrink-0"
              />
              <div className="space-y-1 flex-1 min-w-0">
                <div className="flex items-center justify-between gap-2">
                  <h2 className="font-display text-lg font-bold text-[#161616] truncate">
                    {itemName}
                  </h2>
                  <span className="px-2.5 py-0.5 rounded-full bg-[#FDF0EC] text-[#C22D15] text-[11px] font-bold shrink-0">
                    Dipilih
                  </span>
                </div>
                <p className="text-xs text-[#525252] inline-flex items-center gap-1">
                  <MapPin className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
                  {itemLocation}
                </p>
                <p className="text-sm font-bold text-[#161616]">
                  {formatIDR(unitPrice)}
                  <span className="text-xs font-normal text-[#525252]">
                    {itemType === 'villa' ? '/malam' : '/orang'}
                  </span>
                </p>
              </div>
            </div>

            <div className="space-y-2">
              <h3 className="font-display text-xl font-bold text-[#161616]">
                {itemType === 'villa' ? 'Tanggal Menginap' : 'Tanggal Kunjungan'}
              </h3>
              <AvailabilityCalendar
                bookedDates={villa ? villa.bookedDates : []}
                checkIn={checkIn}
                checkOut={checkOut}
                singleDayMode={itemType === 'wisata'}
                onSelectRange={(ci, co) => {
                  setCheckIn(ci);
                  setCheckOut(co);
                }}
              />
            </div>

            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-6 space-y-5">
              <div>
                <p className="block text-sm font-bold text-[#161616] mb-2">
                  Jumlah Tamu
                </p>
                <div className="flex items-center justify-between px-4 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6]">
                  <button
                    type="button"
                    onClick={() => setGuests((g) => Math.max(1, g - 1))}
                    className="w-11 h-11 rounded-lg bg-white border border-[#949490] flex items-center justify-center hover:border-[#161616]"
                    aria-label="Kurangi tamu"
                  >
                    <Minus className="w-4 h-4" aria-hidden="true" />
                  </button>
                  <span className="text-sm font-bold text-[#161616]">{guests} Orang</span>
                  <button
                    type="button"
                    onClick={() =>
                      setGuests((g) => Math.min(selectedRoom?.capacity || villa?.maxGuests || 20, g + 1))
                    }
                    className="w-11 h-11 rounded-lg bg-white border border-[#949490] flex items-center justify-center hover:border-[#161616]"
                    aria-label="Tambah tamu"
                  >
                    <Plus className="w-4 h-4" aria-hidden="true" />
                  </button>
                </div>
              </div>

              <div>
                <label htmlFor="res-notes" className="block text-sm font-bold text-[#161616] mb-2">
                  Catatan <span className="text-xs font-normal text-[#525252]">(opsional)</span>
                </label>
                <textarea
                  id="res-notes"
                  rows={3}
                  value={notes}
                  onChange={(e) => setNotes(e.target.value)}
                  placeholder="Permintaan khusus, jam perkiraan tiba, atau kebutuhan tambahan..."
                  className="w-full px-4 py-3 rounded-xl border border-[#949490] bg-[#FAF9F6] text-sm text-[#161616] placeholder:text-[#595959] focus:border-[#161616] focus:bg-white"
                />
              </div>
            </div>
          </div>

          <aside className="lg:col-span-5 lg:sticky lg:top-24">
            <div className="bg-white border border-[#E5E4DE] rounded-2xl p-5 sm:p-6 shadow-editorial space-y-5">
              <h3 className="font-display text-xl font-bold text-[#161616]">
                Ringkasan Reservasi
              </h3>
              <div className="space-y-2.5 text-sm">
                <div className="flex justify-between text-[#666662]">
                  <span>
                    {itemType === 'villa'
                      ? `${formatIDR(unitPrice)} × ${nights} malam`
                      : `${formatIDR(unitPrice)} × ${guests} orang`}
                  </span>
                  <span className="font-semibold text-[#161616]">{formatIDR(subtotal)}</span>
                </div>
                <div className="flex justify-between text-[#525252]">
                  <span>Jumlah Tamu</span>
                  <span className="font-semibold text-[#161616]">{guests} Orang</span>
                </div>
                <div className="flex justify-between text-[#525252]">
                  <span>Biaya Layanan Platform</span>
                  <span className="font-semibold text-[#161616]">{formatIDR(serviceFee)}</span>
                </div>
              </div>

              <div className="pt-4 border-t border-[#E5E4DE] flex items-center justify-between">
                <span className="text-sm font-bold text-[#161616]">Estimasi Total</span>
                <span className="font-display text-2xl font-bold text-[#D9381E]">
                  {formatIDR(subtotal + serviceFee)}
                </span>
              </div>

              <button
                type="submit"
                className="w-full py-4 rounded-xl bg-[#161616] hover:bg-[#2c2c2c] active:scale-[0.99] text-white font-semibold text-sm transition-all"
              >
                Lanjut ke Pembayaran
              </button>
            </div>
          </aside>
        </form>
      </div>
    </div>
  );
};
