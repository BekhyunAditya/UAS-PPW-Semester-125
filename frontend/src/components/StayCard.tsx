import React from 'react';
import { Link } from 'react-router-dom';
import { Heart, MapPin, Star } from 'lucide-react';
import { ItemType } from '../types';
import { useApp } from '../context/AppContext';
import { formatIDR } from '../utils/format';

interface StayCardProps {
  id: string;
  type: ItemType;
  propertyType?: 'villa' | 'hotel';
  roomCount?: number;
  name: string;
  location: string;
  price: number;
  priceUnit: string;
  rating: number;
  image: string;
  variant?: 'editorial-portrait' | 'standard';
  offsetClass?: string;
  priority?: boolean;
}

export const StayCard: React.FC<StayCardProps> = ({
  id,
  type,
  propertyType = 'villa',
  roomCount = 1,
  name,
  location,
  price,
  priceUnit,
  rating,
  image,
  variant = 'standard',
  offsetClass = '',
  priority = false,
}) => {
  const { isFavorite, toggleFavorite } = useApp();
  const favorited = isFavorite(type, id);
  const detailPath = type === 'villa' ? `/villa/${id}` : `/wisata/${id}`;
  const fallbackImg = type === 'villa' ? '/images/villa-sunset.jpg' : '/images/wisata-dreamland.jpg';

  const handleHeartClick = (e: React.MouseEvent) => {
    e.preventDefault();
    e.stopPropagation();
    toggleFavorite(type, id, name);
  };

  if (variant === 'editorial-portrait') {
    return (
      <article
        className={`group relative rounded-2xl overflow-hidden bg-[#161616] aspect-[3/4] shadow-editorial hover:shadow-editorial-hover transition-all duration-300 hover:-translate-y-1.5 ${offsetClass}`}
      >
        <Link to={detailPath} className="block w-full h-full">
          <img
            src={image}
            alt={name}
            width={600}
            height={800}
            loading={priority ? undefined : 'lazy'}
            fetchPriority={priority ? 'high' : undefined}
            decoding="async"
            onError={(e) => {
              e.currentTarget.src = fallbackImg;
            }}
            className="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
          />
          <div className="absolute inset-0 bg-gradient-to-t from-[#161616]/95 via-[#161616]/65 to-transparent" />

          <div className="absolute top-3.5 left-3.5 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white text-[#161616] text-xs font-semibold">
            <Star className="w-3.5 h-3.5 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
            <span>{rating > 0 ? rating.toFixed(1) : 'Baru'}</span>
          </div>

          <div className="absolute inset-x-0 bottom-0 p-5 text-white">
            <p className="text-[11px] uppercase tracking-wider text-white/90 font-medium mb-1">
              {location}
            </p>
            <h3 className="font-display text-xl font-bold leading-snug">{name}</h3>
            <p className="text-xs text-white/95 mt-1.5 font-medium">
              {type === 'villa' && propertyType === 'hotel' && roomCount > 1 ? 'Mulai ' : ''}
              {formatIDR(price)}
              <span className="text-white/85">{priceUnit}</span>
            </p>
          </div>
        </Link>

        <button
          type="button"
          onClick={handleHeartClick}
          aria-label={favorited ? `Hapus ${name} dari favorit` : `Simpan ${name} ke favorit`}
          className="absolute top-3 right-3 z-10 w-11 h-11 rounded-full bg-white flex items-center justify-center shadow-sm hover:scale-105 active:scale-95 transition-transform"
        >
          <Heart
            className={`w-4 h-4 transition-colors ${
              favorited ? 'fill-[#D9381E] text-[#D9381E]' : 'text-[#161616]'
            }`}
            aria-hidden="true"
          />
        </button>
      </article>
    );
  }

  return (
    <article className="group relative flex flex-col rounded-2xl bg-white border border-[#E5E4DE] overflow-hidden shadow-sm hover:shadow-editorial-hover hover:-translate-y-1 transition-all duration-300">
      <Link to={detailPath} className="flex flex-col flex-1">
        <div className="relative aspect-[16/10] overflow-hidden bg-[#F4F2EC]">
          <img
            src={image}
            alt={name}
            width={800}
            height={500}
            loading={priority ? undefined : 'lazy'}
            fetchPriority={priority ? 'high' : undefined}
            decoding="async"
            onError={(e) => {
              e.currentTarget.src = fallbackImg;
            }}
            className="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
          />
          <span className="absolute top-3 left-3 px-2.5 py-1 rounded-md bg-[#161616]/90 text-white text-[10px] font-semibold uppercase tracking-wider">
            {type === 'wisata' ? 'Wisata' : propertyType === 'hotel' ? 'Hotel' : 'Villa'}
          </span>
        </div>

        <div className="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-3">
          <div>
            <div className="flex items-center justify-between gap-2 mb-1">
              <span className="inline-flex items-center gap-1 text-xs text-[#525252]">
                <MapPin className="w-3.5 h-3.5 text-[#D9381E]" aria-hidden="true" />
                {location}
              </span>
              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#FEF8E2] text-[#161616] text-xs font-semibold">
                <Star className="w-3 h-3 fill-[#F5D45F] text-[#F5D45F]" aria-hidden="true" />
                {rating > 0 ? rating.toFixed(1) : 'Baru'}
              </span>
            </div>
            <h3 className="font-display text-lg font-bold text-[#161616] group-hover:text-[#C22D15] transition-colors">
              {name}
            </h3>
          </div>

          <div className="pt-2 border-t border-[#E5E4DE]/70 flex items-baseline justify-between">
            <p className="text-base font-bold text-[#161616]">
              {type === 'villa' && propertyType === 'hotel' && roomCount > 1 ? 'Mulai ' : ''}
              {formatIDR(price)}
              <span className="text-xs font-normal text-[#525252]">{priceUnit}</span>
            </p>
          </div>
        </div>
      </Link>

      <button
        type="button"
        onClick={handleHeartClick}
        aria-label={favorited ? `Hapus ${name} dari favorit` : `Simpan ${name} ke favorit`}
        className="absolute top-3 right-3 z-10 w-11 h-11 rounded-full bg-white flex items-center justify-center shadow-sm hover:scale-105 active:scale-95 transition-transform"
      >
        <Heart
          className={`w-4 h-4 transition-colors ${
            favorited ? 'fill-[#D9381E] text-[#D9381E]' : 'text-[#161616]'
          }`}
          aria-hidden="true"
        />
      </button>
    </article>
  );
};
