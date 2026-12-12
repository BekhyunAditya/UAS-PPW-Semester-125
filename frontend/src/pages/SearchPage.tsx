import React, { useMemo, useState, useEffect } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Search, SlidersHorizontal, ArrowUpDown } from 'lucide-react';
import { useApp } from '../context/AppContext';
import { StayCard } from '../components/StayCard';
import { Reveal } from '../components/Reveal';
import { ItemType } from '../types';

type FilterTab = 'all' | 'villa' | 'wisata';
type SortMode = 'recommended' | 'price-asc' | 'price-desc' | 'rating';

export const SearchPage: React.FC = () => {
  const { villas, wisataList } = useApp();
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

  useEffect(() => {
    const paramType = searchParams.get('type');
    if (paramType === 'villa' || paramType === 'wisata') {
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
    const unique = Array.from(new Set(combinedItems.map((i) => i.region)));
    return ['Semua', ...unique];
  }, [combinedItems]);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    let list = combinedItems.filter((item) => {
      if (tab !== 'all' && item.type !== tab) return false;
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
    <div className="min-h-[calc(100vh-4rem)] bg-[#FAF9F6] pb-20 md:pb-16">
      {/* Header & Filter Bar */}
      <section className="bg-white border-b border-[#E5E4DE] py-10">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
          <div>
            <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-[#C22D15]">
              PENCARIAN &amp; EKSPLORASI
            </p>
            <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#161616] mt-1">
              Temukan penginapan &amp; wisata terbaik.
            </h1>
          </div>

          <div className="flex flex-col md:flex-row gap-3">
            <div className="flex-1 flex items-center gap-3 px-4 py-3 rounded-xl border border-[#E5E4DE] bg-[#FAF9F6] focus-within:border-[#161616] focus-within:bg-white transition-colors">
              <Search className="w-4 h-4 text-[#D9381E] shrink-0" />
              <input
                type="text"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder="Cari villa, lokasi (Puncak, Bandung, Bali), atau wisata..."
                className="w-full bg-transparent text-sm text-[#161616] placeholder:text-[#737373]"
              />
            </div>

            <div className="flex items-center gap-2">
              <div className="inline-flex items-center gap-2 px-3.5 py-3 rounded-xl border border-[#E5E4DE] bg-white">
                <SlidersHorizontal className="w-4 h-4 text-[#525252]" />
                <select
                  value={regionFilter}
                  onChange={(e) => setRegionFilter(e.target.value)}
                  className="bg-transparent text-sm font-medium text-[#161616]"
                  aria-label="Filter wilayah"
                >
                  {regions.map((r) => (
                    <option key={r} value={r}>
                      Wilayah: {r}
                    </option>
                  ))}
                </select>
              </div>

              <div className="inline-flex items-center gap-2 px-3.5 py-3 rounded-xl border border-[#E5E4DE] bg-white">
                <ArrowUpDown className="w-4 h-4 text-[#525252]" />
                <select
                  value={sort}
                  onChange={(e) => setSort(e.target.value as SortMode)}
                  className="bg-transparent text-sm font-medium text-[#161616]"
                  aria-label="Urutkan hasil"
                >
                  <option value="recommended">Urutkan: Pilihan</option>
                  <option value="price-asc">Harga ↑ Termurah</option>
                  <option value="price-desc">Harga ↓ Tertinggi</option>
                  <option value="rating">Rating Tertinggi</option>
                </select>
              </div>
            </div>
          </div>

          {/* Filter Pills matching Screen 05 */}
          <div className="flex flex-wrap items-center gap-2">
            {(
              [
                { key: 'all', label: 'Semua' },
                { key: 'villa', label: 'Villa' },
                { key: 'wisata', label: 'Wisata' },
              ] as const
            ).map((pill) => (
              <button
                key={pill.key}
                type="button"
                onClick={() => handleTabChange(pill.key)}
                className={`px-4 py-2 rounded-full text-xs font-semibold transition-all ${
                  tab === pill.key
                    ? 'bg-[#161616] text-white shadow-sm'
                    : 'bg-[#F4F2EC] text-[#666662] hover:text-[#161616]'
                }`}
              >
                {pill.label}
              </button>
            ))}
            <span className="ml-auto text-xs text-[#666662]">
              Menampilkan <strong className="text-[#161616]">{filtered.length}</strong> hasil
            </span>
          </div>
        </div>
      </section>

      {/* Results Grid */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        {filtered.length === 0 ? (
          <div className="bg-white border border-[#E5E4DE] rounded-2xl p-12 text-center space-y-3">
            <p className="font-display text-2xl font-bold text-[#161616]">
              Belum ada hasil yang cocok.
            </p>
            <p className="text-sm text-[#666662]">
              Coba ubah kata kunci pencarian atau reset filter wilayah.
            </p>
            <button
              type="button"
              onClick={() => {
                setQuery('');
                setRegionFilter('Semua');
                handleTabChange('all');
              }}
              className="mt-2 px-5 py-2.5 rounded-xl bg-[#D9381E] text-white text-sm font-semibold"
            >
              Reset Filter
            </button>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {filtered.map((item, idx) => (
              <Reveal key={`${item.type}-${item.id}`} delay={(idx % 3) * 70}>
                <StayCard
                  id={item.id}
                  type={item.type}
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
        )}
      </section>
    </div>
  );
};
