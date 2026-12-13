import React, { useMemo, useState } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { ArrowLeft, Star, MapPin } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { ItemType } from '../types';

export const WriteReviewPage: React.FC = () => {
  const { type, id } = useParams<{ type: ItemType; id: string }>();
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const { villas, wisataList, reservations, currentUser, addReview, isLoading, showToast } = useApp();

  const itemType: ItemType = type === 'wisata' ? 'wisata' : 'villa';
  const item =
    itemType === 'villa'
      ? villas.find((v) => v.id === id)
      : wisataList.find((w) => w.id === id);

  const paramResId = searchParams.get('resId') || '';

  const eligibleOrders = useMemo(() => {
    if (!item) return [];
    return reservations.filter(
      (r) =>
        r.itemType === itemType &&
        r.itemId === item.id &&
        (r.status === 'Dikonfirmasi' || r.status === 'Selesai') &&
        !r.reviewed
    );
  }, [reservations, item, itemType]);

  const [selectedResId, setSelectedResId] = useState(paramResId);
  const [rating, setRating] = useState(5);
  const [hoverRating, setHoverRating] = useState(0);
  const [comment, setComment] = useState('');
  const [submitting, setSubmitting] = useState(false);

  if (!item) {
    if (isLoading) {
      return (
        <div className="min-h-[60dvh] flex items-center justify-center px-4 pb-24 md:pb-12">
          <p className="text-sm font-semibold text-[#525252]">Memuat halaman ulasan...</p>
        </div>
      );
    }
    return (
      <div className="min-h-[60dvh] flex flex-col items-center justify-center px-4 pb-24 md:pb-12 text-center space-y-4">
        <h1 className="font-display text-2xl font-bold text-[#171717]">Properti tidak ditemukan</h1>
        <Link to="/search" className="px-5 min-h-[44px] inline-flex items-center rounded-xl bg-[#171717] text-white text-sm font-semibold">
          Kembali ke Pencarian
        </Link>
      </div>
    );
  }

  const effectiveResId = selectedResId || eligibleOrders[0]?.id || '';

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!currentUser) {
      showToast('Masuk ke akun terlebih dahulu untuk menulis ulasan.', 'error');
      navigate('/login');
      return;
    }
    if (!effectiveResId) {
      showToast('Ulasan hanya tersedia setelah kamu memiliki pesanan lunas untuk tempat ini.', 'error');
      return;
    }
    if (!comment.trim()) {
      showToast('Ceritakan pengalamanmu terlebih dahulu.', 'error');
      return;
    }
    setSubmitting(true);
    try {
      const ok = await addReview(itemType, item.id, rating, comment, effectiveResId);
      if (ok) {
        navigate(`/${itemType}/${item.id}`);
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="bg-[#FAF9F6] min-h-dvh pt-6 sm:pt-8 pb-24 md:pb-16">
      <div className="max-w-2xl mx-auto px-4 sm:px-6 space-y-6">
        <button
          type="button"
          onClick={() => navigate(-1)}
          className="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[#171717] hover:text-[#C22D15]"
        >
          <ArrowLeft className="w-4 h-4" aria-hidden="true" />
          Kembali
        </button>

        <h1 className="font-display text-3xl font-bold text-[#171717]">Tulis Ulasan</h1>

        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-4 flex items-center gap-4">
          <img
            src={item.image}
            alt={item.name}
            width={80}
            height={80}
            className="w-20 h-20 rounded-xl object-cover shrink-0"
          />
          <div className="space-y-1 min-w-0 flex-1">
            <h2 className="font-display text-lg font-bold text-[#171717] truncate">{item.name}</h2>
            <p className="text-xs text-[#525252] inline-flex items-center gap-1">
              <MapPin className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
              {item.location}
            </p>
            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#FEF8E2] text-xs font-bold text-[#171717]">
              <Star className="w-3 h-3 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
              {item.rating > 0 ? item.rating.toFixed(1) : 'Baru'}
            </span>
          </div>
        </div>

        {!currentUser ? (
          <div className="bg-white border border-[#DDDDDD] rounded-2xl p-6 text-center space-y-3">
            <p className="text-sm text-[#525252]">
              Masuk dengan akun yang sudah memesan tempat ini untuk menulis ulasan.
            </p>
            <Link
              to="/login"
              className="inline-flex items-center px-5 min-h-[44px] rounded-xl bg-[#171717] text-white text-xs font-semibold"
            >
              Masuk Akun
            </Link>
          </div>
        ) : !effectiveResId ? (
          <div className="bg-white border border-[#DDDDDD] rounded-2xl p-6 text-center space-y-3">
            <p className="text-sm text-[#525252]">
              Belum ada pesanan lunas yang belum diulas untuk {item.name}.
            </p>
            <Link
              to="/orders"
              className="inline-flex items-center px-5 min-h-[44px] rounded-xl border border-[#949490] bg-[#FAF9F6] text-xs font-semibold text-[#171717]"
            >
              Lihat Riwayat Pemesanan
            </Link>
          </div>
        ) : (
          <form
            onSubmit={handleSubmit}
            className="bg-white border border-[#DDDDDD] rounded-2xl p-5 sm:p-8 space-y-6"
          >
            {eligibleOrders.length > 1 && !paramResId && (
              <div>
                <label htmlFor="review-order-select" className="block text-xs font-bold text-[#171717] mb-1.5">
                  Pilih Kode Pesanan
                </label>
                <select
                  id="review-order-select"
                  value={effectiveResId}
                  onChange={(e) => setSelectedResId(e.target.value)}
                  className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] bg-[#FAF9F6] text-sm font-medium text-[#171717]"
                >
                  {eligibleOrders.map((ord) => (
                    <option key={ord.id} value={ord.id}>
                      {ord.bookingCode} ({ord.checkIn})
                    </option>
                  ))}
                </select>
              </div>
            )}

            <div className="text-center space-y-2">
              <p className="font-display text-xl font-bold text-[#171717]">
                Bagaimana pengalamanmu?
              </p>
              <div className="flex items-center justify-center gap-2 py-2">
                {[1, 2, 3, 4, 5].map((star) => {
                  const active = star <= (hoverRating || rating);
                  return (
                    <button
                      key={star}
                      type="button"
                      onClick={() => setRating(star)}
                      onMouseEnter={() => setHoverRating(star)}
                      onMouseLeave={() => setHoverRating(0)}
                      className="min-w-[44px] min-h-[44px] inline-flex items-center justify-center transition-transform hover:scale-110"
                      aria-label={`Beri ${star} bintang`}
                    >
                      <Star
                        aria-hidden="true"
                        className={`w-9 h-9 transition-colors ${
                          active ? 'fill-[#F5D45F] text-[#F5D45F]' : 'text-[#949490]'
                        }`}
                      />
                    </button>
                  );
                })}
              </div>
              <p className="text-xs text-[#525252]">Ketuk bintang untuk memberi rating ({rating}/5)</p>
            </div>

            <div>
              <label htmlFor="review-comment" className="block text-sm font-bold text-[#171717] mb-2">
                Ceritakan pengalamanmu
              </label>
              <textarea
                id="review-comment"
                rows={4}
                value={comment}
                onChange={(e) => setComment(e.target.value)}
                placeholder="Apa yang paling kamu sukai? Kebersihan, lokasi, suasana, atau pelayanannya?"
                className="w-full px-4 py-3 rounded-xl border border-[#949490] bg-[#FAF9F6] text-sm text-[#171717] placeholder:text-[#595959] focus:border-[#171717] focus:bg-white"
              />
            </div>

            <button
              type="submit"
              disabled={submitting}
              className="w-full py-4 rounded-xl bg-[#171717] hover:bg-[#2c2c2c] disabled:opacity-60 text-white font-semibold text-sm transition-colors"
            >
              {submitting ? 'Mengirim Ulasan...' : 'Kirim Ulasan'}
            </button>
          </form>
        )}
      </div>
    </div>
  );
};
