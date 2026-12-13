import React, { useMemo, useState, useEffect } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Search, SlidersHorizontal, ArrowUpDown } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { StayCard } from '../components/StayCard';
import { Reveal } from '../components/Reveal';
import { ItemType } from '../types';

type FilterTab = 'all' | 'villa' | 'hotel' | 'wisata';
type SortMode = 'recommended' | 'price-asc' | 'price-desc' | 'rating';

const PAGE_SIZE = 18;

export const SearchPage: React.FC = () => {
  const { villas, wisataList, isLoading, error, refreshData } = useApp();
  const [searchParams, setSearchParams] = useSearchParams();

  const initialTab = (searchParams.get('type') as FilterTab) || 'all';
  const initialQuery = searchParams.get('q') || '';
  const paramGuests = Number(searchParams.get('guests') || 0);
  const paramCheckIn = searchParams.get('checkIn') || '';
  const paramCheckOut = searchParams.get('checkOut') || '';

  const [query, setQuery] = useState(initialQuery);
  const [tab, setTab] = useState<FilterTab>(initialTab);
  const [sort, setSort] = useState<SortMode>('recommended');
  const [regionFilter, setRegionFilter] = useState<string>('Semua');
  const [visibleCount, setVisibleCount] = useState<number>(PAGE_SIZE);

  useEffect(() => {
    const paramType = searchParams.get('type');
    if (paramType === 'villa' || paramType === 'hotel' || paramType === 'wisata') {
      setTab(paramType);
    } else if (!paramType) {
      setTab('all');
    }
    const q = searchParams.get('q');
    if (q !== null) setQuery(q);
  }, [searchParams]);

  const combinedItems = useMemo(() => {
    const villaItems = villas.map((v) => ({
      id: v.id,
      type: 'villa' as ItemType,
      propertyType: v.propertyType,
      roomCount: v.rooms?.length ?? 1,
      name: v.name,
      location: v.location,
      region: v.region,
      price: v.pricePerNight,
      priceUnit: '/malam',
      rating: v.rating,
      image: v.image,
      description: v.description,
      maxGuests: v.maxGuests,
      bookedDates: v.bookedDates,
    }));
    const wisataItems = wisataList.map((w) => ({
      id: w.id,
      type: 'wisata' as ItemType,
      propertyType: undefined,
      roomCount: 1,
      name: w.name,
      location: w.location,
      region: w.region,
      price: w.ticketPrice,
      priceUnit: '/orang',
      rating: w.rating,
      image: w.image,
      description: w.description,
      maxGuests: 50,
      bookedDates: [] as string[],
    }));
    return [...villaItems, ...wisataItems];
  }, [villas, wisataList]);

  const regions = useMemo(() => {
    const unique = Array.from(new Set(combinedItems.map((i) => i.region).filter(Boolean)));
    unique.sort((a, b) => a.localeCompare(b, 'id'));
    return ['Semua', ...unique];
  }, [combinedItems]);

  useEffect(() => {
    setVisibleCount(PAGE_SIZE);
  }, [tab, regionFilter, query, sort]);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    let list = combinedItems.filter((item) => {
      if (tab === 'villa' && (item.type !== 'villa' || item.propertyType === 'hotel')) return false;
      if (tab === 'hotel' && (item.type !== 'villa' || item.propertyType !== 'hotel')) return false;
      if (tab === 'wisata' && item.type !== 'wisata') return false;
      if (regionFilter !== 'Semua' && item.region !== regionFilter) return false;
      if (item.type === 'villa' && paramGuests > 0 && item.maxGuests < paramGuests) return false;
      if (
        item.type === 'villa' &&
        paramCheckIn &&
        item.bookedDates.some((d) =>
          paramCheckOut && paramCheckOut > paramCheckIn
            ? d >= paramCheckIn && d < paramCheckOut
            : d === paramCheckIn
        )
      ) {
        return false;
      }
      if (!q) return true;
      return (
        item.name.toLowerCase().includes(q) ||
        item.location.toLowerCase().includes(q) ||
        item.region.toLowerCase().includes(q) ||
        item.description.toLowerCase().includes(q)
      );
    });

    if (sort === 'price-asc') list = [...list].sort((a, b) => a.price - b.price);
    else if (sort === 'price-desc') list = [...list].sort((a, b) => b.price - a.price);
    else if (sort === 'rating') list = [...list].sort((a, b) => b.rating - a.rating);

    return list;
  }, [combinedItems, tab, regionFilter, query, sort, paramGuests, paramCheckIn, paramCheckOut]);

  const handleTabChange = (nextTab: FilterTab) => {
    setTab(nextTab);
    const nextParams = new URLSearchParams(searchParams);
    if (nextTab === 'all') nextParams.delete('type');
    else nextParams.set('type', nextTab);
    setSearchParams(nextParams);
  };

  return (
    <div className="min-h-[calc(100dvh-4rem)] bg-[#FAF9F6] pb-24 md:pb-16">
      <section className="bg-white border-b border-[#E5E4DE] py-7 sm:py-10">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5 sm:space-y-6">
          <div>
            <h1 className="font-display text-2xl sm:text-4xl font-bold text-[#161616]">
              Cari villa, hotel, dan tiket wisata.
            </h1>
          </div>

          <div className="flex flex-col md:flex-row gap-3">
            <label
              htmlFor="search-q"
              className="flex-1 flex items-center gap-3 px-4 py-3 rounded-xl border border-[#949490] bg-[#FAF9F6] focus-within:border-[#161616] focus-within:bg-white transition-colors"
            >
              <span className="sr-only">Cari villa, lokasi, atau wisata</span>
              <Search className="w-4 h-4 text-[#D9381E] shrink-0" aria-hidden="true" />
              <input
                id="search-q"
                type="text"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder="Cari villa, lokasi (Puncak, Bandung, Bali), atau wisata..."
                className="w-full min-w-0 bg-transparent text-sm text-[#161616] placeholder:text-[#595959]"
              />
            </label>

            <div className="grid grid-cols-1 sm:grid-cols-2 md:flex items-center gap-2">
              <div className="inline-flex items-center gap-2 px-3.5 py-3 rounded-xl border border-[#949490] bg-white min-w-0">
                <SlidersHorizontal className="w-4 h-4 text-[#525252] shrink-0" aria-hidden="true" />
                <select
                  value={regionFilter}
                  onChange={(e) => setRegionFilter(e.target.value)}
                  className="w-full bg-transparent text-sm font-medium text-[#161616]"
                  aria-label="Filter wilayah"
                >
                  {regions.map((r) => (
                    <option key={r} value={r}>
                      Wilayah: {r}
                    </option>
                  ))}
                </select>
              </div>

              <div className="inline-flex items-center gap-2 px-3.5 py-3 rounded-xl border border-[#949490] bg-white min-w-0">
                <ArrowUpDown className="w-4 h-4 text-[#525252] shrink-0" aria-hidden="true" />
                <select
                  value={sort}
                  onChange={(e) => setSort(e.target.value as SortMode)}
                  className="w-full bg-transparent text-sm font-medium text-[#161616]"
                  aria-label="Urutkan hasil"
                >
                  <option value="recommended">Urutkan: Pilihan</option>
                  <option value="price-asc">Harga: Terendah ke Tertinggi</option>
                  <option value="price-desc">Harga: Tertinggi ke Terendah</option>
                  <option value="rating">Rating Tertinggi</option>
                </select>
              </div>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            {(
              [
                { key: 'all', label: 'Semua' },
                { key: 'villa', label: 'Villa' },
                { key: 'hotel', label: 'Hotel' },
                { key: 'wisata', label: 'Wisata' },
              ] as const
            ).map((pill) => (
              <button
                key={pill.key}
                type="button"
                aria-pressed={tab === pill.key}
                onClick={() => handleTabChange(pill.key)}
                className={`px-4 min-h-[44px] md:min-h-0 py-2 rounded-xl text-xs font-semibold transition-all ${
                  tab === pill.key
                    ? 'bg-[#161616] text-white shadow-sm'
                    : 'bg-[#F4F2EC] text-[#525252] hover:text-[#161616]'
                }`}
              >
                {pill.label}
              </button>
            ))}
            <span className="ml-auto text-xs text-[#525252]">
              Menampilkan{' '}
              <strong className="text-[#161616]">{Math.min(visibleCount, filtered.length)}</strong>{' '}
              dari <strong className="text-[#161616]">{filtered.length}</strong> hasil
            </span>
          </div>
        </div>
      </section>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        {isLoading && combinedItems.length === 0 ? (
          <div className="bg-white border border-[#E5E4DE] rounded-2xl p-6 sm:p-10 text-center">
            <p className="text-sm font-semibold text-[#525252]">Memuat daftar villa dan wisata...</p>
          </div>
        ) : error && combinedItems.length === 0 ? (
          <div className="bg-[#FDF0EC] border border-[#D9381E]/40 rounded-2xl p-6 sm:p-10 text-center space-y-3">
            <p className="text-sm font-medium text-[#9E2A2B]">Gagal memuat katalog: {error}</p>
            <button
              type="button"
              onClick={() => refreshData()}
              className="px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-sm font-semibold"
            >
              Muat Ulang
            </button>
          </div>
        ) : filtered.length === 0 ? (
          <div className="bg-white border border-[#E5E4DE] rounded-2xl p-6 sm:p-10 text-center space-y-3">
            <p className="font-display text-2xl font-bold text-[#161616]">
              Belum ada hasil yang cocok.
            </p>
            <p className="text-sm text-[#525252]">
              Coba ubah kata kunci pencarian atau reset filter wilayah.
            </p>
            <button
              type="button"
              onClick={() => {
                setQuery('');
                setRegionFilter('Semua');
                handleTabChange('all');
              }}
              className="mt-2 px-5 min-h-[44px] rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-sm font-semibold"
            >
              Reset Filter
            </button>
          </div>
        ) : (
          <div className="space-y-8">
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {filtered.slice(0, visibleCount).map((item, idx) => (
                <Reveal key={`${item.type}-${item.id}`} delay={(idx % 3) * 70}>
                  <StayCard
                    id={item.id}
                    type={item.type}
                    propertyType={item.propertyType}
                    roomCount={item.roomCount}
                    name={item.name}
                    location={item.location}
                    price={item.price}
                    priceUnit={item.priceUnit}
                    rating={item.rating}
                    image={item.image}
                    priority={idx < 3}
                  />
                </Reveal>
              ))}
            </div>

            {visibleCount < filtered.length && (
              <div className="flex justify-center pt-2">
                <button
                  type="button"
                  onClick={() => setVisibleCount((prev) => prev + PAGE_SIZE)}
                  className="px-6 min-h-[44px] rounded-xl border border-[#161616] bg-white hover:bg-[#161616] hover:text-white text-sm font-semibold text-[#161616] transition-colors"
                >
                  Muat Lebih Banyak ({filtered.length - visibleCount} tersisa)
                </button>
              </div>
            )}
          </div>
        )}
      </section>
    </div>
  );
};
